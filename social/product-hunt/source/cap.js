const {chromium}=require('playwright');
const OUT='/tmp/claude-0/ph/phone';
const CSS=`[aria-label="Helper tips"]{display:none!important}`;
(async()=>{const b=await chromium.launch();
const ctx=await b.newContext({viewport:{width:390,height:844},deviceScaleFactor:3,isMobile:true,hasTouch:true});
await ctx.addInitScript(()=>{try{localStorage.setItem('chirp.a2hs.dismissed','1');localStorage.setItem('chirp.helper.step','done')}catch{}});
await ctx.route('**/api/chat.php',r=>r.fulfill({contentType:'application/json',body:JSON.stringify({
 reply:"That sounds really heavy, and it makes sense your mind won't switch off. Let's slow your body down first. Try this: breathe in for 4, hold for 4, out for 6. Do it three times with me. Then, if you like, we can look at what's driving the stress so it feels smaller.",
 skillIds:["self-soothe","accepts"],quickReplies:["Okay, I did it","Help me sort out the stress","Give me something else"],risk:"none"})}));
async function shot(path,name,fn){const p=await ctx.newPage();await p.goto('http://localhost:4321'+path,{waitUntil:'networkidle'});await p.addStyleTag({content:CSS});await p.waitForTimeout(900);if(fn)await fn(p);await p.screenshot({path:`${OUT}/${name}.png`});await p.close();}
await shot('/','home');
await shot('/lobby/','today');
await shot('/chat/','chat',async p=>{const i=p.locator('[placeholder="Tell Chirp anything…"]');await i.fill("I'm stressed about tomorrow and I can't switch off");await i.press('Enter');await p.waitForTimeout(2500);});
await shot('/skills/','skills');
await shot('/skills/wise-mind/','card');
await shot('/tools/','tools');
await shot('/tools/box-breath/','breath',async p=>{const btn=p.getByRole('button',{name:/start/i}).first();if(await btn.count()){await btn.click();await p.waitForTimeout(2500);}});
await shot('/tools/chain-analysis/','chain');
await shot('/mood/','mood');
await shot('/joy/','joy');
await shot('/meditate/','meditate');
await shot('/gift/','gift');
await b.close();})();
