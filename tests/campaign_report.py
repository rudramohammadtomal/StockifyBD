"""Read the actual staff dashboard after consented and unconsented COD checkout."""
from decimal import Decimal
from html.parser import HTMLParser
import http.client
import json
import socket
from urllib.parse import urlsplit
from urllib.request import Request
import re
import subprocess

from staff_http import base, login, page, root


class CampaignTable(HTMLParser):
    def __init__(self, body):
        super().__init__()
        self.inside = False
        self.cells = None
        self.cell = None
        self.rows = {}
        self.feed(body)
        self.close()

    def handle_starttag(self, tag, attrs):
        if tag == "table" and dict(attrs).get("id") == "sbd-campaign-totals":
            self.inside = True
        elif self.inside and tag == "tr":
            self.cells = []
        elif self.inside and tag in ("td", "th"):
            self.cell = []

    def handle_data(self, text):
        if self.cell is not None:
            self.cell.append(text)

    def handle_endtag(self, tag):
        if not self.inside:
            return
        if tag in ("td", "th") and self.cell is not None:
            self.cells.append("".join(self.cell).strip())
            self.cell = None
        elif tag == "tr" and self.cells and not self.cells[0].startswith("Campaign"):
            label, placed, value, confirmed, confirmed_value = self.cells
            def money(text):
                return Decimal(re.search(r"[\d,.]+", text)[0].replace(",", ""))
            assert label not in self.rows
            self.rows[label] = (int(placed), money(value), int(confirmed), money(confirmed_value))
        elif tag == "table":
            self.inside = False


def verify_proxy_access(binary, url, reporting, support, expected):
    from cache_proxy import proxy

    with socket.socket() as listener:
        listener.bind(('127.0.0.1', 0))
        port = listener.getsockname()[1]
    origin = urlsplit(url)
    with proxy(binary.resolve(strict=True), origin.port, listen_port=port):
        # Use the same URL for all four requests. Inspect the first guest response before redirects.
        for visitor, jar, status in [('reporting', reporting, 200), ('support', support, 403),
                                     ('guest', None, 302), ('reporting', reporting, 200)]:
            request = Request(url)
            if jar is not None:
                jar.add_cookie_header(request)
            conn = http.client.HTTPConnection('127.0.0.1', port, timeout=30)
            try:
                conn.request('GET', request.selector, headers=dict(request.header_items()))
                response = conn.getresponse()
                body = response.read().decode()
                assert response.getheader('X-Stockify-Test-Proxy') == 'yes', visitor
                assert response.status == status, (visitor, response.status)
                directives = {item.strip().lower() for item in response.getheader('Cache-Control','').split(',')}
                assert {'private', 'no-store'} <= directives, (visitor, directives)
                if visitor == 'reporting':
                    assert CampaignTable(body).rows == expected
                else:
                    assert 'sbd-campaign-totals' not in body and 'fixture / social / latest' not in body
                if visitor == 'guest':
                    assert urlsplit(response.getheader('Location','')).path == '/wp-login.php'
            finally:
                conn.close()
    print('PASS Nginx returned private, no-store responses for reporting, support and guest visits to the populated campaign report', flush=True)


def verify_campaign_orders(wp, client, touch, choice, place, proxy_binary=None):
    url = base + "/wp-admin/index.php?page=sbd-campaign-orders"
    def fixture(*args):
        return wp("eval-file", "tests/campaign-report-fixture.php", *map(str, args))
    def get_rows(op, suffix=""):
        with op.open(url + suffix, timeout=30) as response:
            assert response.status == 200 and response.geturl().startswith(url)
            assert "no-store" in response.headers["Cache-Control"]
            body = response.read().decode()
        assert "<h1>Campaign orders</h1>" in body
        return CampaignTable(body).rows
    def order_id(receipt):
        return int(re.search(r"order-received(?:/|=)(\d+)", receipt)[1])

    fixture("roles")
    admin, _ = login("campaign_administrator")
    get_rows(admin)
    fixture("check-upgrade")
    staff, jar = login("campaign_sbd_reporting")
    content, _ = login("campaign_sbd_content")
    support, support_jar = login("campaign_sbd_support")
    assert get_rows(staff) == get_rows(content) == {}
    code, body, destination = page(support, url)
    assert code == 403 and "sbd-campaign-totals" not in body
    code, body, destination = page(client()[0], url)
    assert "wp-login.php" in destination and "sbd-campaign-totals" not in body

    off = client()
    place(off)
    assert get_rows(staff) == {}
    buyer = client()
    choice(buyer, "allow")
    touch(buyer, "first")
    touch(buyer, "latest")
    source_order = order_id(place(buyer))
    assert get_rows(staff) == {"fixture / social / latest": (1, 1070, 0, 0)}
    # A second client on the same campaign tests aggregation across independent grants.
    other = client()
    choice(other, "allow")
    touch(other, "latest")
    other_order = order_id(place(other))
    unassigned = client()
    choice(unassigned, "allow")
    place(unassigned)
    fixture("confirm", source_order)
    last = {"fixture / social / latest": (2, 2140, 1, 1020), "No recognized campaign": (1, 1070, 0, 0)}
    first = {"fixture / social / first": (1, 1070, 1, 1020), "fixture / social / latest": (1, 1070, 0, 0),
             "No recognized campaign": (1, 1070, 0, 0)}
    assert get_rows(staff) == get_rows(content, "&touch=last") == last
    assert get_rows(staff, "&touch=first") == first
    assert get_rows(staff, "&touch=unexpected") == last
    if proxy_binary:
        verify_proxy_access(proxy_binary, url, jar, support_jar, last)

    cookies = [{"name":c.name, "value":c.value, "url":base+c.path} for c in jar]
    subprocess.run(["node","tests/staff-preview.cjs","--campaign-orders"], cwd=root, check=True, timeout=60,
                   input=json.dumps({"url":url,"cookies":cookies}), text=True)

    fixture("expire", other_order)
    assert get_rows(staff)["fixture / social / latest"] == (1, 1070, 1, 1020)
    choice(buyer, "off")
    assert get_rows(staff) == {"No recognized campaign": (1, 1070, 0, 0)}
    choice(unassigned, "off")
    assert get_rows(staff) == {}
    print("PASS campaign role upgrade, private staff HTTP access, first/last touch, unassigned and denied orders, "
          "BDT 2,140 placed / 1,020 confirmed, expiry and withdrawal", flush=True)
