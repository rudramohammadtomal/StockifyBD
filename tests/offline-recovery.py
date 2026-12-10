"""Restore a disposable HPOS store into a fresh database and WordPress directory."""
import argparse
import hashlib
import json
import os
from pathlib import Path
import re
import secrets
import subprocess
import time
from zipfile import ZipFile, ZIP_DEFLATED

root = Path(__file__).resolve().parents[1]
cache = root / '.local'
source = Path(os.environ['SBD_LAB_SITE']).resolve()
lab = source.parent
marker = 'stockifybd-wc002-offline-v1'
assert lab.parent == cache and re.fullmatch(r'hpos-[a-f0-9]{32}', lab.name)
assert source.name == 'wordpress' and (lab/'fixture-marker').read_text().strip() == marker
assert os.environ['SBD_LAB_PORT'].isdigit() and os.environ['SBD_LAB_DB_PASSWORD']
bin_dir = cache / 'mariadb-11.4.9-winx64/bin'
php = cache / 'wc-lab/php/php.exe'
sql_args = ['--no-defaults', '--host=127.0.0.1', '--port='+os.environ['SBD_LAB_PORT'], '--user=fixture']
sql_env = dict(os.environ, MYSQL_PWD=os.environ['SBD_LAB_DB_PASSWORD'])
source_db, target_db = 'stockifybd_hpos_fixture', 'stockifybd_recovery_fixture'

def wp(path, *args):
    return subprocess.check_output([php, cache/'wp-cli.phar', '--path='+str(path), *args],
                                   cwd=root, env=dict(os.environ, SBD_LAB_SITE=str(path)), text=True, timeout=600).strip()

def digest(path):
    with path.open('rb') as stream:
        return hashlib.file_digest(stream,'sha256').hexdigest()

def proof(path, mode):
    return json.loads(wp(path, 'eval-file', 'tests/recovery-fixture.php', mode))

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('--encrypted', action='store_true')
options = parser.parse_args()

assert not subprocess.check_output([bin_dir/'mariadb.exe', *sql_args, '-N', target_db, '-e','SHOW TABLES'], env=sql_env).strip()
catalog_input = lab/'.local/catalog-import/products.csv'
catalog = json.loads(wp(source,'eval-file','tests/imported-catalog.php')) if catalog_input.is_file() else None
baseline = proof(source, 'seed')
backup = lab/'backup'
backup.mkdir()
dump = backup/'database.sql'
with dump.open('xb') as out:
    subprocess.run([bin_dir/'mariadb-dump.exe', *sql_args, '--single-transaction', '--quick',
                    '--skip-add-drop-table','--skip-lock-tables',source_db], env=sql_env, stdout=out, check=True)
# Model an order and an edit arriving on the source after its database snapshot.
late_id = int(wp(source, 'eval-file', 'tests/recovery-fixture.php', 'after-backup'))
after_cutoff = proof(source, 'verify-source')
if set(after_cutoff['order_ids']) - set(baseline['order_ids']) != {late_id}:
    raise RuntimeError('Expected exactly one later order on the source.')
changed = [key for key, row in after_cutoff['orders'].items() if row != baseline['orders'][key]]
if len(changed) != 1 or after_cutoff['orders'][changed[0]]['late_edit'] != 'post-backup':
    raise RuntimeError('Expected one later edit to an existing source order.')
assets = backup/'store.zip'
manifest = {}
with ZipFile(assets,'x',ZIP_DEFLATED) as package:
    project_plugins = sorted(p.relative_to(source/'wp-content').as_posix()
                             for p in (source/'wp-content/plugins').glob('stockifybd-*') if p.is_dir())
    for rel in [*project_plugins,'themes/stockifybd','mu-plugins','uploads']:
        base = source/'wp-content'/rel
        for file in sorted(base.rglob('*')):
            if file == source/'wp-content/mu-plugins/marketing-settings.php':
                # This switch belongs to the source fixture and deliberately rejects any restored DB.
                continue
            if file.is_file():
                name = file.relative_to(source).as_posix()
                manifest[name] = digest(file)
                package.write(file,name)
