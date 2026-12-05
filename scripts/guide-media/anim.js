const { launch, go, record, tap, typeSlow, shot } = require('./lib');
const only = process.argv.slice(2);
const want = (n) => !only.length || only.includes(n);

(async () => {
  const scenes = {
    'anim-talk': async (page) => {
      await go(page, '/chat/');
      await record(page, 'anim-talk', async () => {
        await tap(page, page.getByRole('button', { name: /Talk it through/ }).first());
        await typeSlow(page, '[placeholder^="Tell Chirp"]', "I'm stressed and can't switch off after today", 35);
        await page.waitForTimeout(300);
        await page.keyboard.press('Enter');
        await page.waitForTimeout(2600);
        const chip = page.getByRole('button', { name: /five senses|Self-Soothe/i }).last();
        if (await chip.count()) { await tap(page, chip, { after: 1400 }); }
      }, { hold: 1800 });
    },
    'anim-roleplay': async (page) => {
      await go(page, '/chat/');
      await record(page, 'anim-roleplay', async () => {
        await tap(page, page.getByRole('button', { name: /Practice a conversation/ }).first(), { after: 900 });
        await tap(page, page.getByRole('dialog').getByText('Say no to a friend').first(), { after: 900 });
        const dlg = page.getByRole('dialog');
        const ch = dlg.locator('button[aria-pressed]');
        if (await ch.count()) await tap(page, ch.first(), { after: 700 });
        await tap(page, dlg.getByRole('button', { name: /start/i }).last(), { after: 2600 });
      }, { hold: 2000 });
    },
    'anim-flip': async (page) => {
      await go(page, '/skills/self-soothe/');
      await record(page, 'anim-flip', async () => {
        await tap(page, page.getByLabel(/Tap to flip/).first(), { after: 1600 });
        await page.mouse.wheel(0, 260);
        await page.waitForTimeout(900);
        const p = page.getByRole('button', { name: /practiced this/i }).first();
        if (await p.count()) await tap(page, p, { after: 1200 });
      });
    },
    'anim-breathe': async (page) => {
      await go(page, '/tools/calm-breath/');
      await record(page, 'anim-breathe', async () => {
        const b = page.getByRole('button', { name: /start|begin/i }).first();
        if (await b.count()) await tap(page, b, { after: 300 });
        await page.waitForTimeout(9000);
      }, { hold: 400 });
    },
    'anim-chain': async (page) => {
      await go(page, '/tools/chain-analysis/');
      await page.mouse.wheel(0, 300);
      await page.waitForTimeout(500);
      await record(page, 'anim-chain', async () => {
        await typeSlow(page, 'textarea', 'I sent an angry message to my friend', 40);
        await page.waitForTimeout(500);
        const n = page.getByRole('button', { name: /^Next/ }).first();
        if (await n.count()) await tap(page, n, { after: 900 });
        await typeSlow(page, 'textarea', "She posted with other friends and didn't reply to me", 35);
        await page.waitForTimeout(800);
      });
    },
    'anim-mood': async (page) => {
      await go(page, '/mood/');
      await record(page, 'anim-mood', async () => {
        await tap(page, page.getByRole('radio', { name: /stressed/i }), { after: 700 });
        await tap(page, page.getByRole('button', { name: 'Use my mood' }), { after: 1800 });
      });
    },
    'anim-around': async (page) => {
      await go(page, '/lobby/');
      await record(page, 'anim-around', async () => {
        const nav = page.locator('nav').last();
        await tap(page, nav.getByRole('link', { name: /^Tools/ }), { after: 1300 });
        await tap(page, nav.getByRole('link', { name: /^Skills/ }), { after: 1300 });
        await tap(page, nav.getByRole('button', { name: /Menu/ }), { after: 1500 });
      });
    },
    'anim-share': async (page) => {
      await go(page, '/settings/');
      await page.getByRole('heading', { name: 'Share my progress' }).scrollIntoViewIfNeeded();
      await page.evaluate(() => window.scrollBy(0, 160));
      await page.waitForTimeout(400);
      await record(page, 'anim-share', async () => {
        await tap(page, page.getByRole('button', { name: /Get a sharing code/ }).first(), { after: 1800 });
      });
    },
    'anim-talk-switch': async (page) => {
      await go(page, '/chat/');
      await record(page, 'anim-talk-switch', async () => {
        await tap(page, page.getByRole('button', { name: /^DBT/ }).first(), { after: 1600 });
        await tap(page, page.getByRole('button', { name: /^Plain/ }).first(), { after: 1400 });
      });
    },
  };
  for (const [name, fn] of Object.entries(scenes)) {
    if (!want(name)) continue;
    const { browser, page } = await launch();
    try { await fn(page); console.log('ok', name); }
    catch (e) { console.log('FAIL', name, e.message.split('\n')[0]); await page.screenshot({ path: '/tmp/fail-' + name + '.png' }); }
    await browser.close();
  }
})();
