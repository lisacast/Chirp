import json, gzip, base64
L = json.load(open('/home/user/build/leads.json'))
keys = ['id','org','contact','title','kind','program','email','phone','website','form','address','city','state','zip','country','linkedin','facebook','dbt','iop','priority','list','check','note','hook','stage']
rows = [{k: l.get(k, '') for k in keys if l.get(k, '') not in ('', 0) or k in ('id','org')} for l in L]
blob = base64.b64encode(gzip.compress(json.dumps(rows, ensure_ascii=False, separators=(',', ':')).encode(), 9)).decode()
open('/home/user/chirp/public/api/leads-seed.php', 'w').write("<?php\n// Starting leads for Chirp Internal > Leads and outreach (built by Claude 2026-12-05 from the owner's lists\n// and DBT centers checked on their own websites). Read once by leads-lib.php; prints nothing if opened.\ndeclare(strict_types=1);\nreturn json_decode((string) gzdecode(base64_decode('" + blob + "')), true) ?: [];\n")
print(len(rows), len(blob))
