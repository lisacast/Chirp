// Shared helpers for capturing help-guide screenshots and short animations
// from a local static build of Chirp (served on http://localhost:3010).
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');

const BASE = 'http://localhost:3010';
const OUT = process.env.OUT || require('path').join(__dirname, '../../public/guide');
fs.mkdirSync(OUT, { recursive: true });

function seedProfile(extra = {}) {
  const days = [];
  const now = new Date();
  for (let i = 0; i < 40; i++) {
    if ([3, 7, 11, 12, 19, 26, 27, 33].includes(i)) continue;
    const d = new Date(now.getTime() - i * 86400000);
    days.push(d.toISOString().slice(0, 10));
  }
  const today = now.toISOString().slice(0, 10);
  const moods = {};
  ['okay', 'good', 'low', 'good', 'great', 'okay', 'stressed'].forEach((m, i) => {
    moods[new Date(now.getTime() - (i + 1) * 86400000).toISOString().slice(0, 10)] = m;
  });
  return {
    agreedAt: new Date(now.getTime() - 30 * 86400000).toISOString(),
    termsVersion: 9,
    nickname: 'Sam',
    practiced: ['wise-mind', 'observe', 'self-soothe', 'radical-acceptance', 'please', 'dear-man', 'opposite-action-er', 'accepts', 'describe', 'improve', 'give'],
    favorites: ['self-soothe', 'wise-mind', 'dear-man'],
    activeDays: days,
    moods,
    listened: ['body-scan'],
    read: [],
    talk: 'everyday',
    talkAsked: true,
    helper: false,
    log: { [today]: [] },
    ...extra,
  };
}

const CHAT_STYLE = `
  .kb-tap{position:fixed;z-index:99999;width:46px;height:46px;margin:-23px 0 0 -23px;border-radius:50%;
    background:rgba(255,205,5,.55);border:3px solid rgba(20,18,31,.55);pointer-events:none;
    animation:kbtap .55s ease-out forwards}
  @keyframes kbtap{0%{transform:scale(.4);opacity:1}70%{transform:scale(1);opacity:.9}100%{transform:scale(1.25);opacity:0}}
`;

async function launch({ width = 390, height = 844, scale = 2, profile = seedProfile(), local = {} } = {}) {
  const browser = await chromium.launch();
  const ctx = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: scale, reducedMotion: 'no-preference' });
  await ctx.addInitScript(([p, local, css]) => {
    try {
      localStorage.setItem('playchirp.profile.v1', JSON.stringify(p));
      localStorage.setItem('chirp.a2hs.dismissed', '1');
      for (const [k, v] of Object.entries(local)) {
        if (v === null) localStorage.removeItem(k);
        else localStorage.setItem(k, v);
      }
    } catch {}
    window.__kbTap = (x, y) => {
      if (!document.getElementById('kb-style')) {
        const s = document.createElement('style');
        s.id = 'kb-style';
        s.textContent = css;
        document.head.appendChild(s);
      }
      const d = document.createElement('div');
      d.className = 'kb-tap';
      d.style.left = x + 'px';
      d.style.top = y + 'px';
      document.body.appendChild(d);
      setTimeout(() => d.remove(), 700);
    };
  }, [profile, local, CHAT_STYLE]);
  await ctx.route('**/api/chat.php', async (route) => {
    const body = JSON.parse(route.request().postData() || '{}');
    const msgs = body.messages || [];
    const last = (msgs[msgs.length - 1] || {}).content || '';
    let reply;
    if (/role-play|play the other person|Let's practice/i.test(msgs.map((m) => m.content).join(' '))) {
      reply = msgs.length <= 1
        ? "Okay, I'll be your friend. You start whenever you're ready.\n\n\"Hey! So are we still on for Saturday? Everyone's coming.\""
        : "\"Oh. I mean, I get it, but everyone's going to be there...\"\n\nNice start. You named what you need clearly. Try adding what's in it for them, and stay kind but firm.";
    } else {
      reply = "That sounds really draining, and it makes sense you can't switch off after a day like that. Before we problem-solve, let's help your body settle a little.\n\nTry this: breathe in for 4, then out slowly for 6. Do it five times. When you're done, tell me how strong the stress feels from 0 to 10.";
    }
    await route.fulfill({ contentType: 'application/json', body: JSON.stringify({ reply, skillIds: /role/i.test(reply) ? [] : ['self-soothe', 'accepts'], quickReplies: ['Okay, I did it', 'Give me another idea', "It's still a 7"], risk: 'none' }) });
  });
  await ctx.route('**/api/progress.php**', (r) => {
    const a = new URL(r.request().url()).searchParams.get('action');
    if (a === 'code') return r.fulfill({ contentType: 'application/json', body: JSON.stringify({ code: 'K7P-42Q', expires: Math.floor(Date.now() / 1000) + 86400 }) });
    return r.fulfill({ contentType: 'application/json', body: JSON.stringify({ sharing: false, viewers: [] }) });
  });
  await ctx.addInitScript(() => {
    const st = document.createElement('style');
    st.textContent = 'button[aria-label="Helper tips"]{display:none!important}';
    document.addEventListener('DOMContentLoaded', () => document.head.appendChild(st));
  });
  await ctx.route('**/api/track.php', (r) => r.fulfill({ status: 204, body: '' }));
  await ctx.route('**/chirp-t.js', (r) => r.fulfill({ contentType: 'text/javascript', body: '' }));
  const page = await ctx.newPage();
  return { browser, ctx, page };
}

