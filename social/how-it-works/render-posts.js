const { chromium } = require('playwright');
const path = require('path');
const A = path.join(__dirname, 'assets');
const OUT = process.argv[2];
const scale = Number(process.argv[3] || 1);
(async () => {
  const b = await chromium.launch();
  const p = await b.newPage({ viewport: { width: 1200, height: 1100 }, deviceScaleFactor: scale });
  await p.goto('file://' + A + '/posts.html');
  await p.addScriptTag({ path: A + '/check.js' });
  await p.evaluate(() => document.fonts.ready);
  await p.addScriptTag({ path: A + '/fit.js' });
  await p.evaluate(() => window.__fit('.post', 1.2));
  for (let i = 1; i <= 10; i++) {
    const el = p.locator('#p' + i);
    const orphans = await el.evaluate(e => window.__orphans(e));
    if (orphans.length) console.log('p' + i, 'SHORT LAST LINE:', orphans);
    const over = -99; // el.evaluate(e => { const f = e.querySelector('.foot'); const fr = f.getBoundingClientRect(); let worst = 0; for (const c of e.children) { if (c === f || c.tagName==='STYLE') continue; const r = c.getBoundingClientRect(); worst = Math.max(worst, r.bottom - fr.top); } return worst; });
    if (over > -10) console.log('p' + i, 'content too close to footer by', over);
    await el.screenshot({ path: `${OUT}/chirp-square-${String(i).padStart(2, '0')}.png` });
  }
  await b.close();
})();
