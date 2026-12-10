"""Exercise the offline CLI with synthetic data, including the two unverified callback shapes."""
import json
import subprocess
import sys
from pathlib import Path

script = Path(__file__).resolve().parents[1]/'scripts/check-steadfast-sample.py'
def check(args, payload, expected=None, fail=False):
    result = subprocess.run([sys.executable,script,*args],input=json.dumps(payload),capture_output=True,text=True,timeout=10)
    assert (result.returncode != 0) == fail, (args,result.stderr)
    assert 'Private fixture' not in result.stdout+result.stderr
    if expected:
        assert expected.items() <= json.loads(result.stdout).items(), (args,result.stdout)

request = {'invoice':'FIX-01','recipient_name':'Fixture','recipient_phone':'01700000000','recipient_address':'ঢাকা','cod_amount':500,'exchange':False}
args = ['booking-request','--invoice','FIX-01']
check(args,request,{'required_fields_checked':True})
check(args,dict(request,cod_amount=-1),fail=True)
check(args,dict(request,recipient_phone='000'),fail=True)
receipt = {'invoice':'FIX-01','consignment_id':42,'tracking_code':'FIXCODE','tracking_link':'https://example.invalid/fixture','status':'in_review'}
booking = ['booking','--invoice','FIX-01']
check(booking,{'status':200,'consignment':receipt},{'invoice_matched':True})
check(booking,{'status':200,'consignment':dict(receipt,invoice='WRONG')},fail=True)
check(booking,{'status':400,'errors':{'invoice':'Private fixture'}},fail=True)
check(booking,{'status':200,'consignment':dict(receipt,tracking_link='')},fail=True)
event = {'consignment_id':42,'tracking_type':1,'text':'Private fixture','created_at':'2026-12-07 12:00:00'}
history = ['history','--consignment','42']
check(history,{'status':200,'tracking':[event,event]}, {'rows':2,'repeated_rows':1})
check(history,{'status':200,'tracking':[]},{'rows':0})
check(history,{'status':200,'tracking':[dict(event,consignment_id=99)]},fail=True)
check(history,{'status':200,'tracking':[dict(event,created_at=None)]},fail=True)
for status in ['pending','hold','delivered_approval_pending','partial_delivered','cancelled','delivered']:
    check(['status'],{'status':200,'delivery_status':status},{'status':status,'contract':'status observation'})
check(['status'],{'status':200,'delivery_status':'Private fixture'},{'requires_review':True})
check(['return-status'],{'status':200,'delivery_status':'cancelled_return_proccessing'},{'contract':'return progress'})
check(['status'],{'status':200,'delivery_status':'cancelled_return_proccessing'},{'requires_review':True})
for kind in ['delivery_status','tracking_update','payout','return']:
    check(['webhook'],dict(notification_type=kind,consignment_id=42,invoice='FIX-01',tracking_message='Private fixture'),
          {'accepted_for_processing':False})
print('PASS booking identity, body errors, status-only and return observations, history repeats, mismatches and unverified callbacks')
