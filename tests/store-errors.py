"""Check the deployment snippet with an isolated, loopback-only nginx instance."""
import argparse
import http.client
from pathlib import Path
import socket
import subprocess
import tempfile
import time

root = Path(__file__).resolve().parents[1]
parser = argparse.ArgumentParser()
parser.add_argument("nginx", type=Path)
binary = parser.parse_args().nginx.resolve(strict=True)
codes = (403, 429, 500, 503)

with tempfile.TemporaryDirectory(prefix="stockify-errors-") as work:
    prefix = Path(work)
    (prefix / "logs").mkdir()
    (prefix / "temp").mkdir()
    with socket.socket() as sock:
        sock.bind(("127.0.0.1", 0))
        port = sock.getsockname()[1]
    routes = "\n".join(f"location = /test-{code} {{ return {code}; }}" for code in codes)
    conf = prefix / "fixture.conf"
    conf.write_text(
        f'daemon off; master_process off; events {{}} http {{ server {{ listen 127.0.0.1:{port}; '
        f'root "{(root / "wordpress").as_posix()}"; include "{(root / "docs/store-errors.nginx.conf").as_posix()}"; '
        f'{routes} }} }}', encoding="utf-8")
    proc = subprocess.Popen([str(binary), "-p", prefix.as_posix()+"/", "-c", conf.as_posix()],
                            cwd=prefix, creationflags=getattr(subprocess,"CREATE_NO_WINDOW",0))
    try:
        for _ in range(100):
            if proc.poll() is not None:
                raise RuntimeError((prefix / "logs/error.log").read_text(errors="replace"))
            try:
                with socket.create_connection(("127.0.0.1", port), timeout=.2):
                    break
            except OSError:
                time.sleep(.05)
        for code in codes:
            client = http.client.HTTPConnection("127.0.0.1",port,timeout=4)
            client.request("GET",f"/test-{code}")
            response = client.getresponse()
            assert response.status==code and response.getheader("Cache-Control")=="no-store"
            assert "noindex" in response.getheader("X-Robots-Tag","")
            assert f"{code} · StockifyBD" in response.read().decode()
            client.close()
            print(f"PASS branded HTTP {code} with no-store and noindex")
    finally:
        if proc.poll() is None:
            proc.terminate()
        proc.wait(timeout=10)
