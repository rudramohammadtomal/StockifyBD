"""Exercise only the disposable offline HPOS store, including two independent PHP request workers."""
import concurrent.futures
import json
import os
import socket
import subprocess
import time

from staff_http import base, login, page, php, post, root, site, token

assert (site.parent/'fixture-marker').read_text().strip() == 'stockifybd-wc002-offline-v1'
assert os.environ['SBD_TEST_PASSWORD']
review = base+'/wp-admin/admin.php?page=sbd-cod-review'

def wp(*args):
    return subprocess.check_output([php,root/'.local/wp-cli.phar','--path='+str(site),*args],cwd=root,text=True,timeout=150).strip()

def phase(name):
    return wp('eval-file','tests/finance-fixture.php',name)

for part in ['storage','provider']:
    archived = subprocess.check_output(['git','show',
        'c5410188086fdbafdf2322c6b45b3e52a3d95735:wordpress/wp-content/plugins/stockifybd-courier/'+part+'.php'],cwd=root)
    (site.parent/('wc012-'+part+'.php')).write_bytes(archived)
wp('--skip-plugins=stockifybd-courier','eval-file','tests/finance-fixture.php','v4')
# Restore the pre-upgrade courier tables under a private prefix in the marked database.
# The fixture account can access only its own database. Pass its password via environment.
db_bin=root/'.local/mariadb-11.4.9-winx64/bin'
db_args=['--no-defaults','--protocol=tcp','--host=127.0.0.1','--port='+os.environ['SBD_LAB_PORT'],'--user=fixture']
db_env=dict(os.environ,MYSQL_PWD=os.environ['SBD_LAB_DB_PASSWORD'])
database='stockifybd_hpos_fixture'
tables=['sbd_sbd_mock_shipments','sbd_sbd_mock_events','sbd_sbd_mock_carrier_receipts','sbd_sbd_tracking_access']
def sql(query):
    return subprocess.check_output([db_bin/'mariadb.exe',*db_args,'--batch','--skip-column-names',database],
                                   env=db_env,input=query.encode(),timeout=45).decode().strip()
dump=subprocess.check_output([db_bin/'mariadb-dump.exe',*db_args,'--compact','--skip-add-drop-table','--skip-lock-tables',
                              '--single-transaction','--skip-triggers',database,*tables],env=db_env,timeout=45)
before={name:sql('CHECKSUM TABLE '+name).split()[-1] for name in tables}
for _ in range(2):
    wp('stockifybd','courier','install')
for name in tables:
    dump=dump.replace(('`'+name+'`').encode(),('`restore_'+name+'`').encode())
sql(dump.decode())
assert all(sql('CHECKSUM TABLE restore_'+n).split()[-1]==value for n,value in before.items())
assert not sql("SHOW COLUMNS FROM restore_sbd_sbd_mock_shipments LIKE 'booked_items'")
print('PASS restored v4 courier schema and all four table checksums in isolation',flush=True)
cases=json.loads(phase('seed'))
print('PASS v4 to v5 upgrade twice, booked items and supply confirmation before dispatch; three courier outcomes have no implicit cash',flush=True)

