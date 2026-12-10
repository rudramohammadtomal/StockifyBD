"""Compare the private Woo URL map with the authorized source and pre-import snapshot."""
import argparse
from collections import Counter
import csv
import hashlib
from html.parser import HTMLParser
import json
from pathlib import Path
import sqlite3
from urllib.request import build_opener, HTTPRedirectHandler

root=Path(__file__).resolve().parents[1]
work=root/'.local/catalog-import'
origin='http://127.0.0.1:8895'
parser=argparse.ArgumentParser()
parser.add_argument('--source',type=Path,required=True,help='Original product-only Woo CSV')
source=parser.parse_args().source
with source.open('rb') as stream:
    assert hashlib.file_digest(stream,'sha256').hexdigest()==(work/'source.sha256').read_text().strip()
csv.field_size_limit(50_000_000)
with source.open(encoding='utf-8-sig',newline='') as stream:
    reader=csv.DictReader(stream)
    old_urls=any(k.casefold() in {'permalink','product url','slug','post_name'} for k in reader.fieldnames)
    exported={int(r['ID']):(r['SKU'],r['Type'].split(',')[0],r['Parent']) for r in reader}
by_sku={sku:sid for sid,(sku,_,_) in exported.items() if sku}
with (work/'wc024-url-map.jsonl').open(encoding='utf8') as stream:
    rows=[json.loads(line) for line in stream]
mapped={r['source_id']:r for r in rows}
assert len(mapped)==len(rows)==len(exported) and set(mapped)==set(exported)
assert len({r['woo_id'] for r in rows})==len(rows)
samples={}
urls=Counter()
stats=Counter()
for sid,row in mapped.items():
    sku,kind,parent=exported[sid]
    assert (sku,kind)==(row['sku'],row['type'])
    assert row['parent_id']==(mapped[by_sku[parent]]['woo_id'] if kind=='variation' else None)
    link=row['local_product_url']
    if link:
        assert row['status']=='publish' and link.startswith(origin+'/')
        urls[link]+=1
        samples.setdefault(kind,link)
        stats['public']+=1
    else:
        stats['nonpublic']+=1

class SameOriginOnly(HTTPRedirectHandler):
    def redirect_request(self,req,fp,code,msg,headers,newurl):
        if not newurl.startswith(origin+'/'):
            raise ValueError('Redirect left the local demo')
        return super().redirect_request(req,fp,code,msg,headers,newurl)

class ProductPage(HTMLParser):
    def __init__(self):
        super().__init__()
        self.is_product=False
    def handle_starttag(self,tag,attrs):
        if tag=='body':
            self.is_product='single-product' in dict(attrs).get('class','').split()

for kind,url in samples.items():
    with build_opener(SameOriginOnly()).open(url,timeout=35) as response:
        document=ProductPage()
        document.feed(response.read().decode())
        assert response.status==200 and document.is_product,kind

def counts(path):
    with sqlite3.connect(path.resolve().as_uri()+'?mode=ro',uri=True) as db:
        prefix=next(t[:-7] for t, in db.execute("SELECT name FROM sqlite_master WHERE type='table'") if t.endswith('_options') and t.replace('_','').isalnum())
        assert db.execute(f"SELECT option_value FROM {prefix}options WHERE option_name='home'").fetchone()==(origin,)
        return dict(db.execute(f"SELECT post_type,COUNT(*) FROM {prefix}posts WHERE post_type IN ('product','product_variation') GROUP BY post_type"))

current,=(root/'.local/db').rglob('.ht.sqlite')
before,after=counts(work/'before-catalog.sqlite'),counts(current)
for kind,type_name in [('product_variation','variation'),('product',None)]:
    n=sum((typ=='variation')==(type_name=='variation') for sku,typ,parent in exported.values())
    assert after.get(kind,0)-before.get(kind,0)==n
print(json.dumps({'before':before,'after':after,'mapped':len(rows),'status':stats,'source_permalink_field':old_urls,
                  'duplicate_public_destinations_over_first':sum(n-1 for n in urls.values()),'http_product_samples':sorted(samples)}))
