"""Private guest and customer tracking through a disposable WordPress HTTP fixture."""
import concurrent.futures
import http.cookiejar
import json
import re
import subprocess
import time
import urllib.request
from html import unescape

from staff_http import base, login, page, php, root, site, token

route = base + '/track-order/'
denied = 'Tracking access could not be verified'


def wp(*args):
    return subprocess.check_output([php, root/'.local/wp-cli.phar', '--path='+str(site), *map(str, args)], text=True).strip()


def fixture(phase):
    return wp('eval-file', root/'tests/tracking-fixture.php', phase)


def browser():
    jar = http.cookiejar.CookieJar()
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar)), jar


def exchange(op, link, endpoint=route):
    return page(op, endpoint, {'intent':'exchange', 'access':link})


servers = []
try:
    # Use the actual WC-010 installer in the isolated store to rehearse a v2 upgrade.
    for name in ('storage.php','provider.php'):
        legacy = subprocess.check_output(['git','show','320911070f2902336ccc45170109bb6fcd20bc1b:wordpress/wp-content/plugins/stockifybd-courier/'+name],cwd=root)
        (site.parent/('wc010-'+name)).write_bytes(legacy)
    wp('--skip-plugins=stockifybd-courier','eval-file',root/'tests/tracking-migration.php','before')
    wp('stockifybd','courier','install')
    wp('eval-file',root/'tests/tracking-migration.php','after')
    print('PASS WC-010 schema upgrade preserves existing parcel, events and carrier receipt',flush=True)
    ids = json.loads(fixture('seed'))
    for port in [8896,8897]:
        servers.append(subprocess.Popen([php,'-S','127.0.0.1:'+str(port),'-t',site], stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL))
    time.sleep(1)
    assert all(server.poll() is None for server in servers), 'Fixture ports occupied'
    guest, _ = browser()
    with guest.open(route) as res:
        public = res.read().decode()
        assert res.status == 200 and 'Track a guest order' in public
        assert 'no-store' in res.headers['Cache-Control'] and 'private' in res.headers['Cache-Control']
        assert 'noindex' in res.headers['X-Robots-Tag'] and res.headers['Referrer-Policy']=='no-referrer'
        assert "default-src 'none'" in res.headers['Content-Security-Policy']
    assert 'T-MOCK-' not in public and all(url.startswith(base+'/') for url in re.findall('(?:src|href)="([^"]+)"',public) if url.startswith('http'))
    status,sitemap,_ = page(guest,base+'/?sitemap=posts&sitemap-subtype=page&paged=1')
    assert status == 404 and '<urlset' not in sitemap, 'Local environments must not publish sitemap XML'
    # Inspect the actual core provider with the courier active, keeping the loopback HTTP site private.
    entries = json.loads(wp('eval','echo wp_json_encode((new WP_Sitemaps_Posts())->get_url_list(1,"page"));'))
    assert entries and all(route not in entry['loc'] and ids['receipt'] != entry['loc'] for entry in entries)
    print('PASS local sitemap disabled and native page provider excludes private tracking and receipt',flush=True)
    receipt = page(guest,ids['receipt'])[1]
    assert 'Get private tracking link' in receipt, 'Guest receipt action missing'
    form = next(f for f in re.findall(r'<form\b[^>]*>.*?</form>',receipt,re.S) if 'value="issue"' in f)
    fields = {k:token(form,k) for k in ['intent','order','receipt','proof']}
    def issue():
        result = page(guest,route,fields)
        match = re.search(r'id="open-private" href="([^"]+)"',result[1])
        assert match, 'Issue from verified receipt failed'
        return unescape(match[1])
    cross_site = urllib.request.Request(route, data=b'intent=exchange', headers={'Origin':'https://example.invalid'})
    try:
        guest.open(cross_site)
        raise AssertionError('Cross-site submission accepted')
    except urllib.error.HTTPError as response:
        assert response.code==403
    assert denied in page(guest,route,dict(fields,proof='invalid'))[1]
    assert denied in page(guest,route,dict(fields,receipt='invalid'))[1]
    old = issue()
    new = issue()
    assert denied in exchange(guest,old)[1]
    one, jar_one = browser()
    two, jar_two = browser()
    with concurrent.futures.ThreadPoolExecutor(2) as pool:
        futures = [pool.submit(exchange,op,new,endpoint) for op,endpoint in [(one,route),(two,route.replace('8896','8897'))]]
        views = [f.result()[1] for f in futures]
    winners = [i for i,view in enumerate(views) if 'id="parcel-code"' in view]
    assert len(winners)==1 and denied in views[1-winners[0]], 'Concurrent use must consume a link once'
    session, jar = [(one,jar_one),(two,jar_two)][winners[0]]
    cookie = next(c for c in jar if c.name=='sbd_private_tracking')
    assert cookie.path=='/track-order/' and 'HttpOnly' in cookie._rest and cookie._rest.get('SameSite')=='Strict'
    view = page(session,route)[1]
    assert 'Mock courier' in view and 'Under review' in view and 'Packed' in view
    assert 'PRIVATE_FIXTURE' not in view and '1173.81' not in view and fields['receipt'] not in view and cookie.value not in view
    assert 'কুরিয়ারের তথ্য' in page(session,route+'?lang=bn')[1]
    guessed = route+'?order='+str(ids['buyer'])
    assert denied in page(session,guessed)[1]
    rotated = issue()
    assert denied in page(session,route)[1]
    fixture('expire-token')
    assert denied in exchange(session,rotated)[1]
    assert 'id="parcel-code"' in exchange(session,issue())[1]
    fixture('expire-session')
    assert denied in page(session,route)[1]
    revoked = issue()
    wp('stockifybd','tracking','revoke',ids['guest'])
    assert denied in exchange(session,revoked)[1]
    print('PASS receipt verification, link rotation, two-worker one-time exchange, scoped cookie, expiry, revocation, redaction, Bangla, private headers',flush=True)

    preview = issue()
    subprocess.run(['node','tests/staff-preview.cjs'],input=json.dumps({'label':'tracking','url':preview}),text=True,check=True)
    print('PASS clean browser URL, desktop and mobile timeline screenshots, no horizontal overflow',flush=True)
    owner, _ = login('buyer')
    other, otherjar = login('other')
    assert guessed.replace('&','&amp;') in page(owner,ids['account'])[1], 'My Account tracking action missing'
    assert 'Status only.' in page(owner,guessed)[1]
    assert 'Awaiting courier booking' in page(owner,route+'?order='+str(ids['unbooked']))[1]
    assert 'Order cancelled' in page(owner,route+'?order='+str(ids['cancelled']))[1]
    fixture('returned')
    assert 'Returned' in page(owner,guessed)[1] and 'Code unavailable' in page(owner,guessed)[1]
    fixture('stale')
    assert denied in page(other,guessed)[1] and fixture('wake-count')=='0'
    for _ in range(2):
        assert 'over 24 hours old' in page(owner,guessed)[1]
    assert fixture('wake-count')=='1', 'Authorized stale reads should coalesce'
    print('PASS unauthorized view queued nothing and two authorized stale views queued one worker',flush=True)
    assert denied in page(other,guessed)[1] and denied in page(guest,guessed)[1]
    assert page(other,guessed)[1].split('role="alert">')[1].split('</p>')[0]==page(other,route+'?order=888888')[1].split('role="alert">')[1].split('</p>')[0]
    link = issue()
    assert 'id="parcel-code"' in exchange(session,link)[1]
    for c in jar:
        if c.name=='sbd_private_tracking': otherjar.set_cookie(c)
    assert 'id="parcel-code"' not in page(other,route)[1]
    fixture('reassign')
    assert denied in page(session,route)[1]
    print('PASS account order list, ownership, alternate account, guest reassignment, stale, unbooked, cancelled and status-only snapshots',flush=True)
    for _ in range(21):
        code,_,_=exchange(guest,'invalid')
        if code==429: break
    assert code==429 and fixture('ledger')=='4'
    print('PASS throttled requests and three test bookings plus one unchanged historical receipt after all tracking reads',flush=True)
finally:
    for server in servers:
        server.terminate()
        server.wait()
