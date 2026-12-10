"""Check saved Woo brand descriptions through the existing loopback preview."""
import json
import subprocess
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import urlsplit
from urllib.request import HTTPRedirectHandler, build_opener

root = Path(__file__).resolve().parents[1]
origin = 'http://127.0.0.1:8895'
export = """
if (wp_get_environment_type() !== 'local' || home_url() !== 'http://127.0.0.1:8895') WP_CLI::error('Local preview required.');
$rows = [];
foreach (get_terms(['taxonomy'=>'product_brand','hide_empty'=>true]) as $term) {
    $rows[] = [$term->slug, get_term_link($term), $term->description];
}
echo wp_json_encode($rows);
"""
class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, *args):
        raise AssertionError('Brand URL unexpectedly redirects')

class Archive(HTMLParser):
    def __init__(self):
        super().__init__()
        self.guides = []
        self.depth = 0
        self.meta = {}
        self.canonicals = []
        self.headings = 0
        self.languages = ['en']
        self.unmarked_bangla = []
    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag in ('p', 'span'):
            self.languages.append(attrs.get('lang', self.languages[-1]))
        if tag == 'h1':
            self.headings += 1
        elif tag == 'link' and attrs.get('rel') == 'canonical':
            self.canonicals.append(attrs.get('href'))
        elif tag == 'meta' and 'name' in attrs:
            self.meta[attrs['name']] = attrs.get('content', '')
        elif tag == 'div':
            if self.depth:
                self.depth += 1
            elif 'term-description' in attrs.get('class','').split():
                self.guides.append([])
                self.depth = 1
    def handle_endtag(self, tag):
        if tag in ('p', 'span') and len(self.languages) > 1:
            self.languages.pop()
        if tag == 'div' and self.depth:
            self.depth -= 1
    def handle_data(self, data):
        if self.depth:
            self.guides[-1].append(data)
            if any('\u0980' <= c <= '\u09ff' for c in data) and self.languages[-1] != 'bn':
                self.unmarked_bangla.append(data)

def plain(text):
    return ' '.join(text.split())

terms = json.loads(subprocess.check_output([root/'.local/php/php.exe',root/'.local/wp-cli.phar',
    '--path=wordpress','eval',export],cwd=root,encoding='utf8'))
opener = build_opener(NoRedirect)
assert terms, 'No brand pages found'
for slug, url, description in terms:
    parsed = urlsplit(url)
    assert parsed.scheme+'://'+parsed.netloc == origin and parsed.path.startswith('/brand/'), url
    with opener.open(url,timeout=40) as response:
        assert response.status == 200 and 'noindex' in response.headers.get('X-Robots-Tag',''), slug
        page = Archive()
        page.feed(response.read().decode('utf8'))
    assert len(page.guides) == 1 and page.headings == 1, slug
    visible = plain(' '.join(page.guides[0]))
    assert visible and visible == plain(description), slug+' guide differs from WordPress'
    assert not page.unmarked_bangla, slug+' unmarked Bangla'
    assert any('\u0980' <= c <= '\u09ff' for c in visible), slug+' missing Bangla'
    assert page.canonicals == [url] and page.meta.get('description'), slug
print(f'PASS {len(terms)} WordPress brand archives, bilingual descriptions, single H1, canonical URLs and local noindex')
