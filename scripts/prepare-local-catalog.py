"""Stage product data for Woo's importer; never modify the supplied merchant export."""
import csv
import hashlib
import json
import sqlite3
import sys
import tempfile
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
WORK = ROOT / '.local/catalog-import'


def sha256(path):
    with path.open('rb') as stream:
        return hashlib.file_digest(stream, 'sha256').hexdigest()


def prepare(source):
    csv.field_size_limit(50_000_000)
    WORK.mkdir(parents=True, exist_ok=True)
    fingerprint = WORK/'source.sha256'
    digest = sha256(source)
    if fingerprint.exists() and fingerprint.read_text().strip() != digest:
        raise ValueError('This checkpoint belongs to a different export.')
    with source.open(encoding='utf-8-sig',newline='') as stream:
        rows = list(csv.DictReader(stream))
    ids = {r['ID'] for r in rows}
    skus = [r['SKU'].casefold() for r in rows if r['SKU']]
    parents = {r['SKU'] for r in rows if r['Type']=='variable'}
    if len(ids)!=len(rows) or len(set(skus))!=len(skus) or any(r['Parent'] and r['Parent'] not in parents for r in rows):
        raise ValueError('Duplicate identifier or missing variation parent; review before importing.')
    rows.sort(key=lambda row: row['Type']=='variation')
    fields = [k for k in rows[0] if not k.startswith('Meta:') and k not in ('Images','ID')]
    fields.append('Meta: _stockifybd_catalog_id')
    destination = WORK/'products.csv'
    with tempfile.TemporaryDirectory(dir=WORK) as staging:
        candidate = Path(staging)/'products.csv'
        with candidate.open('w',encoding='utf-8',newline='') as stream:
            writer=csv.DictWriter(stream,fieldnames=fields,extrasaction='ignore')
            writer.writeheader()
            for row in rows:
                row['Meta: _stockifybd_catalog_id']=row['ID']
                writer.writerow(row)
        if destination.exists() and sha256(candidate)!=sha256(destination):
            raise ValueError('The staged product catalog belongs to another export.')
        manifest=[(int(r['ID']),r['SKU'],json.dumps([u.strip() for u in r['Images'].split(',') if u.strip()])) for r in rows]
        with sqlite3.connect(WORK/'source.sqlite3') as db:
            db.execute('create table if not exists manifest(id integer primary key,sku text,images text)')
            existing=set(db.execute('select id,sku,images from manifest'))
            if existing and existing != set(manifest):
                raise ValueError('The existing image associations belong to another export.')
            if not existing:
                db.executemany('insert into manifest values(?,?,?)',manifest)
        if not destination.exists():
            candidate.replace(destination)
    fingerprint.write_text(digest)
    print('Dry run:',len(rows),'unique product/variation IDs,',len(parents),'variable parents,',len(skus),'unique nonempty SKUs.')


if __name__=='__main__':
    prepare(Path(sys.argv[1]))
