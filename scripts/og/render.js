// Renders the per-page share images (1200x630) into public/og/. Usage: node scripts/og/render.js
const { chromium } = require('playwright'); const path = require('path');
(async () => {
  const b = await chromium.launch(); const pg = await b.newPage({ viewport: { width: 1200, height: 630 } });
  for (const k of (process.argv[2] ? [process.argv[2]] : ["pro", "partners", "gift", "groups", "learn", "news"])) {
    await pg.goto('file://' + path.join(__dirname, 'og.html') + '#' + k); await pg.reload(); await pg.evaluate(() => document.fonts.ready);
    // Flag any text block whose last line holds only 1-3 words.
    const bad = await pg.evaluate(() => [...document.querySelectorAll('h1,p')].map(el => { const r = document.createRange(); const words = el.textContent.split(' '); const tops = []; let node = el.firstChild, i = 0; for (const w of words) { r.setStart(node, i); r.setEnd(node, i + w.length); tops.push(Math.round(r.getBoundingClientRect().top)); i += w.length + 1; } const last = tops[tops.length - 1]; const n = tops.filter(t => t === last).length; return n <= 3 && new Set(tops).size > 1 ? el.tagName + ': ' + n + ' words on last line' : null; }).filter(Boolean));
    console.log(k, bad.length ? bad : 'ok');
    await pg.screenshot({ path: path.join(__dirname, '../../public/og/chirp-og-' + k + '.png') });
  }
  await b.close();
})();
