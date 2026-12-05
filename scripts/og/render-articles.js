// Renders one 1200x630 share image per article into public/og/learn/<slug>.jpg.
// Usage: npx tsc src/data/articles.ts --outDir /tmp/arts --module commonjs --target es2020 --skipLibCheck --resolveJsonModule --esModuleInterop
//        node scripts/og/render-articles.js /tmp/arts/articles.js
const { chromium } = require('playwright'); const path = require('path'); const fs = require('fs');
const { ARTICLES, SECTIONS, readMinutes } = require(path.resolve(process.argv[2]));
const TINT = { '#1A56C4': '#D8E6FF', '#0B7285': '#D3F0F3', '#B83D0B': '#FFE0D2', '#7B2CBF': '#E9D9FF', '#187A4A': '#D5F2E3', '#C2410C': '#FFE4CC' };
const EVERYDAY = ['Hard Moments', 'Overthinking and Worry', 'People in Your Life', 'Being Kind to Yourself'];
// Optional 3rd arg: only render these slugs (comma-separated).
const ONLY = process.argv[3] ? new Set(process.argv[3].split(',')) : null;
(async () => {
  const out = path.join(__dirname, '../../public/og/learn'); fs.mkdirSync(out, { recursive: true });
  const b = await chromium.launch(); const pg = await b.newPage({ viewport: { width: 1200, height: 630 } });
  for (const a of ARTICLES.filter((x) => !ONLY || ONLY.has(x.slug))) {
    const sec = SECTIONS.find((s) => s.name === a.section) || { color: '#0B7285' };
    const h = a.title.length > 60 ? a.title.replace(/: a complete guide$/, '') : a.title;
    const v = { tag: a.section.toUpperCase(), tc: sec.color, g1: TINT[sec.color] || '#D3F0F3', h, p: a.dek, c: ['Free to read', readMinutes(a) + ' min read', EVERYDAY.includes(a.section) ? 'Everyday skills' : 'DBT skills'] };
    await pg.goto('file://' + path.join(__dirname, 'og.html') + '#' + encodeURIComponent(JSON.stringify(v))); await pg.reload(); await pg.evaluate(() => document.fonts.ready);
    await pg.screenshot({ path: path.join(out, a.slug + '.jpg'), type: 'jpeg', quality: 84 });
  }
  console.log('rendered', ARTICLES.length);
  await b.close();
})();
