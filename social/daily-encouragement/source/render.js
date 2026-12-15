// node render.js <outdir>  renders daily encouragement squares from posts.json; flags short last lines / overflow
const { chromium } = require('playwright');
const path = require('path'); const fs = require('fs');
const A = path.join(__dirname, '../../gift/source/assets');
const posts = JSON.parse(fs.readFileSync(path.join(__dirname, 'posts.json'), 'utf8'));
const OUT = process.argv[2]; const only = process.argv[3];
const esc = s => s.replace(/&/g,'&amp;').replace(/</g,'&lt;');
const css = `
.post{width:1080px;height:1080px;position:relative;overflow:hidden;padding:64px 76px;display:flex;flex-direction:column}
.top{display:flex;justify-content:space-between;align-items:center}
.logo{font-size:42px}.logo img{width:62px;height:62px}
.eyebrow{font-size:24px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--soft)}
h1{font-family:var(--disp);font-weight:800;font-size:84px;line-height:1.08;letter-spacing:-.015em;margin-top:150px}
h1 .l{display:block;white-space:nowrap}
.sub{font-size:36px;line-height:1.35;font-weight:500;margin-top:30px;color:#3d3a48;text-wrap:pretty;max-width:900px}
.try{margin-top:auto;margin-bottom:110px;background:#fff;border-radius:28px;padding:28px 34px;display:flex;gap:24px;align-items:center;box-shadow:0 10px 0 rgba(20,18,31,.06)}
.try img{width:88px;height:88px;flex:none}
.try .k{font-size:21px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;margin-bottom:6px}
.try p{font-size:31px;line-height:1.3;font-weight:600;text-wrap:balance}
.foot{position:absolute;left:76px;right:76px;bottom:52px;display:flex;justify-content:space-between;align-items:flex-end}
.url{font-family:var(--disp);font-weight:800;font-size:36px}
.note{font-size:20px;font-weight:600;color:var(--soft);text-align:right}
.dots{position:absolute;right:-80px;top:170px;width:300px;height:300px;border-radius:50%;opacity:.18}`;
const sec = p => `<section class="post" id="p${p.id}" style="background:${p.bg}">

<div class="top"><div class="logo"><img src="${A}/mascot.png">Chirp</div><span class="eyebrow">${esc(p.eyebrow)}</span></div>
<h1><span class="l">${esc(p.h1[0])}</span><span class="l" style="color:${p.accent}">${esc(p.h1[1])}</span></h1>
<p class="sub">${esc(p.sub)}</p>
<div class="try"><img src="${A}/mascot.png"><div><div class="k" style="color:${p.accent}">Try this today</div><p>${esc(p.try)}</p></div></div>
<div class="foot"><span class="url">playchirp.com</span><span class="note">Small skills for everyday feelings</span></div></section>`;
(async () => {
  const html = `<!doctype html><html><head><meta charset="utf-8"><link rel="stylesheet" href="${A}/base.css"><style>${css}</style></head><body>${posts.filter(p=>!only||p.id===only).map(sec).join('')}</body></html>`;
  const f = path.join(OUT, '_page.html'); fs.writeFileSync('/tmp/_daily.html', html);
  const b = await chromium.launch();
  const pg = await b.newPage({ viewport: { width: 1200, height: 1200 }, deviceScaleFactor: 1 });
  await pg.goto('file:///tmp/_daily.html');
  await pg.addScriptTag({ path: A + '/check.js' });
  await pg.evaluate(() => document.fonts.ready);
  for (const p of posts.filter(p=>!only||p.id===only)) {
    const el = pg.locator('#p' + p.id);
    const o = await el.evaluate(e => window.__orphans(e));
    if (o.length) console.log(p.id, 'SHORT LAST LINE:', JSON.stringify(o));
    const r = await el.evaluate(e => { const W = e.getBoundingClientRect(); const h = e.querySelector('h1').getBoundingClientRect(); const t = e.querySelector('.try').getBoundingClientRect(); const s = e.querySelector('.sub').getBoundingClientRect(); return {h1right: Math.round(W.right - h.right), gap: Math.round(t.top - s.bottom)}; });
    const w = await el.evaluate(e => Math.max(...[...e.querySelectorAll('h1 .l')].map(x => x.scrollWidth)));
    if (w > 930 || r.gap < 30) console.log(p.id, 'LAYOUT', w, JSON.stringify(r));
    await el.screenshot({ path: `${OUT}/chirp-daily-${p.id}.png` });
  }
  await b.close();
})();
