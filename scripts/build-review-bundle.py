"""Build and verify an offline review bundle of StockifyBD's tracked theme and plugins."""
import hashlib
import json
import os
from pathlib import Path
import subprocess
import sys
import tempfile
from zipfile import ZipFile

root=Path(__file__).resolve().parents[1]
paths=['wp-content/themes/stockifybd',*[f'wp-content/plugins/stockifybd-{p}' for p in ('commerce','courier','marketing')]]
allowed={'.php','.css','.js','.html','.png'}
def git(*args):
    return subprocess.check_output(['git',*args],cwd=root)

def build():
    if len(sys.argv)>2:
        raise SystemExit('Usage: python scripts/build-review-bundle.py [commit]')
    revision=git('rev-parse','--verify','--end-of-options',(sys.argv[1] if len(sys.argv)==2 else 'HEAD')+'^{commit}').decode().strip()
    tree=revision+':wordpress'
    components = list(paths)
    seo = 'wp-content/plugins/stockifybd-seo'
    if git('ls-tree',tree,'--',seo).strip():
        components.append(seo)
    records={}
    for item in git('ls-tree','-r','-z',tree,'--',*components).split(b'\0'):
        if not item: continue
        header,name=item.decode().split('\t',1)
        mode,kind,oid=header.split()
        if (mode not in {'100644','100755'} or kind!='blob' or Path(name).suffix not in allowed
                or any(p.startswith('.') for p in Path(name).parts)):
            raise ValueError('Review unexpected release file: '+name)
        records[name]=oid
    required=['wp-content/themes/stockifybd/style.css',*[p+'/'+p.split('/')[-1]+'.php' for p in components[1:]]]
    if not all(p in records for p in required): raise ValueError('A project component is missing.')
    destination=root/'.local/releases'
    destination.mkdir(parents=True,exist_ok=True)
    final=destination/f'StockifyBD-{revision[:12]}.zip'
    with tempfile.TemporaryDirectory(dir=destination) as scratch:
        candidate=Path(scratch)/'review.zip'
        # A Git tree alone lacks a stable zip timestamp. Use the commit epoch explicitly.
        timestamp=git('show','-s','--format=%ct',revision).decode().strip()
        subprocess.run(['git','-c','core.autocrlf=false','-c','core.eol=lf','archive','--format=zip','--mtime=@'+timestamp,'--output='+str(candidate),tree,'--',*components],cwd=root,check=True)
        with ZipFile(candidate) as archive:
            entries=[i for i in archive.infolist() if not i.is_dir()]
            if len(entries)!=len(records) or {i.filename for i in entries}!=set(records): raise ValueError('Archive inventory mismatch.')
            for entry in entries:
                data=archive.read(entry)
                # Git hashes a type/length prefix before blob content.
                oid=records[entry.filename]
                actual=hashlib.new('sha256' if len(oid)==64 else 'sha1',b'blob '+str(len(data)).encode()+b'\0'+data).hexdigest()
                if actual!=oid: raise ValueError('Archive content mismatch: '+entry.filename)
        digest=hashlib.sha256(candidate.read_bytes()).hexdigest()
        if final.exists():
            if hashlib.sha256(final.read_bytes()).hexdigest()!=digest: raise ValueError('Existing bundle differs; review it before replacing.')
        else:
            os.replace(candidate,final)
    print(json.dumps({'commit':revision,'files':len(records),'bytes':final.stat().st_size,'sha256':digest,'archive':final.name}))

if __name__=='__main__':
    build()
