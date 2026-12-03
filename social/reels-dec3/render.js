const { chromium } = require('playwright');
const fs = require('fs'); const { execFileSync } = require('child_process');
const A = __dirname;
const [id, out, mode] = process.argv.slice(2);
(async () => {
  const b = await chromium.launch();
  const p = await b.newPage({ viewport: { width: 1080, height: 1920 } });
  await p.goto('file://' + A + '/reels.html#' + id);
  await p.addScriptTag({ path: A + '/check.js' });
  await p.evaluate(() => document.fonts.ready);
  await p.evaluate(() => document.getAnimations().forEach(a => a.pause()));
  const D = await p.evaluate(() => window.DURATION);
  const seek = t => p.evaluate(t => document.getAnimations().forEach(a => { a.pause(); a.currentTime = t * 1000; }), t);
  for (let f = 0.05; f < 1; f += 0.05) {
    await seek(D * f);
    const r = await p.evaluate(() => {
      const v = document.querySelector('.v.on');
      const res = window.__orphans(v).filter(x => x);
      const wide = [...v.querySelectorAll('.hook .l, .toast span, .pill')].filter(l => l.getBoundingClientRect().width > 950 && getComputedStyle(l).opacity !== '0').map(l => 'TOO WIDE: ' + l.textContent);
      return res.concat(wide);
    });
    if (r.length) console.log(id, (D * f).toFixed(1) + 's', JSON.stringify(r));
  }
  if (mode === 'preview') {
    const n = 8;
    for (let i = 0; i < n; i++) { await seek(D * (i + .6) / n); await p.screenshot({ path: `${out}/${id}-p${i}.png` }); }
    console.log(id, 'duration', D.toFixed(1));
  } else {
    const dir = `${out}/${id}-frames`; fs.rmSync(dir, { recursive: true, force: true }); fs.mkdirSync(dir, { recursive: true });
    const fps = 30, N = Math.round(D * fps);
    for (let i = 0; i < N; i++) { await seek(i / fps); await p.screenshot({ path: `${dir}/${String(i).padStart(4, '0')}.jpg`, type: 'jpeg', quality: 92 }); }
    execFileSync('ffmpeg', ['-y', '-loglevel', 'error', '-framerate', String(fps), '-i', `${dir}/%04d.jpg`, '-f', 'lavfi', '-i', 'anullsrc=r=44100:cl=stereo', '-shortest', '-c:v', 'libx264', '-pix_fmt', 'yuv420p', '-crf', '20', '-preset', 'medium', '-c:a', 'aac', '-movflags', '+faststart', `${out}/${id}.mp4`]);
    fs.rmSync(dir, { recursive: true, force: true });
    console.log(id, 'rendered', N, 'frames', D.toFixed(1) + 's');
  }
  await b.close();
})();
