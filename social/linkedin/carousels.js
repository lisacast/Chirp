// Chirp LinkedIn carousels: data + renderer. Each carousel becomes a PDF (1080 x 1350 per page)
// plus PNG previews. Usage: node carousels.js <outDir>
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const C = [
  {
    id: 'c1-five-skills', tone: 'sky', accent: '#2563eb', tag: 'DBT skills',
    slides: [
      { cover: true, title: '5 DBT skills you can try in under 5 minutes', sub: 'Save this for the next time a feeling spikes. Each one takes less time than making a cup of tea.' },
      { kicker: 'Skill 1 · For big spikes', title: 'TIPP', emoji: '🧊', text: 'Splash cold water on your face or hold something cold for 30 seconds. Then breathe out longer than you breathe in.', note: 'Temperature, Intense exercise, Paced breathing, Paired muscle relaxation' },
      { kicker: 'Skill 2 · For spirals', title: 'Check the Facts', emoji: '🔎', list: ['What actually happened?', 'What story am I telling myself about it?', 'Does my feeling fit the facts, or the story?'] },
      { kicker: 'Skill 3 · For urges that won’t help', title: 'Opposite Action', emoji: '🔄', pairs: [['Want to hide?', 'Reach out to one person.'], ['Want to snap?', 'Speak softly and step back.']] },
      { kicker: 'Skill 4 · For overwhelm', title: '5-4-3-2-1 grounding', emoji: '🌿', list: ['5 things you can see', '4 things you can touch', '3 things you can hear', '2 things you can smell', '1 thing you can taste'] },
      { kicker: 'Skill 5 · For asking for what you need', title: 'DEAR MAN', emoji: '🤝', hl: true, chips: ['Describe', 'Express', 'Assert', 'Reinforce', 'stay Mindful', 'Appear confident', 'Negotiate'], text: 'A simple script for hard conversations that protects the relationship and your self-respect.' },
      { cta: true, title: 'The hard part is remembering them in the moment', text: 'Tell Chirp what’s going on in your own words, and it walks you through a skill that fits, in about a minute.', btn: 'Try Chirp free for 14 days' },
    ],
  },
  {
    id: 'c2-teen-app-questions', tone: 'mint', accent: '#0f7a47', tag: 'For counselors and parents',
    slides: [
      { cover: true, title: '5 questions to ask before recommending a mental health app to a teen', sub: 'A quick checklist for school counselors, therapists and parents. It works for any app, not just ours.' },
      { kicker: 'Question 1', title: 'Are conversations saved, and who can see them?', emoji: '🔒', text: 'Teens share real things. Look for apps that keep as little as possible, and say so plainly.' },
      { kicker: 'Question 2', title: 'Does it show ads or sell data?', emoji: '🚫', text: 'A mental health tool shouldn’t be paid for with a teen’s attention or personal information.' },
      { kicker: 'Question 3', title: 'Is crisis help easy to find on every screen?', emoji: '🆘', text: 'In the US, 988 (call or text) and Crisis Text Line (text HOME to 741741) should never be more than one tap away.' },
      { kicker: 'Question 4', title: 'Is it clear about what it is and isn’t?', emoji: '💬', text: 'A skills app is not therapy or an emergency service. Good apps say that out loud, and point to real help.' },
      { kicker: 'Question 5', title: 'Does it connect teens with trusted adults and real help?', emoji: '🫶', text: 'The best tools work alongside counselors, therapists, skills groups and family, never instead of them.' },
      { cta: true, title: 'How Chirp answers these five', checks: ['Every chat starts fresh and is never saved', 'No ads, ever', 'Get help now button on every page', 'Educational skills app, not a medical service', 'Built to work alongside care'], btn: 'Ages 13+ · playchirp.com' },
    ],
  },
  {
    id: 'c3-between-sessions', tone: 'lilac', accent: '#6a2fe0', tag: 'For clinicians',
    slides: [
      { cover: true, title: 'Skills are learned in session. They grow stronger in everyday life.', sub: 'How Chirp supports everyday DBT practice, alongside your care.' },
      { kicker: 'Step 1', title: 'Your client says what’s happening, in their own words', chat: ['my mom and I had a huge fight and I want to scream 😤', 'That sounds really hard. Want to try TIPP with me first? Cold water, then slow breathing. It takes about a minute.'] },
      { kicker: 'Step 2', title: 'Chirp suggests a skill that fits and walks them through it', chips: ['Emotion regulation', 'Distress tolerance', 'Mindfulness', 'Interpersonal effectiveness', 'Chain analysis'], text: 'Guidance stays focused on DBT skills, step by step.' },
      { kicker: 'Inside the app', title: 'Practice that fits real life', stats: [['26', 'skill cards'], ['100+', 'quick tools'], ['1 min', 'guided skills'], ['Daily', 'plan and mood check-ins']] },
      { kicker: 'Ideas for your practice', title: 'Ways clinicians can use Chirp', list: ['Suggest a skill card as practice for the week', 'Use a quick tool when distress is high, then bring it to session', 'Warm up with a guided chain analysis', 'Keep clients practicing while on a waitlist'] },
      { kicker: 'Safety and privacy', title: 'Designed with care', checks: ['Chats start fresh and are never saved', 'No ads', 'Crisis lines one tap away on every page', 'Ages 13 and up', '$4.99 a month after a 14-day free trial'] },
      { cta: true, title: 'Clinicians, I would really love your honest feedback on Chirp', text: 'Request a free review account at support@playchirp.com and tell me what would make Chirp more useful for your clients.', btn: 'support@playchirp.com' },
    ],
  },
  {
    id: 'c4-chain-analysis', tone: 'blush', accent: '#c81e4a', tag: 'DBT skills',
    slides: [
      { cover: true, title: 'A bad night, broken down link by link', sub: 'Chain analysis is one of DBT’s most eye-opening skills. Here’s how it works, with an everyday example.' },
      { kicker: 'Link 1 · Vulnerabilities', title: 'What made me more sensitive today?', emoji: '😴', text: 'Short on sleep. Skipped lunch. A stressful week at school or work.' },
      { kicker: 'Link 2 · Prompting event', title: 'What set it off?', emoji: '📱', text: 'A friend cancels plans at the last minute.' },
      { kicker: 'Link 3 · Thoughts, feelings, urges', title: 'What happened inside?', chain: ['“They don’t care about me”', 'Hurt, then angry', 'Urge to send a sharp text'] },
      { kicker: 'Link 4 · The behavior and what followed', title: 'What did I do, and then what?', emoji: '💥', text: 'Sent a harsh text. Felt worse right away, and my friend was hurt too.' },
      { kicker: 'The best part · Solutions', title: 'Where could this chain break the next time around?', checks: ['Eat and rest before a big evening', 'Check the Facts before reacting', 'Wait 10 minutes before texting', 'Repair: a kind, honest apology'] },
      { cta: true, title: 'Chirp walks you through a chain analysis, step by step', text: 'See what led to a hard moment and plan a different next time, with a friendly guide on your phone.', btn: 'Try Chirp free for 14 days' },
    ],
  },
];

