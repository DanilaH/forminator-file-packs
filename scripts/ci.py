"""Provision a disposable native WordPress lab and run the existing regression suite.

Requires an empty MariaDB database on localhost:3306, PHP, WP-CLI, Node and
Playwright. Never takes a path/URL for an existing WordPress installation.
"""
import json
import hashlib
import urllib.request
import os
import re
import secrets
import shutil
import socket
import subprocess
import tempfile
import time
from pathlib import Path
from zipfile import ZipFile

assert os.environ.get('FFP_TEST_LAB') == '1', 'Disposable lab only'
repo = Path(__file__).resolve().parents[1]
out = repo / 'artifacts/ci'
out.mkdir(parents=True, exist_ok=True)
if any(out.glob('*.zip')):
    raise RuntimeError('Use a clean artifact directory; old exports must not enter validation')
lab = Path(tempfile.mkdtemp(prefix='ffp-ci-', dir=os.environ.get('RUNNER_TEMP')))
root = lab / 'wordpress'
root.mkdir()
env = os.environ.copy()
env.update(FFP_TEST_FIXTURE=str(lab / 'fixture.json'), FFP_TEST_ARTIFACTS=str(out),
           FFP_TEST_PASSWORD=secrets.token_urlsafe(24), FFP_TEST_USER='lab',
           FFP_TEST_URL='http://127.0.0.1:8080', FFP_WP_PATH=str(root))
if os.environ.get('GITHUB_ACTIONS') == 'true':
    print('::add-mask::' + env['FFP_TEST_PASSWORD'], flush=True)
wp = ['wp', '--path=' + str(root)]
env['FFP_WP_COMMAND'] = json.dumps(wp)


def run(args, **kwargs):
    return subprocess.run(args, cwd=repo, env=env, check=True, **kwargs)


def eval_file(name):
    print('Running ' + name, flush=True)
    run(wp + ['eval-file', str(repo / 'tests' / name)])


