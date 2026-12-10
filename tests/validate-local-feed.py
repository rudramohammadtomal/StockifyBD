"""Independently check the private full-catalog RSS against public product IDs in the local demo."""
import collections
import json
import re
import sqlite3
import xml.etree.ElementTree as ET
from pathlib import Path
from urllib.parse import urlsplit

root=Path(__file__).resolve().parents[1]
dbfile,=(root/'.local/db').rglob('.ht.sqlite')
db=sqlite3.connect(dbfile.resolve().as_uri()+'?mode=ro',uri=True)
prefix=next(s[:-7] for s, in db.execute("SELECT name FROM sqlite_master WHERE type='table'")
            if s.endswith('_options') and s.replace('_','').isalnum())
def rows(sql):
    return db.execute(sql.replace('@',prefix))

home=next(rows("SELECT option_value FROM @options WHERE option_name='home'"))[0]
assert home=='http://127.0.0.1:8895'
products={str(i):(kind,str(parent)) for i,kind,parent in rows("SELECT ID,post_type,post_parent FROM @posts WHERE post_type IN ('product','product_variation') AND post_status='publish' AND post_password=''")}
path=root/'.local/feeds/stockifybd-catalog.xml'
seen=set()
groups=set()
stats=collections.Counter()
ns='{http://base.google.com/ns/1.0}'
required={'id','title','description','availability','condition','price','link','image_link'}
for _,item in ET.iterparse(path,events=['end']):
    if item.tag!='item':
        continue
    fields={v.tag.removeprefix(ns):v.text for v in item}
    assert all(v.tag.startswith(ns) for v in item) and len(item)==len(fields)
    assert all(fields.get(k) for k in required)
    assert any(fields.get(k) for k in ('brand','gtin','mpn'))
    i=fields['id']
    assert i not in seen and i in products
    seen.add(i)
    kind,parent=products[i]
    if kind=='product_variation':
        assert fields['item_group_id']==parent and parent in products
        groups.add(parent)
        stats['variations']+=1
    else:
        assert 'item_group_id' not in fields
    for k in ('link','image_link'):
        assert urlsplit(fields[k]).netloc=='127.0.0.1:8895'
    assert re.fullmatch(r'\d+\.\d{2} BDT',fields['price'])
    if 'sale_price' in fields:
        assert re.fullmatch(r'\d+\.\d{2} BDT',fields['sale_price']) and float(fields['sale_price'].split()[0])<float(fields['price'].split()[0])
    assert fields['availability'] in ('in stock','out of stock','available for order')
    assert fields['condition'] in ('new','used','refurbished')
    if fields.get('custom_label_0')=='source_after_order':
        assert fields['availability']=='available for order'
        stats['source_after_order']+=1
    stats[fields['availability']]+=1
    stats[fields['condition']]+=1
    item.clear()
assert seen and not (groups & seen)
print(json.dumps({'items':len(seen),'variation_groups':len(groups),'bytes':path.stat().st_size,**stats}))
