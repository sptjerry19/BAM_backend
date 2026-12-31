// node bia.cjs <thư mục tập>  → vẽ cover.js của tập thành thumbnail.jpg đúng khổ phim.
const fs = require('node:fs'), path = require('node:path'), os = require('node:os');
const { execFileSync } = require('node:child_process');

async function main() {
  if (process.argv.length !== 3) throw Error('node bia.cjs <thư mục tập>');
  const ep = fs.realpathSync(process.argv[2]);
  const films = fs.readdirSync(ep).filter((f) => f.endsWith('.mp4'));
  if (films.length !== 1) throw Error(`Cần đúng một phim MP4 trong ${ep}, đang có ${films.length}`);
  if (!fs.existsSync(path.join(ep, 'cover.js'))) throw Error('Chưa có cover.js. Chép references/bia.js vào tập rồi vẽ lại theo chuyện.');
  const [W, H] = execFileSync('ffprobe', ['-v', 'error', '-select_streams', 'v:0', '-show_entries', 'stream=width,height',
    '-of', 'csv=p=0', path.join(ep, films[0])], { encoding: 'utf8' }).trim().split(',').map(Number);

  const font = path.resolve(fs.realpathSync(__dirname), '../../jerry-whatif/assets/kit/fonts/BeVietnamPro-Black.ttf');
  const lib = process.env.LIB || path.join(os.homedir(), 'lemo-opuscar');
  const { chromium } = require(require.resolve('playwright-core', { paths: [lib] }));
  const browser = await chromium.launch({ headless: true, executablePath: process.env.PLAYWRIGHT_CHROME || undefined });
  try {
    const page = await browser.newPage();
    let fail;
    page.on('pageerror', (e) => { fail = e; });
    await page.route('**/*', (route) => {
      const { origin, pathname } = new URL(route.request().url());
      if (origin !== 'http://fixture.test') return route.abort();
      if (pathname === '/') return route.fulfill({
        contentType: 'text/html; charset=utf-8',
        body: '<!doctype html><style>@font-face{font-family:BVP;src:url(/__font.ttf);font-weight:900}</style>' +
          `<canvas id="c" width="${W}" height="${H}"></canvas>` +
          '<script type="module">await document.fonts.load("900 99px BVP");await import("/cover.js");window.DONE=true</script>',
      });
      if (pathname === '/__font.ttf') return route.fulfill({ path: font });
      const file = path.join(ep, decodeURIComponent(pathname));
      return file.startsWith(ep + path.sep) && fs.existsSync(file) ? route.fulfill({ path: file }) : route.abort();
    });
    await page.goto('http://fixture.test/');
    for (let i = 0; i < 100 && !fail && !(await page.evaluate(() => window.DONE)); i++) await page.waitForTimeout(100);
    if (fail) throw fail;
    if (!(await page.evaluate(() => window.DONE))) throw Error('cover.js không chạy xong sau 10 giây');
    const jpg = (scale) => page.evaluate((k) => {
      const c = document.querySelector('#c'), d = document.createElement('canvas');
      d.width = Math.round(c.width * k); d.height = Math.round(c.height * k);
      d.getContext('2d').drawImage(c, 0, 0, d.width, d.height);
      return d.toDataURL('image/jpeg', 0.93).split(',')[1];
    }, scale).then((s) => Buffer.from(s, 'base64'));
    fs.writeFileSync(path.join(ep, 'thumbnail.jpg'), await jpg(1));
    const small = path.join(os.tmpdir(), path.basename(ep) + '-bia-nho.jpg');
    fs.writeFileSync(small, await jpg(200 / Math.min(W, H)));
    console.log(`${path.join(ep, 'thumbnail.jpg')} (${W}×${H})\nXem cỡ lưới điện thoại: ${small}`);
  } finally { await browser.close(); }
}
main().catch((e) => { console.error('Lỗi dựng bìa:', e.message); process.exit(1); });
