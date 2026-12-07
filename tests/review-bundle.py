"""Check executable and image assets directly from a private StockifyBD review bundle."""
from collections import Counter
from pathlib import Path
import re
import subprocess
import sys
from zipfile import ZipFile

root=Path(__file__).resolve().parents[1]
if len(sys.argv)!=2 or not re.fullmatch(r'StockifyBD-[a-f0-9]{12}\.zip',sys.argv[1]):
    raise SystemExit('Supply the StockifyBD ZIP filename reported by build-review-bundle.py.')
php=root/'.local/php/php.exe'
gd="exit(imagecreatefromstring(stream_get_contents(STDIN))===false ? 1 : 0);"
commands={'.php':[php,'-l'],'.js':['node','--check','-'],'.png':[php,'-r',gd]}
counts=Counter()
with ZipFile(root/'.local/releases'/sys.argv[1]) as bundle:
    for entry in bundle.infolist():
        if entry.is_dir(): continue
        suffix=Path(entry.filename).suffix
        if suffix in commands:
            result=subprocess.run(commands[suffix],input=bundle.read(entry),stdout=subprocess.DEVNULL)
            if result.returncode: raise SystemExit('Invalid packaged asset: '+entry.filename)
            counts[suffix]+=1
if set(counts)!=set(commands): raise SystemExit('A required asset type is absent.')
print(dict(counts))
