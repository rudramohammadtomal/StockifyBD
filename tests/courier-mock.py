"""Exercise WC-009 via the installed plugin, independent WP processes and Woo's queue."""
import concurrent.futures
import json
import os
import subprocess
from pathlib import Path

root = Path(__file__).resolve().parents[1]
site = Path(os.environ["SBD_LAB_SITE"]).resolve()
if (site.parent.parent != root / ".local" or not site.parent.name.startswith("hpos-")
        or (site.parent / "fixture-marker").read_text().strip() != "stockifybd-wc002-offline-v1"):
    raise SystemExit("Disposable HPOS fixture required")


def wp(*args):
    command = [root / ".local/wc-lab/php/php.exe", root / ".local/wp-cli.phar", f"--path={site}", *args]
    return subprocess.run(command, cwd=root, check=True, stdout=subprocess.PIPE, text=True, timeout=90).stdout.strip()


def phase(name):
    return wp("eval-file", "tests/courier-fixture.php", name)


def queue(order_id, profile):
    return wp("stockifybd", "courier", "queue", str(order_id), f"--profile={profile}")


def twice(operation):
    with concurrent.futures.ThreadPoolExecutor(2) as pool:
        futures = [pool.submit(operation) for _ in range(2)]
        return [future.result() for future in futures]


ids = json.loads(phase("seed"))
wp("stockifybd", "courier", "install")
print(phase("checks"), flush=True)
queue(ids["history"], "history")
queue(ids["status"], "status")
receipts = twice(lambda: queue(ids["race"], "history"))
if receipts[0] != receipts[1]:
    raise AssertionError("Concurrent requests received different shipment IDs")
twice(lambda: phase("race"))
print("PASS concurrent queue requests and duplicate workers", flush=True)
# A fresh Woo install may still use the hybrid store. Its legacy side rejects a group
# present only in the new tables. The dedicated hook scopes this run on either store.
print(phase("pending"), flush=True)
print(wp("action-scheduler", "run", "--hooks=stockifybd_process_mock_shipment", "--batch-size=20", "--batches=1"), flush=True)
print(phase("verify"), flush=True)
wp("plugin", "deactivate", "stockifybd-courier")
wp("plugin", "activate", "stockifybd-courier")
wp("stockifybd", "courier", "install")
print(phase("verify"), flush=True)
for check in ("mode", "liveflag", "version"):
    phase(check)
print("PASS reactivation, repeated migrations, forward-version refusal and fail-closed flags", flush=True)
