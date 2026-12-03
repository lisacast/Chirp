const {chromium}=require('playwright');
(async()=>{const b=await chromium.launch();const p=await b.newPage({viewport:{width:1270,height:760},deviceScaleFactor:2});
await p.goto('file:///tmp/claude-0/ph/gallery/g.html');await p.waitForTimeout(800);
// short-last-line check
const r=await p.evaluate(()=>[...document.querySelectorAll('h1,p.sub,li,.fine')].map(el=>{const range=document.createRange();range.selectNodeContents(el);const rects=[...range.getClientRects()];const tops=[...new Set(rects.map(r=>Math.round(r.top)))];
const words=el.textContent.trim().split(/\s+/);let last=0;// count words on last line
const w=document.createTreeWalker(el,NodeFilter.SHOW_TEXT);let n;const lastTop=Math.max(...tops);let cnt=0;while(n=w.nextNode()){const re=/\S+/g;let m;while(m=re.exec(n.data)){const rg=document.createRange();rg.setStart(n,m.index);rg.setEnd(n,m.index+m[0].length);if(Math.round(rg.getClientRects()[0].top)>=lastTop-2)cnt++;}}
return {s:el.closest('section').id,t:el.textContent.slice(0,40),lines:tops.length,lastWords:cnt}}).filter(x=>x.lines>1&&x.lastWords<=3));
console.log(JSON.stringify(r,null,1));
for(let i=1;i<=7;i++){await p.locator('#s'+i).screenshot({path:`/tmp/claude-0/ph/out-${i}.png`});}
await b.close();})();
