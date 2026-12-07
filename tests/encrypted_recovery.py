"""Exercise an encrypted handoff using only marked, local recovery fixtures."""
import hashlib
import os
from pathlib import Path
import re
import shutil
import subprocess
from tempfile import TemporaryDirectory
from zipfile import ZipFile, ZIP_STORED


def file_hash(path):
    with path.open('rb') as stream:
        return hashlib.file_digest(stream, 'sha256').hexdigest()


def encrypted_handoff(lab, backup):
    cache = Path(__file__).resolve().parents[1] / '.local'
    if lab.parent != cache or backup != lab / 'backup':
        raise RuntimeError('Encrypted recovery requires a local test directory.')
    marker = (lab / 'fixture-marker').read_text().strip()
    if re.fullmatch(r'hpos-[0-9a-f]{32}', lab.name) and marker == 'stockifybd-wc002-offline-v1':
        names = ('database.sql', 'store.zip', 'manifest.json')
    elif lab.name.startswith('wc023-media-') and marker == 'stockifybd-wc023-media-v1':
        names = ('catalog.zip',)
    else:
        raise RuntimeError('Unrecognized recovery fixture.')
    openssl = shutil.which('openssl') or Path(os.environ['ProgramFiles'])/'Git/ucrt64/bin/openssl.exe'
    if {entry.name for entry in backup.iterdir()} != set(names):
        raise RuntimeError('Unexpected inputs in the backup staging directory.')

    def run(*args, check=True):
        return subprocess.run([openssl, *args], stdin=subprocess.DEVNULL, stdout=subprocess.DEVNULL,
                              stderr=subprocess.PIPE, timeout=300, check=check)

    # Simulate two owners of separate storage. Only the envelope crosses to the restore location.
    custody = lab/'fixture-keys'
    custody.mkdir()
    for owner in ('recovery', 'unrelated'):
        run('req', '-x509', '-newkey', 'rsa:3072', '-noenc', '-days', '1', '-subj', '/CN=StockifyBD '+owner,
            '-keyout', custody/(owner+'.key'), '-out', custody/(owner+'.crt'))
    transfer = lab/'encrypted-transfer'
    transfer.mkdir()
    sealed = transfer/'recovery.cms'
    with TemporaryDirectory(dir=lab) as staging:
        packed = Path(staging)/'snapshot.zip'
        with ZipFile(packed, 'x', ZIP_STORED) as archive:
            for name in names:
                archive.write(backup/name, name)
        run('cms','-encrypt','-aes-256-gcm','-binary','-stream','-in',packed,'-outform','DER','-out',sealed,
            '-recip',custody/'recovery.crt','-keyopt','rsa_padding_mode:oaep','-keyopt','rsa_oaep_md:sha256')
    trusted_digest = file_hash(sealed)
    collected = lab/'retrieved'
    collected.mkdir()
    received = collected/sealed.name
    shutil.copyfile(sealed, received)
    if file_hash(received) != trusted_digest or list(transfer.iterdir()) != [sealed]:
        raise RuntimeError('Ciphertext handoff did not match the backup inventory.')

    def decrypt(envelope, owner, unpacked):
        return run('cms','-decrypt','-binary','-inform','DER','-in',envelope,'-recip',custody/(owner+'.crt'),
                   '-inkey',custody/(owner+'.key'),'-out',unpacked,check=False)

    # OpenSSL may write bytes before it checks the authentication tag. No consumer sees trial output.
    with TemporaryDirectory(dir=lab) as staging:
        work = Path(staging)
        damaged = work/'damaged.cms'
        shutil.copyfile(received, damaged)
        with damaged.open('r+b') as stream:
            stream.seek(received.stat().st_size//2)
            pos = stream.tell()
            original = stream.read(1)
            stream.seek(pos)
            stream.write(bytes([original[0] ^ 1]))
        for envelope, owner in [(received,'unrelated'), (damaged,'recovery')]:
            with TemporaryDirectory(dir=work) as trial:
                if decrypt(envelope,owner,Path(trial)/'untrusted').returncode == 0:
                    raise RuntimeError('Invalid recovery input unexpectedly decrypted.')
        print('PASS wrong recovery key and damaged ciphertext rejected before using recovered data',flush=True)

    recovered = lab/'authenticated-backup'
    recovered.mkdir()
    with TemporaryDirectory(dir=lab) as staging:
        packed = Path(staging)/'snapshot.zip'
        result = decrypt(received,'recovery',packed)
        result.check_returncode()
        with ZipFile(packed) as archive:
            if sorted(archive.namelist()) != sorted(names):
                raise RuntimeError('Unexpected entries in the recovered envelope.')
            for name in names:
                with archive.open(name) as data, (recovered/name).open('xb') as out:
                    shutil.copyfileobj(data,out)
    print(f'PASS restored {len(names)} archive inputs from {received.stat().st_size:,} encrypted bytes, checked against the retained ciphertext digest',flush=True)
    return recovered
