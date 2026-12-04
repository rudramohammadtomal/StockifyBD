"""HTTP integration against the disposable HPOS fixture, including real role logins."""
import json
import re
import subprocess
import time
import urllib.parse
from staff_http import base, desk, login, page, php, post, root, site, token

def form(html,op):
    return next(part for part in re.findall(r'<form\b[^>]*>.*?</form>',html,re.S) if 'name="operation" value="'+op+'"' in part)

def payload(html,op,id=0):
    return {'action':'sbd_staff_order','operation':op,'order':id,'staff_nonce':token(form(html,op),'staff_nonce')}

def capture(label,url,jar):
    cookies=[{'name':c.name,'value':c.value,'url':base+c.path} for c in jar]
    subprocess.run(['node','tests/staff-preview.cjs'],input=json.dumps({'label':label,'url':url,'cookies':cookies}),text=True,check=True)

server=subprocess.Popen([php,'-S','127.0.0.1:8896','-t',site],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
try:
    time.sleep(1)
    assert server.poll() is None
    support,sc=login('sbd_support')
    fulfillment,fc=login('sbd_fulfillment')
    reporting,rc=login('sbd_reporting')
    customer,_=login('subscriber')
    assert page(customer,desk)[0] in (403,200) and 'sbd-desk' not in page(customer,desk)[1]
    html=page(support,desk+'&new=1')[1]
    data=payload(html,'manual')
    data.update(intent=token(html,'intent'),channel='phone',recipient='QA recipient',phone='01700000000',district='BD-13',area='Test area',address='Test street')
    data.update({'ref[]':'SBD-SOURCED-QA','qty[]':'1'})
    capture('manual',desk+'&new=1',sc)
    assert page(support,post,dict(data,staff_nonce='invalid'))[0]==403
    code,detail,url=page(support,post,data)
    assert code==200 and 'Source after order' in detail,(code,re.sub('<[^>]+>',' ',detail)[-450:])
    order=int(urllib.parse.parse_qs(urllib.parse.urlsplit(url).query)['order'][0])
    assert page(support,post,data)[2]==url
    view=page(fulfillment,url)[1]
    confirm=payload(view,'confirm',order)
    assert page(fulfillment,post,confirm)[0]==400
    assert page(reporting,desk+'&new=1')[0]==403
    assert 'Test street' not in page(reporting,url)[1]
    assert page(support,post,dict(confirm,sourced='1'))[0]==403
    assert 'name="operation" value="pack"' not in view
    confirm['sourced']='1'
    code,confirmed,_=page(fulfillment,post,confirm)
    assert code==200 and 'Mark as packed' in confirmed
    capture('confirmed',url,fc)
    pack=payload(confirmed,'pack',order)
    assert page(fulfillment,post,pack)[0]==200
    assert page(fulfillment,post,pack)[0]==200
    note=payload(page(support,url)[1],'note',order)
    saved_notes=page(support,post,dict(note,note='Supply verified by fixture staff.'))[1]
    assert re.search(r'Supply verified by fixture staff\. · Support',saved_notes), 'Private note actor missing'
    packed=page(fulfillment,desk+'&stage=packed&channel=phone')[1]
    assert '#'+str(order) in packed
    capture('packed',desk+'&stage=packed&channel=phone',fc)
    ledger=subprocess.check_output([php,root/'.local/wp-cli.phar','--path='+str(site),'eval',
        f'$o=wc_get_order({order});$p=wc_get_product(wc_get_product_id_by_sku("SBD-SOURCED-QA"));echo wp_json_encode([$o->get_status(),$o->get_date_paid(),(float)$o->get_total(),$p->get_stock_quantity(),$o->get_meta("_sbd_ops_stage"),(int)$o->get_meta("_sbd_confirmed_actor"),(int)$o->get_meta("_sbd_packed_actor"),count(wc_get_orders(["limit"=>-1,"created_via"=>"stockifybd-staff"]))]);'],text=True)
    values=json.loads(ledger)
    assert values[:5]==['on-hold',None,1070,None,'packed'] and values[5]==values[6]>0 and values[7]==1,values
    print('PASS staff access, nonce, manual replay, source verification, confirmation, packing, private notes, filters, unpaid HPOS totals and undefined inventory')
finally:
    server.terminate()
    server.wait()
