"""Prepare only the two reviewed source-store photos, keeping copies outside Git."""
import argparse
import hashlib
import importlib.util
import json
import shutil
import tempfile
from pathlib import Path

scripts = Path(__file__).resolve().parent
root = scripts.parent
parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('--download', action='store_true', help='fetch missing approved files from the source store')
args = parser.parse_args()
cache = root / '.local/wc035-followup/previews'
catalog = root / 'wordpress/wp-content/uploads/catalog'

def verified(file, digest):
    return file.is_file() and hashlib.sha256(file.read_bytes()).hexdigest() == digest

for photo in json.loads((scripts/'local-catalog-photo-corrections.json').read_text(encoding='utf8')):
    if 'url' not in photo:
        continue
    digest = photo['sha256']
    relative = Path(digest[:2], digest+'.webp')
    target = catalog / relative
    if target.exists():
        if not verified(target, digest):
            raise ValueError(f'Unexpected existing content at {relative}')
        continue
    if not verified(cache/relative, digest) and args.download:
        spec = importlib.util.spec_from_file_location('catalog_images', scripts/'import-catalog-images.py')
        importer = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(importer)
        importer.UPLOADS = cache
        _, status, file, _, _ = importer.fetch(photo['url'])
        if status != 'ok' or Path(file) != relative:
            raise ValueError(f'Source asset has changed. Review target {photo["target"]} again.')
    if not verified(cache/relative, digest):
        raise ValueError(f'Missing reviewed photo for {photo["target"]}. Use --download or restore the verified WebP.')
    target.parent.mkdir(parents=True, exist_ok=True)
    # Publish the complete asset atomically without replacing a concurrent import.
    with tempfile.NamedTemporaryFile(dir=target.parent, delete=False) as tmp:
        with (cache/relative).open('rb') as source:
            shutil.copyfileobj(source, tmp)
    temporary = Path(tmp.name)
    try:
        if not verified(temporary, digest):
            raise ValueError('File changed during copy.')
        try:
            target.hardlink_to(temporary)
        except FileExistsError:
            if not verified(target, digest):
                raise ValueError('Existing file differs from the reviewed content.')
    finally:
        temporary.unlink()
    print(f'Prepared verified image for export {photo["target"]}')