async function go(page, url, wait = 700) {
  await page.goto(BASE + url, { waitUntil: 'networkidle' });
  await page.waitForTimeout(wait);
}

async function hideFloaters(page, sel = []) {
  await page.addStyleTag({ content: `${['[data-kb-hide]', ...sel].join(',')}{visibility:hidden!important}` });
}

// Still screenshot -> webp
async function shot(page, name, opts = {}) {
  const png = path.join('/tmp', name + '.png');
  await page.screenshot({ path: png, fullPage: !!opts.full, clip: opts.clip });
  const out = path.join(OUT, name + '.webp');
  execFileSync('convert', [png, '-resize', (opts.width || 780) + 'x>', '-quality', '82', out]);
  return out;
}

// ---- animations: CDP screencast frames -> mp4 ----
async function record(page, name, fn, { hold = 1600, width = 600 } = {}) {
  const dir = fs.mkdtempSync('/tmp/kbrec-');
  const cdp = await page.context().newCDPSession(page);
  const frames = [];
  cdp.on('Page.screencastFrame', async (f) => {
    const file = path.join(dir, String(frames.length).padStart(5, '0') + '.jpg');
    fs.writeFileSync(file, Buffer.from(f.data, 'base64'));
    frames.push({ file, t: f.metadata.timestamp });
    try { await cdp.send('Page.screencastFrameAck', { sessionId: f.sessionId }); } catch {}
  });
  const vp = page.viewportSize();
  await cdp.send('Page.startScreencast', { format: 'jpeg', quality: 90, maxWidth: vp.width * 2, maxHeight: vp.height * 2, everyNthFrame: 1 });
  await page.waitForTimeout(900);
  await fn();
  await page.waitForTimeout(hold);
  await cdp.send('Page.stopScreencast');
  await page.waitForTimeout(200);
  if (frames.length < 2) throw new Error('no frames for ' + name);
  // concat list with per-frame durations
  let list = '';
  for (let i = 0; i < frames.length; i++) {
    const d = i < frames.length - 1 ? Math.max(0.02, frames[i + 1].t - frames[i].t) : hold / 1000;
    list += `file '${frames[i].file}'\nduration ${d.toFixed(3)}\n`;
  }
  list += `file '${frames[frames.length - 1].file}'\n`;
  fs.writeFileSync(path.join(dir, 'list.txt'), list);
  const mp4 = path.join(OUT, name + '.mp4');
  execFileSync('ffmpeg', ['-y', '-loglevel', 'error', '-f', 'concat', '-safe', '0', '-i', path.join(dir, 'list.txt'),
    '-vf', `scale=${width}:-2:flags=lanczos,fps=24,format=yuv420p`, '-c:v', 'libx264', '-preset', 'slow', '-crf', '27',
    '-movflags', '+faststart', '-an', mp4]);
  // poster = first frame
  execFileSync('convert', [frames[0].file, '-resize', width + 'x', '-quality', '80', path.join(OUT, name + '-poster.webp')]);
  fs.rmSync(dir, { recursive: true, force: true });
  return mp4;
}

async function tap(page, locator, { pause = 450, after = 500 } = {}) {
  const el = typeof locator === 'string' ? page.locator(locator).first() : locator;
  await el.scrollIntoViewIfNeeded();
  const b = await el.boundingBox();
  if (!b) throw new Error('no box for ' + locator);
  await page.evaluate(([x, y]) => window.__kbTap(x, y), [b.x + b.width / 2, b.y + b.height / 2]);
  await page.waitForTimeout(pause);
  await el.click();
  await page.waitForTimeout(after);
}

async function typeSlow(page, locator, text, delay = 45) {
  const el = page.locator(locator).first();
  await el.click();
  await el.pressSequentially(text, { delay });
}

module.exports = { launch, go, shot, record, tap, typeSlow, hideFloaters, seedProfile, BASE, OUT };
