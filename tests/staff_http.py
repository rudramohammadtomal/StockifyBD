import http.cookiejar
import os
import re
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path
from html import unescape

root=Path(__file__).resolve().parents[1]
site=Path(os.environ['SBD_LAB_SITE'])
assert site.parent.parent==root/'.local' and site.parent.name.startswith('hpos-')
php=root/'.local/wc-lab/php/php.exe'
base='http://127.0.0.1:8896'
desk=base+'/wp-admin/admin.php?page=sbd-orders'
post=base+'/wp-admin/admin-post.php'

def page(op,url,data=None):
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    try:
        with op.open(url,body,timeout=35) as response:
            return response.status,response.read().decode(),response.geturl()
    except urllib.error.HTTPError as err:
        return err.code,err.read().decode(),''

def login(role):
    jar=http.cookiejar.CookieJar()
    op=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
    page(op,base+'/wp-login.php')
    code,_,_=page(op,base+'/wp-login.php',{'log':'fixture_'+role,'pwd':os.environ['SBD_TEST_PASSWORD'],'wp-submit':'Log In','redirect_to':base+'/wp-admin/profile.php','testcookie':'1'})
    assert any('logged_in' in c.name for c in jar),('login',role,code)
    return op,jar

def token(html,name):
    return unescape(re.search('name="'+name+'" value="([^"]+)"',html)[1])
