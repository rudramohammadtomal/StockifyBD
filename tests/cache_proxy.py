"""Put the disposable WooCommerce store behind the proposed Nginx cache configuration."""
from contextlib import contextmanager
import hashlib
import http.client
from pathlib import Path
import socket
import subprocess
import tempfile
import time

from staff_http import root, site

@contextmanager
def proxy(binary,backend_port,listen_port=8896):
    if not (site.parent/'fixture-marker').is_file():
        raise RuntimeError('Disposable WooCommerce site required.')
    with tempfile.TemporaryDirectory(prefix='nginx-cache-',dir=site.parent) as folder:
        work=Path(folder).resolve()
        if work.parent!=site.parent.resolve(): raise RuntimeError('Unexpected Nginx work path.')
        (work/'logs').mkdir()
        (work/'temp').mkdir()
        config=work/'fixture.conf'
        config.write_text(f'''daemon off;
master_process off;
events {{}}
http {{
    proxy_cache_path temp/cache keys_zone=store:1m;
    proxy_cache store;
    server {{
        listen 127.0.0.1:{listen_port};
        root "{site.as_posix()}";
        include "{(root/'docs/store-cache.nginx.conf').as_posix()}";
        location / {{
            add_header X-Stockify-Test-Proxy yes always;
            proxy_pass http://127.0.0.1:{backend_port};
            proxy_set_header Host 127.0.0.1:8896;
            proxy_redirect off;
        }}
    }}
}}''',encoding='utf-8')
        args=[binary,'-p',work.as_posix()+'/', '-c',config.as_posix()]
        process=subprocess.Popen(args,cwd=work,creationflags=getattr(subprocess,'CREATE_NO_WINDOW',0))
        try:
            for _ in range(100):
                if process.poll() is not None:
                    raise RuntimeError((work/'logs/error.log').read_text(errors='replace'))
                try:
                    with socket.create_connection(('127.0.0.1',listen_port),timeout=.2): break
                except OSError: time.sleep(.05)
            else: raise RuntimeError('Local proxy did not start.')
            yield
        finally:
            if process.poll() is None: process.terminate()
            process.wait(timeout=10)

def verify_photo():
    # A synthetic file with a real WebP payload and the same content-addressed path as imports.
    import base64
    data=base64.b64decode('UklGRiIAAABXRUJQVlA4IBYAAAAwAQCdASoBAAEADsD+JaQAA3AAAAAA')
    digest=hashlib.sha256(data).hexdigest()
    name=f'wp-content/uploads/catalog/{digest[:2]}/{digest}.webp'
    photo=site/name
    photo.parent.mkdir(parents=True,exist_ok=True)
    photo.write_bytes(data)
    conn=http.client.HTTPConnection('127.0.0.1',8896,timeout=10)
    try:
        conn.request('GET','/'+name)
        response=conn.getresponse()
        etag=response.getheader('ETag')
        assert response.status==200 and response.read()==data and etag
        assert response.getheader('Content-Type')=='image/webp'
        assert 'immutable' in response.getheader('Cache-Control','')
        conn.request('GET','/'+name,headers={'If-None-Match':etag})
        response=conn.getresponse()
        assert response.status==304 and response.read()==b''
        print('PASS Nginx served the content-addressed photo directly and returned 304 on conditional reuse',flush=True)
    finally:
        conn.close()
