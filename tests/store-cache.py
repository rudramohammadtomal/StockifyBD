"""HTTP cache contracts for ordinary store journeys on the disposable HPOS site."""
import http.cookiejar
import json
import re
import subprocess
import time
import urllib.request
from html import unescape

from staff_http import base, php, root, site

def phase(name):
    return subprocess.check_output([php,root/'.local/wp-cli.phar','--path='+str(site),'eval-file','tests/cache-fixture.php',name],
                                   cwd=root,text=True,timeout=90).strip()

def visitor():
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))

def fetch(client,url):
    with client.open(url,timeout=30) as response:
        return response.headers,response.read().decode()

def private(headers):
    cc=headers.get('Cache-Control','')
    assert 'private' in cc and 'no-store' in cc, ('private cache policy',cc)

def refresh(headers):
    assert 'no-cache' in headers.get('Cache-Control','') and 'max-age=0' in headers.get('Cache-Control','')

def badge(html):
    return int(re.search(r'class="cart-quantity"[^>]*>(\d+)</span>',html)[1])

info=json.loads(phase('seed'))
server=subprocess.Popen([php,'-S','127.0.0.1:8896','-t',site],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
try:
    time.sleep(.8)
    assert server.poll() is None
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
finally:
    server.terminate()
    server.wait(timeout=15)