const esc = s => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;');

function slideHtml(c, s, i, n) {
  const top = `<div class="top"><div class="logo"><img src="mascot.png">Chirp</div><span class="pill">${i + 1} / ${n}</span></div>`;
  const foot = `<div class="foot"><span class="url">playchirp.com</span>${i < n - 1 ? '<span class="swipe">Swipe →</span>' : '<span class="fine">Not a medical service. In a crisis, call or text 988 (US).</span>'}</div>`;
  if (s.cover) {
    return `<section class="slide cover">${top}<span class="tag">${esc(c.tag)}</span><h1>${esc(s.title)}</h1><p class="sub">${esc(s.sub)}</p><img class="bird" src="mascot.png">${foot}</section>`;
  }
  let body = '';
  const simple = s.emoji && s.text && !s.chips && !s.list && !s.pairs && !s.checks;
  if (simple) body += `<div class="card big"><div class="emo emoji">${s.emoji}</div><p class="text">${esc(s.text)}</p></div>`;
  else if (s.emoji) body += `<div class="emo emoji">${s.emoji}</div>`;
  if (s.text && !s.chips && !s.cta && !simple) body += `<p class="text">${esc(s.text)}</p>`;
  if (s.note) body += `<p class="note">${esc(s.note)}</p>`;
  if (s.list) body += `<ol class="list">${s.list.map(x => `<li>${esc(x)}</li>`).join('')}</ol>`;
  if (s.pairs) body += s.pairs.map(([a, b]) => `<div class="pair"><span class="q">${esc(a)}</span><span class="a">${esc(b)}</span></div>`).join('');
  if (s.chips) body += `<div class="chips">${s.chips.map(x => `<span class="chip">${s.hl ? esc(x).replace(/[A-Z]/, m => `<i>${m}</i>`) : esc(x)}</span>`).join('')}</div>` + (s.text ? `<p class="text">${esc(s.text)}</p>` : '');
  if (s.chat) body += `<div class="chat card"><div class="bubble me">${esc(s.chat[0])}</div><div class="row bot-row"><img src="mascot.png"><div class="bubble bot">${esc(s.chat[1])}</div></div></div>`;
  if (s.stats) body += `<div class="stats">${s.stats.map(([a, b]) => `<div class="stat card"><b>${esc(a)}</b><span>${esc(b)}</span></div>`).join('')}</div>`;
  if (s.checks) body += `<ul class="checks">${s.checks.map(x => `<li>${esc(x)}</li>`).join('')}</ul>`;
  if (s.chain) body += `<div class="chainv">${s.chain.map(x => `<div class="link card">${esc(x)}</div>`).join('<div class="arrow">↓</div>')}</div>`;
  if (s.cta) {
    if (s.text) body += `<p class="text">${esc(s.text)}</p>`;
    body += `<div><span class="btn">${esc(s.btn)}</span></div><img class="bird small" src="mascot.png">`;
  }
  return `<section class="slide${s.cta ? ' cta' : ''}">${top}${s.kicker ? `<div class="kicker">${esc(s.kicker)}</div>` : ''}<h2>${esc(s.title)}</h2><div class="body">${body}</div>${foot}</section>`;
}

