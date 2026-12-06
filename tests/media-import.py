"""Exercise the normal downloader with synthetic image bytes and no external transport."""
from concurrent.futures import ThreadPoolExecutor
from contextlib import closing
import csv
import hashlib
import importlib.util
import io
from pathlib import Path
import sqlite3
import sys
import tempfile
from unittest.mock import patch
from PIL import Image

script = Path(__file__).resolve().parents[1] / 'scripts/import-catalog-images.py'
spec = importlib.util.spec_from_file_location('stockify_media_fixture', script)
importer = importlib.util.module_from_spec(spec)
spec.loader.exec_module(importer)

stream = io.BytesIO()
Image.new('RGB',(80,120),'orange').save(stream,format='PNG')
class Reply(io.BytesIO):
    status = 200
class OfflineConnection:
    def __init__(self,*args,**kwargs): pass
    def request(self,*args,**kwargs): pass
    def getresponse(self): return Reply(stream.getvalue())

urls = ['https://accessoriesvandar.com/wp-content/uploads/fixture%d.png' % n for n in range(8)]
with tempfile.TemporaryDirectory() as temp:
    root=Path(temp)
    importer.WORK=root/'work'
    importer.UPLOADS=root/'uploads'
    manifest=root/'products.csv'
    with manifest.open('w',encoding='utf-8',newline='') as f:
        writer=csv.writer(f)
        writer.writerow(['Images'])
        writer.writerows([[url] for url in urls])
    with patch.object(sys,'argv',[str(script),str(manifest),'--used','94','--quota','100']), patch.object(importer,'fetch',side_effect=AssertionError('Unexpected fetch')):
        try: importer.main()
        except SystemExit as failure: assert failure.code==2
        else: raise AssertionError('quota guard allowed over-budget import')
    assert not importer.UPLOADS.exists()
    with patch.object(importer.http.client,'HTTPSConnection',OfflineConnection):
        with ThreadPoolExecutor(4) as workers:
            results=list(workers.map(importer.fetch,urls))
        assert all(r[1]=='ok' for r in results) and len({r[2] for r in results})==1
        file=importer.UPLOADS/results[0][2]
        assert file.stem==hashlib.sha256(file.read_bytes()).hexdigest()
        assert list(importer.UPLOADS.rglob('*.webp'))==[file] and not list(importer.UPLOADS.rglob('*.tmp'))
        with patch.object(sys,'argv',[str(script),str(manifest),'--limit','2']): importer.main()
    with closing(sqlite3.connect(importer.WORK/'images.sqlite3')) as db:
        assert db.execute("SELECT COUNT(*),COUNT(DISTINCT file) FROM images WHERE status='ok'").fetchone()==(2,1)
print('PASS quota stopped before fetch, overlapping workers reused one SHA-256 file, limited import retained both source references.')
