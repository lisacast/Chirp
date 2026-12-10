const { chromium } = require('playwright');
const F='/home/user/chirp/public/fonts/', M='/home/user/chirp/public/mascot-512.png';
const tiles=['#F7C6C7','#CDE7F7','#D6F0DC','#FFE9A8','#FFFFFF','#FFD8BF','#D9F2EF','#F4E1EC','#FFE9A8'];
const html=`<html><head><style>
@font-face{font-family:B;src:url(file://${F}baloo2.woff2)}@font-face{font-family:Fi;src:url(file://${F}figtree.woff2);font-weight:300 900}
body{margin:0;width:1200px;height:630px;background:#FBF6EC;font-family:Fi;color:#14121F;overflow:hidden;position:relative}
.wrap{position:absolute;left:0;top:0;bottom:0;width:780px;box-sizing:border-box;padding:56px 0 52px 64px;display:flex;flex-direction:column}
.k{font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#8A4B08;font-size:20px;margin-bottom:14px}
h1{font-family:B;font-weight:800;font-size:76px;line-height:1.02;margin:0 0 18px}
p{font-size:26px;line-height:1.3;margin:0;color:#3D3A48;max-width:680px}
.url{margin-top:auto;font-weight:800;font-size:30px}.url span{display:block;font-weight:600;font-size:21px;color:#3D3A48;margin-top:4px}
.g{position:absolute;right:64px;top:50%;transform:translateY(-50%);display:grid;grid-template-columns:repeat(3,104px);gap:16px}
.g div{width:104px;height:104px;border-radius:22px;display:grid;place-items:center;border:3px solid rgba(20,18,31,.08);box-sizing:border-box}
.g i{width:50%;height:60%;background:#fff;border-radius:6px;box-shadow:0 2px 0 rgba(20,18,31,.12)}.g img{width:86%}
</style></head><body><div class="wrap"><div class="k">Printable Partners</div>
<h1>Calling all DBT<br>printables makers</h1>
<p>We’re seeking 100 DBT printables partners to feature on our website. Worksheets, skill cards, diary cards and planners are all welcome.</p>
<div class="url">playchirp.com/printables<span>Free to join. Add your shop’s icon, one sentence and a link.</span></div></div>
<div class="g">${tiles.map((c,i)=>i==4?`<div style="background:#fff"><img src="file://${M}"></div>`:`<div style="background:${c}"><i></i></div>`).join('')}</div></body></html>`;
(async()=>{const b=await chromium.launch();const p=await b.newPage({viewport:{width:1200,height:630}});require('fs').writeFileSync('/tmp/scripts/img/og.html',html);await p.goto('file:///tmp/scripts/img/og.html');await p.waitForTimeout(400);await p.screenshot({path:'/home/user/chirp/public/og/chirp-og-printables.png'});await b.close()})();
