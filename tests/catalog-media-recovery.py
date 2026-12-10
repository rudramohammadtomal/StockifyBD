"""Rehearse restoration of the imported catalog WebP collection in a private temporary directory."""
import argparse
import hashlib
from pathlib import Path
import re
import shutil
import sqlite3
import tempfile
import time
from zipfile import ZipFile, ZIP_STORED

root = Path(__file__).resolve().parents[1]
private = root / '.local'
media = root / 'wordpress/wp-content/uploads/catalog'
ledger = private / 'catalog-import/images.sqlite3'

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--encrypted', action='store_true', help='Restore from a locally encrypted copy of the archive.')
    options = parser.parse_args()
    with sqlite3.connect(ledger.resolve().as_uri() + '?mode=ro', uri=True) as db:
        files = [name for name, in db.execute("SELECT DISTINCT file FROM images WHERE status='ok' ORDER BY file")]
    if not files:
        raise RuntimeError('No imported catalog images in the local manifest.')
    total = 0
    for name in files:
        match = re.fullmatch(r'([0-9a-f]{2})/([0-9a-f]{64})\.webp', name)
        if not match or not match[2].startswith(match[1]):
            raise ValueError('Unexpected catalog image path in manifest.')
        source = media / name
        if source.resolve() != source or not source.is_file():
            raise ValueError('A source image is missing or resolves outside its expected path.')
        total += source.stat().st_size
    copies = 8 if options.encrypted else 2
    if shutil.disk_usage(private).free < copies * (total + (len(files) + 1) * 8192):
        raise RuntimeError('Insufficient free space for a private archive and independent restore.')
    # TemporaryDirectory allocates this run's directory. The original uploads stay read-only.
    with tempfile.TemporaryDirectory(prefix='wc023-media-',dir=private) as temp:
        lab = Path(temp).resolve()
        if lab.parent != private or not lab.name.startswith('wc023-media-'):
            raise RuntimeError('Unexpected recovery location.')
        (lab / 'fixture-marker').write_text('stockifybd-wc023-media-v1')
        backup = lab / 'backup'
        backup.mkdir()
        archive = backup / 'catalog.zip'
        start = time.monotonic()
        with ZipFile(archive,'x',ZIP_STORED) as package:
            for name in files:
                package.write(media / name,name)
        archived = time.monotonic()
        if options.encrypted:
            from encrypted_recovery import encrypted_handoff
            archive = encrypted_handoff(lab, backup) / 'catalog.zip'
        retrieved = time.monotonic()
        target = lab / 'restored-catalog'
        target.mkdir()
        with ZipFile(archive) as package:
            if sorted(package.namelist()) != files:
                raise ValueError('Restored image inventory differs from the source manifest.')
            for name in files:
                dest = target / name
                dest.parent.mkdir(exist_ok=True)
                with package.open(name) as payload, dest.open('xb') as out:
                    shutil.copyfileobj(payload,out)
                with dest.open('rb') as stream:
                    if hashlib.file_digest(stream,'sha256').hexdigest() != dest.stem:
                        raise ValueError('A restored image differs from the original import digest.')
        print(f'PASS {len(files)} restored catalog images, {total} source bytes, {archive.stat().st_size} archive bytes; '
              f'backup {archived-start:.1f}s, archive handoff {retrieved-archived:.1f}s, '
              f'restore and verify {time.monotonic()-retrieved:.1f}s', flush=True)

if __name__ == '__main__':
    main()
