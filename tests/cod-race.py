"""Disposable HPOS checkout integration. Run via scripts/test-hpos.ps1 -CheckoutRace."""
import concurrent.futures
import http.cookiejar
import json
import os
import re
import subprocess
import time
import urllib.parse
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
SITE = Path(os.environ['SBD_LAB_SITE']).resolve()
PHP = ROOT / '.local/wc-lab/php/php.exe'
BASE = 'http://127.0.0.1:8896'
assert SITE.parent.parent == ROOT / '.local' and SITE.parent.name.startswith('hpos-')
assert (SITE.parent / 'fixture-marker').read_text().strip() == 'stockifybd-wc002-offline-v1'


def wp(code):
    return subprocess.check_output([PHP, ROOT/'.local/wp-cli.phar', '--path='+str(SITE), 'eval', code], text=True).strip()


def client():
    jar = http.cookiejar.CookieJar()
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar)), jar


def request(opener, url, data=None, pair=None):
    body = urllib.parse.urlencode(data).encode() if data is not None else None
    headers = {'X-Fixture-Pair': pair} if pair else {}
    return opener.open(urllib.request.Request(url, body, headers), timeout=45).read().decode()


def prepare(cart, checkout, rate, shopper=None):
    op, jar = shopper if shopper is not None else client()
    request(op, BASE+'/?'+urllib.parse.urlencode(cart))
    page = request(op, checkout)
    if 'name="stockifybd_cod_attempt"' not in page:
        if 'woocommerce-coming-soon' in page or 'Great things are on the horizon' in page:
            raise AssertionError('The loopback fixture is showing WooCommerce coming-soon mode')
        raise AssertionError('Guest checkout attempt field did not render')
    def hidden(name):
        return re.search('name="'+name+'" value="([^"]+)"',page)[1]
    address = dict(country='BD', state='BD-13', city='Fixture area', address='Fixture street')
    nonce = re.search('"update_order_review_nonce":"([^"]+)"',page)[1]
    request(op, BASE+'/?wc-ajax=update_order_review',dict(address,security=nonce,payment_method='cod',s_country='BD',s_state='BD-13'))
    fields = {'billing_first_name':'Demo recipient','billing_phone':'01700000000','billing_country':'BD','billing_state':'BD-13',
              'billing_city':'Fixture area','billing_address_1':'Fixture street','payment_method':'cod',
              'stockifybd_cod_attempt':hidden('stockifybd_cod_attempt'),'shipping_method[0]':rate,
              'woocommerce-process-checkout-nonce':hidden('woocommerce-process-checkout-nonce')}
    return op, jar, fields


def submit(worker, shopper, pair=None):
    # Clone cookies, just as two in-flight requests carry the same pre-submit snapshot.
    op, jar = client()
    for cookie in shopper[1]:
        jar.set_cookie(cookie)
    return json.loads(request(op, worker+'/?wc-ajax=checkout',shopper[2],pair))


