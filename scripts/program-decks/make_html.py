import json, html, sys
d = json.load(open('/tmp/deck/programs.json'))
TONES = {'fam': ('#C2571A', '#FFF1E6'), 'edu': ('#2563EB', '#EAF1FF'), 'front': ('#C8414F', '#FDECEE'), 'work': ('#B45309', '#FDF3E3'), 'campus': ('#15803D', '#EAF7EE')}
E = lambda s: html.escape(str(s))
MASCOT = '/home/user/chirp/public/mascot-512.png'

CSS = """
@font-face{font-family:Baloo;src:url(/home/user/chirp/public/fonts/baloo2.woff2)}
@font-face{font-family:Fig;src:url(/home/user/chirp/public/fonts/figtree.woff2)}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Fig;color:#14121F}
.s{width:1280px;height:720px;position:relative;overflow:hidden;background:#fff;page-break-after:always}
.bgband{position:absolute;left:0;top:0;width:1280px;height:720px;background:var(--bg)}
.kick{position:absolute;font-weight:800;font-size:20px;color:var(--c);letter-spacing:.06em;text-transform:uppercase}
h1,h2,h3{font-family:Baloo;font-weight:800}
.t{position:absolute;text-wrap:pretty}
.f{position:static;text-wrap:pretty}
.card{padding:28px 24px}
.wrapc{position:absolute;display:flex;flex-direction:column}
.card{position:absolute;background:#fff;border-radius:22px;border:1px solid #E4E8E6}
.bar{position:absolute;height:6px;border-radius:22px 22px 0 0;background:var(--c)}
.num{position:absolute;width:44px;height:44px;border-radius:22px;background:var(--c);color:#fff;font-weight:800;font-size:22px;display:flex;align-items:center;justify-content:center}
.foot{position:absolute;left:64px;bottom:28px;font-size:16px;font-weight:700;color:#6B6880}
.pg{position:absolute;right:64px;bottom:28px;font-size:16px;font-weight:700;color:#6B6880}
"""

def slide(inner, n, key, bg=False):
    return f'<section class="s">{"<div class=\"bgband\" data-k=\"rect\"></div>" if bg else ""}{inner}<div class="foot t" data-k="text">Chirp · playchirp.com/{key}</div><div class="pg t" data-k="text">§</div></section>'

