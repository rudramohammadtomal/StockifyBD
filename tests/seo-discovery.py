"""Run actual search, sitemap and redirect requests only on the marked disposable HPOS fixture."""
import json
import os
import socket
import subprocess
import time
import urllib.error
import urllib.parse
import urllib.request
from contextlib import contextmanager
from html.parser import HTMLParser
from pathlib import Path
from xml.etree import ElementTree

root = Path(__file__).resolve().parents[1]
site = Path(os.environ['SBD_LAB_SITE']).resolve()
assert site.parent.parent == root / '.local' and site.parent.name.startswith('hpos-')
assert (site.parent/'fixture-marker').read_text().strip() == 'stockifybd-wc002-offline-v1'
assert not (site/'wp-content/plugins/stockifybd-courier').exists()
php = root/'.local/wc-lab/php/php.exe'
with socket.socket() as listener:
    listener.bind(('127.0.0.1',0))
    address = '127.0.0.1:'+str(listener.getsockname()[1])
base = 'http://'+address

def wp(*args):
    result = subprocess.run([php,root/'.local/wp-cli.phar','--path='+str(site),*args],capture_output=True,encoding='utf-8')
    assert result.returncode == 0, (result.stdout,result.stderr)
    return json.loads(result.stdout)

class Head(HTMLParser):
    def __init__(self,body):
        super().__init__(convert_charrefs=True)
        self.meta, self.canonical, self.nodes, self.titles = {}, [], [], []
        self.capture = ''
        self.feed(body)
    def handle_starttag(self,tag,items):
        a = dict(items)
        if tag == 'link' and a.get('rel') == 'canonical': self.canonical.append(a['href'])
        if tag == 'meta': self.meta.setdefault(a.get('name') or a.get('property'),[]).append(a.get('content',''))
        if tag == 'script' and a.get('type') == 'application/ld+json': self.capture = 'json'
        if tag == 'title': self.capture = 'title'
    def handle_endtag(self,tag):
        if tag in ('script','title'): self.capture = ''
    def handle_data(self,data):
        if self.capture == 'json':
            item=json.loads(data)
            self.nodes.extend(item.get('@graph',[item]))
        elif self.capture == 'title': self.titles.append(data)

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*args): return None
def fetch(url,redirects=True):
    assert urllib.parse.urlsplit(url)[:2] == ('http',address), url
    opener = urllib.request.build_opener(urllib.request.ProxyHandler({}),*([] if redirects else [NoRedirect()]))
    try: response = opener.open(url,timeout=20)
    except urllib.error.HTTPError as error: response = error
    with response:
        return response.status,response.headers,response.read().decode('utf-8')

@contextmanager
def server(public):
    env=dict(os.environ,SBD_SEARCH_PUBLIC_FIXTURE='yes' if public else 'no')
    with subprocess.Popen([php,'-S',address,'-t',site,site/'index.php'],env=env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL) as process:
        try:
            time.sleep(.6)
            assert process.poll() is None, 'Fixture port occupied'
            yield
        finally: process.terminate()

def xml_links(url):
    status,headers,body=fetch(url)
    assert status == 200 and 'xml' in headers.get('Content-Type',''), (url,status,body[:180])
    return [node.text for node in ElementTree.fromstring(body).findall('.//{*}loc')]

def check_headers(url,public=True):
    status,headers,body=fetch(url)
    head=Head(body)
    assert status == 200,(url,status)
    noindex='noindex' in ','.join(head.meta.get('robots',[]))
    assert noindex != public and ('noindex' in headers.get('X-Robots-Tag','')) != public,(url,head.meta.get('robots'),headers.get('X-Robots-Tag'))
    return head,body

