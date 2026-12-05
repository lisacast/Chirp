// Builds the printable help guide: public/guide/chirp-help-guide.pdf
// Run after the screenshots/animations are current:
//   node --experimental-strip-types --no-warnings scripts/guide-media/pdf.mjs
// Animations appear in the PDF as three frames (start, middle, end).
import { writeFileSync, mkdirSync, existsSync } from "node:fs";
import { execFileSync } from "node:child_process";
import { createRequire } from "node:module";
import path from "node:path";
import { fileURLToPath } from "node:url";

const require = createRequire(import.meta.url);
const { chromium } = require("playwright");
const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), "../..");
const MEDIA = path.join(ROOT, "public/guide");
const OUT = process.env.PDF_OUT || path.join(MEDIA, "chirp-help-guide.pdf");
const { GUIDE, GUIDE_GROUPS } = await import(path.join(ROOT, "src/data/guide.ts"));

const tmp = "/tmp/guide-pdf";
mkdirSync(tmp, { recursive: true });

function frames(src) {
  const mp4 = path.join(MEDIA, src + ".mp4");
  const dur = parseFloat(execFileSync("ffprobe", ["-v", "error", "-show_entries", "format=duration", "-of", "csv=p=0", mp4], { encoding: "utf8" }));
  return [0.08, 0.5, 0.97].map((f, i) => {
    const out = path.join(tmp, `${src}-${i}.jpg`);
    if (!existsSync(out)) execFileSync("ffmpeg", ["-loglevel", "error", "-y", "-ss", String(Math.max(0, dur * f - 0.05)), "-i", mp4, "-frames:v", "1", "-vf", "scale=420:-2", "-q:v", "3", out]);
    return out;
  });
}
const esc = (s) => String(s).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
const img = (p) => `file://${p}`;

function mediaHtml(m) {
  if (m.kind === "anim") {
    const f = frames(m.src);
    return `<figure class="seq">${f.map((p, i) => `<div class="phone sm"><img src="${img(p)}" alt=""><span class="n">${i + 1}</span></div>`).join("")}<figcaption>${esc(m.caption || m.alt)}</figcaption></figure>`;
  }
  const wide = m.src.startsWith("desktop-");
  const jpg = path.join(tmp, m.src + ".jpg");
  if (!existsSync(jpg)) execFileSync("convert", [path.join(MEDIA, m.src + ".webp"), "-resize", wide ? "900x" : "460x", "-quality", "78", jpg]);
  return `<figure class="${wide ? "wide" : ""}"><div class="${wide ? "desk" : "phone"}"><img src="${img(jpg)}" alt=""></div>${m.caption ? `<figcaption>${esc(m.caption)}</figcaption>` : ""}</figure>`;
}

function article(a) {
  const g = GUIDE_GROUPS.find((x) => x.id === a.group);
  return `<section class="art" id="${a.slug}">
  <div class="kick" style="background:${g.tint}">${g.icon} ${esc(g.title)}</div>
  <h2><span class="ic">${a.icon}</span>${esc(a.title)}</h2>
  <div class="cols ${a.media.length ? (a.media.length > 1 ? "many" : "") : "solo"}">
    <div class="txt">
      <p class="intro">${esc(a.intro)}</p>
      ${a.steps ? `<ol>${a.steps.map((s) => `<li>${esc(s)}</li>`).join("")}</ol>` : ""}
      ${(a.more || []).map((m) => `<p>${m.lead ? `<b>${esc(m.lead)}</b> ` : ""}${esc(m.text)}</p>`).join("")}
      ${a.tips ? `<div class="tips"><b>Tips</b><ul>${a.tips.map((t) => `<li>${esc(t)}</li>`).join("")}</ul></div>` : ""}
      ${a.links ? `<p class="links">${a.links.map((l) => `<span>${esc(l.label)}: playchirp.com${esc(l.href.replace(/\/$/, ""))}</span>`).join("")}</p>` : ""}
    </div>
    ${a.media.length ? `<div class="media">${a.media.map(mediaHtml).join("")}</div>` : ""}
  </div>
</section>`;
}

const toc = GUIDE_GROUPS.map((g) => `<div class="tg"><h3 style="background:${g.tint}">${g.icon} ${esc(g.title)}</h3><ul>${GUIDE.filter((a) => a.group === g.id).map((a) => `<li><a href="#${a.slug}">${a.icon} ${esc(a.title)}</a></li>`).join("")}</ul></div>`).join("");

