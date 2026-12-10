"""Download only an approved store's public product images. Resume from the private manifest."""
import argparse
import csv
import hashlib
import io
import json
import os
import sqlite3
import threading
import time
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
from urllib.parse import quote, urlsplit

import http.client
from PIL import Image, ImageOps

ROOT = Path(__file__).resolve().parents[1]
WORK = ROOT / '.local/catalog-import'
UPLOADS = ROOT / 'wordpress/wp-content/uploads/catalog'
local = threading.local()
MAX_BYTES = 30 * 1024 * 1024


def fetch(url):
    parts = urlsplit(url)
    if parts.scheme != 'https' or parts.netloc != 'accessoriesvandar.com' or not parts.path.startswith('/wp-content/uploads/') or parts.query or parts.fragment:
        return url, 'unsupported-url', '', 0, 0
    try:
        for attempt in range(3):
            if getattr(local, 'http', None) is None:
                local.http = http.client.HTTPSConnection(parts.hostname, timeout=20)
            try:
                local.http.request('GET', quote(parts.path, safe='/%'), headers={'User-Agent':'StockifyBD local catalog migration/1.0'})
                with local.http.getresponse() as response:
                    if response.status != 200:
                        local.http.close()
                        if response.status in (429, 502, 503, 504) and attempt < 2:
                            delay = response.getheader('Retry-After','')
                            time.sleep(min(120,int(delay)) if delay.isdecimal() else 3 ** (attempt + 1))
                            continue
                        return url, 'http-' + str(response.status), '', 0, 0
                    data = response.read(MAX_BYTES + 1)
                    if len(data) > MAX_BYTES:
                        local.http.close()
                        raise ValueError('oversize')
                break
            except (http.client.HTTPException, OSError):
                local.http.close()
                if attempt == 2:
                    raise
                time.sleep(attempt + 1)
        with Image.open(io.BytesIO(data)) as source:
            if source.width * source.height > 50_000_000 or source.format not in {'WEBP','JPEG','PNG','GIF','AVIF'}:
                raise ValueError('unsupported-image')
            picture = ImageOps.exif_transpose(source)
            picture.thumbnail((1600,1600),Image.Resampling.LANCZOS)
            picture = picture.convert('RGBA' if 'A' in picture.getbands() or 'transparency' in picture.info else 'RGB')
            encoded = io.BytesIO()
            picture.save(encoded, 'WEBP', quality=86, method=3)
            content = encoded.getvalue()
            digest = hashlib.sha256(content).hexdigest()
            relative = digest[:2] + '/' + digest + '.webp'
            target = UPLOADS / relative
            target.parent.mkdir(parents=True, exist_ok=True)
            if not target.exists():
                temp = target.with_suffix('.' + str(os.getpid()) + '.' + str(threading.get_ident()) + '.tmp')
                try:
                    temp.write_bytes(content)
                    # Publish a complete file without replacing a concurrent winner.
                    try:
                        if os.name == 'nt':
                            os.rename(temp,target)  # Windows refuses an existing destination.
                        else:
                            os.link(temp,target)
                    except (FileExistsError, PermissionError):
                        if not target.is_file() or hashlib.sha256(target.read_bytes()).hexdigest() != digest:
                            raise
                finally:
                    temp.unlink(missing_ok=True)
            return url, 'ok', relative, picture.width, picture.height
    except (http.client.HTTPException, OSError, ValueError, Image.DecompressionBombError) as exc:
        return url, type(exc).__name__, '', 0, 0


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('export', type=Path)
    parser.add_argument('--retry', action='store_true', help='Retry all previous failures, including missing URLs.')
    parser.add_argument('--retry-transient', action='store_true', help='Retry transport or decode failures, keeping permanent HTTP 404/410 results.')
    parser.add_argument('--limit', type=int, help='Process at most this many pending URLs.')
    parser.add_argument('--quota', type=int, help='Verified hosting volume entry limit.')
    parser.add_argument('--used', type=int, help='Current entry count on the same volume.')
    args = parser.parse_args()
    if (args.quota is None) != (args.used is None) or (args.quota is not None and (args.quota <= 0 or args.used < 0)):
        parser.error('Supply a positive quota and matching nonnegative used count together.')
    if args.limit is not None and args.limit < 1:
        parser.error('Choose a positive batch size.')
    csv.field_size_limit(50_000_000)
    with args.export.open(encoding='utf-8-sig', newline='') as stream:
        urls = dict.fromkeys(u.strip() for row in csv.DictReader(stream) for u in row['Images'].split(',') if u.strip())
    WORK.mkdir(parents=True, exist_ok=True)
    db = sqlite3.connect(WORK / 'images.sqlite3')
    try:
        db.execute('create table if not exists images(url text primary key, status text, file text, width integer, height integer)')
        done = {url for url, status, file in db.execute('select url,status,file from images') if
                (status == 'ok' and (UPLOADS / file).is_file()) or (status != 'ok' and not args.retry and (not args.retry_transient or status in {'http-404','http-410','unsupported-url'}))}
        pending = [url for url in urls if url not in done]
        pending = pending[:args.limit]
        if args.quota is not None and pending:
            # One normalized main per unique URL, at most 256 new hash shards and six worker temporaries.
            added = len(pending) + min(256, len(pending)) + min(6, len(pending)) + 4
            percent = 100 * (args.used + added) / args.quota
            if percent >= 95:
                parser.exit(2, 'Projected file usage reaches 95%; bulk download stopped before fetching any image.\n')
            if percent >= 70:
                print(f"{'Critical' if percent >= 85 else 'Warning'}: projected file usage {percent:.1f}%.")
        with ThreadPoolExecutor(6) as pool:
            for count, row in enumerate(pool.map(fetch, pending), 1):
                db.execute('insert or replace into images values(?,?,?,?,?)', row)
                if count % 50 == 0:
                    db.commit()
                if count % 500 == 0:
                    print(f'{count}/{len(pending)} processed', flush=True)
        db.commit()
        print(dict(db.execute('select status,count(*) from images group by status')), flush=True)
    finally:
        db.close()


if __name__ == '__main__':
    main()