SUB = {'families': 'Shared words for hard moments at home, and a space for each person 13 and up to practice.', 'education': 'A free year of Chirp Pro for school counselors, teachers and youth staff, and a skills app for students 13 and up.', 'campus': 'A skills app college students can open at 2 a.m., and a free year of Chirp Pro for the staff who support them.', 'frontline': 'Two jobs in one app: handle difficult people in stressful moments, and come back down after the call.'}
for key, p in d.items():
    c, bg = TONES[p['tone']]
    S = []
    # 1 title
    S.append(f'''<section class="s"><div class="bgband" data-k="rect"></div>
<div class="wrapc" style="left:72px;top:0;height:720px;width:700px;justify-content:center;gap:26px">
<div class="kick f" data-k="text">{E(p['name'])}</div>
<h1 class="f" data-k="text" style="font-size:56px;line-height:1.05;width:760px;text-wrap:balance">{E(p['title'])}</h1>
<p class="f" data-k="text" style="font-size:24px;line-height:1.35;color:#3B4048;width:660px">{E(SUB.get(key, p['card']))}</p>
<p class="f" data-k="text" style="font-size:20px;font-weight:800;color:{c}">playchirp.com/{key}</p></div>
<img data-k="img" src="{MASCOT}" style="position:absolute;right:56px;top:210px;width:300px;height:300px"></section>''')
    if 'uses' in p:
        u = ''
        for i, (em, k, h, t) in enumerate(p['uses']):
            x = 64 + i * 584
            u += f'''<div class="card" data-k="rect" style="left:{x}px;top:176px;width:560px;height:380px;padding:34px 34px"><div class="f" data-k="text" style="font-size:20px;font-weight:800;color:{c};letter-spacing:.04em;text-transform:uppercase">{em} {i+1}. {E(k)}</div>
<h3 class="f" data-k="text" style="font-size:32px;line-height:1.12;margin-top:14px">{E(h)}</h3>
<p class="f" data-k="text" style="font-size:21px;line-height:1.38;color:#3B4048;margin-top:14px">{E(t)}</p></div><div class="bar" data-k="rect" style="left:{x}px;top:176px;width:560px"></div>'''
        S.append(slide(f'<h2 class="t" data-k="text" style="left:64px;top:64px;width:1100px;font-size:44px;line-height:1.1">Two ways Chirp helps</h2>{u}', 0, key, True))
    # 2 moments
    cards = ''
    for i, (em, h, t) in enumerate(p['moments']):
        x = 64 + (i % 3) * 392; y = 196 + (i // 3) * 232
        cards += f'''<div class="card" data-k="rect" style="left:{x}px;top:{y}px;width:368px;height:212px;padding:22px 24px"><div class="f" data-k="text" style="font-size:28px;line-height:1.1">{em}</div>
<h3 class="f" data-k="text" style="font-size:22px;line-height:1.15;margin-top:8px">{E(h)}</h3>
<p class="f" data-k="text" style="font-size:17px;line-height:1.35;color:#3B4048;margin-top:6px">{E(t)}</p></div><div class="bar" data-k="rect" style="left:{x}px;top:{y}px;width:368px"></div>'''
    S.append(f'''<section class="s"><div class="bgband" data-k="rect"></div>
<h2 class="t" data-k="text" style="left:64px;top:52px;width:1100px;font-size:44px;line-height:1.1">{E(p['moments_h'])}</h2>
<p class="t" data-k="text" style="left:64px;top:118px;width:1100px;font-size:20px;line-height:1.35;color:#3B4048">{E(p['moments_sub'])}</p>{cards}''' + '<div class="foot t" data-k="text">Chirp · playchirp.com/' + key + '</div><div class="pg t" data-k="text">§</div></section>')
    # 3 how
    steps = ''
    for i, (h, t) in enumerate(p['how']):
        x = 64 + i * 292
        steps += f'''<div class="card" data-k="rect" style="left:{x}px;top:170px;width:272px;height:380px"><div class="num" data-k="text" style="position:static">{i+1}</div>
<h3 class="f" data-k="text" style="font-size:24px;line-height:1.15;margin-top:18px">{E(h)}</h3>
<p class="f" data-k="text" style="font-size:18px;line-height:1.38;color:#3B4048;margin-top:10px">{E(t)}</p></div>'''
    S.append(slide(f'<h2 class="t" data-k="text" style="left:64px;top:64px;width:1100px;font-size:44px;line-height:1.1">{E(p["how_h"])}</h2>{steps}', 3, key, True))
    # 4 offer
    off = ''
    for i, (tone, h, items, cta) in enumerate(p['offer']):
        x = 64 + i * 584
        li = ''.join(f'<li style="margin-bottom:10px">{E(it)}</li>' for it in items)
        off += f'''<div class="card" data-k="rect" style="left:{x}px;top:170px;width:560px;height:340px;padding:30px 32px"><h3 class="f" data-k="text" style="font-size:28px;line-height:1.15">{E(h)}</h3>
<ul class="f" data-k="list" style="font-size:19px;line-height:1.35;color:#3B4048;padding-left:22px;margin-top:16px">{li}</ul></div><div class="bar" data-k="rect" style="left:{x}px;top:170px;width:560px"></div>'''
    S.append(slide(f'''<h2 class="t" data-k="text" style="left:64px;top:64px;width:1100px;font-size:44px;line-height:1.1">{E(p["offer_h"])}</h2>{off}
<p class="t" data-k="text" style="left:64px;top:540px;width:1150px;font-size:17px;line-height:1.35;color:#5F6470">{E(p["offer_note"])}</p>''', 4, key, True))
    # 5 questions
    q = ''
    for i, (qq, aa) in enumerate(p['faq'][:3]):
        y = 168 + i * 160
        q += f'''<div class="card" data-k="rect" style="left:64px;top:{y}px;width:1152px;height:142px;padding:22px 32px"><h3 class="f" data-k="text" style="font-size:24px;line-height:1.15;color:{c}">{E(qq)}</h3>
<p class="f" data-k="text" style="font-size:19px;line-height:1.35;color:#3B4048;margin-top:8px">{E(aa)}</p></div>'''
    S.append(slide(f'<h2 class="t" data-k="text" style="left:64px;top:64px;width:1100px;font-size:44px;line-height:1.1">Questions people ask</h2>{q}', 5, key, True))
    if 'staff' in p:
        sh, ssub, scards = p['staff']
        sc = ''
        for i, (h, t) in enumerate(scards):
            x = 64 + i * 392
            sc += f'''<div class="card" data-k="rect" style="left:{x}px;top:300px;width:368px;height:250px;padding:26px 26px"><h3 class="f" data-k="text" style="font-size:25px;line-height:1.15;color:{c}">{E(h)}</h3>
<p class="f" data-k="text" style="font-size:19px;line-height:1.38;color:#3B4048;margin-top:10px">{E(t)}</p></div><div class="bar" data-k="rect" style="left:{x}px;top:300px;width:368px"></div>'''
        S.append(slide(f'''<div class="kick t" data-k="text" style="left:64px;top:56px">For staff and campus leaders</div><h2 class="t" data-k="text" style="left:64px;top:92px;width:1100px;font-size:44px;line-height:1.1">{E(sh)}</h2>
<p class="t" data-k="text" style="left:64px;top:160px;width:1100px;font-size:21px;line-height:1.38;color:#3B4048">{E(ssub)}</p>{sc}''', 0, key, True))
    # 6 close
    start = ("Students can start free at playchirp.com/join. Campus staff can apply for a free year of Chirp Pro, or ask about covering students, at playchirp.com/campus." if key == 'campus' else None) or (f"Apply for a free year at playchirp.com/{key}, or ask about your whole {'school' if key=='education' else 'campus' if key=='campus' else 'team'} with the form on the same page."
             if p['apply'] else (f"Give Chirp at playchirp.com/gift, or tell us about the families you serve at playchirp.com/{key}." if key == 'families' else f"Tell us about your team at playchirp.com/{key} and we’ll set up a short call. No commitment."))
    S.append(f'''<section class="s"><div class="bgband" data-k="rect"></div>
<h2 class="t" data-k="text" style="left:72px;top:110px;width:720px;font-size:54px;line-height:1.08">Let’s talk about what would help your people</h2>
<p class="t" data-k="text" style="left:72px;top:300px;width:680px;font-size:23px;line-height:1.4;color:#3B4048">{E(start)}</p>
<p class="t" data-k="text" style="left:72px;top:450px;width:680px;font-size:26px;line-height:1.35;font-weight:800">Lisa, Chirp Support</p>
<p class="t" data-k="text" style="left:72px;top:490px;width:680px;font-size:24px;line-height:1.35;font-weight:700;color:{c}">support@playchirp.com</p>
<p class="t" data-k="text" style="left:72px;top:590px;width:1100px;font-size:15px;line-height:1.35;color:#5F6470">Chirp is a skills practice app for ages 13 and up. It isn’t therapy, a medical service or a crisis line. In a crisis, call or text 988, or call 911.</p>
<img data-k="img" src="{MASCOT}" style="position:absolute;right:90px;top:120px;width:340px;height:340px"></section>''')
    S = [x.replace('>§<', '>' + str(i + 1) + '<') for i, x in enumerate(S)]
    doc = f'<!doctype html><html><head><meta charset="utf-8"><style>{CSS} :root{{--c:{c};--bg:{bg}}}</style></head><body>{"".join(S)}</body></html>'
    open(f'/tmp/deck/{key}.html', 'w').write(doc)
print('ok')
