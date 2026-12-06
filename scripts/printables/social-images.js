const { chromium } = require('playwright');
const F='/home/user/chirp/public/fonts/', M='/home/user/chirp/public/mascot-512.png';
const tiles=['#F7C6C7','#CDE7F7','#D6F0DC','#FFE9A8','#E9DDF7','#FFD8BF','#D9F2EF','#F4E1EC','#FFE9A8'];
const html=(w,h,big)=>`<html><head><style>
@font-face{font-family:B;src:url(file://${F}baloo2.woff2)}@font-face{font-family:Fi;src:url(file://${F}figtree.woff2);font-weight:300 900}
body{margin:0;width:${w}px;height:${h}px;background:#FBF6EC;font-family:Fi;color:#14121F;overflow:hidden;position:relative}
.wrap{position:absolute;inset:0;padding:${big?90:64}px;display:flex;flex-direction:column;${big?'':'width:640px'}}
.k{font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#8A4B08;font-size:${big?30:22}px;margin-bottom:${big?22:14}px}
h1{font-family:B;font-weight:800;font-size:${big?104:68}px;line-height:1.02;margin:0 0 ${big?26:18}px}
p{font-size:${big?40:28}px;line-height:1.3;margin:0;color:#3D3A48}
.url{margin-top:auto;font-weight:800;font-size:${big?40:30}px}
.g{position:absolute;display:grid;grid-template-columns:repeat(3,${big?120:104}px);gap:${big?22:18}px;${big?'right:90px;bottom:90px':'right:70px;top:120px'}}
.g div{aspect-ratio:1;border-radius:24px;display:grid;place-items:center;border:3px solid rgba(20,18,31,.08)}
.g div i{width:52%;height:62%;background:#fff;border-radius:6px;box-shadow:0 2px 0 rgba(20,18,31,.12);background-image:linear-gradient(rgba(20,18,31,.22),rgba(20,18,31,.22)),linear-gradient(rgba(20,18,31,.14),rgba(20,18,31,.14)),linear-gradient(rgba(20,18,31,.14),rgba(20,18,31,.14)),linear-gradient(rgba(20,18,31,.14),rgba(20,18,31,.14));background-size:70% 9%,70% 6%,70% 6%,45% 6%;background-position:50% 20%,50% 42%,50% 60%,22% 78%;background-repeat:no-repeat}
.g .bird{background:#fff}.g .bird img{width:84%}
</style></head><body><div class="wrap"><div class="k">Printable Partners</div>
<h1>Make printables?<br>Join us.</h1><p>${big?'A free spot on Chirp’s new page<br>for 100 printable shops: your icon,<br>one sentence and a link to your shop.':'A free spot for 100 printable shops:<br>your icon, one sentence and<br>a link to your shop.'}</p>
<div class="url">playchirp.com/printables</div></div>
<div class="g">${tiles.map((c,i)=>i==4?`<div class="bird"><img src="file://${M}"></div>`:`<div style="background:${c}"><i></i></div>`).join('')}</div></body></html>`;
(async()=>{const b=await chromium.launch();
for (const [n,w,h,big,s] of [['chirp-printables-facebook-1080.png',1080,1080,true,1],['chirp-og-printables.png',1200,630,false,1]]){
 const p=await b.newPage({viewport:{width:w,height:h},deviceScaleFactor:s});require('fs').writeFileSync('/tmp/scripts/img/p.html',html(w,h,big));await p.goto('file:///tmp/scripts/img/p.html');await p.waitForTimeout(400);await p.screenshot({path:'/tmp/shots/'+n});}
await b.close()})();