assert any(n.endswith('recovery-proof.txt') for n in manifest)
inventory = backup/'manifest.json'
inventory.write_text(json.dumps({'dump':digest(dump),'archive':digest(assets),'files':manifest}),encoding='utf-8')
started = time.monotonic()
if options.encrypted:
    from encrypted_recovery import encrypted_handoff
    recovered = encrypted_handoff(lab, backup)
    # The target always reads these recovered copies. The source snapshot remains intact.
    if subprocess.check_output([bin_dir/'mariadb.exe', *sql_args, '-N', target_db, '-e','SHOW TABLES'], env=sql_env).strip():
        raise RuntimeError('Destination changed before authenticated restore.')
    dump = recovered/'database.sql'
    assets = recovered/'store.zip'
    inventory = recovered/'manifest.json'
restored = lab/'restored'
restored.mkdir()
(restored/'fixture-marker').write_text(marker)
target = restored/'wordpress'
manifest = json.loads(inventory.read_text(encoding='utf-8'))
assert digest(dump)==manifest['dump'] and digest(assets)==manifest['archive']
# Core and Woo are rebuilt from the exact vendor packages checked by test-hpos.ps1.
subprocess.run(['tar.exe','-xf',cache/'wordpress.zip','-C',restored],check=True)
subprocess.run(['tar.exe','-xf',cache/'woocommerce.zip','-C',target/'wp-content/plugins'],check=True)
with ZipFile(assets) as package:
    assert set(package.namelist())==set(manifest['files'])
    for name,checksum in manifest['files'].items():
        file=(target/name).resolve()
        assert file.is_relative_to(target/'wp-content')
        package.extract(name,target)
        assert digest(file)==checksum
config=(root/'scripts/hpos-config.php').read_text()
assert config.count(source_db)==1 and config.count(':8896')==1
(target/'wp-config.php').write_text(config.replace(source_db,target_db).replace(':8896',':8897'),encoding='utf-8')
fresh = [f"define('{name}_{kind}', '{secrets.token_hex(48)}');" for name in ('AUTH','SECURE_AUTH','LOGGED_IN','NONCE') for kind in ('KEY','SALT')]
(restored/'keys.php').write_text("<?php\n"+'\n'.join(fresh),encoding='utf-8')
with dump.open('rb') as data:
    subprocess.run([bin_dir/'mariadb.exe',*sql_args,target_db],env=sql_env,stdin=data,check=True)
assert baseline==proof(target,'verify')
print(f'PASS restored {len(manifest["files"])} verified files, {dump.stat().st_size} SQL bytes, two HPOS orders and their mock ledgers in {time.monotonic()-started:.1f}s',flush=True)
# Execute exactly the harmless due cron hook. Courier and unrelated jobs stay paused.
hook = target/'wp-content/mu-plugins/recovery-heartbeat.php'
hook.write_text("<?php add_action('sbd_recovery_heartbeat',static function(){update_option('sbd_recovery_heartbeat_count',1+(int)get_option('sbd_recovery_heartbeat_count',0));});",encoding='utf-8')
wp(target,'cron','event','run','sbd_recovery_heartbeat')
assert wp(target,'option','get','sbd_recovery_heartbeat_count')=='1'
assert baseline==proof(target,'verify')
print('PASS restored scheduled heartbeat ran once; booked receipt, pending shipment, media and unpaid COD amounts match the source',flush=True)

if proof(source, 'verify-source') != after_cutoff:
    raise RuntimeError('Restore or cron activity changed the source store.')
print('PASS one post-backup order and one later order edit stayed on the source; the restore matched the cutoff and left its source untouched', flush=True)

print('PASS bilingual brand, product warranty, manufacturer reference and unmanaged inventory survived at cutoff; later brand edit stayed on the source',flush=True)

if 'campaign_access' in baseline:
    print('PASS all nine campaign role permissions matched the backup; the later content-role revocation stayed on the source', flush=True)

if catalog is not None:
    if json.loads(wp(target,'eval-file','tests/imported-catalog.php')) != catalog:
        raise RuntimeError('Full restored catalog differs from the original.')
    print(f"PASS all {catalog['mapped']} restored products and variations matched source IDs, Woo IDs, SKU, parents, prices, stock settings, names and both descriptions",flush=True)
