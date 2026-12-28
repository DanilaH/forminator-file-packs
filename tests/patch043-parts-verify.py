"""Independent native 0.4.3 manifest/parts oracle; synthetic fixture only."""
import csv, hashlib, io, json, os, re, sys
from pathlib import Path
from zipfile import ZipFile
assert os.environ.get('FFP_TEST_LAB') == '1'
# Actual multipart fixture deliberately stores a 600 KiB field; keep parser bounded.
csv.field_size_limit(2 * 1024 * 1024)
f=json.loads(Path(sys.argv[1]).read_text()); m=json.loads(Path(f['manifestPath']).read_text()); batch=f['batch']; listed=m['parts']; received=f['savedParts']
assert m['schema_version']==1 and m['part_list_complete'] is True and m['part_count']==len(listed)==len(received)>=3
assert m['part_name_pattern']==f'file-packs-{batch}-part-{{number, at least four digits}}.zip'
assert m['batch']['id']==batch and m['batch']['selection']=='manual'
assert m['batch']['period']=={'from':f['day'],'to':f['day']}
assert re.fullmatch(r'\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(?:\+00:00|Z)',m['batch']['created_at'])
ids=[]; files=warnings=attachment_bytes=0; fields=set()
for i,(part,rec) in enumerate(zip(listed,received),1):
    assert part['number']==rec['number']==i
    assert part['name']==f'file-packs-{batch}-part-{i:04d}.zip'
    p=Path(rec['path']); raw=p.read_bytes()
    assert len(raw)==part['size']==rec['size'] and hashlib.sha256(raw).hexdigest()==part['sha256']==rec['sha256']
    with ZipFile(io.BytesIO(raw)) as z:
        assert z.testzip() is None and len(z.namelist())==len(set(z.namelist()))
        d=json.loads(z.read('data.json'))
        assert d['schema_version']==1 and d['plugin_version']=='0.4.3'
        assert d['batch']=={**m['batch'],'part_number':i}
        assert d['submission_count']==part['submissions']==len(d['submissions'])
        assert d['attachment_count']==part['files']
        assert d['omission_warning_count']==part['warnings']==len(d['warnings'])
        r=list(csv.DictReader(io.StringIO(z.read('register.csv').decode('utf-8-sig'))))
        assert [int(row['entry_id']) for row in r]==[row['id'] for row in d['submissions']]
        index=z.read('index.html').decode()
        for row in d['submissions']:
            ids.append(row['id']);assert row['card'] in z.namelist() and row['card'] in index
            for fld in row['fields']: fields.add(fld['key'])
            for a in row['attachments']:
                files+=1; b=z.read(a['path']);assert hashlib.sha256(b).hexdigest()==f['attachmentHash'];attachment_bytes+=len(b)
        warnings+=len(d['warnings'])
assert sorted(ids)==sorted(f['expected']) and len(ids)==len(set(ids))
assert 'text-1' in fields and 'text-2' in fields
assert m['totals']['submissions']==len(ids) and m['totals']['files']==files and m['totals']['warnings']==warnings and m['totals']['bytes']==attachment_bytes
print('PASS real batch manifest and every ZIP byte, CRC, JSON stable batch/period, CSV identity, unique IDs, varying fields, extraction links and attachment hashes')