server = None
try:
    wordpress = env['FFP_CI_WORDPRESS']
    forminator = env['FFP_CI_FORMINATOR']
    run(wp + ['core', 'download', '--version=' + wordpress])
    run(wp + ['config', 'create', '--dbname=filepacks', '--dbuser=root',
              '--dbhost=127.0.0.1:3306', '--skip-salts'])
    run(wp + ['core', 'install', '--url=' + env['FFP_TEST_URL'], '--title=File Packs lab',
              '--admin_user=lab', '--admin_password=' + env['FFP_TEST_PASSWORD'],
              '--admin_email=lab@example.test', '--skip-email'])
    run(wp + ['config', 'set', 'WP_DEBUG', 'true', '--raw'])
    run(wp + ['config', 'set', 'WP_DEBUG_DISPLAY', 'false', '--raw'])
    run(wp + ['language', 'core', 'install', 'ru_RU'])
    run(wp + ['plugin', 'install', 'forminator', '--version=' + forminator, '--activate'])
    run(wp + ['plugin', 'install', 'plugin-check', '--version=2.1.0', '--activate'])
    package, = (repo / 'dist').glob('*.zip')
    assert hashlib.sha256(package.read_bytes()).hexdigest() == env['FFP_043_EXPECTED_SHA'], 'Exact 0.4.3 candidate ZIP pin required'
    run(wp + ['plugin', 'install', str(package), '--activate'])
    eval_file('install-language-pack.php')
    # Installers are finished. Stop vendor background HTTP/email in this lab.
    mu = root / 'wp-content/mu-plugins'
    mu.mkdir(exist_ok=True)
    (mu / 'lab-isolation.php').write_text("<?php add_filter('pre_http_request',static fn()=>new WP_Error('lab','Outbound HTTP disabled'),10,3); add_filter('pre_wp_mail','__return_true');")
    versions = {
        'wordpress': run(wp + ['core', 'version'], capture_output=True, text=True).stdout.strip(),
        'php': run(['php', '-r', 'echo PHP_VERSION;'], capture_output=True, text=True).stdout,
        'plugins': json.loads(run(wp + ['plugin', 'list', '--format=json'], capture_output=True, text=True).stdout),
        'commit': env.get('GITHUB_SHA'),
        'package_sha256': hashlib.sha256(package.read_bytes()).hexdigest(),
    }
    supports_old = tuple(map(int, versions['php'].split('.')[:2])) >= (8, 2)
    assert versions['wordpress'] == wordpress
    assert next(p['version'] for p in versions['plugins'] if p['name'] == 'forminator') == forminator
    (out / 'environment.json').write_text(json.dumps(versions, indent=2))
    # Reconstruct the previous package from its exact git revision for real upgrade tests.
    previous = lab / 'previous.zip'
    with ZipFile(previous, 'w') as archive:
        revision = 'a900ddf7016a6d83a9efb3d1b9ce78351aca0d9c'
        # A shallow checkout does not include the historical source.
        run(['git', 'fetch', '--no-tags', 'origin', revision])
        names = run(['git', 'ls-tree', '-r', '--name-only', revision, '--', 'plugin', 'LICENSE'],
                    capture_output=True, text=True).stdout.splitlines()
        for name in names:
            content = run(['git', 'show', revision + ':' + name], capture_output=True).stdout
            member = 'forminator-file-packs/' + (name[7:] if name.startswith('plugin/') else name)
            archive.writestr(member, content)
    if supports_old:
        env['FFP_PREVIOUS_ZIP'] = str(previous)
    else:
        env.pop('FFP_PREVIOUS_ZIP', None)  # Historical beta PHP requirement never bypassed.
    with (out / 'server.log').open('w') as log:
        server = subprocess.Popen(['php', '-S', '127.0.0.1:8080', '-t', str(root)], env=env, stdout=log, stderr=log)
        for _ in range(100):
            if server.poll() is not None:
                raise RuntimeError('PHP server exited; inspect server.log')
            try:
                with socket.create_connection(('127.0.0.1', 8080), timeout=.2):
                    break
            except OSError:
                time.sleep(.1)
        else:
            raise RuntimeError('PHP server did not start')
        eval_file('seed-lab.php')
        run(['python3', 'tests/http-integration.py'])
        eval_file('seed-showcase.php')
        eval_file('environment-integration.php')
        eval_file('readiness-unavailable.php')
        eval_file('security-integration.php')
        eval_file('storage-omissions.php')
        eval_file('resilience-integration.php')
        run(['node', 'tests/browser-smoke.cjs'])
        eval_file('json-integration.php')
        eval_file('json-write-failure.php')
        run(['python3', 'tests/extended.py'])
        eval_file('json-capacity.php')
        run(['python3', 'tests/lifecycle.py'])
        # All new tests use actual source data seeded in the disposable lab; independent source fingerprints.
        eval_file('patch043-seed.php')
        def source_snapshot():
            result = run(wp + ['eval-file', str(repo/'tests/lifecycle-snapshot.php')], capture_output=True, text=True).stdout.strip()
            assert len(result) == 64
            return result
        before43 = source_snapshot()
        eval_file('patch043-intent.php')
        run(['node', 'tests/patch043-native.cjs'])
        assert before43 == source_snapshot(), 'Source changed during 0.4.3 filter/deep-link/job recovery/multipart UI'
        # Immutable published WordPress.org archive, actual source members pinned to reviewed release.
        published = lab/'file-packs-for-forminator.0.4.2.zip'
        urllib.request.urlretrieve('https://downloads.wordpress.org/plugin/file-packs-for-forminator.0.4.2.zip', published)
        assert hashlib.sha256(published.read_bytes()).hexdigest() == '1f5b6a6d8e1a4785f779ad34e4cbae34e2d1f305837c48a010a23211d62bdbd9', 'Published 0.4.2 exact SHA256'
        old_rev = '24f78fbb0379547d972fa1d61a196b88abe2b95a'
        run(['git','fetch','--no-tags','origin',old_rev])
        old_paths = run(['git','ls-tree','-r','--name-only',old_rev,'--','plugin'],capture_output=True,text=True).stdout.splitlines()
        exec_paths = [p for p in old_paths if Path(p).suffix in ('.php','.js','.css')]
        with ZipFile(published) as z:
            assert z.testzip() is None
            actual = [n for n in z.namelist() if Path(n).suffix in ('.php','.js','.css')]
            assert sorted(actual) == sorted('file-packs-for-forminator/'+p[7:] for p in exec_paths)
            for p in exec_paths:
                assert z.read('file-packs-for-forminator/'+p[7:]) == run(['git','show',old_rev+':'+p],capture_output=True).stdout
        if supports_old:
            env['FFP_043_UPGRADE_FIXTURE'] = str(lab/'upgrade043.json')
            run(wp + ['plugin','install',str(published),'--force','--activate'])
            env['FFP_043_PHASE']='seed'; eval_file('patch043-upgrade.php')
            old_source=source_snapshot()
            run(wp+['plugin','install',str(package),'--force','--activate'])
            env['FFP_043_PHASE']='observe'; eval_file('patch043-upgrade.php')
            run(['node','tests/patch043-upgrade.cjs'])
            assert old_source==source_snapshot(), 'Source records and attachment bytes changed during actual 0.4.2->0.4.3 upgrade'
        else:
            # Official 0.4.2 explicitly requires PHP 8.2; never force installation on PHP 8.1.
            with ZipFile(published) as z:
                assert b'Requires PHP: 8.2' in z.read('file-packs-for-forminator/file-packs-for-forminator.php')
            assert run(wp+['plugin','get','file-packs-for-forminator','--field=version'],capture_output=True,text=True).stdout.strip() == '0.4.3'
            (out/'patch043-upgrade-not-applicable-results.json').write_text(json.dumps({'count':0,'reason':'Official old 0.4.2 requires PHP 8.2; no old installation attempted on 8.1. Exact old published ZIP and member bytes verified; 0.4.3 current native suite ran.'},indent=2))
        run(['python3', 'tests/validate-json.py'])
        result = subprocess.run(wp + ['--require=' + str(root / 'wp-content/plugins/plugin-check/cli.php'),
                                     'plugin', 'check', 'file-packs-for-forminator', '--format=json'],
                                cwd=repo, env=env, capture_output=True, text=True)
        if result.stderr:
            print(result.stderr, flush=True)
        result.check_returncode()
        from plugin_check_output import parse_diagnostics
        diagnostics = parse_diagnostics(result.stdout)
        (out / 'plugin-check.json').write_text(json.dumps(diagnostics, indent=2))
        assert not any(str(item.get('type', '')).upper() == 'ERROR' for item in diagnostics), 'Plugin Check errors'
        assert not diagnostics, 'Plugin Check diagnostics require review'
        # Summarize actual evidence without claiming a hosting or accessibility audit.
        if env.get('GITHUB_STEP_SUMMARY'):
            with open(env['GITHUB_STEP_SUMMARY'], 'a') as summary:
                summary.write(f"## Verified lab\nWordPress {wordpress}, PHP {versions['php']}, Forminator {forminator}.\n\n")
                for path in sorted(out.glob('*-results.json')):
                    data = json.loads(path.read_text())
                    summary.write(f"- {path.name}: {data.get('count', 'passed')}\n")
                summary.write(f"- Plugin Check: {len(diagnostics)} diagnostics; zero errors.\n\nSynthetic native lab; shared hosting and screen readers remain unverified.\n")
finally:
    if server:
        server.terminate()
        server.wait(timeout=15)
    shutil.rmtree(lab)
