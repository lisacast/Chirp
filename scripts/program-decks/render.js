const { chromium } = require('playwright'); const fs = require('fs');
(async () => {
  const b = await chromium.launch(); const pg = await b.newPage({ viewport: { width: 1280, height: 720 } });
  for (const key of process.argv.slice(2)) {
    await pg.goto('file:///tmp/deck/' + key + '.html'); await pg.evaluate(() => document.fonts.ready);
    await pg.evaluate(() => {
      const lastN = (el) => { const r = document.createRange(); const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT); const tops = []; let n; while ((n = walker.nextNode())) { const re = /\S+/g; let m; while ((m = re.exec(n.data))) { r.setStart(n, m.index); r.setEnd(n, m.index + m[0].length); tops.push(Math.round(r.getBoundingClientRect().top)); } } if (new Set(tops).size < 2) return 0; const last = tops[tops.length - 1]; return tops.filter(t => Math.abs(t - last) < 4).length; };
      const els = [...document.querySelectorAll('[data-k=text], li')];
      for (const el of els) {
        if (el.children.length) continue;
        if (el.tagName === 'H1' && lastN(el) > 3) continue;
        if (/^H[1-4]$/.test(el.tagName) && el.textContent.split(' ').length <= 7) { el.style.textWrap = 'balance'; continue; }
        const words = el.textContent.split(' ');
        if (words.length < 5) continue;
        for (let glue = 4; glue <= 6; glue++) {
          const n = lastN(el); if (n === 0 || n > 3) break;
          const w = el.textContent.split(/[  ]/);
          if (w.length <= glue) break;
          const prev = el.textContent; el.textContent = w.slice(0, w.length - glue).join(' ') + ' ' + w.slice(w.length - glue).join('\u00a0');
          if (el.scrollWidth > el.clientWidth + 1) { const fs0 = parseFloat(getComputedStyle(el).fontSize); let fs = fs0; while (el.scrollWidth > el.clientWidth + 1 && fs > fs0 * 0.85) { fs -= 1; el.style.fontSize = fs + 'px'; } if (el.scrollWidth > el.clientWidth + 1) { el.style.fontSize = fs0 + 'px'; el.textContent = prev; break; } }
        }
      }
    });

    const data = await pg.evaluate(() => {
      const out = [];
      const lastLine = (el) => { const r = document.createRange(); const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT); const tops = []; let n; while ((n = walker.nextNode())) { const re = /\S+/g; let m; while ((m = re.exec(n.data))) { r.setStart(n, m.index); r.setEnd(n, m.index + m[0].length); tops.push(Math.round(r.getBoundingClientRect().top)); } } if (new Set(tops).size < 2) return 0; const last = tops[tops.length - 1]; return tops.filter(t => Math.abs(t - last) < 4).length; };
      document.querySelectorAll('section.s').forEach((s, si) => {
        const so = s.getBoundingClientRect(); const items = [];
        s.querySelectorAll('[data-k]').forEach(el => {
          const r = el.getBoundingClientRect(); const cs = getComputedStyle(el);
          const it = { k: el.dataset.k, x: r.left - so.left, y: r.top - so.top, w: r.width, h: r.height, bg: cs.backgroundColor, radius: parseFloat(cs.borderTopLeftRadius) || 0, border: cs.borderTopWidth !== '0px' ? cs.borderTopColor : null, color: cs.color, size: parseFloat(cs.fontSize), weight: cs.fontWeight, fam: cs.fontFamily, lh: parseFloat(cs.lineHeight) / parseFloat(cs.fontSize), align: cs.textAlign };
          if (el.dataset.k === 'text') { it.text = el.innerText; const n = lastLine(el); if (n > 0 && n <= 3 && el.innerText.split(/\s+/).length > 7) it.short = n; }
          if (el.dataset.k === 'list') { it.items = [...el.querySelectorAll('li')].map(li => li.innerText); el.querySelectorAll('li').forEach(li => { const n = lastLine(li); if (n > 0 && n <= 3) it.short = (it.short || '') + ' li:' + n; }); }
          if (el.dataset.k === 'img') it.src = el.getAttribute('src');
          items.push(it);
        });
        out.push(items);
      });
      return out;
    });
    fs.writeFileSync('/tmp/deck/' + key + '.json', JSON.stringify(data));
    data.forEach((items, i) => items.filter(x => x.short).forEach(x => console.log(key, 'slide', i + 1, 'short last line:', x.short, (x.text || x.items.join('|')).slice(0, 70))));
    const n = data.length;
    for (let i = 0; i < n; i++) { await pg.evaluate((i) => window.scrollTo(0, i * 720), i); }
    await pg.screenshot({ path: '/tmp/deck/' + key + '-all.png', fullPage: true });
    await pg.pdf({ path: '/tmp/deck/' + key + '.pdf', width: '1280px', height: '720px', printBackground: true, pageRanges: '' });
  }
  await b.close();
})();