const html = `<!doctype html><html><head><meta charset="utf-8"><title>Chirp help guide</title><style>
@font-face{font-family:Baloo;src:url(${img(path.join(ROOT, "public/fonts/baloo2.woff2"))}) format("woff2");font-weight:400 800}
@font-face{font-family:Figtree;src:url(${img(path.join(ROOT, "public/fonts/figtree.woff2"))}) format("woff2");font-weight:300 900}
@page{size:Letter;margin:0.55in 0.6in 0.6in}
*{box-sizing:border-box}
body{font-family:Figtree,sans-serif;color:#14121F;font-size:10.5pt;line-height:1.35;margin:0}
h1,h2,h3{font-family:Baloo,sans-serif;line-height:1.15;margin:0}
.cover{height:9.6in;display:flex;flex-direction:column;justify-content:center;align-items:flex-start;page-break-after:always;background:#FFF8DC;border-radius:24px;padding:0.7in}
.cover img{width:120px}
.cover h1{font-size:46pt;margin-top:14px}
.cover p{font-size:14pt;max-width:5.2in;margin:8px 0 0}
.cover .note{margin-top:28px;font-size:10.5pt;background:#fff;border-radius:14px;padding:12px 16px}
.toc{page-break-after:always}
.toc h2{font-size:24pt;margin-bottom:12px}
.tgrid{columns:2;column-gap:22px}
.tg{break-inside:avoid;margin-bottom:12px}
.tg h3{font-size:12.5pt;padding:6px 10px;border-radius:10px}
.tg ul{list-style:none;padding:4px 0 0 4px;margin:0}
.tg li{padding:3px 0}
.tg a{color:#14121F;text-decoration:none}
.art{page-break-before:always}
.kick{display:inline-block;font-weight:800;font-size:9pt;padding:3px 10px;border-radius:999px}
h2{font-size:21pt;margin:6px 0 10px;display:flex;align-items:center;gap:10px}
.ic{font-size:20pt}
.cols{display:grid;grid-template-columns:1fr 2.55in;gap:22px;align-items:start}
.cols.solo{grid-template-columns:1fr}
.cols.many{grid-template-columns:1fr 3.5in}
.cols.many .media{display:grid;grid-template-columns:1fr 1fr;gap:10px;align-items:start}
.cols.many .media .seq,.cols.many .media .wide{grid-column:1/-1}
.intro{font-size:11.5pt;margin-top:0}
ol{padding:0;margin:10px 0;list-style:none;counter-reset:s}
ol li{counter-increment:s;position:relative;padding:7px 10px 7px 38px;margin-bottom:6px;border:1px solid #E6E3DA;border-radius:12px;break-inside:avoid}
ol li::before{content:counter(s);position:absolute;left:9px;top:6px;width:21px;height:21px;border-radius:50%;background:#FFCD05;font-weight:800;font-size:9.5pt;display:flex;align-items:center;justify-content:center}
.tips{background:#FFF8DC;border-radius:14px;padding:9px 13px;margin-top:10px;break-inside:avoid}
.tips ul{margin:4px 0 0;padding-left:18px}
.links span{display:block;font-weight:700;color:#5B2CC9}
figure{margin:0 0 12px}
figcaption{text-align:center;font-size:8.5pt;font-weight:700;color:#5D5A66;margin-top:4px}
.phone{border:5px solid #14121F;border-radius:22px;overflow:hidden;background:#fff}
.phone img,.desk img{display:block;width:100%}
.desk{border:1px solid #E6E3DA;border-radius:10px;overflow:hidden}
.seq{display:grid;grid-template-columns:repeat(3,1fr);gap:6px}
.seq figcaption{grid-column:1/-1}
.phone.sm{border-width:3px;border-radius:12px;position:relative}
.phone.sm .n{position:absolute;top:4px;left:4px;background:#FFCD05;border-radius:50%;width:16px;height:16px;font-size:8pt;font-weight:800;display:flex;align-items:center;justify-content:center}
.end{page-break-before:always;background:#FFEAF1;border-radius:20px;padding:0.5in}
.end h2{display:block}
</style></head><body>
<div class="cover">
  <img src="${img(path.join(ROOT, "public/mascot-256.png"))}" alt="">
  <h1>Chirp help guide</h1>
  <p>How to use Chirp, step by step, with pictures. For members, families and anyone helping someone get started.</p>
  <div class="note">The latest version is always at <b>playchirp.com/guide</b>. Questions? Write to <b>support@playchirp.com</b>.<br>Chirp is an educational skills app for ages 13 and up. It is not therapy, a medical app or an emergency service.</div>
</div>
<div class="toc"><h2>What's inside</h2><div class="tgrid">${toc}</div></div>
${GUIDE.map(article).join("\n")}
<div class="end"><h2>In crisis? Reach a real person now</h2>
<p style="font-size:13pt">Call or text <b>988</b> any time, free and confidential. Text <b>HOME to 741741</b>. Call <b>911</b> if you or someone else is in danger right now.</p>
<p>Chirp is an AI guide, not a person, and it can't send help. The Help button at the top of every page lists more free lines that are open 24/7.</p></div>
</body></html>`;

const htmlPath = path.join(tmp, "guide.html");
writeFileSync(htmlPath, html);
const b = await chromium.launch();
const p = await b.newPage();
await p.goto("file://" + htmlPath, { waitUntil: "networkidle" });
await p.pdf({
  path: OUT,
  format: "Letter",
  printBackground: true,
  displayHeaderFooter: true,
  headerTemplate: "<span></span>",
  footerTemplate: `<div style="font-family:sans-serif;font-size:8px;color:#888;width:100%;padding:0 0.6in;display:flex;justify-content:space-between"><span>Chirp help guide · playchirp.com/guide</span><span class="pageNumber"></span></div>`,
});
await b.close();
console.log("PDF:", OUT);