def exercise(tag, qty, checkout, rate):
    setup = '$p=new WC_Product_Simple();'
    if tag=='variant':
        setup = '''$parent=new WC_Product_Variable();$parent->set_name("Fixture case");$attribute=new WC_Product_Attribute();
        $attribute->set_name("Finish");$attribute->set_options(["Plum"]);$attribute->set_variation(true);
        $parent->set_attributes([$attribute]);$parent->save();$p=new WC_Product_Variation();
        $p->set_parent_id($parent->get_id());$p->set_attributes(["finish"=>"Plum"]);'''
    stock_setup = '' if qty is None else f'$p->set_manage_stock(true);$p->set_stock_quantity({qty});'
    ids = json.loads(wp(setup + stock_setup + '$p->set_name("Studio headphones");$p->set_regular_price("1000");$p->save();'
                    +'echo wp_json_encode([$p->get_id(),$p->get_parent_id()]);'))
    product,parent = ids
    cart = {'add-to-cart':parent or product}
    if parent:
        cart.update(variation_id=product,attribute_finish='Plum')
    one = prepare(cart,checkout,rate)
    two = one if tag=='duplicate' else prepare(cart,checkout,rate)
    with concurrent.futures.ThreadPoolExecutor(2) as pool:
        futures = [pool.submit(submit, url, shopper, tag) for url,shopper in zip([BASE,BASE.replace('8896','8897')],[one,two])]
        results = [f.result() for f in futures]
    assert len(list(SITE.parent.glob('barrier-'+tag+'-*')))==2, 'Both PHP workers must overlap'
    successes = [i for i, result in enumerate(results) if result['result'] == 'success']
    expected = 2 if qty is None else 1
    assert len(successes) == expected, (tag, [r['result'] for r in results])
    orders = []
    for index in successes:
        receipt = results[index]['redirect']
        orders.append(int(re.search(r'order-received(?:/|=)(\d+)', receipt)[1]))
    assert len(set(orders)) == expected, (tag, 'distinct orders')
    remaining = None if qty is None else qty - 1

    def snapshot(order):
        return json.loads(wp(f'$p=wc_get_product({product});$o=wc_get_order({order});'
            +'echo wp_json_encode([$p->get_stock_quantity(),$o->get_status(),$o->get_date_paid()===null,(float)$o->get_total(),'
            +'(float)$o->get_shipping_total(),$o->get_payment_method(),$o->get_customer_id()]);'))

    for order in orders:
        assert snapshot(order) == [remaining,'on-hold',True,1070,70,'cod',0], (tag,'winner ledger')
        wp(f'wc_maybe_reduce_stock_levels({order});')
        assert snapshot(order)[0] == remaining, (tag,'repeat reduction')

    if tag == 'duplicate':
        assert submit(BASE,one)['result'] == 'failure', 'Replay was accepted'
    counts = json.loads(wp(f'$counts=[];foreach(wc_get_orders(["limit"=>-1]) as $o)foreach($o->get_items() as $i)if(($i->get_variation_id()?:$i->get_product_id())=={product})'
        +'{$s=$o->get_status();$counts[$s]=($counts[$s]??0)+1;}echo wp_json_encode($counts);'))
    assert counts.get('on-hold') == expected and set(counts) <= {'on-hold','cancelled'}, (tag,counts)
    if tag in ('duplicate','sourced'):
        assert sum(counts.values()) == expected, (tag,counts)
    if tag == 'sourced':
        page = request(client()[0], wp(f'echo get_permalink({product});'))
        assert re.search(r'class="stock in-stock">Available to order</p>', page), 'Missing sourced product label'
    if tag == 'last':
        index = successes[0]
        confirmation = results[index]['redirect']
        parts = urllib.parse.urlsplit(confirmation)
        public_query = [(k,v) for k,v in urllib.parse.parse_qsl(parts.query) if k != 'key']
        for extra in [[], [('key','invalid-fixture-key')]]:
            url = parts._replace(query=urllib.parse.urlencode(public_query + extra)).geturl()
            public_page = request(client()[0], url)
            assert 'class="woocommerce-order-overview ' not in public_page and 'Fixture street' not in public_page, 'Order exposed without a valid key'
        cookies = [{'name':c.name,'value':c.value,'url':BASE} for c in [one,two][index][1]]
        subprocess.run(['node','tests/storefront-preview.cjs','--confirmation'],cwd=ROOT,
                       input=json.dumps({'url':confirmation,'cookies':cookies}),text=True,check=True)
    for order in orders:
        for _ in range(2):
            wp(f'$o=wc_get_order({order});$o->update_status("cancelled");wc_maybe_increase_stock_levels($o->get_id());')
            assert snapshot(order) == [qty,'cancelled',True,1070,70,'cod',0], (tag,'cancellation ledger')
    print(f'PASS {tag}: two overlapping workers, order statuses {counts}, stock {qty} -> {remaining} -> {qty} -> {qty}',flush=True)


def main():
    checkout = wp('echo wc_get_checkout_url();')
    rate = wp('echo array_values(WC_Shipping_Zones::get_zone_matching_package(["destination"=>["country"=>"BD","state"=>"BD-13","postcode"=>""]])->get_shipping_methods(true))[0]->get_rate_id();')
    workers = []
    try:
        for port in (8896,8897):
            proc=subprocess.Popen([PHP,'-S',f'127.0.0.1:{port}','-t',SITE],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
            workers.append(proc)
        time.sleep(1)
        assert all(w.poll() is None for w in workers), 'Fixture ports unavailable'
        for tag,qty in [('last',1),('duplicate',4),('variant',1),('sourced',None)]:
            exercise(tag,qty,checkout,rate)
    finally:
        for proc in workers:
            proc.terminate()
            proc.wait()


if __name__=='__main__':
    main()
