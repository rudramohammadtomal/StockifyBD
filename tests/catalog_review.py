"""Verify the private correction report against the feed and the published Woo catalog."""
from collections import Counter
from html.parser import HTMLParser
from pathlib import Path
import re
import sqlite3
from urllib.parse import parse_qs, urlsplit
import xml.etree.ElementTree as ET


class Report(HTMLParser):
    def __init__(self, path):
        super().__init__()
        self.rows = {}
        self.edit_ids = {}
        self.brand_hints = set()
        self.current_id = None
        self.text = path.read_text(encoding="utf-8")
        self.feed(self.text)
        self.close()
        self.counts = Counter(self.rows.values())

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == "tr" and "data-product" in attrs:
            product_id = int(attrs["data-product"])
            assert product_id > 0 and product_id not in self.rows
            self.rows[product_id] = attrs["data-issue"]
            self.current_id = product_id
            if "data-brand-hint" in attrs:
                self.brand_hints.add(product_id)
        if tag == "a" and self.current_id is not None:
            url = urlsplit(attrs["href"])
            assert url.hostname in ("127.0.0.1", "localhost", "::1") and url.path.endswith("/wp-admin/post.php")
            query = parse_qs(url.query)
            assert set(query) == {"post", "action"} and query["action"] == ["edit"]
            assert self.current_id not in self.edit_ids
            self.edit_ids[self.current_id] = int(query["post"][0])

    def handle_endtag(self, tag):
        if tag == "tr":
            self.current_id = None


def verify_local():
    root = Path(__file__).resolve().parents[1] / ".local"
    database, = (root / "db").rglob(".ht.sqlite")
    with sqlite3.connect(database.resolve().as_uri() + "?mode=ro", uri=True) as db:
        prefix, = [name[:-7] for name, in db.execute("SELECT name FROM sqlite_master WHERE type='table'")
                   if name.endswith("_options") and re.fullmatch(r"\w+", name)]
        home, = db.execute(f"SELECT option_value FROM {prefix}options WHERE option_name='home'").fetchone()
        assert home == "http://127.0.0.1:8895"
        listings = dict(db.execute(f"""SELECT ID, CASE post_type WHEN 'product_variation' THEN post_parent ELSE ID END
            FROM {prefix}posts WHERE post_status='publish' AND post_type IN ('product','product_variation')"""))
        groups = {i for i, in db.execute(f"""SELECT p.ID FROM {prefix}posts p
            JOIN {prefix}term_relationships r ON p.ID=r.object_id
            JOIN {prefix}term_taxonomy tt ON tt.term_taxonomy_id=r.term_taxonomy_id
            JOIN {prefix}terms t ON t.term_id=tt.term_id WHERE p.post_type='product' AND p.post_status='publish'
            AND tt.taxonomy='product_type' AND t.slug='variable'""")}
    report = Report(root / "feeds/stockifybd-catalog-review.html")
    offers = set()
    for _, item in ET.iterparse(root / "feeds/stockifybd-catalog.xml"):
        if item.tag == "item":
            offer = int(item.findtext("{*}id"))
            assert offer not in offers
            offers.add(offer)
            item.clear()
    assert not (offers & report.rows.keys() or offers & groups or groups & report.rows.keys())
    assert offers | report.rows.keys() | groups == listings.keys()
    assert report.edit_ids == {i: listings[i] for i in report.rows}
    print(f"PASS {len(listings)} published records: {len(offers)} offers, {len(report.rows)} exclusions, "
          f"{len(groups)} group parents; every excluded row has the correct editor.")
    print(dict(report.counts))


if __name__ == "__main__":
    verify_local()
