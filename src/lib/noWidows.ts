// Keeps at least four words on the last line of longer paragraphs by joining
// the final words with non-breaking spaces. Short text is handled in CSS with
// text-wrap: balance. (Owner's rule: no lines ending with 1-3 lonely words.)
const NBSP = " ";

export function glueLastWords(root: ParentNode = document, words = 4) {
  root.querySelectorAll<HTMLElement>("main p, main li, main summary, main span.block").forEach((el) => {
    if (el.dataset.glued) return;
    if ((el.textContent || "").trim().split(/\s+/).length < 8) return;
    // Already glued (React can drop the data attribute on re-render): never glue twice.
    if (/\u00a0\S+\u00a0\S+\s*$/.test(el.textContent || "")) return;
    const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
    const nodes: Text[] = [];
    let n: Node | null;
    while ((n = walker.nextNode())) nodes.push(n as Text);
    let need = words - 1;
    for (let i = nodes.length - 1; i >= 0 && need > 0; i--) {
      const t = nodes[i];
      let s = t.data.replace(/\s+$/, "");
      const trail = t.data.slice(s.length);
      let out = "";
      while (need > 0) {
        const k = s.lastIndexOf(" ");
        if (k < 0) break;
        out = NBSP + s.slice(k + 1) + out;
        s = s.slice(0, k);
        need--;
      }
      t.data = s + out + trail;
      if (need > 0 && i > 0) break; // crossing an element boundary: stop there
    }
    el.dataset.glued = "1";
  });
}
