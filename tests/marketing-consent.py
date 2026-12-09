"""Disposable WC-019 end-to-end test. Reuse the ordinary guest COD checkout."""
import argparse
import concurrent.futures
import importlib.util
import json
import os
import re
import subprocess
import time
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

spec=importlib.util.spec_from_file_location('race',Path(__file__).with_name('cod-race.py'))
race=importlib.util.module_from_spec(spec)
spec.loader.exec_module(race)
root,site,php,base=race.ROOT,race.SITE,race.PHP,race.BASE

def wp(*args):
    return subprocess.check_output([php,root/'.local/wp-cli.phar','--path='+str(site),*args],cwd=root,text=True,timeout=90).strip()

def phase(name,*args):
    return wp('eval-file','tests/marketing-fixture.php',name,*args)

def choice(shopper,value,origin=base):
    op,_=shopper
    html=race.request(op,info['policy'])
    nonce=re.search(r'name="sbd_campaign_nonce" value="([^"]+)"',html)[1]
    data=urllib.parse.urlencode({'sbd_campaign_nonce':nonce,'sbd_campaign_choice':value}).encode()
    req=urllib.request.Request(info['policy'],data,headers={'Origin':origin})
    with op.open(req,timeout=35) as res:
        assert 'no-store' in res.headers['Cache-Control']
        return res.read().decode()

def touch(shopper,label,location=None):
    url=location or info['product']
    url+=('&' if '?' in url else '?')+urllib.parse.urlencode({'utm_source':'fixture','utm_medium':'social','utm_campaign':label})
    race.request(shopper[0],url)

def place(shopper):
    session=race.prepare({'add-to-cart':info['id']},info['checkout'],info['rate'],shopper)
    result=race.submit(base,session)
    assert result['result']=='success','COD checkout failed'
    page=race.request(shopper[0],result['redirect'])
    assert 'sbd_campaign_nonce' not in page and 'connect.facebook.net' not in page
    return result['redirect']

def restore_rehearsal():
    # Restore only these two synthetic tables to separate names in this disposable database.
    bin_dir=root/'.local/mariadb-11.4.9-winx64/bin'
    args=['--no-defaults','--protocol=tcp','--host=127.0.0.1','--port='+os.environ['SBD_LAB_PORT'],'--user=fixture']
    env=dict(os.environ,MYSQL_PWD=os.environ['SBD_LAB_DB_PASSWORD'])
    db='stockifybd_hpos_fixture'
    tables=['sbd_sbd_campaign_consent','sbd_sbd_event_outbox']
    def sql(statement):
        return subprocess.check_output([bin_dir/'mariadb.exe',*args,'--batch','--skip-column-names',db],input=statement,env=env,timeout=40).decode().strip()
    dump=subprocess.check_output([bin_dir/'mariadb-dump.exe',*args,'--compact','--skip-add-drop-table','--skip-lock-tables','--single-transaction','--skip-triggers',db,*tables],env=env)
    for table in tables:
        dump=dump.replace(table.encode(),('restore_'+table).encode())
    sql(dump)
    for table in tables:
        assert sql(f'CHECKSUM TABLE {table}'.encode()).split()[-1]==sql(f'CHECKSUM TABLE restore_{table}'.encode()).split()[-1]
    print('PASS isolated restore of populated consent and outbox tables',flush=True)

