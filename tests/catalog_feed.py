"""Compare the local feed to events emitted by the real mock shopping journey."""
import hashlib
import os
import secrets
import subprocess
import json
import re
import urllib.parse
import xml.etree.ElementTree as ET

def verify(wp, site, request, browser, info, parent, variant, server_rows):
    ids=json.loads(wp('eval-file','tests/feed-fixture.php','seed',str(info['id']),str(parent),str(variant)))
    stats=json.loads(wp('eval-file','scripts/build-local-catalog-feed.php'))
    path=site.parent/'.local/feeds/stockifybd-catalog.xml'
    first=hashlib.sha256(path.read_bytes()).digest()
    rss=ET.parse(path).getroot()
    assert rss.tag=='rss' and rss.attrib['version']=='2.0'
    rows={}
    for item in rss.findall('channel/item'):
        row={field.tag.removeprefix('{http://base.google.com/ns/1.0}'):field.text for field in item}
        assert row['id'] not in rows
        rows[row['id']]=row
    assert len(rows)==stats['items']
    from catalog_review import Report
    review_path = path.with_name('stockifybd-catalog-review.html')
    def build_review():
        review_stats = json.loads(wp('eval-file','scripts/build-local-catalog-feed.php','review'))
        report = Report(review_path)
        assert report.counts == review_stats['skipped']
        return review_stats, report
    review_stats, report = build_review()
    assert review_stats == stats and not set(map(int, rows)).intersection(report.rows)
    assert hashlib.sha256(path.read_bytes()).digest() == first
    missing = [ids['no-identifier-'+str(n)] for n in range(7)]
    assert all(report.rows[i]=='missing_brand_or_identifier' for i in missing)
    assert report.brand_hints.intersection(missing) == {missing[0]}
    assert len(stats['examples']['missing_brand_or_identifier']) == 5
    assert ids['private'] not in report.rows and ids['draft'] not in report.rows
    assert report.rows[ids['protected']] == report.rows[ids['hidden']] == 'visibility'
    assert 'Catalog fixture protected' not in report.text and 'Catalog fixture hidden' not in report.text
    assert report.edit_ids[missing[-1]]==missing[-1] and report.edit_ids[ids['unselected-variation']]!=ids['unselected-variation']
    assert 'Fixture cable &amp; stand 6' in report.text
    report_digest = hashlib.sha256(review_path.read_bytes()).digest()
    source=rows[str(info['id'])]
    assert source['availability']=='available for order' and source['condition']=='new' and source['custom_label_0']=='source_after_order'
    counted=rows[str(ids['counted'])]
    assert (counted['availability'],counted['condition'],counted['price'],counted['sale_price'])==('in stock','refurbished','995.00 BDT','875.50 BDT')
    assert rows[str(ids['out'])]['availability']=='out of stock'
    assert all(str(i) not in rows for key,i in ids.items() if key not in ('counted','out'))
    assert stats['skipped']['variation_link_selects_other_or_group']>=1
    assert ids['unselected-variation'] in stats['examples']['variation_link_selects_other_or_group']
    row=rows[str(variant)]
    assert str(parent) not in rows and row['item_group_id']==str(parent)
    assert row['availability']=='available for order' and row['image_link']==source['image_link'] and row['brand']=='Fixture brand'
    assert 'পরীক্ষা & product details.'==row['description']
    assert row['gtin']=='96385074' and 'mpn' not in row
    parsed=urllib.parse.urlsplit(row['link'])
    assert urllib.parse.parse_qs(parsed.query)['attribute_finish']==['Plum']
    for name in ['Purchase','AddToCart']:
        event=next(e for e in server_rows if e['event_name']==name)
        assert event['custom_data']['contents'][0]['id']==row['id']
    for url,kind,identity in [(row['link'],'product',str(variant)),(row['link'].split('&attribute_finish=')[0],'product_group',str(parent))]:
        if kind=='product_group':
            args=urllib.parse.parse_qsl(parsed.query)
            url=urllib.parse.urlunsplit(parsed._replace(query=urllib.parse.urlencode([(k,v) for k,v in args if not k.startswith('attribute_')])))
        html=request(browser,url)
        match=re.search(r'<script id="sbd-mock-pixel">for\(const call of (\[.*?\])\)\{',html)
        assert match, 'Missing view on feed landing page'
        event=next(call for call in json.loads(match[1]) if call[1]=='ViewContent')
        assert event[2]=={'content_type':kind,'content_ids':[identity]}, (kind,event[2])
    campaign=wp('eval-file','tests/feed-fixture.php','campaign',str(info['id']))
    body=request(browser,campaign+('&' if '?' in campaign else '?')+'utm_source=fixture&utm_medium=social&utm_campaign=first')
    assert 'Updated campaign fixture copy.' in body and 'campaign-page' in body and 'Synthetic campaign headphones' in body
    assert 'sbd-mock-pixel' in body and 'googletagmanager.com' not in body
    print(wp('eval-file','tests/feed-fixture.php','failure'),flush=True)
    assert json.loads(wp('eval-file','scripts/build-local-catalog-feed.php'))==stats
    assert hashlib.sha256(path.read_bytes()).digest()==first
    assert hashlib.sha256(review_path.read_bytes()).digest() == report_digest
    from staff_http import base, login, root
    os.environ.setdefault('SBD_TEST_PASSWORD',secrets.token_urlsafe(32))
    editor = json.loads(wp('eval-file','tests/feed-fixture.php','brand-editor',str(missing[0])))
    _, jar = login('feed_manager')
    editor['cookies'] = [{'name':c.name,'value':c.value,'url':base+c.path} for c in jar]
    subprocess.run(['node','tests/staff-preview.cjs','--catalog-brand'],cwd=root,check=True,
                   input=json.dumps(editor),text=True,timeout=90)
    wp('eval-file','tests/feed-fixture.php','correct-identifier',str(missing[-1]))
    after_stats, updated = build_review()
    assert updated.rows == {i:why for i,why in report.rows.items() if i not in (missing[0], missing[-1])}
    assert hashlib.sha256(path.read_bytes()).digest()==first
    assert json.loads(wp('eval-file','scripts/build-local-catalog-feed.php')) == after_stats
    items = list(ET.parse(path).iter('item'))
    verified = next(el for el in items if el.findtext('{*}id') == str(missing[0]))
    assert verified.findtext('{*}brand')=='Fixture Audio' and verified.findtext('{*}price')=='199.00 BDT'
    assert verified.findtext('{*}custom_label_0')=='source_after_order' and verified.findtext('{*}mpn') is None
    item = next(el for el in items if el.findtext('{*}id') == str(missing[-1]))
    assert item.findtext('{*}mpn') == 'MODEL-CABLE-6' and item.findtext('{*}custom_label_0')=='source_after_order'
    assert sorted(p.name for p in path.parent.iterdir())==['catalog.lock','stockifybd-catalog-review.html','stockifybd-catalog.xml']
    print('PASS complete private report, variation identifiers and verified correction for a sourced product',flush=True)
    print('PASS RSS, default and explicit condition, sourced and counted stock, sale price, exclusions, selected variation and group ViewContent, AddToCart and Purchase ID parity',flush=True)
