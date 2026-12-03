const { chromium } = require('playwright');
const OUT = process.argv[2];
(async () => {
  const b = await chromium.launch();
  const p = await b.newPage({ viewport: { width: 1200, height: 1500 } });
  await p.goto('file://' + __dirname + '/posts.html');
  await p.addScriptTag({ path: __dirname + '/check.js' });
  await p.evaluate(() => document.fonts.ready);
  const names = { q1: 'ask-chirp', q2: 'cue-cards', q3: 'daily-reflection', q4: 'tools-menu', q5: 'mindful-timers', q6: 'gift-socks' };
  for (const [id, n] of Object.entries(names)) {
    const el = p.locator('#' + id);
    const o = await el.evaluate(e => window.__orphans(e)); if (o.length) console.log(id, 'SHORT:', JSON.stringify(o));
    const over = await el.evaluate(e => { const f = e.querySelector('.foot').getBoundingClientRect().top; let w = -999; for (const c of e.children) { if (c.classList.contains('foot')) continue; w = Math.max(w, c.getBoundingClientRect().bottom - f); } return Math.round(w); });
    if (over > -30) console.log(id, 'too close to footer', over);
    const wide = await el.evaluate(e => [...e.querySelectorAll('h1 .l')].filter(l => l.scrollWidth > 936).map(l => l.textContent)); if (wide.length) console.log(id, 'WIDE', wide);
    await el.screenshot({ path: `${OUT}/chirp-fb-post-${n}.png` });
  }
  await b.close();
})();
