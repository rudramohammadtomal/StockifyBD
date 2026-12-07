"""Inspect a redacted Steadfast response on stdin. No HTTP, credentials, storage or Woo order access."""
import argparse
import json
import re
import sys
from urllib.parse import urlsplit

DELIVERY = {
    'in_review', 'pending', 'hold', 'delivered', 'partial_delivered', 'cancelled', 'exceptional', 'unknown',
    'delivered_approval_pending', 'partial_delivered_approval_pending', 'cancelled_approval_pending', 'unknown_approval_pending',
}
RETURN_PROGRESS = {
    prefix + '_return_' + stage for prefix in ('partial_delivered','cancelled')
    for stage in ('proccessing','rider_assigned','received')
}
MAX_BYTES = 262144  # Local diagnostic limit, independent of provider limits.

def positive_id(value):
    return type(value) in (int,str) and re.fullmatch('[1-9][0-9]{0,19}',str(value)) is not None

def inspect(kind, body, invoice, consignment):
    if not isinstance(body, dict):
        raise ValueError('Expected a JSON object.')
    if kind == 'booking-request':
        for key, maximum in [('recipient_name',100),('recipient_address',490)]:
            value = body.get(key)
            if not isinstance(value,str) or not value.strip() or len(value)>maximum:
                raise ValueError('Required recipient fields need review.')
        if body.get('invoice') != invoice or not re.fullmatch('01[0-9]{9}',body['recipient_phone'] if isinstance(body.get('recipient_phone'),str) else ''):
            raise ValueError('Invoice or recipient phone format needs review.')
        amount = body.get('cod_amount')
        if type(amount) not in (int,float) or not 0 <= amount <= 1000000:
            raise ValueError('COD amount outside documented range.')
        if 'note' in body and (not isinstance(body['note'],str) or len(body['note'])>480):
            raise ValueError('Note exceeds the documented limit or has the wrong type.')
        return {'contract':'single booking example','required_fields_checked':True}
    if kind == 'webhook':
        # The attached callback examples have community provenance and cannot establish delivery or payment.
        return {'contract':'unverified webhook', 'accepted_for_processing':False}
    if type(body.get('status')) is not int or not 200 <= body['status'] < 300:
        raise ValueError('No successful API envelope. Review the response before any new booking.')
    if kind == 'booking':
        row = body.get('consignment')
        if not isinstance(row,dict) or row.get('invoice') != invoice or not positive_id(row.get('consignment_id')):
            raise ValueError('Invoice or consignment identity does not match the booking context.')
        if not isinstance(row.get('tracking_code'),str) or not row['tracking_code'].strip() or row.get('status') != 'in_review':
            raise ValueError('Review the booking receipt before classifying it.')
        link = row.get('tracking_link')
        if not isinstance(link,str):
            raise ValueError('Tracking link absent.')
        parts = urlsplit(link)
        if parts.scheme != 'https' or not parts.hostname or parts.username is not None or parts.password is not None:
            raise ValueError('Tracking link needs review.')
        return {'contract':'single booking receipt','invoice_matched':True,'state':'in_review'}
    if kind in ('status','return-status'):
        status = body.get('delivery_status')
        if not isinstance(status,str) or not status:
            raise ValueError('Missing delivery_status.')
        if status in DELIVERY:
            return {'contract':'status observation','status':status,'requires_review':status in ('exceptional','unknown')}
        if kind == 'return-status' and status in RETURN_PROGRESS:
            return {'contract':'return progress','status':status}
        return {'contract':'unrecognized status','requires_review':True}
    events = body.get('tracking')
    if not isinstance(events,list):
        raise ValueError('Missing tracking array.')
    signatures = set()
    for event in events:
        if not isinstance(event,dict) or not positive_id(event.get('consignment_id')) or str(event['consignment_id']) != consignment:
            raise ValueError('History row belongs to an unknown or different consignment.')
        if type(event.get('tracking_type')) is not int or not all(isinstance(event.get(k),str) and event[k].strip() for k in ('text','created_at')):
            raise ValueError('Incomplete history row.')
        signatures.add((event['tracking_type'],event['text'],event['created_at']))
    return {'contract':'history','rows':len(events),'repeated_rows':len(events)-len(signatures)}

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('kind',choices=['booking-request','booking','status','return-status','history','webhook'])
    parser.add_argument('--invoice',help='Expected synthetic invoice for a booking response')
    parser.add_argument('--consignment',help='Expected synthetic parcel ID for a history response')
    args = parser.parse_args()
    if args.kind in ('booking','booking-request') and not re.fullmatch('[A-Za-z0-9_-]{1,100}',args.invoice or ''):
        parser.error('Supply the expected synthetic invoice.')
    if args.kind == 'history' and not positive_id(args.consignment):
        parser.error('Supply the expected synthetic consignment.')
    raw = sys.stdin.buffer.read(MAX_BYTES+1)
    if len(raw) > MAX_BYTES:
        parser.error('Sample exceeds the local size limit.')
    try:
        result = inspect(args.kind,json.loads(raw),args.invoice,args.consignment)
    except (UnicodeError,json.JSONDecodeError,RecursionError):
        parser.exit(1,'Expected a bounded JSON object.\n')
    except ValueError as error:
        parser.exit(1,str(error)+'\n')
    print(json.dumps(result))

if __name__ == '__main__':
    main()