# The lab normally forbids indexing. Only this disposable server process can simulate public visibility.
config = site/'wp-config.php'
original = config.read_text()
marker = "define('WP_ENVIRONMENT_TYPE', 'local');"
assert original.count(marker)==1 and "define('WP_HTTP_BLOCK_EXTERNAL', true);" in original
assert original.count("define('WP_HOME', 'http://127.0.0.1:8896');")==1
local_config=original.replace("define('WP_HOME', 'http://127.0.0.1:8896');","define('WP_HOME', '"+base+"');")
config.write_text(local_config.replace(marker,"define('WP_ENVIRONMENT_TYPE', PHP_SAPI === 'cli-server' && getenv('SBD_SEARCH_PUBLIC_FIXTURE') === 'yes' ? 'production' : 'local');"))
guard=site/'wp-content/mu-plugins/seo-fixture-offline.php'
guard.write_text("<?php add_filter('pre_http_request',static fn()=>new WP_Error('fixture_offline'),PHP_INT_MAX); add_filter('pre_wp_mail','__return_false',PHP_INT_MAX); add_filter('action_scheduler_allow_async_request_runner','__return_false');")
try:
    urls = wp('eval-file','tests/seo-fixture.php','seed')
    with server(False):
        head,_=check_headers(urls['sourced'],False)
        assert head.canonical == [urls['sourced']]
        assert fetch(base+'/?sitemap=index')[0] == 404
    print('PASS local robots and disabled sitemap',flush=True)
    with server(True):
        for key in ('home','shop','cat','brand','sourced','counted','soldout','sale','article','old'):
            h,body=check_headers(urls[key])
            assert h.canonical == [urls[key]] and h.meta['og:url'] == h.canonical,(key,h.canonical,urls[key])
            if key=='sourced':
                assert h.titles==['Sample & model guide'] and h.meta['description']==['বাংলা নমুনা ও model details.']
                assert h.meta['og:title']==['Share this sample'] and h.meta['og:image:alt']==['Orange sample'] and 'Manufacturer specifications' in body
                products=[n for n in h.nodes if n.get('@type')=='Product']
                assert len(products)==1 and len([n for n in h.nodes if n.get('@type')=='BreadcrumbList'])==1
                p=products[0]; offer=p['offers'][0]
                assert p['sku']=='QA-sample-sourced' and float(offer['price'])==750 and offer['priceCurrency']=='BDT'
                assert 'availability' not in offer and 'priceValidUntil' not in offer and 'aggregateRating' not in p
                assert 'Available to order' in body
            if key in ('soldout','counted'):
                p=next(n for n in h.nodes if n.get('@type')=='Product')
                assert p['offers'][0]['availability'].endswith('OutOfStock' if key=='soldout' else 'InStock')
            if key=='sale':
                p=next(n for n in h.nodes if n.get('@type')=='Product')
                offer=p['offers'][0]
                assert float(offer['price'])==700 and offer['priceValidUntil']==urls['sale_end']
            if key=='home': assert sum(n.get('@type')=='Organization' for n in h.nodes)==1
            if key=='brand': assert h.titles==['Fixture brand collection']
            if key=='article': assert len([n for n in h.nodes if n.get('@type')=='Article'])==1 and '<time datetime=' in body
        duplicate,_=check_headers(urls['duplicate'])
        assert duplicate.canonical==[urls['article']] and not duplicate.nodes
        for url in [urls[k] for k in ('legacy','cart','checkout','myaccount','preview','secret','excluded','hidden','excluded_brand')]+[
            base+'/?post_type=product&s=sample',base+'/?post_type=product&maker=sample',base+'/?post_type=product&orderby=price',urls['sourced']+'&key=fixture']:
            h,_=check_headers(url,False)
            assert not h.canonical and 'og:url' not in h.meta and not h.nodes,url
        print('PASS public products, source-to-order offers, editorial/brand controls, private and facet exclusions',flush=True)
        paged,_=check_headers(base+'/?post_type=product&paged=2')
        assert paged.canonical == [base+'/?post_type=product&paged=2'],paged.canonical
        maps=xml_links(base+'/?sitemap=index')
        assert maps and not any('users' in url for url in maps)
        all_urls=[entry for m in maps for entry in xml_links(m)]
        for k in ('shop','sourced','counted','soldout','home','old','article','brand','cat'):
            assert all_urls.count(urls[k])==1,(k,all_urls)
        for k in ('hidden','excluded','cart','checkout','myaccount','preview','duplicate','legacy','secret','excluded_brand','draft'):
            assert urls[k] not in all_urls,(k,urls[k])
        assert len(all_urls)==len(set(all_urls))
        print('PASS native sitemap XML, changes, unique URLs, privacy and page-two canonical',flush=True)
    # Woo registers its taxonomy rewrite structures during bootstrap. Use a fresh process for the renames.
    subprocess.run([php,root/'.local/wp-cli.phar','--path='+str(site),'rewrite','structure','/%postname%/'],check=True,capture_output=True)
    urls=wp('eval-file','tests/seo-fixture.php','pretty')
    with server(True):
        for old,new in [('manual','old'),('old_path','old'),('middle_path','old'),('old_term','brand')]:
            code,headers,_=fetch(urls[old],False)
            assert (code,headers.get('Location'))==(301,urls[new]),(old,code,headers.get('Location'),urls[new])
            h,_=check_headers(urls[new])
            assert h.canonical==[urls[new]]
        assert fetch(base+'/unrelated-missing-page/',False)[0]==404
        assert fetch(urls['old_path']+'?key=fixture',False)[0]==404
        pretty_entries=[u for url in xml_links(base+'/wp-sitemap.xml') for u in xml_links(url)]
        assert urls['old'] in pretty_entries and urls['old_path'] not in pretty_entries and urls['old_term'] not in pretty_entries
        archive_page=urls['shop'].rstrip('/')+'/page/2/'
        assert check_headers(archive_page)[0].canonical==[archive_page]
        print('PASS two slug changes reach the current page in one 301, taxonomy rename, genuine misses and pretty sitemap',flush=True)
    audit=wp('stockifybd','seo','audit','--type=product','--limit=3')
    assert audit['scanned']==3 and audit['approximate_404_counts_utc'] and audit['stale_redirects']==0,audit
    assert not audit['configuration_issues']
    assert wp('stockifybd','seo','schedule','status')['next_utc'] is None
    scheduled=wp('stockifybd','seo','schedule','enable')['next_utc']
    assert scheduled and wp('stockifybd','seo','schedule','enable')['next_utc']==scheduled
    subprocess.run([php,root/'.local/wp-cli.phar','--path='+str(site),'cron','event','run','sbd_search_daily_audit'],check=True,capture_output=True)
    assert wp('stockifybd','seo','schedule','status')['last']['result']['scanned']==25
    assert wp('stockifybd','seo','schedule','disable')['next_utc'] is None
    print('PASS bounded offline diagnostic, aggregate 404 counts, one scheduled batch and its off switch',flush=True)
finally:
    config.write_text(original)
