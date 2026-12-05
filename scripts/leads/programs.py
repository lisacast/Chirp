# Extract ready-to-use copy from the two outreach .docx files into a PHP array for Chirp Internal.
import docx, json, re
def paras(f): return [p for p in docx.Document(f).paragraphs]
out = {}
# Programs doc: sections per program
P = paras('/mnt/project-files/chirp-programs/Chirp-Programs-Outreach.docx')
keys = {'Chirp for Families': 'families', 'Chirp for Education': 'education', 'Chirp Frontline': 'frontline', 'Chirp for Work': 'work', 'Chirp Campus': 'campus'}
cur = None; part = None
for p in P:
    t = p.text.strip(); sty = (p.style.name if p.style is not None else "")
    if t in keys and sty.startswith('Heading'):
        cur = out.setdefault(keys[t], {'who': '', 'pieces': []}); part = None; continue
    if cur is None: continue
    if t.startswith('Questions about any program'): cur = None; continue
    if t.startswith('Page:'): continue
    if t.startswith('Who to reach:'): cur['who'] = t.split(':', 1)[1].strip(); continue
    if sty.startswith('Heading') and t:
        part = {'title': t, 'text': ''}; cur['pieces'].append(part); continue
    if part is not None:
        part['text'] += (p.text + '\n')
for k in out:
    for pc in out[k]['pieces']: pc['text'] = re.sub(r'\n{3,}', '\n\n', pc['text']).strip()
# Clinician doc: keep the LinkedIn notes, post, emails and replies
C = paras('/mnt/project-files/chirp-pro/clinician-program/Chirp-Pro-Clinician-Program-Outreach.docx')
cl = {'who': 'DBT clinics and programs, DBT-trained therapists, adolescent DBT teams, skills group leaders, supervised associates. No license needed for people who work with a group Chirp can help.', 'pieces': []}
part = None; started = False
for p in C:
    t = p.text.strip(); sty = (p.style.name if p.style is not None else "")
    if t == 'LinkedIn': started = True; continue
    if not started: continue
    if sty.startswith('Heading') and t:
        if t in ('Email',): continue
        part = {'title': t, 'text': ''}; cl['pieces'].append(part); continue
    if part is not None: part['text'] += p.text + '\n'
for pc in cl['pieces']: pc['text'] = re.sub(r'\n{3,}', '\n\n', pc['text']).strip()
cl['pieces'] = [pc for pc in cl['pieces'] if pc['text']]
out['clinicians'] = cl
for k, v in out.items(): print(k, v['who'][:50], [pc['title'] for pc in v['pieces']])
def php(v):
    if isinstance(v, dict): return '[' + ', '.join(php(k) + ' => ' + php(x) for k, x in v.items()) + ']'
    if isinstance(v, list): return '[' + ', '.join(php(x) for x in v) + ']'
    return "'" + str(v).replace('\\', '\\\\').replace("'", "\\'") + "'"
open('/home/user/chirp/public/api/leads-programs.php', 'w').write('<?php\n// Ready-made outreach copy for each program, generated from the outreach .docx files by Claude (2026-12-05).\n// Shown in Chirp Internal > Leads and outreach > Programs and messages.\ndeclare(strict_types=1);\nreturn ' + php(out) + ';\n')
