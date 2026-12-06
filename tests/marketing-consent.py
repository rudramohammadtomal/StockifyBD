"""Disposable WC-019 end-to-end test. Reuse the ordinary guest COD checkout."""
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

def phase(name):
    return wp('eval-file','tests/marketing-fixture.php',name)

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
    place(shopper)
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
