"""Actual native network uninstall with two sites and page size one; disposable DB only."""
import json, os, subprocess, tempfile, shutil, secrets, hashlib
from pathlib import Path
assert os.environ.get('FFP_TEST_LAB')=='1'
repo=Path(__file__).resolve().parents[1]; out=repo/'artifacts/ci';out.mkdir(parents=True,exist_ok=True)
lab=Path(tempfile.mkdtemp(prefix='ffp043-multi-',dir=os.environ.get('RUNNER_TEMP')));root=lab/'wordpress';root.mkdir();private=lab/'private';private.mkdir()
env={**os.environ,'FFP_TEST_LAB':'1','FFP_TEST_ARTIFACTS':str(out)}
wp=['wp','--path='+str(root)];sites=['http://ffp043.test','http://ffp043.test/branch'];checks=[]
def run(args, **kw):return subprocess.run(args,cwd=repo,env=env,check=True,**kw)
def runwp(*args,site=None,**kw):return run(wp+(['--url='+site] if site else [])+list(args),**kw)
def output(*args,site=None):
    try:return runwp(*args,site=site,capture_output=True,text=True).stdout.strip()
    except subprocess.CalledProcessError as e:
        msg=(e.stderr or '').strip()
        for a in args:
            if a.startswith('--user_pass='):msg=msg.replace(a.split('=',1)[1],'[redacted]')
        print('Native WP-CLI failure: '+msg,flush=True);raise
def phase(site,mode,fixture,other=None,admin=None):
    e={**env,'FFP_043_PHASE':mode,'FFP_043_SITE_FIXTURE':str(fixture)}
    if other:e['FFP_043_OTHER_SITE_FIXTURE']=str(other)
    if admin:e['FFP_043_SITE_ADMIN']=str(admin)
    subprocess.run(wp+['--url='+site,'eval-file',str(repo/'tests/patch043-multisite.php')],cwd=repo,env=e,check=True)
def snapshot(site):return output('eval-file',str(repo/'tests/lifecycle-snapshot.php'),site=site)
try:
    wordpress=env['FFP_CI_WORDPRESS'];forminator=env['FFP_CI_FORMINATOR']
    runwp('core','download','--version='+wordpress);runwp('config','create','--dbname=filepacks','--dbuser=root','--dbhost=127.0.0.1:3306','--skip-salts')
    runwp('config','set','FILEPAFO_PRIVATE_TEMP_DIR',str(private))
    password=secrets.token_urlsafe(32);print('::add-mask::'+password,flush=True)
    runwp('core','multisite-install','--url='+sites[0],'--title=FFP043 lab','--admin_user=lab','--admin_password='+password,'--admin_email=lab@example.test','--skip-email')
    runwp('site','create','--slug=branch','--title=Synthetic branch','--email=lab@example.test')
    assert output('core','version')==wordpress
    runwp('plugin','install','forminator','--version='+forminator)
    for site in sites:runwp('plugin','activate','forminator',site=site)
    package,=(repo/'dist').glob('*.zip')
    assert hashlib.sha256(package.read_bytes()).hexdigest()==env['FFP_043_EXPECTED_SHA']
    runwp('plugin','install',str(package),'--activate-network')
    assert output('plugin','get','file-packs-for-forminator','--field=version')=='0.4.3'
    mu=root/'wp-content/mu-plugins';mu.mkdir(exist_ok=True)
    witness=lab/'uninstall-filter.log'
    (mu/'lab-isolation.php').write_text("<?php add_filter('pre_http_request',static fn()=>new WP_Error('lab','Outbound HTTP disabled'),10,3); add_filter('pre_wp_mail','__return_true'); add_filter('filepafo_uninstall_site_page_size',static function(){file_put_contents("+json.dumps(str(witness))+",'page-size-one\\n',FILE_APPEND); return 1;});")
    admins=[];fixtures=[lab/'site0.json',lab/'site1.json']
    for i,site in enumerate(sites):
        p=secrets.token_urlsafe(32);print('::add-mask::'+p,flush=True)
        admin=int(output('user','create',f'p43admin{i}',f'p43-{i}@example.test','--role=administrator','--user_pass='+p,'--porcelain',site=site));admins.append(admin)
        phase(site,'seed',fixtures[i],admin=admin)
    assert admins[0]!=admins[1]
    for i,site in enumerate(sites):phase(site,'isolation',fixtures[i],fixtures[1-i])
    before=[snapshot(site) for site in sites];assert all(len(x)==64 for x in before)
    runwp('plugin','deactivate','file-packs-for-forminator','--network')
    runwp('plugin','uninstall','file-packs-for-forminator')  # native WP uninstall once, network-wide cleanup lives in plugin
    assert witness.is_file() and 'page-size-one' in witness.read_text()
    for i,site in enumerate(sites): phase(site,'after',fixtures[i])
    assert before==[snapshot(site) for site in sites], 'Original source records and upload bytes changed on at least one native site'
    assert not (root/'wp-content/plugins/file-packs-for-forminator').exists()
    checks=['Actual multisite native two-site installation','Independent local admins and same network owner on two sites','True argument-bearing task events and collector per site','Active owner/site cross-scope denial and foreign checkpoint immutable','Actual native network uninstall with page-size-one filter','Both sites own tasks/pointers/hooks removed; unrelated cron/meta and complete source snapshots unchanged']
    (out/'patch043-multisite-results.json').write_text(json.dumps({'count':len(checks),'checks':checks,'wordpress':wordpress,'forminator':forminator,'package_sha256':env['FFP_043_EXPECTED_SHA']},indent=2))
finally:shutil.rmtree(lab)
