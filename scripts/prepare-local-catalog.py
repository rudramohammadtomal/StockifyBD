"""Stage product data for Woo's importer; never modify the supplied merchant export."""
import csv
import hashlib
import json
import sqlite3
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
WORK = ROOT / '.local/catalog-import'
source = Path(sys.argv[1])
csv.field_size_limit(50_000_000)
WORK.mkdir(parents=True, exist_ok=True)
with source.open(encoding='utf-8-sig',newline='') as f:
    rows = list(csv.DictReader(f))
ids = {r['ID'] for r in rows}
skus = [r['SKU'].casefold() for r in rows if r['SKU']]
parents = {r['SKU'] for r in rows if r['Type']=='variable'}
if len(ids)!=len(rows) or len(set(skus))!=len(skus) or any(r['Parent'] and r['Parent'] not in parents for r in rows):
    raise ValueError('Duplicate identifier or missing variation parent; review before importing.')
rows.sort(key=lambda row: row['Type']=='variation')
fields = [k for k in rows[0] if not k.startswith('Meta:') and k not in ('Images','ID')]
fields += ['Meta: _stockifybd_catalog_id']
with (WORK/'products.csv').open('w',encoding='utf-8',newline='') as f:
    writer=csv.DictWriter(f,fieldnames=fields,extrasaction='ignore')
    writer.writeheader()
    for row in rows:
        row['Meta: _stockifybd_catalog_id']=row['ID']
        writer.writerow(row)
with sqlite3.connect(WORK/'source.sqlite3') as db:
    db.execute('create table if not exists manifest(id integer primary key,sku text,images text)')
    db.executemany('insert or replace into manifest values(?,?,?)',[(r['ID'],r['SKU'],json.dumps([u.strip() for u in r['Images'].split(',') if u.strip()])) for r in rows])
print('Dry run:',len(rows),'unique product/variation IDs,',len(parents),'variable parents,',len(skus),'unique nonempty SKUs.')
