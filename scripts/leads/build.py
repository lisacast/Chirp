import sys, csv, re, json, hashlib, collections
sys.path.insert(0, '/home/user/build')
import openpyxl
from curated import CURATED, FIX2

SRC = '/mnt/project-files/chirp-outreach/source/'
START = {'CA', 'OR', 'WA', 'NV', 'ID', 'IL'}
STATES = {'alabama':'AL','alaska':'AK','arizona':'AZ','arkansas':'AR','california':'CA','colorado':'CO','connecticut':'CT','delaware':'DE','florida':'FL','georgia':'GA','hawaii':'HI','idaho':'ID','illinois':'IL','indiana':'IN','iowa':'IA','kansas':'KS','kentucky':'KY','louisiana':'LA','maine':'ME','maryland':'MD','massachusetts':'MA','michigan':'MI','minnesota':'MN','mississippi':'MS','missouri':'MO','montana':'MT','nebraska':'NE','nevada':'NV','new hampshire':'NH','new jersey':'NJ','new mexico':'NM','new york':'NY','new work':'NY','north carolina':'NC','north dakota':'ND','ohio':'OH','oklahoma':'OK','oregon':'OR','pennsylvania':'PA','rhode island':'RI','south carolina':'SC','south dakota':'SD','tennessee':'TN','texas':'TX','utah':'UT','vermont':'VT','virginia':'VA','washington':'WA','west virginia':'WV','wisconsin':'WI','wyoming':'WY','queensland':'QLD','victoria':'VIC'}
EMAIL = re.compile(r'^[A-Za-z0-9._%+\'-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}$')

def clean(s):
    if s is None: return ''
    if isinstance(s, float): s = str(int(s)) if s.is_integer() else str(s)
    return re.sub(r'\s+', ' ', str(s)).strip()

def st(s):
    s = clean(s); return STATES.get(s.lower(), s.upper() if len(s) == 2 else s)

def zipfix(z, country='USA'):
    z = clean(z)
    if country in ('USA', 'US', '') and re.fullmatch(r'\d{3,4}', z): z = z.zfill(5)
    return z

def phonefix(p):
    p = clean(p)
    if re.fullmatch(r'9000000000|0+', p.replace('.0', '')): return ''
    d = re.sub(r'\D', '', p)
    if len(d) == 11 and d[0] == '1': d = d[1:]
    if len(d) == 10 and not p.startswith('+') and not p.startswith('(0'): return f'({d[:3]}) {d[3:6]}-{d[6:]}'
    return p

def slug(s): return re.sub(r'[^a-z0-9]+', '-', s.lower()).strip('-')[:40]

def mkid(*parts):
    base = slug(parts[0]); h = hashlib.sha1('|'.join(parts).encode()).hexdigest()[:5]
    return f'{base}-{h}'

def person(first, last):
    first = re.sub(r'^(Mr|Mrs|Ms|Miss|Dr)\.?\s*', lambda m: ('Dr. ' if m.group(1) == 'Dr' else ''), clean(first)).strip()
    last = clean(last)
    if first.lower() in ('', 'a', 'mr', 'mr.', 'intake', 'hazelden') or last.lower() in ('inc', 'team', 'betty'): return ''
    return (first + ' ' + last).strip()

leads = []
def add(d):
    base = dict(org='', contact='', title='', kind='', program='', email='', phone='', website='', form='', address='', city='', state='', zip='', country='USA',
                linkedin='', facebook='', dbt=0, iop=0, priority=3, list='', check='unchecked', note='', hook='', stage='new')
    base.update({k: v for k, v in d.items() if v is not None})
    base['email'] = base['email'].strip()
    if base['email'] and not EMAIL.match(base['email']):
        base['note'] = (base['note'] + ' ' if base['note'] else '') + f'“{base["email"]}” isn’t a valid email address.'
        base['email'] = ''; base['check'] = 'problem' if base['check'] == 'unchecked' else base['check']
    base['id'] = base.get('id') or mkid(base['org'], base['city'], base['list'])
    leads.append(base)

for c in CURATED: add(dict(c))

def kind2(name, dbt):
    n = name.lower()
    if 'dbt' in n: return 'DBT clinic', 'clinicians'
    if any(w in n for w in ('recovery', 'rehab', 'addiction', 'sober', 'drug', 'treatment', 'ranch', 'raw', 'betty ford', 'gatehouse', 'mckenna')): return 'Treatment or recovery center', 'partner'
    if any(w in n for w in ('hospital', 'health system', 'va ')): return 'Hospital', 'partner'
    if 'psychology clinic' in n: return 'University training clinic', 'clinicians'
    if any(w in n for w in ('counsel', 'psychotherap', 'psycholog', 'therapy', 'therapeutic', 'cognitive', 'psych', 'clinic', 'brain', 'wellbeing', 'consult')): return ('DBT practice' if dbt else 'Counseling practice'), 'clinicians'
    return 'Behavioral health program', 'partner'

