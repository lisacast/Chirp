// "Seeking 100 DBT printables partners" social images (square, portrait, story). node seeking-images.js OUTDIR
const { chromium } = require('playwright');
const F='/home/user/chirp/public/fonts/', M='/home/user/chirp/public/mascot-512.png', OUT=process.argv[2]||'/tmp/out';
const tiles=['#F7C6C7','#CDE7F7','#D6F0DC','#FFE9A8','#FFFFFF','#FFD8BF','#D9F2EF','#F4E1EC','#FFE9A8'];
const labels=['Skill cards','Worksheets','Diary cards','Planners','','Journals','Coping cards','Check-ins','Trackers'];
const html=(w,h)=>{const tall=h>w*1.4, port=h>w&&!tall;const t=tall?230:170, gap=tall?28:22;
return `<html><head><style>
@font-face{font-family:B;src:url(file://${F}baloo2.woff2)}@font-face{font-family:Fi;src:url(file://${F}figtree.woff2);font-weight:300 900}
body{margin:0;width:${w}px;height:${h}px;background:#FBF6EC;font-family:Fi;color:#14121F;overflow:hidden}
.wrap{box-sizing:border-box;height:100%;padding:${tall?120:80}px ${tall?90:80}px;display:flex;flex-direction:column}
.k{font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#8A4B08;font-size:28px;margin-bottom:20px}
h1{font-family:B;font-weight:800;font-size:${tall?96:port?100:92}px;line-height:1.02;margin:0 0 26px}
p{font-size:${tall?42:36}px;line-height:1.3;margin:0;color:#3D3A48;max-width:${tall?900:920}px}
.g{display:grid;grid-template-columns:repeat(3,${t}px);gap:${gap}px;margin:${tall?90:port?56:0}px auto 0;${(tall||port)?'':'display:none'}}
.g div{width:${t}px;height:${t}px;border-radius:24px;display:flex;flex-direction:column;align-items:center;justify-content:center;border:3px solid rgba(20,18,31,.08);box-sizing:border-box}
.g i{width:46%;height:48%;background:#fff;border-radius:6px;box-shadow:0 2px 0 rgba(20,18,31,.12);background-image:linear-gradient(rgba(20,18,31,.2),rgba(20,18,31,.2)),linear-gradient(rgba(20,18,31,.12),rgba(20,18,31,.12)),linear-gradient(rgba(20,18,31,.12),rgba(20,18,31,.12));background-size:60% 6px,70% 5px,50% 5px;background-position:20% 22%,20% 48%,20% 70%;background-repeat:no-repeat}
.g b{font-size:${tall?26:20}px;margin-top:8px;font-weight:700;color:#3D3A48;text-align:center;line-height:1.1}
.g .bird img{width:86%}
.row{display:flex;gap:40px;align-items:flex-end;margin-top:auto}
.sq{display:grid;grid-template-columns:repeat(3,96px);gap:16px;margin-left:auto}
.sq div{width:96px;height:96px;border-radius:20px;display:grid;place-items:center;border:3px solid rgba(20,18,31,.08)}
.sq i{width:50%;height:60%;background:#fff;border-radius:5px;box-shadow:0 2px 0 rgba(20,18,31,.12)}.sq img{width:86%}
.url{font-weight:800;font-size:${tall?44:38}px}.url span{display:block;font-weight:600;font-size:${tall?30:26}px;color:#3D3A48;margin-top:6px}
</style></head><body><div class="wrap">
<div class="k">Printable Partners</div>
<h1>Calling all DBT<br>printables makers</h1>
<p>We’re seeking 100 DBT printables partners to feature on our website. Worksheets, skill cards, diary cards and planners are all welcome.</p>
<div class="g">${tiles.map((c,i)=>i==4?`<div class="bird" style="background:#fff"><img src="file://${M}"></div>`:`<div style="background:${c}"><i></i><b>${labels[i]}</b></div>`).join('')}</div>
<div class="row"><div class="url">playchirp.com/printables<span>Free to join. Add your shop’s icon, one sentence and a link.</span></div>
${(tall||port)?'':`<div class="sq">${tiles.map((c,i)=>i==4?`<div style="background:#fff"><img src="file://${M}"></div>`:`<div style="background:${c}"><i></i></div>`).join('')}</div>`}</div>
</div></body></html>`};
(async()=>{const b=await chromium.launch();require('fs').mkdirSync(OUT,{recursive:true});
for (const [n,w,h] of [['chirp-printables-seeking-square-1080.png',1080,1080],['chirp-printables-seeking-portrait-1080x1350.png',1080,1350],['chirp-printables-seeking-story-1080x1920.png',1080,1920]]){
 const p=await b.newPage({viewport:{width:w,height:h}});require('fs').writeFileSync('/tmp/scripts/img/s.html',html(w,h));await p.goto('file:///tmp/scripts/img/s.html');await p.waitForTimeout(400);
 await p.screenshot({path:OUT+'/'+n});await p.close();}
await b.close()})();
