"""Exercise the storefront and staff screens in a disposable local HPOS store."""
import json
import re
import socket
import struct
import subprocess
import time
import urllib.request
import uuid
import zlib
from datetime import datetime, timedelta, timezone
from html import unescape

from staff_http import base, login, page, php, post, root, site, token

assert (site.parent/'fixture-marker').read_text().strip() == 'stockifybd-wc002-offline-v1'

def phase(name):
    return subprocess.check_output([php,root/'.local/wp-cli.phar','--path='+str(site),'eval-file',
                                    'tests/claims-fixture.php',name],cwd=root,text=True,timeout=100).strip()

def request_fields(client, order):
    code,html,_=page(client,order['url'])
    assert code==200 and 'Request help with an item' in html, ('customer form',code)
    return {'action':'sbd_request_case','order':str(order['order']),'key': '',
            'item':str(order['line']),'reason':'defect','description':'পরীক্ষা fixture','quantity':'1',
            'request_id':token(html,'request_id'),'claim_nonce':token(html,'claim_nonce')}

def png():
    def chunk(label,data):
        return struct.pack('>I',len(data))+label+data+struct.pack('>I',zlib.crc32(label+data))
    return (b'\x89PNG\r\n\x1a\n'+chunk(b'IHDR',struct.pack('>IIBBBBB',1,1,8,2,0,0,0))+
            chunk(b'IDAT',zlib.compress(b'\x00\x88\x55\x22'))+chunk(b'IEND',b''))

def with_photo(client,fields):
    boundary='fixture-'+uuid.uuid4().hex
    parts=[]
    for name,value in fields.items():
        parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{name}"\r\n\r\n{value}\r\n'.encode())
    parts.extend([f'--{boundary}\r\nContent-Disposition: form-data; name="evidence"; filename="fixture.png"\r\nContent-Type: image/png\r\n\r\n'.encode(),
                  png(),f'\r\n--{boundary}--\r\n'.encode()])
    req=urllib.request.Request(post,data=b''.join(parts),headers={'Content-Type':'multipart/form-data; boundary='+boundary})
    with client.open(req,timeout=35) as res:
        return res.read().decode()

fixtures=json.loads(phase('seed'))
worker=subprocess.Popen([php,'-S','127.0.0.1:8896','-t',site],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
try:
    for _ in range(120):
        if worker.poll() is not None:
            raise RuntimeError('Fixture web server exited')
        try:
            with socket.create_connection(('127.0.0.1',8896),timeout=.1):
                break
        except OSError:
            time.sleep(.05)
    buyer,_=login('case_buyer')
    other,_=login('case_other')
    support,_=login('case_support')
    finance,_=login('case_finance')
    report,_=login('case_report')
    guest=urllib.request.build_opener()
    form=request_fields(buyer,fixtures['buyer'])
    assert 'Request help with an item' not in page(other,fixtures['buyer']['url'])[1]
    assert page(other,post,form)[0]==403
    assert page(buyer,post,dict(form,claim_nonce='invalid'))[0]==403
    assert page(buyer,post,dict(form,quantity='3'))[0]==400
    form['reason']='unopened'
    receipt=with_photo(buyer,form)
    case_id=re.search(r'<h3>Case #(\d+)',receipt)[1]
    assert page(buyer,post,form)[0]==200
    assert page(buyer,post,dict(form,request_id=str(uuid.uuid4())))[0]==409
    guest_form=request_fields(guest,fixtures['guest'])
    guest_form.update(key=token(page(guest,fixtures['guest']['url'])[1],'key'),reason='defect')
    assert page(guest,post,dict(guest_form,key='invalid'))[0]==403
    guest_code,guest_receipt,_=page(guest,post,guest_form)
    assert guest_code==200 and 'Request received' in guest_receipt
    print('PASS owner and guest order forms, Bangla text, quantity limit and duplicate requests',flush=True)

    queue=base+'/wp-admin/admin.php?page=sbd-cases'
    detail=queue+'&case='+case_id
    fin=base+'/wp-admin/admin.php?page=sbd-order-finance&order='+str(fixtures['buyer']['order'])
    assert page(finance,detail)[0]==403 and page(report,detail)[0]==403 and page(support,fin)[0]==403
    assert page(report,fin)[0]==403 and case_id in page(support,queue)[1]
    staff=page(support,detail)[1]
    assert 'পরীক্ষা fixture' in staff
    photo=unescape(re.search(r'<a href="([^"]+)">View private product photo',staff)[1])
    with support.open(photo) as response:
        assert response.headers['Content-Type']=='image/jpeg' and 'no-store' in response.headers['Cache-Control']
        assert response.read().startswith(b'\xff\xd8\xff')
    assert page(finance,photo)[0]==403
    assert 'View private product photo' not in receipt

    def update(state,case=case_id,**extra):
        html=page(support,queue+'&case='+case)[1]
        return {'action':'sbd_update_case','case':case,'case_nonce':token(html,'case_nonce'),
                'version':token(html,'version'),'state':state,'note':'Private inspection fixture',**extra}

    step=update('inspection')
    assert page(support,post,step)[0]==200 and page(support,post,step)[0]==409
    today=datetime.now(timezone(timedelta(hours=6))).date()
    assert page(support,post,update('approved'))[0]==400
    assert page(support,post,update('approved',verified='yes',delivery=str(today-timedelta(days=8))))[0]==400
    assert page(support,post,update('approved',verified='yes',delivery=str(today-timedelta(days=7))))[0]==200
    guest_case=re.search(r'<h3>Case #(\d+)',guest_receipt)[1]
    assert page(support,post,update('inspection',case=guest_case))[0]==200
    assert 'StockifyBD covers postage' in page(support,queue+'&case='+guest_case)[1]
    assert page(support,post,update('approved',case=guest_case,verified='yes',delivery=str(today)))[0]==200
    assert page(support,post,update('replacement',case=guest_case))[0]==200
    assert 'Replacement provided' in page(guest,fixtures['guest']['url'])[1]
    refunds=json.loads(phase('refunds'))
    assert page(support,post,update('refund',refund_id=str(refunds['guest'])))[0]==400
    assert page(support,post,update('refund',refund_id=str(refunds['buyer'])))[0]==200
    timeline=page(buyer,fixtures['buyer']['url'])[1]
    assert 'WooCommerce refund recorded' in timeline and 'Private inspection fixture' not in timeline
    code,screen,_=page(finance,fin)
    assert code==200 and 'Awaiting evidence' in screen and 'Woo refunds recorded' in screen
    assert 'পরীক্ষা fixture' not in screen and 'Private inspection fixture' not in screen
    print('PASS private photo, staff and finance roles, seven-day boundary, stale updates, same-order refund and customer timeline',flush=True)
    print(phase('verify'),flush=True)
finally:
    worker.terminate()
    worker.wait(timeout=15)
