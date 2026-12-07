const { chromium } = require('playwright');
const path = require('path'); const fs = require('fs'); const { execFileSync } = require('child_process');
const A = path.join(__dirname, 'assets');
const [id, out, mode] = process.argv.slice(2); // mode: 'preview' = stills only
(async () => {
  const b = await chromium.launch();
  const p = await b.newPage({ viewport: { width: 1080, height: 1920 } });
  await p.goto('file://' + A + '/video.html#' + id);
  await p.addScriptTag({ path: A + '/check.js' });
  await p.evaluate(() => document.fonts.ready);
  await p.evaluate(() => document.getAnimations().forEach(a => a.pause()));
  const D = await p.evaluate(() => window.DURATION);
  const seek = t => p.evaluate(t => document.getAnimations().forEach(a => { a.pause(); a.currentTime = t * 1000; }), t);
  // checks at a few times
  for (const f of [0.25, 0.5, 0.75, 0.999]) {
    await seek(D * f);
    const r = await p.evaluate(() => {
      const v = document.querySelector('.v.on'); const res = window.__orphans(v);
      const wide = [...v.querySelectorAll('.hook .l')].filter(l => l.scrollWidth > 940).map(l => 'TOO WIDE: ' + l.textContent);
      return res.concat(wide);
    });
    if (r.length) console.log(id, (D * f).toFixed(1) + 's', r);
  }
  if (mode === 'preview') {
    const shots = [];
    for (let i = 0; i < 6; i++) { const t = D * (i + .7) / 6.2; await seek(t); const f = `${out}/${id}-prev-${i}.png`; await p.screenshot({ path: f }); shots.push(f); }
    console.log(id, 'duration', D.toFixed(1));
  } else {
    const dir = `${out}/${id}-frames`; fs.rmSync(dir, { recursive: true, force: true }); fs.mkdirSync(dir, { recursive: true });
    const fps = 30, N = Math.round(D * fps);
    for (let i = 0; i < N; i++) { await seek(i / fps); await p.screenshot({ path: `${dir}/${String(i).padStart(4, '0')}.jpg`, type: 'jpeg', quality: 92 }); }
    execFileSync('ffmpeg', ['-y', '-loglevel', 'error', '-framerate', String(fps), '-i', `${dir}/%04d.jpg`, '-c:v', 'libx264', '-pix_fmt', 'yuv420p', '-crf', '18', '-preset', 'slow', '-movflags', '+faststart', `${out}/${id}.mp4`]);
    fs.rmSync(dir, { recursive: true, force: true });
    console.log(id, 'rendered', N, 'frames');
  }
  await b.close();
})();
