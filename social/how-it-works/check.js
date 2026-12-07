// Returns text blocks inside `root` that wrap onto 2+ lines with only 1-3 words on the last line.
window.__orphans = function (root) {
  const out = [];
  const blocks = new Set();
  const tw = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
  let n;
  while ((n = tw.nextNode())) {
    if (!n.textContent.trim()) continue;
    let el = n.parentElement;
    while (el && el !== root && getComputedStyle(el).display.startsWith('inline')) el = el.parentElement;
    blocks.add(el);
  }
  for (const b of blocks) {
    if (getComputedStyle(b).opacity === '0') continue;
    const words = [];
    const w2 = document.createTreeWalker(b, NodeFilter.SHOW_TEXT);
    let t;
    while ((t = w2.nextNode())) {
      // only text whose nearest block is b
      let el = t.parentElement;
      while (el && el !== b && getComputedStyle(el).display.startsWith('inline')) el = el.parentElement;
      if (el !== b) continue;
      const re = /\S+/g; let m;
      while ((m = re.exec(t.textContent))) {
        const r = document.createRange(); r.setStart(t, m.index); r.setEnd(t, m.index + m[0].length);
        const rc = r.getClientRects()[0]; if (!rc) continue;
        words.push({ w: m[0], y: rc.top + rc.height / 2, h: rc.height });
      }
    }
    if (words.length < 2) continue;
    const lines = [];
    for (const w of words) {
      const L = lines.find(l => Math.abs(l.y - w.y) < w.h * 0.5);
      if (L) L.words.push(w.w); else lines.push({ y: w.y, words: [w.w] });
    }
    lines.sort((a, b) => a.y - b.y);
    if (lines.length > 1 && lines[lines.length - 1].words.length <= 3)
      out.push(lines.map(l => l.words.join(' ')).join(' | '));
  }
  return out;
};
