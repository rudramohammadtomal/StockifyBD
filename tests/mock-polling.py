"""Disposable HPOS only. Rehearse v3 -> v4 and exercise the installed scheduler and independent workers."""
import concurrent.futures
import json
import os
from pathlib import Path
import subprocess
import time

root = Path(__file__).resolve().parents[1]
site = Path(os.environ['SBD_LAB_SITE']).resolve()
assert site.parent.parent == root/'.local' and site.parent.name.startswith('hpos-')
assert (site.parent/'fixture-marker').read_text().strip() == 'stockifybd-wc002-offline-v1'


def wp(*args):
    return subprocess.check_output([root/'.local/wc-lab/php/php.exe',root/'.local/wp-cli.phar','--path='+str(site),*args],
                                   cwd=root,text=True,timeout=120).strip()


def phase(name):
    return wp('eval-file','tests/polling-fixture.php',name)


for name in ['provider.php','storage.php']:
    src = subprocess.check_output(['git','show','c094b7560e31ebba576c39423d83a3c32acafa0d:wordpress/wp-content/plugins/stockifybd-courier/'+name],cwd=root)
    (site.parent/('wc011-'+name)).write_bytes(src)
wp('--skip-plugins=stockifybd-courier','eval-file','tests/polling-fixture.php','v3')
wp('stockifybd','courier','install')
wp('stockifybd','courier','install')
ids = json.loads(phase('seed'))
print('PASS actual WC-011 migration, preserved guest access, legacy observations and singleton polling schedule',flush=True)
wp('stockifybd','tracking','sample',str(ids['history']),'in_transit')
wp('stockifybd','tracking','sample',str(ids['status']),'hold')
phase('wake')
print(wp('action-scheduler','run','--hooks=stockifybd_mock_tracking_wake','--batch-size=1','--batches=1'),flush=True)
print(phase('first'),flush=True)
with concurrent.futures.ThreadPoolExecutor(2) as pool:
    holder = pool.submit(phase,'hold-lock')
    for _ in range(300):
        if (site.parent/'wc012-lock-ready').is_file():
            break
        time.sleep(.1)
    else:
        raise AssertionError('Account lock fixture did not become ready')
    try:
        wp('stockifybd','tracking','poll')
    finally:
        (site.parent/'wc012-release-lock').touch()
    holder.result()
    print(phase('locked'),flush=True)
    list(pool.map(lambda _:wp('stockifybd','tracking','poll'),range(2)))
print(phase('replay'),flush=True)
print(phase('failures'),flush=True)
print(phase('terminal'),flush=True)
print(phase('limits'),flush=True)
