const { chromium } = require('playwright');
const A = __dirname + '/assets';
(async () => {
  const b = await chromium.launch();
  const p = await b.newPage({ viewport: { width: 1700, height: 1500 } });
  await p.goto('file://' + A + '/fb.html'); await p.evaluate(() => document.fonts.ready);
  await p.locator('#pp').screenshot({ path: process.argv[2] + '/chirp-facebook-profile-720.png' });
  await p.locator('#cover').screenshot({ path: process.argv[2] + '/chirp-facebook-cover-1640x624.png' });
  const w = await p.evaluate(() => [...document.querySelectorAll('#cover .head, #cover .btn, #cover div[style*=nowrap]')].map(e => e.getBoundingClientRect().width));
  console.log('center widths', w);
  await b.close();
})();
