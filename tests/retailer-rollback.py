"""Exercise the catalog rename and rollback through WP-CLI on disposable products."""
import hashlib
import json
import os
from pathlib import Path
import re
import subprocess

root = Path(__file__).resolve().parents[1]
site = Path(os.environ["SBD_LAB_SITE"]).resolve()
lab = site.parent
if (lab.parent != root / ".local" or not re.fullmatch(r"hpos-[0-9a-f]{32}", lab.name)
        or site.name != "wordpress" or (lab / "fixture-marker").read_text().strip() != "stockifybd-wc002-offline-v1"):
    raise RuntimeError("This test requires the disposable offline fixture.")

directory = lab / ".local/catalog-import"
directory.mkdir(parents=True, exist_ok=False)
ledger = directory / "wc024-retailer-preimages-v1.jsonl"
editor = "tests/retailer-rollback-fixture.php"
updater = "scripts/update-local-retailer-name.php"


def wp(script, *args, error=None):
    command = [root / ".local/wc-lab/php/php.exe", root / ".local/wp-cli.phar",
               "--path=" + str(site), "--user=fixture", "eval-file", script, *args]
    result = subprocess.run(command, cwd=root, capture_output=True, encoding="utf8", timeout=180)
    if error:
        if result.returncode == 0 or error not in result.stderr:
            raise RuntimeError(f"Expected refusal: {error}; got {result.stderr.strip()}")
    elif result.returncode:
        raise RuntimeError(f"{script} {args} failed: {result.stderr.strip()}")


wp(editor, "seed")
wp(updater, "check")
wp(updater, "prepare")
wp(editor, "original")
original = ledger.read_bytes()
records = [json.loads(line) for line in original.splitlines()]
if ([row[1] for row in records] != [str(n) for n in range(1, 53)] or
        any(set(row[2]) != {"post_content", "post_excerpt"} for row in records)):
    raise RuntimeError("Original copy backup is incomplete.")
checksum = Path(str(ledger) + ".sha256")
digest = hashlib.sha256(original).hexdigest()
if checksum.read_text().strip() != digest:
    raise RuntimeError("Original copy backup does not match its checksum.")
wp(updater, "prepare", error="A previous copy ledger exists")
# Damage only the temporary fixture copy. Applying from it must leave every product intact.
try:
    ledger.write_bytes(original + b"unexpected")
    wp(updater, "apply", error="Prepare and verify the original copy ledger first")
    wp(editor, "original")
finally:
    ledger.write_bytes(original)
print("PASS damaged copy ledger rejected before editing any listing", flush=True)

wp(updater, "apply", "50")
wp(editor, "partial")
wp(updater, "apply")
wp(updater, "verify")
wp(editor, "renamed")
wp(editor, "edit")
wp(updater, "rollback", error="Review changed field post_content")
wp(editor, "conflict")
print("PASS rollback preserved the later merchant edit and reversed the partial second batch", flush=True)

# An explicit operator choice restores the fixture field before retry.
wp(editor, "resolve")
wp(updater, "rollback")
wp(updater, "rollback")
wp(editor, "original")
wp(updater, "apply")
wp(editor, "renamed")
if ledger.read_bytes() != original or checksum.read_text().strip() != digest:
    raise RuntimeError("Original copy backup changed during rollback.")
print("PASS rollback, repeat and reapply preserved the independent listing, warranty, price and stock", flush=True)