parser = argparse.ArgumentParser()
parser.add_argument('--campaign-proxy', type=Path, help='Local Nginx binary for the campaign report cache test.')
campaign_proxy = parser.parse_args().campaign_proxy
info=json.loads(phase('seed'))
server=subprocess.Popen([php,'-S','127.0.0.1:8896','-t',site],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
try:
    time.sleep(.8)
    assert server.poll() is None
    with_off=dict(os.environ,SBD_TEST_MARKETING_OFF='1')
    gate=subprocess.check_output([php,root/'.local/wp-cli.phar','--path='+str(site),'stockifybd','marketing','status'],env=with_off,text=True)
    assert json.loads(gate)['enabled'] is False
    preview=subprocess.run(['node','tests/storefront-preview.cjs','--campaign-choice'],input=info['policy'],text=True,cwd=root,timeout=75)
    assert preview.returncode==0
    shopper=race.client()
    touch(shopper,'first')
    choice(shopper,'off')
    denied_receipt=place(shopper)
    denied_order=re.search(r'order-received(?:/|=)(\d+)',denied_receipt)[1]
    print(phase('no-grant',denied_order),flush=True)
    assert json.loads(phase('counts'))==[0,0]
    try:
        choice(shopper,'allow','https://example.invalid')
        raise AssertionError('Unexpected origin accepted')
    except urllib.error.HTTPError as e:
        assert e.code==403
    assert 'Current choice: <strong>On' in choice(shopper,'allow')
    assert any(c.name=='sbd_campaign_choice' and c.has_nonstandard_attr('HttpOnly') for c in shopper[1])
    touch(shopper,'first')
    touch(shopper,'latest',info['account'])
    touch(shopper,'latest',info['checkout'])
    touch(shopper,'unregistered')
    assert json.loads(phase('touch'))=={'first_touch':'fixture/social/first','last_touch':'fixture/social/first'}
    touch(shopper,'latest')
    receipt=place(shopper)
    race.request(shopper[0],receipt)
    assert json.loads(phase('counts'))==[1,1]
    print(phase('upgrade'),flush=True)
    print(phase('snapshot'),flush=True)
    restore_rehearsal()
    wp('plugin','deactivate','stockifybd-marketing')
    wp('plugin','activate','stockifybd-marketing')
    wp('stockifybd','marketing','install')
    assert json.loads(phase('counts'))==[1,1]
    with concurrent.futures.ThreadPoolExecutor(2) as pool:
        assert sorted(pool.map(phase,['claim','claim']))==['0','1']
    print(phase('retry'),flush=True)
    print(phase('purchase'),flush=True)
    assert 'Current choice: <strong>Off' in choice(shopper,'off')
    assert json.loads(phase('counts'))==[0,0]
    choice(shopper,'allow')
    place(shopper)
    phase('lease')
    with shopper[0].open(urllib.request.Request(info['policy'],headers={'Sec-GPC':'1'})) as res:
        html=res.read().decode()
        assert 'Current choice: <strong>Off' in html and 'value="allow"' not in html
    phase('withdrawn')
    assert json.loads(phase('counts'))==[0,0]
    choice(shopper,'allow')
    place(shopper)
    wp('stockifybd','marketing','mock-step','success')
    print(phase('erasure'),flush=True)
    print('PASS deny/allow/withdraw/GPC, consent-independent checkout, private page exclusion, reinstall and cleanup',flush=True)
finally:
    server.terminate()
    server.wait(timeout=15)

# Repeat the journey with the opt-in browser/server adapter enabled only in this fixture.
os.environ['SBD_TEST_META_MOCK']='1'
server=subprocess.Popen([php,'-S','127.0.0.1:8896','-t',site],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
try:
    time.sleep(.8)
    assert server.poll() is None
    person=race.client()
    assert 'sbd-mock-pixel' not in race.request(person[0],info['product'])
    assert json.loads(phase('counts'))==[0,0]
    assert 'Current choice: <strong>On' in choice(person,'allow')
    cookies=[{'name':c.name,'value':c.value,'url':base+'/','httpOnly':True}
             for c in person[1] if c.name=='sbd_campaign_choice']
    proof=subprocess.check_output(['node','tests/storefront-preview.cjs','--meta-proof'],
                                 input=json.dumps({'url':info['product'],'cookies':cookies}),text=True,timeout=65,cwd=root)
    product_calls=json.loads(next(line for line in proof.splitlines() if line.startswith('[[')))
    assert [call[1] for call in product_calls]==['PageView','ViewContent']
    assert product_calls[1][2]['content_ids']==[str(info['id'])]
    html=race.request(person[0],base+'/?post_type=product&s=synthetic-private-query-zz')
    found=re.search(r'<script id="sbd-mock-pixel">for\(const call of (\[.*?\])\)\{',html)
    assert found and 'synthetic-private-query-zz' not in found[1]
    search_calls=json.loads(found[1])
    assert [call[1] for call in search_calls]==['PageView','Search']
    assert 'sbd-mock-pixel' not in race.request(person[0],info['account'])
    assert 'sbd-mock-pixel' not in race.request(person[0],info['product']+'&key=private-fixture')
    parent,variation=json.loads(phase('variant'))
    cart=race.prepare({'add-to-cart':parent,'variation_id':variation,'attribute_finish':'Plum'},info['checkout'],info['rate'],person)
    for _ in range(2):
        assert 'sbd-mock-pixel' not in race.request(person[0],info['checkout'])
    order=race.submit(base,cart)
    assert order['result']=='success'
    assert 'sbd-mock-pixel' not in race.request(person[0],order['redirect'])
    print(phase('purchase'),flush=True)
    server_rows=json.loads(phase('meta-deliver'))
    from collections import Counter
    assert Counter(row['event_name'] for row in server_rows)=={
        'PageView':2,'ViewContent':1,'Search':1,'AddToCart':1,'InitiateCheckout':1,'Purchase':1}
    for _,name,data,options in product_calls+search_calls:
        matched=[row for row in server_rows if row['event_id']==options['eventID']]
        assert len(matched)==1 and matched[0]['event_name']==name and matched[0]['custom_data']==data
    for row in server_rows:
        assert row['event_source_url']=='https://store.example.invalid/' and row['user_data']=={'client_user_agent':'StockifyBD offline mock'}
        assert 'synthetic-private-query' not in json.dumps(row)
    purchase=next(row for row in server_rows if row['event_name']=='Purchase')
    added=next(row for row in server_rows if row['event_name']=='AddToCart')
    assert added['custom_data']['contents']==purchase['custom_data']['contents']==[{'id':str(variation),'quantity':1}]
    if os.environ.get('SBD_TEST_CATALOG_FEED')=='1':
        from catalog_feed import verify
        verify(wp,site,race.request,person[0],info,parent,variation,server_rows)
    # A new request can be withdrawn while a worker holds its lease.
    race.request(person[0],info['product'])
    phase('lease')
    choice(person,'off')
    phase('meta-withdrawn')
    assert json.loads(phase('counts'))==[0,0]
    if os.environ.get('SBD_TEST_CAMPAIGN_REPORT')=='1':
        from campaign_report import verify_campaign_orders
        verify_campaign_orders(wp, race.client, touch, choice, place, campaign_proxy)
    print('PASS real browser Pixel and server envelope parity, private routes, cart, checkout reload, single Purchase, retry and withdrawal',flush=True)
finally:
    server.terminate()
    server.wait(timeout=15)
    os.environ.pop('SBD_TEST_META_MOCK',None)
