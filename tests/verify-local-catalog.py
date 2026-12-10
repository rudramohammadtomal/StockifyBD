"""Read-only reconciliation of the local StockifyBD import against its staged export."""
import argparse
import collections
import csv
import decimal
import html
import json
import sqlite3
from pathlib import Path
from urllib.parse import unquote

ROOT = Path(__file__).resolve().parents[1]
WORK = ROOT / '.local/catalog-import'
UPLOADS = ROOT / 'wordpress/wp-content/uploads'
csv.field_size_limit(50_000_000)

def readonly(path):
    return sqlite3.connect(path.resolve().as_uri() + '?mode=ro', uri=True)

def amount(value):
    return decimal.Decimal(value) if value not in (None, '') else None

def term_names(text, hierarchical=True):
    # Woo exports multiple hierarchy paths separated by commas, with literal commas escaped.
    return {html.unescape((v.split('>')[-1] if hierarchical else v).strip().replace('\0',',')).casefold() for v in
            text.replace('\\,','\0').split(',') if v.strip()}

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--as-imported', action='store_true', help='compare strictly with the original export')
    options = parser.parse_args()
    candidates = list((ROOT/'.local/db').rglob('.ht.sqlite'))
    if len(candidates)!=1:
        raise RuntimeError('Expected the single local demo SQLite database')
    db = readonly(candidates[0])
    prefix = next((s[:-7] for s, in db.execute("select name from sqlite_master where type='table'") if
                   s.endswith('_options') and s.replace('_','').isalnum()),None)
    if not prefix or db.execute(f"select option_value from {prefix}options where option_name='home'").fetchone()!=('http://127.0.0.1:8895',):
        raise RuntimeError('Expected local StockifyBD demo')
    mapped = db.execute(f"select m.meta_value,p.ID,p.post_type,p.post_status,p.post_parent from {prefix}postmeta m join {prefix}posts p on p.ID=m.post_id where m.meta_key='_stockifybd_catalog_id'").fetchall()
    products={s:(id,typ,status,parent) for s,id,typ,status,parent in mapped}
    if len(products)!=len(mapped):
        raise RuntimeError('Source ID maps to multiple local products')
    meta=collections.defaultdict(dict)
    keys=('_manage_stock','_stock','_stock_status','_regular_price','_sale_price','_sku','_thumbnail_id','_product_image_gallery','_wp_attached_file')
    for id,key,value in db.execute(f"select post_id,meta_key,meta_value from {prefix}postmeta where meta_key in ({','.join('?' for k in keys)})",keys):
        meta[id][key]=value
    tax=collections.defaultdict(set)
    slugs=collections.defaultdict(set)
    for id,kind,name,slug in db.execute(f"select r.object_id,tt.taxonomy,t.name,t.slug from {prefix}term_relationships r join {prefix}term_taxonomy tt on tt.term_taxonomy_id=r.term_taxonomy_id join {prefix}terms t on t.term_id=tt.term_id where tt.taxonomy in ('product_cat','product_brand','product_type','product_tag')"):
        tax[id,kind].add(html.unescape(name).casefold())
        slugs[id,kind].add(slug)
    reviewed = {}
    photo_donors = {}
    verified_files = {}
    if not options.as_imported and db.execute(f"select 1 from {prefix}options where option_name='sbd_wc035_catalog_changes'").fetchone():
        with (ROOT/'scripts/local-catalog-corrections.csv').open(encoding='utf8',newline='') as fp:
            for item in csv.DictReader(fp):
                reviewed[item['source_id'],item['taxonomy']] = set(filter(None,item['after'].split('|')))
        for source,slug in json.loads((ROOT/'scripts/local-confirmed-brands.json').read_text(encoding='utf8')).items():
            reviewed[source,'product_brand'] = {slug}
        for item in json.loads((ROOT/'scripts/local-catalog-photo-corrections.json').read_text(encoding='utf8')):
            if 'url' in item:
                digest = item['sha256']
                verified_files[item['target']] = 'catalog/'+digest[:2]+'/'+digest+'.webp'
            elif item['target'] != item['donor']:
                photo_donors[item['target']] = item['donor']
    attributes=collections.defaultdict(dict)
    for id,key,value in db.execute(f"select m.post_id,m.meta_key,m.meta_value from {prefix}postmeta m join {prefix}posts p on p.ID=m.post_id where p.post_type='product_variation' and m.meta_key like 'attribute_%'"):
        attributes[id][key]=value
    option_names={(kind,slug):html.unescape(name) for kind,slug,name in db.execute(f"select tt.taxonomy,t.slug,t.name from {prefix}terms t join {prefix}term_taxonomy tt on t.term_id=tt.term_id where tt.taxonomy like 'pa_%'")}
    images=dict(readonly(WORK/'images.sqlite3').execute("select url,file from images where status='ok'"))
    source_media={str(s):json.loads(urls) for s,urls in readonly(WORK/'source.sqlite3').execute('select id,images from manifest')}
    paths={id:m['_wp_attached_file'] for id,m in meta.items() if '_wp_attached_file' in m}
    with (WORK/'products.csv').open(encoding='utf8',newline='') as fp:
        rows=list(csv.DictReader(fp))
    sku_source={r['SKU']:r['Meta: _stockifybd_catalog_id'] for r in rows if r['SKU']}
    failures=collections.Counter()
    issues=[]
    counts=collections.Counter()
    def check(condition,label,source):
        if not condition:
            failures[label]+=1
            issues.append((source,label))
    for row in rows:
        src=row['Meta: _stockifybd_catalog_id']
        check(src in products,'missing source ID',src)
        if src not in products: continue
        id,kind,status,parent=products[src]
        data=meta[id]
        variation=row['Type']=='variation'
        counts[kind]+=1
        check(kind==('product_variation' if variation else 'product'),'record type',src)
        check(status=={'1':'publish','-1':'draft','0':'private','2':'pending'}.get(row['Published']),'publication status',src)
        check((data.get('_sku') or '')==row['SKU'],'SKU',src)
        if variation:
            expected_parent=products.get(sku_source[row['Parent']],(0,))[0]
            check(parent==expected_parent,'variation parent',src)
            for index in (1,2):
                name=row[f'Attribute {index} name'].strip().casefold()
                if not name: continue
                is_global=row[f'Attribute {index} global']=='1'
                key=('pa_' if is_global else '')+name
                raw=attributes[id].get('attribute_'+key)
                actual=option_names.get((key,raw),unquote(raw or '')) if is_global else raw
                expected=html.unescape(row[f'Attribute {index} value(s)']).strip().casefold()
                check(raw is not None and html.unescape(actual or '').strip().casefold()==expected,'variation option',src)
        else:
            check(row['Type'].split(',')[0] in tax[id,'product_type'],'product type',src)
        if row['Type']!='variable':
            for col,key in [('Regular price','_regular_price'),('Sale price','_sale_price')]:
                check(amount(data.get(key))==amount(row[col]),col,src)
        tracked=row['Stock']!=''
        counts['tracked' if tracked else 'uncounted']+=1
        check((data.get('_manage_stock')=='yes')==tracked,'inventory mode',src)
        check(amount(data.get('_stock'))==amount(row['Stock']),'stock quantity',src)
        if row['Type']!='variable' and not tracked:
            check(data.get('_stock_status')==('instock' if row['In stock?']=='1' else 'outofstock'),'stock status',src)
        for col,taxonomy in [('Categories','product_cat'),('Brands','product_brand'),('Tags','product_tag')]:
            if (src,taxonomy) in reviewed:
                check(reviewed[src,taxonomy]==slugs[id,taxonomy],col,src)
            elif row[col]:
                check(term_names(row[col],hierarchical=col!='Tags')==tax[id,taxonomy],col,src)
        urls=source_media[src]
        expected=list(dict.fromkeys('catalog/'+images[u] for u in urls if u in images))
        if src in photo_donors:
            donor_primary = next('catalog/'+images[u] for u in source_media[photo_donors[src]] if u in images)
            expected = [donor_primary, *expected]
        if src in verified_files:
            expected = [verified_files[src], *expected]
            check((UPLOADS/expected[0]).is_file(),'approved photo exists',src)
        attached=[int(n) for n in [data.get('_thumbnail_id'),*(data.get('_product_image_gallery') or '').split(',')] if n and n!='0']
        check([paths.get(n) for n in attached]==expected,'media order',src)
        if expected: counts['records with local photos']+=1
        elif urls: counts['records with only inaccessible photo links']+=1
        else: counts['records without source photo links']+=1
    for file in set(images.values()):
        check((UPLOADS/'catalog'/file).is_file(),'missing local image file',file)
    check(len(mapped)==len(rows),'mapped count','all')
    with (WORK/'audit-issues.csv').open('w',encoding='utf8',newline='') as fp:
        writer=csv.writer(fp);writer.writerow(['source_id','field']);writer.writerows(issues)
    print(json.dumps({'source_rows':len(rows),'mapped':len(mapped),'counts':counts,'differences':failures},sort_keys=True))
    return bool(failures)

if __name__=='__main__':
    raise SystemExit(main())