workers=[]
try:
    for port in [8896,8897]:
        proc=subprocess.Popen([php,'-S',f'127.0.0.1:{port}','-t',site],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
        workers.append(proc)
        for _ in range(120):
            if proc.poll() is not None:
                raise RuntimeError('Local HTTP fixture exited')
            try:
                with socket.create_connection(('127.0.0.1',port),timeout=.1):
                    break
            except OSError:
                time.sleep(.05)
    finance,_=login('sbd_finance')
    other,_=login('sbd_finance')
    fulfillment,_=login('sbd_fulfillment')
    report,_=login('sbd_reporting')
    assert page(fulfillment,review)[0]==403 and page(report,review)[0]==403
    assert page(finance,review)[0]==200

    def data(case,collected,fees,expected,delivered):
        c=cases[case]
        code,html,_=page(finance,review+'&parcel='+str(c['id']))
        assert code==200 and 'Review statement evidence' in html
        form={'action':'sbd_save_cod_review','parcel':str(c['id']),'base':token(html,'base'),
            'finance_nonce':token(html,'finance_nonce'),'consignment':c['consignment'],
            'outcome':case,'quoted_fees':fees,'collectible':expected,'collected':collected,'fees':fees,'settled':'','batch':'','line':'','when':'',
            'statement':'TEST-COLLECTION-'+case.upper(),'reason':'Synthetic collection statement checked'}
        for item,qty in zip(c['lines'],delivered,strict=True):
            form[f'items[{item}][delivered]']=str(qty)
            form[f'items[{item}][inspected]']='0'
        return form

    def record(form,status=200,client=finance,endpoint=post):
        code,html,_=page(client,endpoint,form)
        assert code==status,(code,status)
        return html

    def settlement(form,net,line):
        return dict(form,base='1',settled=net,batch='TEST-BATCH-1',line=line,when='2026-01-05T09:30',reason='Mock payout statement line checked')

    d=data('delivered','1070.50','70.00','1070.50',[1,1])
    record(dict(d,finance_nonce='invalid'),403)
    record(d,403,report)
    record(dict(d,consignment='another-parcel'),400)
    record(dict(d,collected='1.234'),400)
    assert 'Awaiting Payout' in record(d)
    settled=settlement(d,'1000.50','TEST-LINE-1')
    code,second_form,_=page(other,review+'&parcel='+str(cases['delivered']['id']))
    assert code==200
    second_settlement=dict(settled,finance_nonce=token(second_form,'finance_nonce'))
    with concurrent.futures.ThreadPoolExecutor(2) as pool:
        f1=pool.submit(record,settled)
        f2=pool.submit(record,second_settlement,200,other,post.replace(':8896',':8897'))
        assert all('Matched' in f.result() for f in [f1,f2])
    record(dict(settled,fees='90.00'),409)
    print('PASS delivered: BDT 1070.50 collected - 70.00 fees = 1000.50 payout; concurrent replay, stale correction and permissions',flush=True)

    refused=data('refused','0','130','0',[0,0])
    assert 'Awaiting Payout' in record(refused)
    record(settlement(refused,'-130','TEST-LINE-1'),409)
    debit=settlement(refused,'-130','TEST-LINE-2')
    assert 'Matched' in record(debit)
    phase('return')
    record(dict(debit,base='2'),409)
    inspect=dict(debit,base='2',outcome='returned',reason='Both mock units physically received and inspected')
    for item in cases['refused']['lines']:
        inspect[f'items[{item}][inspected]']='1'
    assert 'Matched' in record(inspect)
    record(inspect)
    print('PASS refused: zero collected, BDT 130 confirmed debit; shared batch with distinct lines, duplicate line rejected, return inspection replay',flush=True)

    partial=data('partial_delivered','500.25','70','570.25',[1,0])
    assert 'Collection Mismatch' in record(partial)
    revised=dict(settlement(partial,'400','TEST-LINE-3'),collected='570.25',reason='Corrected collected cash from mock statement')
    assert 'Payout Mismatch' in record(revised)
    fixed=dict(revised,base='2',settled='500.25',reason='Matched corrected mock payout advice')
    fee_review=record(dict(fixed,quoted_fees='60'))
    assert 'Fee Mismatch' in fee_review
    history=record(dict(fixed,base='3',reason='Verified corrected mock courier charge quote'))
    assert 'Revision 1' in history and 'Revision 4' in history and 'payout_mismatch' in history and 'collection_mismatch' in history
    print('PASS partial: reviewed one of two units, mismatch and audited correction',flush=True)
    for outcome,net in [('delivered','1000.50'),('refused','-130.00')]:
        order_id=cases[outcome]['order']
        code,summary,_=page(finance,base+'/wp-admin/admin.php?page=sbd-order-finance&order='+str(order_id))
        assert code==200 and 'Net payout / debit</strong></dt><dd>BDT '+net+'</dd>' in summary
    print('PASS finance order screens show reviewed delivered payout and refused debit',flush=True)
    print(phase('verify'),flush=True)
finally:
    for proc in workers:
        proc.terminate()
        proc.wait(timeout=15)
