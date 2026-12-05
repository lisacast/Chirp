const { launch, go, shot, tap, seedProfile } = require('./lib');

const only = process.argv.slice(2);
const want = (n) => !only.length || only.includes(n);

(async () => {
  const { browser, page, ctx } = await launch();
  const S = async (name, url, prep) => {
    if (!want(name)) return;
    await go(page, url);
    if (prep) await prep();
    await shot(page, name);
    console.log('ok', name);
  };

  await S('today', '/lobby/');
  await S('menu', '/lobby/', async () => { await page.getByRole('button', { name: /menu/i }).last().click(); await page.waitForTimeout(600); });
  await S('chat-start', '/chat/');
  await S('tools', '/tools/');
  await S('skills', '/skills/');
  await S('skill-card', '/skills/wise-mind/');
  await S('chain-analysis', '/tools/chain-analysis/');
  await S('mood', '/mood/');
  await S('meditate', '/meditate/');
  await S('joy', '/joy/');
  await S('mindful', '/mindful/');
  await S('progress', '/progress/');
  await S('learn', '/learn/');
  await S('practice-tips', '/practice/');
  await S('help', '/help/');
  await S('settings-talk', '/settings/');
  await S('settings-membership', '/settings/', async () => { await page.getByRole('heading', { name: 'Membership' }).evaluate((e) => e.scrollIntoView({ block: 'start' })); await page.evaluate(() => window.scrollBy(0, -80)); await page.waitForTimeout(400); });
  await S('settings-share', '/settings/', async () => { await page.getByRole('heading', { name: 'Share my progress' }).evaluate((e) => e.scrollIntoView({ block: 'start' })); await page.evaluate(() => window.scrollBy(0, -80)); await page.waitForTimeout(400); });
  await S('settings-features', '/settings/', async () => { await page.locator('main').getByText('Guided meditations you read at your own pace.').first().scrollIntoViewIfNeeded(); await page.evaluate(() => window.scrollBy(0, -120)); await page.waitForTimeout(400); });
  await S('settings-you', '/settings/', async () => { await page.getByRole('heading', { name: 'You' }).evaluate((e) => e.scrollIntoView({ block: 'start' })); await page.evaluate(() => window.scrollBy(0, -80)); await page.waitForTimeout(400); });
  await S('join', '/join/');
  await S('login', '/login/');
  await S('login-reset', '/login/?reset=1');
  await S('gift', '/gift/');
  await S('redeem', '/redeem/');
  await S('print-cards', '/skills/print/');
  await browser.close();

  // Fresh member: talk question + home screen card
  if (want('talk-welcome') || want('home-shortcut')) {
    const b2 = await launch({ profile: seedProfile({ talk: undefined, talkAsked: false }), local: { 'chirp.a2hs.dismissed': null } });
    await go(b2.page, '/lobby/', 1200);
    if (want('talk-welcome')) { await shot(b2.page, 'talk-welcome'); console.log('ok talk-welcome'); }
    await b2.browser.close();
    const b3 = await launch({ local: { 'chirp.a2hs.dismissed': null } });
    await go(b3.page, '/lobby/', 900);
    if (want('home-shortcut')) {
      const btn = b3.page.getByRole('button', { name: /show me how/i }).first();
      if (await btn.count()) { await btn.click(); await b3.page.waitForTimeout(600); }
      await shot(b3.page, 'home-shortcut');
      console.log('ok home-shortcut');
    }
    await b3.browser.close();
  }

  // Desktop overview
  if (want('desktop-today')) {
    const d = await launch({ width: 1280, height: 800, scale: 1 });
    await go(d.page, '/lobby/', 900);
    await shot(d.page, 'desktop-today', { width: 1280 });
    await d.browser.close();
    console.log('ok desktop-today');
  }
})();