function page(c) {
  return `<!doctype html><html><head><meta charset="utf-8"><link rel="stylesheet" href="base.css"><style>
@page{size:1080px 1350px;margin:0}
html,body{background:#fff}
.slide{width:1080px;height:1350px;position:relative;overflow:hidden;padding:64px 76px;display:flex;flex-direction:column;background:var(--tint);page-break-after:always;break-after:page}
.slide:last-child{page-break-after:auto;break-after:auto}
:root{--tint:var(--p-${c.tone});--acc:${c.accent}}
.top{display:flex;justify-content:space-between;align-items:center}.top .pill{font-size:24px;padding:10px 20px}
.tag{align-self:flex-start;margin-top:70px;background:var(--acc);color:#fff;border-radius:999px;padding:10px 24px;font-weight:800;font-size:26px}
h1{font-family:var(--disp);font-weight:800;font-size:96px;line-height:.98;letter-spacing:-.02em;margin-top:30px;text-wrap:balance;max-width:900px}
.sub{font-size:36px;line-height:1.35;color:var(--soft);font-weight:500;margin-top:30px;max-width:760px;text-wrap:pretty}
.bird{position:absolute;width:380px;right:40px;bottom:120px}.bird.small{width:230px;right:60px;bottom:150px}
.kicker{margin-top:64px;font-size:26px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--acc)}
h2{font-family:var(--disp);font-weight:800;font-size:76px;line-height:1.02;letter-spacing:-.015em;margin-top:14px;text-wrap:balance}
.body{flex:1;display:flex;flex-direction:column;justify-content:center;gap:30px;padding:30px 0 120px}
.emo{font-size:150px;line-height:1}.card.big{padding:60px 56px;display:flex;flex-direction:column;gap:34px}
.text{font-size:50px;line-height:1.34;font-weight:500;text-wrap:pretty}
.note{font-size:27px;color:var(--soft);font-weight:600;text-wrap:pretty}
.list{list-style:none;counter-reset:n;display:flex;flex-direction:column;gap:20px}.list li{counter-increment:n;background:#fff;border:2px solid var(--hair);border-radius:28px;padding:24px 30px 24px 96px;position:relative;font-size:38px;font-weight:700;line-height:1.25}
.list li:before{content:counter(n);position:absolute;left:26px;top:50%;transform:translateY(-50%);width:50px;height:50px;border-radius:50%;background:var(--acc);color:#fff;display:grid;place-items:center;font-size:28px;font-weight:800}
.pair{background:#fff;border:2px solid var(--hair);border-radius:30px;padding:30px 34px;display:flex;flex-direction:column;gap:8px}.pair .q{font-size:32px;color:var(--soft);font-weight:700}.pair .a{font-family:var(--disp);font-weight:800;font-size:52px;line-height:1.05;color:var(--acc)}
.chips{display:flex;flex-wrap:wrap;gap:14px}.chip{background:#fff;border:2px solid var(--hair);border-radius:999px;padding:14px 26px;font-size:34px;font-weight:800}.chip i{font-style:normal;color:var(--acc)}
.chat{padding:34px;display:flex;flex-direction:column;gap:22px}.chat .bubble{font-size:34px;max-width:88%}.bot-row{gap:16px;align-items:flex-end}.bot-row img{width:70px}
.stats{display:grid;grid-template-columns:1fr 1fr;gap:22px}.stat{padding:34px;display:flex;flex-direction:column;gap:6px}.stat b{font-family:var(--disp);font-size:88px;line-height:1;color:var(--acc)}.stat span{font-size:32px;font-weight:700;color:var(--soft)}
.checks{list-style:none;display:flex;flex-direction:column;gap:18px}.checks li{position:relative;padding-left:76px;font-size:38px;font-weight:700;line-height:1.25}
.checks li:before{content:"✓";position:absolute;left:0;top:-2px;width:52px;height:52px;border-radius:50%;background:var(--yellow);display:grid;place-items:center;font-size:30px;font-weight:900}
.chainv{display:flex;flex-direction:column;align-items:stretch;gap:6px}.link{padding:26px 32px;font-size:40px;font-weight:800;text-align:center}.arrow{text-align:center;font-size:44px;color:var(--acc);font-weight:900;line-height:1}
.cta h2{margin-top:110px;font-size:84px}.cta .body{justify-content:flex-start;padding-top:40px}.cta .btn{font-size:36px;padding:24px 44px;margin-top:10px}
.foot{position:absolute;left:76px;right:76px;bottom:56px;display:flex;justify-content:space-between;align-items:center;gap:30px}
.url{font-family:var(--disp);font-weight:800;font-size:36px}.swipe{font-weight:800;font-size:30px;background:#fff;border-radius:999px;padding:12px 26px;border:2px solid var(--hair)}
.fine{font-size:21px;color:var(--soft);font-weight:600;text-align:right;max-width:560px;text-wrap:pretty}
</style></head><body>${c.slides.map((s, i) => slideHtml(c, s, i, c.slides.length)).join('')}</body></html>`;
}

