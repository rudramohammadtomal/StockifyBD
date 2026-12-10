"""Read-only aggregate audit of the local StockifyBD product catalog. No order or customer queries."""
import collections, html, re, sqlite3
from pathlib import Path
from html.parser import HTMLParser
from urllib.request import urlopen
import json
root=Path(__file__).resolve().parents[1]
dbfile,=(root/'.local/db').rglob('.ht.sqlite')
db=sqlite3.connect(dbfile.resolve().as_uri()+'?mode=ro',uri=True)
prefix=next(s[:-7] for s, in db.execute("SELECT name FROM sqlite_master WHERE type='table'") if s.endswith('_options') and s.replace('_','').isalnum())
def rows(sql): return db.execute(sql.replace('@',prefix))
assert next(rows("SELECT option_value FROM @options WHERE option_name='home'"))[0]=='http://127.0.0.1:8895'
def plain(s): return ' '.join(re.sub('<[^>]+>',' ',html.unescape(html.unescape(s or ''))).casefold().split())
data=list(rows("SELECT ID,post_title,post_excerpt,post_content FROM @posts WHERE post_type='product' AND post_status='publish' AND post_password=''"))
meta=collections.defaultdict(dict)
for i,k,v in rows("SELECT post_id,meta_key,meta_value FROM @postmeta WHERE meta_key IN ('_thumbnail_id','_wp_attachment_image_alt','_sbd_search_source','_sbd_search_description','_sbd_search_title')"): meta[i][k]=v
titles,descs,updated=collections.Counter(),collections.Counter(),collections.Counter()
metrics=collections.Counter(published_parents=len(data))
for i,title,short,full in data:
    title=plain(meta[i].get('_sbd_search_title') or title)
    desc=plain(meta[i].get('_sbd_search_description') or short or full)[:170]
    original=plain(short or full)
    copy=re.sub(r'^product specifications?\s*:\s*','',original)
    name=plain(title)
    snippet=plain(meta[i].get('_sbd_search_description') or ((name+' — '+copy) if copy and name and not copy.startswith(name) else copy or name))
    updated[snippet[:170]]+=1
    titles[title]+=1
    if desc: descs[desc]+=1
    else: metrics['no_description_copy']+=1
    full_text=plain(full)
    listing_text=plain(short)+' '+full_text
    if re.search(r'accessories\s*vandar',listing_text): metrics['mentions_former_retailer']+=1
    if re.search(r'6\s*months?\s*service\s*warranty',listing_text): metrics['mentions_six_month_service_warranty']+=1
    if len(full_text)<200: metrics['long_description_under_200_characters']+=1
    image=int(meta[i].get('_thumbnail_id') or 0)
    if not image: metrics['no_primary_photo']+=1
    elif not meta[image].get('_wp_attachment_image_alt','').strip(): metrics['primary_photo_no_alt']+=1
    if meta[i].get('_sbd_search_source'): metrics['editor_source_links']+=1
metrics['duplicate_title_entries_beyond_first']=sum(n-1 for n in titles.values())
metrics['duplicate_description_prefix_entries_beyond_first']=sum(n-1 for n in descs.values())
metrics['updated_description_prefix_entries_beyond_first']=sum(n-1 for n in updated.values())
metrics['editor_source_links']+=0
for tax,n,empty in rows("SELECT taxonomy,count(*),sum(CASE WHEN trim(description)='' THEN 1 ELSE 0 END) FROM @term_taxonomy WHERE taxonomy IN ('product_cat','product_brand') AND count>0 GROUP BY taxonomy"):
    metrics[tax+'_used']=n; metrics[tax+'_no_intro']=empty
print(json.dumps(metrics,indent=2))
