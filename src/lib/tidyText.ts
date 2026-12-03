// Owner's writing rule: a paragraph, title, label, notice or alert must never end
// with a short last line of only 1-3 words. CSS (text-wrap: balance/pretty) does most
// of the work; this runtime check measures what the browser actually drew and fixes
// what is left: it balances short text, then keeps the last words together with
// non-breaking spaces, and as a last resort shrinks a short title slightly.
//
// installTidyText() is self-contained on purpose: Chirp Pro and Pro+ embed its source
// (Function.prototype.toString) in their generated PHP bundles, so it must not use
// imports or anything outside its own body.

export function installTidyText(): void {
  const w = window as unknown as { __chirpTidy?: boolean };
  if (typeof document === "undefined" || w.__chirpTidy) return;
  w.__chirpTidy = true;

  const SKIP = "script,style,noscript,textarea,input,select,option,svg,code,pre,[contenteditable],.no-tidy,[aria-hidden='true'],.sr-only";
  type Tok = { node: Text; s: number; e: number };
  // Elements already checked at their current width and text (reset when fonts or sizes change).
  let done = new WeakMap<Element, string>();
  const isInline = (el: Element) => {
    const d = getComputedStyle(el).display;
    return d === "inline" || d === "contents";
  };

  function blocks(root: Element): Set<HTMLElement> {
    const out = new Set<HTMLElement>();
    const tw = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    let n: Node | null;
    while ((n = tw.nextNode())) {
      if (!(n as Text).data.trim()) continue;
      let el = (n as Text).parentElement;
      if (!el || el.closest(SKIP)) continue;
      while (el && el !== root && isInline(el)) el = el.parentElement;
      if (el) out.add(el as HTMLElement);
    }
    return out;
  }

  // Words of el's own text run: text in el itself or in its inline children. Text inside
  // block or flex children (an icon tile, a nested paragraph) is checked on its own.
  function owner(t: Text): Element | null {
    let el = t.parentElement;
    while (el && isInline(el)) el = el.parentElement;
    return el;
  }
  function tokens(el: HTMLElement): Tok[] | null {
    const out: Tok[] = [];
    const tw = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
    let n: Node | null;
    while ((n = tw.nextNode())) {
      const t = n as Text;
      if (!t.data.trim() || owner(t) !== el || t.parentElement?.closest(SKIP)) continue;
      const re = /[^\s\u00a0]+/g;
      let m: RegExpExecArray | null;
      while ((m = re.exec(t.data))) out.push({ node: t, s: m.index, e: m.index + m[0].length });
    }
    return out;
  }

  function rect(t: Tok) {
    const r = document.createRange();
    r.setStart(t.node, t.s);
    r.setEnd(t.node, t.e);
    const rs = r.getClientRects();
    return rs[rs.length - 1] || null;
  }

  // Returns whether the text wraps, how many words sit on the last line, and how wide
  // that line is compared with a full line (the line above for two-line text, the
  // text box for longer text, so balanced paragraphs are judged fairly).
  function measure(el: HTMLElement, toks: Tok[]) {
    const last = rect(toks[toks.length - 1]);
    if (!last) return null;
    // Same line = the boxes overlap vertically (mixed font sizes still count as one line).
    const same = (a: DOMRect, b: DOMRect) => a.top < b.bottom - 2 && a.bottom > b.top + 2;
    let i = toks.length - 1;
    let left = last.left;
    let r: DOMRect | null = last;
    while (i > 0) {
      r = rect(toks[i - 1]);
      if (!r || !same(r, last)) break;
      left = Math.min(left, r.left);
      i--;
    }
    if (i === 0 || !r) return { lines: 1, words: toks.length, ratio: 1, total: toks.length };
    const above = r;
    let j = i - 1;
    let pl = above.left;
    let third = false;
    while (j > 0) {
      const q = rect(toks[j - 1]);
      if (!q) break;
      if (!same(q, above)) {
        third = true;
        break;
      }
      pl = Math.min(pl, q.left);
      j--;
    }
    const cs = getComputedStyle(el);
    const box = el.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight);
    const ref = third && box > 0 ? box : above.right - pl;
    return { lines: third ? 3 : 2, words: toks.length - i, ratio: (last.right - left) / Math.max(1, ref), total: toks.length };
  }

  const wrapStyle = (el: Element) => {
    const cs = getComputedStyle(el);
    return cs.getPropertyValue("text-wrap-style") || cs.getPropertyValue("text-wrap");
  };

  const bad = (m: ReturnType<typeof measure>) => !!m && m.lines > 1 && m.words <= 3 && m.ratio < 0.5;

  // Keep the last k words together (only plain spaces; never touch line breaks).
  function glue(toks: Tok[], k: number) {
    for (let i = toks.length - 1; i > toks.length - k && i > 0; i--) {
      const a = toks[i - 1];
      const b = toks[i];
      if (a.node === b.node) {
        const gap = a.node.data.slice(a.e, b.s);
        if (/^[ \t]+$/.test(gap)) a.node.data = a.node.data.slice(0, a.e) + " " + a.node.data.slice(b.s);
      } else {
        const tail = a.node.data.slice(a.e);
        const head = b.node.data.slice(0, b.s);
        if (/^[ \t]+$/.test(tail)) a.node.data = a.node.data.slice(0, a.e) + " ";
        else if (/^[ \t]+$/.test(head)) b.node.data = " " + b.node.data.slice(b.s);
      }
    }
  }

  function fix(el: HTMLElement) {
    if (!el.isConnected || el.offsetWidth === 0) return;
    const sig = `${el.offsetWidth}|${el.textContent?.length}`;
    if (done.get(el) === sig) return;
    let toks = tokens(el);
    if (!toks || toks.length < 2) return done.set(el, sig), undefined;
    // Never split a phone number at its hyphens (1-800-422-4453): use non-breaking hyphens.
    for (const t of toks) {
      const w = t.node.data.slice(t.s, t.e);
      if (/^\(?\d[\d().]*-\d[\d-]*\d/.test(w) && /\d{3}/.test(w)) t.node.data = t.node.data.slice(0, t.s) + w.replace(/-/g, "\u2011") + t.node.data.slice(t.e);
    }
    const lh = parseFloat(getComputedStyle(el).lineHeight) || parseFloat(getComputedStyle(el).fontSize) * 1.4;
    if (el.getBoundingClientRect().height < lh * 1.6) return done.set(el, sig), undefined;
    let m = measure(el, toks);
    // Balance only two-line or centered text; balancing a longer left-aligned paragraph makes it look narrow.
    const centered = getComputedStyle(el).textAlign === "center";
    if (bad(m) && m!.total <= 40 && (m!.lines === 2 || centered) && !/balance/.test(wrapStyle(el))) {
      el.style.setProperty("text-wrap", "balance");
      m = measure(el, toks);
      if (bad(m)) el.style.removeProperty("text-wrap");
    }
    for (let k = 2; k <= 4 && bad(m); k++) {
      glue(toks, k);
      toks = tokens(el)!;
      m = measure(el, toks);
    }
    if (bad(m) && m!.total <= 5) {
      const base = parseFloat(getComputedStyle(el).fontSize);
      for (const f of [0.94, 0.88]) {
        el.style.fontSize = `${(base * f).toFixed(2)}px`;
        m = measure(el, toks);
        if (!bad(m) || m!.lines === 1) break;
      }
      if (bad(m)) el.style.fontSize = "";
    }
    done.set(el, `${el.offsetWidth}|${el.textContent?.length}`);
  }

  let timer: ReturnType<typeof setTimeout> | undefined;
  let running = false;
  function run() {
    if (running) return;
    running = true;
    try {
      for (const el of blocks(document.body)) fix(el);
    } finally {
      running = false;
    }
  }
  const soon = (ms = 120) => {
    clearTimeout(timer);
    timer = setTimeout(run, ms);
  };
  const start = () => {
    soon(0);
    new MutationObserver(() => soon()).observe(document.body, { childList: true, subtree: true, characterData: true });
    const recheck = (ms: number) => {
      done = new WeakMap();
      soon(ms);
    };
    addEventListener("resize", () => recheck(200));
    document.fonts?.ready.then(() => recheck(0));
    document.fonts?.addEventListener?.("loadingdone", () => recheck(50));
  };
  if (document.body) start();
  else addEventListener("DOMContentLoaded", start);
}
