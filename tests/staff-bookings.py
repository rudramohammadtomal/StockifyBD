"""Exercise staff booking forms over HTTP against a marked, synthetic HPOS store."""
import concurrent.futures
import contextlib
import json
import os
import subprocess
import time
import urllib.parse
from html.parser import HTMLParser

from staff_http import base, desk, login, page, php, post, root, site

if (site.parent / "fixture-marker").read_text().strip() != "stockifybd-wc002-offline-v1":
    raise SystemExit("Refusing to run outside the disposable HPOS lab.")


def wp(*args, status=0):
    result = subprocess.run([php, root / ".local/wp-cli.phar", f"--path={site}", *args],
                            cwd=root, capture_output=True, text=True, timeout=100)
    if result.returncode != status:
        raise AssertionError((args[0], result.returncode, result.stderr[-700:]))
    return result.stdout.strip()


def phase(*args, status=0):
    return wp("eval-file", "tests/booking-fixture.php", *args, status=status)


class Fields(HTMLParser):
    def __init__(self, html):
        super().__init__()
        self.values = {}
        self.feed(html)

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == "input" and attrs.get("type") == "hidden" and "name" in attrs:
            name, value = attrs["name"], attrs.get("value", "")
            if name.endswith("[]"):
                self.values.setdefault(name, []).append(value)
            else:
                self.values[name] = value


def form(html, action):
    import re
    for markup in re.findall(r"<form\b[^>]*>.*?</form>", html, re.S):
        values = Fields(markup).values
        if values.get("action") == action:
            return values
    raise AssertionError("Missing staff form: " + action)


# Rehearse upgrading the actual archived WC-009 installer on a fresh fixture.
base_commit = "111470f406d2a91e9cebdcbf6db095b30ce97602"
for filename in ("provider.php", "storage.php"):
    code = subprocess.check_output(["git", "show", f"{base_commit}:wordpress/wp-content/plugins/stockifybd-courier/{filename}"], cwd=root)
    (site.parent / ("wc009-" + filename)).write_bytes(code)
wp("--skip-plugins=stockifybd-courier", "eval",
   "require dirname(ABSPATH).'/wc009-provider.php'; require dirname(ABSPATH).'/wc009-storage.php'; StockifyBD\\Courier\\install_schema();")
phase("legacy")
wp("stockifybd", "courier", "install")
ids = json.loads(phase("seed"))

preview = base + "/wp-admin/admin.php?page=sbd-courier"
confirm = "sbd_submit_mock_bookings"
lookup = "sbd_check_mock_booking"
other_post = post.replace(":8896", ":8897")


def select(opener, *names):
    result, html, _ = page(opener, preview, {"orders[]": [ids[n] for n in names]})
    assert result == 200
    return form(html, confirm)


def receipt_check(opener, name):
    code, html, _ = page(opener, preview + "&order=" + str(ids[name]))
    assert code == 200
    return page(opener, post, form(html, lookup))


with contextlib.ExitStack() as stack:
    servers = []
    for port in (8896, 8897):
        server = subprocess.Popen([php, "-S", f"127.0.0.1:{port}", "-t", site],
                                  stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        servers.append(server)
        stack.callback(server.wait)
        stack.callback(server.terminate)
    time.sleep(1)
    assert all(server.poll() is None for server in servers), "Two free loopback ports are required"
    staff, _ = login("sbd_fulfillment")
    second, _ = login("sbd_fulfillment")
    support, _ = login("sbd_support")
    reporting, _ = login("sbd_reporting")
    desk_html = page(staff, desk)[1]
    assert f'formaction="{preview}"' in desk_html and "Preview selected mock bookings" in desk_html
    desk_fields = form(desk_html, "sbd_staff_order")
    desk_fields["orders[]"] = [str(ids["single"])]
    assert "Fixture lane" in page(staff, preview, desk_fields)[1]
    assert "Review mock courier booking" in page(staff, desk + "&order=" + str(ids["single"]))[1]
    for restricted in (support, reporting):
        assert "Preview selected mock bookings" not in page(restricted, desk)[1]
        assert page(restricted, preview)[0] == 403
    single_html = page(staff, preview + "&order=" + str(ids["single"]))[1]
    assert "Fixture lane" in single_html and "নমুনা এলাকা" in single_html and "1,070.25" in single_html
    refresh = form(single_html, 'sbd_wake_mock_tracking')
    assert 'Mock tracking health' in single_html
    assert page(support,post,refresh)[0]==403
    assert page(staff,post,dict(refresh,_wpnonce='invalid'))[0]==403
    assert page(staff,post,refresh)[0]==200
    single = form(single_html, confirm)
    assert page(staff, post, dict(single, booking_nonce="invalid"))[0] == 403
    assert page(support, post, single)[0] == 403
    assert page(staff, preview, {"orders[]": list(range(1, 27))})[0] == 400

    stale = select(staff, "stale")
    phase("edit", "stale")
    assert "Preview the current" in page(staff, post, stale)[1]
    tampered = select(staff, "single")
    tampered["orders[]"] = [str(ids["omitted"])]
    assert "Preview the current" in page(staff, post, tampered)[1]

    names = ["single","bulk","timeout","unknown","status_only","rejected","unmarked","unpacked","stale_worker","crash_before","crash_after"]
    bulk = select(second, *names)
    with concurrent.futures.ThreadPoolExecutor(2) as pool:
        one = pool.submit(page, staff, post, single)
        many = pool.submit(page, second, other_post, bulk)
        assert one.result()[0] == 200
        code, result, results_url = many.result()
    assert code == 200 and "Queued" in result and "Skipped" in result
    duplicate_bulk = select(staff, *names)
    duplicate_single = select(second, "single")
    for left, right in ((duplicate_bulk, bulk), (single, duplicate_single)):
        with concurrent.futures.ThreadPoolExecutor(2) as pool:
            first = pool.submit(page, staff, post, left)
            duplicate = pool.submit(page, second, other_post, right)
            assert first.result()[0] == duplicate.result()[0] == 200
    phase("edit", "stale_worker")
    phase("crash", "crash_before", status=72)
    phase("crash", "crash_after", status=72)
    print("PASS role-scoped previews, approval binding, simultaneous single/bulk submissions and hard worker exits", flush=True)
    code, html, _ = receipt_check(staff, "crash_after")
    assert code == 200 and "Booked in mock" in html
    code, html, _ = receipt_check(staff, "crash_before")
    assert code == 200 and "Unclear" in html

    wp("action-scheduler", "run", "--hooks=stockifybd_process_mock_shipment", "--batch-size=25", "--batches=1")
    current = page(second, results_url)[1]
    for expected in ("Booked in mock", "Failed", "Skipped", "Unclear"):
        assert expected in current, expected
    for name in ("unknown", "status_only"):
        for _ in range(2):
            assert "Unclear" in receipt_check(staff, name)[1]
    # Replaying the original staff form after success, refusal or uncertainty cannot dispatch it again.
    assert page(second, other_post, bulk)[0] == 200
    wp("action-scheduler", "run", "--hooks=stockifybd_process_mock_shipment", "--batch-size=25", "--batches=1")
    print(phase("verify"), flush=True)
