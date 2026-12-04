// Chirp LinkedIn carousels: data + renderer. Each carousel becomes a PDF (1080 x 1350 per page)
// plus PNG previews. Usage: node carousels.js <outDir>
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const C = [
  {
    id: 'c1-everyday-skills', tone: 'sky', accent: '#2563eb', tag: 'Everyday skills',
    slides: [
      { cover: true, title: '5 things to try when a feeling gets too big', sub: 'Each one takes less time than making a cup of tea. Save this for the next hard moment.' },
      { kicker: '1 · When it all feels like too much', title: 'Cool your body down', emoji: '🧊', text: 'Splash cold water on your face or hold something cold for 30 seconds. Then breathe out longer than you breathe in.' },
      { kicker: '2 · When your mind starts spiraling', title: 'Split what happened from the story', emoji: '🔎', list: ['What actually happened?', 'What story am I telling myself about it?', 'Does my feeling fit the facts, or the story?'] },
      { kicker: '3 · When the urge won’t help you', title: 'Do the opposite of the urge', emoji: '🔄', pairs: [['Want to hide?', 'Reach out to one person.'], ['Want to snap?', 'Speak softly and step back.']] },
      { kicker: '4 · When everything is too loud', title: '5-4-3-2-1: come back to the room', emoji: '🌿', list: ['5 things you can see', '4 things you can touch', '3 things you can hear', '2 things you can smell', '1 thing you can taste'] },
      { kicker: '5 · When you need to ask for something', title: 'Ask clearly and kindly', emoji: '🤝', list: ['Say what happened, just the facts', 'Say how you feel about it', 'Ask for one clear thing', 'Say why it helps you both'] },
      { cta: true, title: 'The hard part is remembering them in the moment', text: 'Tell Chirp what’s going on in your own words, and it walks you through a skill that fits, in about a minute.', btn: 'Try Chirp free for 14 days' },
    ],
  },
  {
    id: 'c4-bad-night', tone: 'blush', accent: '#c81e4a', tag: 'Everyday skills',
    slides: [
      { cover: true, title: 'A bad night, broken down step by step', sub: 'Looking back at a hard moment, one step at a time, shows you where it can go differently next time.' },
      { kicker: 'Step 1 · What made today harder', title: 'What made me more sensitive today?', emoji: '😴', text: 'Short on sleep. Skipped lunch. A stressful week at school or work.' },
      { kicker: 'Step 2 · What set it off', title: 'What happened right before?', emoji: '📱', text: 'A friend cancels plans at the last minute.' },
      { kicker: 'Step 3 · What happened inside', title: 'What did I think, feel and want to do?', chain: ['“They don’t care about me”', 'Hurt, then angry', 'Urge to send a sharp text'] },
      { kicker: 'Step 4 · What I did, and then what', title: 'What did I do, and what followed?', emoji: '💥', text: 'Sent a harsh text. Felt worse right away, and my friend was hurt too.' },
      { kicker: 'The best part · Next time', title: 'Where could this go differently the next time around?', checks: ['Eat and rest before a big evening', 'Ask: what actually happened?', 'Wait 10 minutes before texting', 'Make it right with a kind, honest apology'] },
      { cta: true, title: 'Chirp walks you through it, step by step', text: 'See what led to a hard moment and plan a different next time, with a friendly guide on your phone.', btn: 'Try Chirp free for 14 days' },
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