seen_dupe = set()
with open(SRC + 'pasted-list-2.tsv') as f:
    for r in csv.DictReader(f, delimiter='\t'):
        org = clean(r['org'])
        key = (org, clean(r['email']))
        if key in seen_dupe: continue
        seen_dupe.add(key)
        dbt = 1 if r['dbt'].strip() else 0; iop = 1 if r['iop'].strip() else 0
        kind, prog = kind2(org, dbt)
        country = clean(r['country']) or 'USA'
        s = st(r['state'])
        d = dict(org=org, contact=person(r['first'], r['last']), email=clean(r['email']), phone=phonefix(r['phone']) if country == 'USA' else clean(r['phone']), address=clean(r['address']).replace(' | ', ', '),
                 city=clean(r['city']).title() if clean(r['city']).islower() else clean(r['city']), state=s, zip=zipfix(r['zip'], country), country=country, dbt=dbt, iop=iop, kind=kind, program=prog,
                 list='Your list: treatment centers', check='unchecked', note='From your list; not checked against their website yet.',
                 priority=(1 if dbt and s in START else 2 if dbt or iop or s in START else 3))
        if org.startswith("St. Christopher"): d['note'] += ' Your list had this center twice; merged into one.'
        fx = FIX2.get(org)
        if fx:
            fx = dict(fx)
            if 'note' in fx and fx.get('check') is None and d['check'] == 'unchecked': fx['note'] = fx['note'] + ' Email not checked yet.'
            d.update(fx)
        if country != 'USA': d['priority'] = 3
        add(d)

# Her healthcare spreadsheet
SHEETS = {
 'Community Hospitals': ('Community hospital', 'partner'),
 'Federal Government Hospitals': ('Federal hospital (VA, IHS, military)', 'partner'),
 'Psychiatric Hospitals': ('Psychiatric hospital', 'partner'),
 'Long-Term Care Hospitals': ('Long-term care hospital', 'work'),
 'Adult Day Service Centers': ('Adult day center', 'work'),
 'Home Health Agencies': ('Home health agency', 'work'),
 'Hospice Agencies': ('Hospice', 'work'),
 'Nursing Homes': ('Nursing home', 'work'),
 'Residential Care Communities': ('Residential care community', 'work'),
 'Private Hospitals': ('Private medical practice or hospital', 'partner'),
 'University Hospitals': ('Hospital or health agency', 'partner'),
}
wb = openpyxl.load_workbook(SRC + 'US Healthcare Institutions for NewPath.xlsx')
LIST3 = 'NewPath healthcare list'
for name, (kind, prog) in SHEETS.items():
    ws = wb[name]
    for r in ws.iter_rows(min_row=2, values_only=True):
        if not r or not clean(r[0]): continue
        org = clean(r[0]); s = st(r[4])
        k, p = kind, prog
        if name == 'Psychiatric Hospitals' and re.search(r'associat|society|council|alliance|academy|federation', org, re.I):
            k, p = 'Psychiatric association', 'awareness'
        web = clean(r[11]) if len(r) > 11 else ''
        web = ('https://' + web if web and not web.startswith('http') else web) if re.search(r'\.[a-z]{2,}', web) else ''
        title = clean(r[8]); title = '' if title.lower() in ('administrative', 'owner') and False else title
        if name in ('Psychiatric Hospitals',): pr = 1 if s in START else 2
        elif name in ('Community Hospitals',): pr = 2 if s in START else 3
        else: pr = 3
        ph = phonefix(r[10])
        note = 'From the NewPath healthcare list (' + name + '); not checked against their website yet.'
        if clean(r[10]).startswith('9000000000'): note += ' The phone on the list was a placeholder.'
        add(dict(org=org, contact=person(r[6], r[7]), title=title, email=clean(r[9]), phone=ph, website=web, address=' '.join(x for x in (clean(r[1]), clean(r[2])) if x),
                 city=clean(r[3]).title() if clean(r[3]).isupper() else clean(r[3]), state=s, zip=zipfix(r[5]), kind=k, program=p, priority=pr, list=LIST3, note=note))
# "add these" sheet: teaching hospitals, names only
for r in wb['Sheet12'].iter_rows(min_row=2, values_only=True):
    if r and clean(r[0]):
        add(dict(org=clean(r[0]), kind='Teaching hospital (psychiatry department)', program='clinicians', priority=2, list=LIST3, check='nocontact',
                 note='From the “add these” tab of the NewPath list: name only. Find the psychiatry or DBT program lead before reaching out.'))
for r in wb['Other medical leads'].iter_rows(min_row=2, values_only=True):
    if r and clean(r[0]):
        e = clean(r[0])
        add(dict(org=e.split('@')[1], email=e, kind='UK medical organization', program='awareness', country='UK', priority=3, list=LIST3, note='From the “Other medical leads” tab: email only.'))

# Duplicate emails across leads
cnt = collections.Counter(l['email'].lower() for l in leads if l['email'])
for l in leads:
    n = cnt[l['email'].lower()] if l['email'] else 0
    if n > 1: l['note'] += f' The same email is on {n - 1} other lead' + ('s' if n > 2 else '') + ', so it may be a head-office inbox.'
# Unique ids
ids = collections.Counter()
for l in leads:
    ids[l['id']] += 1
    if ids[l['id']] > 1: l['id'] += f'-{ids[l["id"]]}'
json.dump(leads, open('/home/user/build/leads.json', 'w'), ensure_ascii=False, indent=0)
print(len(leads), collections.Counter(l['check'] for l in leads), collections.Counter(l['program'] for l in leads), collections.Counter(l['priority'] for l in leads))
