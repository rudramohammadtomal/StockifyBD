"""HTTP cache contracts for ordinary store journeys on the disposable HPOS site."""
import argparse
from contextlib import nullcontext
from pathlib import Path
import socket
import http.cookiejar
import json
import re
import subprocess
import time
import urllib.request
from html import unescape
from urllib.parse import parse_qs, urlencode, urljoin, urlsplit

from staff_http import base, php, root, site

parser=argparse.ArgumentParser()
parser.add_argument('--nginx',type=Path,help='Optional local Nginx executable to exercise the proxy cache configuration.')
parser.add_argument('--home-collection', action='store_true', help='Revisit homepage batches after Woo catalog edits.')
args=parser.parse_args()

def phase(name, *params):
    return subprocess.check_output([php,root/'.local/wp-cli.phar','--path='+str(site),'eval-file','tests/cache-fixture.php',name,*map(str,params)],
                                   cwd=root,text=True,timeout=90).strip()

def visitor():
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))

def fetch(client,url):
    with client.open(url,timeout=30) as response:
        if args.nginx: assert response.headers.get('X-Stockify-Test-Proxy')=='yes'
        return response.headers,response.read().decode()

def private(headers):
    cc=headers.get('Cache-Control','')
    assert 'private' in cc and 'no-store' in cc, ('private cache policy',cc)

def refresh(headers):
    assert 'no-cache' in headers.get('Cache-Control','') and 'max-age=0' in headers.get('Cache-Control','')

def badge(html):
    return int(re.search(r'class="cart-quantity"[^>]*>(\d+)</span>',html)[1])

def check_store(info):
    first,second=visitor(),visitor()
    for name in ['cart','account','legacy','policy']:
        headers,_=fetch(visitor(),info[name])
        private(headers)
        assert headers.get('Referrer-Policy')=='no-referrer'
    headers,product=fetch(second,info['product'])
    refresh(headers)
    assert badge(product)==0 and '321' in product
    fetch(first,base+'/?add-to-cart='+str(info['id']))
    for name in ['checkout','cart','shop','product']:
        headers,html=fetch(first,info[name])
        private(headers)
        if name=='shop': assert badge(html)==1
    _,html=fetch(second,info['shop'])
    assert badge(html)==0
    private(fetch(first,base+'/?wc-ajax=sbd_cart_quantity')[0])
    cart_api=base+'/?rest_route=/wc/store/v1/cart'
    headers,cart=fetch(first,cart_api)
    private(headers)
    assert json.loads(cart)['items_count']==1
    headers,cart=fetch(second,cart_api)
    private(headers)
    assert json.loads(cart)['items_count']==0
    print('PASS isolated guest cart badges, Store API and private headers for cart/checkout/account/policy/legacy pages',flush=True)
    url=base+'/?rest_route=/wc/store/v1/products/'+str(info['id'])
    headers,body=fetch(visitor(),url)
    refresh(headers)
    old=json.loads(body)
    assert old['is_in_stock'] and int(old['prices']['price'])==321*10**old['prices']['currency_minor_unit']
    phase('change')
    headers,body=fetch(visitor(),url)
    refresh(headers)
    new=json.loads(body)
    assert not new['is_in_stock'] and int(new['prices']['price'])==654*10**new['prices']['currency_minor_unit']
    headers,body=fetch(visitor(),info['product'])
    refresh(headers)
    assert re.search(r'654(?:[.,]00)?',unescape(body))
    print('PASS catalog HTML and public Store API require revalidation and show edited price and sold-out status',flush=True)


def check_deferred_home():
    owned = set(json.loads(phase('home-seed')))
    shopper = visitor()
    headers, homepage = fetch(shopper, base + '/')
    refresh(headers)
    batches = re.findall(r'\bdata-batch="([^"]+)"', homepage)
    assert len(batches) == 1, 'Expected twelve immediate cards and one deferred group'
    url = urljoin(base, unescape(batches[0]))
    location = urlsplit(url)
    assert location.scheme == 'http' and location.netloc == urlsplit(base).netloc
    query = parse_qs(location.query)
    assert query['wc-ajax'] == ['sbd_home_cards']
    selected = [int(item) for item in query['ids'][0].split(',')]
    assert len(selected) == len(set(selected)) == 12 and set(selected) <= owned

    def read_batch():
        headers, body = fetch(shopper, url)
        private(headers)
        data = json.loads(body)
        assert data['success'] is True and isinstance(data['data'], str)
        return data['data']

    def cards(html):
        return [(int(item), body) for item, body in re.findall(r'<li\b[^>]*\bpost-(\d+)\b[^>]*>(.*?)</li>', html, re.S)]

    initial = cards(read_batch())
    assert [item for item, _ in initial] == selected
    price = json.loads(phase('home-edit', *selected))
    current = cards(read_batch())
    assert [item for item, _ in current] == selected[2:], 'Hidden or sold-out card survived, or the selection changed order'
    sourced = current[0][1]
    assert price and price in sourced and price not in initial[2][1]
    assert 'ajax_add_to_cart' in sourced and f'data-product_id="{selected[2]}"' in sourced
    add = urllib.request.Request(base + '/?wc-ajax=add_to_cart',
                                 data=urlencode({'product_id': selected[2], 'quantity': 1}).encode())
    _, added = fetch(shopper, add)
    assert json.loads(added)['fragments'], 'Woo did not add the sourced product'
    headers, body = fetch(shopper, base + '/?rest_route=/wc/store/v1/cart')
    private(headers)
    cart = json.loads(body)
    assert cart['items_count'] == 1 and len(cart['items']) == 1
    item = cart['items'][0]
    assert item['id'] == selected[2] and item['quantity'] == 1
    prices = item['prices']
    assert prices['currency_code'] == 'BDT' and int(prices['price']) == 715 * 10 ** prices['currency_minor_unit']
    phase('home-empty', *selected)
    assert read_batch() == '', 'An empty deferred group returned unrelated product cards'
    print('PASS original homepage batch reflected the price edit, added the sourced item to the cart at BDT 715, omitted hidden and sold-out items, and returned empty after all twelve were withdrawn', flush=True)


info=json.loads(phase('seed'))
port=8896
gateway=nullcontext()
if args.nginx:
    from cache_proxy import proxy, verify_photo
    with socket.socket() as listener:
        listener.bind(('127.0.0.1',0))
        port=listener.getsockname()[1]
    gateway=proxy(args.nginx.resolve(strict=True),port)
server=subprocess.Popen([php,'-S',f'127.0.0.1:{port}','-t',site],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
try:
    time.sleep(.8)
    assert server.poll() is None
    with gateway:
        check_store(info)
        if args.home_collection: check_deferred_home()
        if args.nginx: verify_photo()
finally:
    server.terminate()
    server.wait(timeout=15)