(async () => {
  const OUT = process.argv[2];
  const b = await chromium.launch();
  const p = await b.newPage({ viewport: { width: 1080, height: 1350 } });
  for (const c of C) {
    const file = path.join(__dirname, c.id + '.html');
    fs.writeFileSync(file, page(c));
    await p.goto('file://' + file);
    await p.addScriptTag({ path: path.join(__dirname, 'check.js') });
    await p.evaluate(() => document.fonts.ready);
    await p.evaluate(() => {
      const sel = 'h1,h2,.sub,.text,.note,li,.bubble,.pair .a,.link,.fine,.stat span';
      document.querySelectorAll(sel).forEach(el => {
        if (!window.__orphans(el).length) return;
        const w0 = el.getBoundingClientRect().width, fs0 = parseFloat(getComputedStyle(el).fontSize);
        for (const tw of ['balance', 'wrap']) { el.style.textWrap = tw; for (let f = 1; f >= 0.7; f -= 0.03) {
          el.style.fontSize = (fs0 * f) + 'px';
          for (let k = 1; k >= 0.66; k -= 0.02) { el.style.maxWidth = (w0 * k) + 'px'; if (!window.__orphans(el).length) return; }
          el.style.maxWidth = '';
          if (!window.__orphans(el).length) return;
        } }
        el.style.fontSize = ''; el.style.maxWidth = ''; el.style.textWrap = '';
      });
    });
    const slides = p.locator('.slide');
    const n = await slides.count();
    for (let i = 0; i < n; i++) {
      const el = slides.nth(i);
      const issues = await el.evaluate(e => {
        const o = window.__orphans(e);
        const foot = e.querySelector('.foot').getBoundingClientRect().top;
        const body = e.querySelector('.body,.sub');
        const bottom = body ? Math.max(0, ...[...body.querySelectorAll('*')].map(x => x.getBoundingClientRect().bottom), body.classList.contains('sub') ? body.getBoundingClientRect().bottom : 0) : 0;
        if (bottom > foot - 20) o.push('OVERFLOW by ' + Math.round(bottom - foot + 20));
        return o;
      });
      if (issues.length) console.log(c.id, 'slide', i + 1, issues);
      await el.screenshot({ path: path.join(OUT, `${c.id}-${String(i + 1).padStart(2, '0')}.png`) });
    }
    await p.pdf({ path: path.join(OUT, `chirp-linkedin-${c.id}.pdf`), width: '1080px', height: '1350px', printBackground: true });
  }
  await b.close();
})();
