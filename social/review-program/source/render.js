// node render.js <outdir>
const { chromium } = require('playwright');
const path = require('path');
const A = path.join(__dirname, '../../chirp-social/gift/source/assets');
const OUT = process.argv[2];
const names = ['', 'chirp-review-program-square', 'chirp-review-program-linkedin'];
(async () => {
  const b = await chromium.launch();
  const p = await b.newPage({ viewport: { width: 1300, height: 1200 }, deviceScaleFactor: 1 });
  await p.goto('file://' + path.join(__dirname, 'posts.html'));
  await p.addScriptTag({ path: A + '/check.js' });
  await p.evaluate(() => document.fonts.ready);
  for (let i = 1; i < names.length; i++) {
    const el = p.locator('#p' + i);
    const o = await el.evaluate(e => window.__orphans(e));
    if (o.length) console.log('p' + i, 'SHORT LAST LINE:', JSON.stringify(o));
    const over = await el.evaluate(e => { const f = e.querySelector('.foot').getBoundingClientRect().top; let w = -999; for (const c of e.querySelectorAll('.list,.sub,h1')) w = Math.max(w, c.getBoundingClientRect().bottom - f); return Math.round(w); });
    console.log('p' + i, 'gap above footer', -over);
    const wide = await el.evaluate(e => [...e.querySelectorAll('*')].filter(x => { if (!x.firstChild || x.firstChild.nodeType !== 3) return false; const g = document.createRange(); g.selectNodeContents(x); return g.getBoundingClientRect().right > e.getBoundingClientRect().right - 40; }).map(x => x.textContent.slice(0, 30)));
    if (wide.length) console.log('p' + i, 'TOO WIDE:', JSON.stringify(wide));
    await el.screenshot({ path: `${OUT}/${names[i]}.png` });
  }
  await b.close();
})();
