// Export one frame with the episode's own rig and camera. Run from the workspace root.
const fs = require('node:fs');
const path = require('node:path');
const os = require('node:os');
const { parseArgs } = require('node:util');

async function main() {
  const { positionals, values: opts } = parseArgs({
    allowPositionals: true,
    options: {
      wide: { type: 'boolean' },
      'head-shuttle': { type: 'boolean' },
      'no-fx': { type: 'boolean' },
      actor: { type: 'string' },
    },
  });
  const [beat, time, out] = positionals, seconds = Number(time);
  if (positionals.length !== 3 || !time.trim() || !Number.isFinite(seconds) || seconds < 0 ||
      !/\.png$/i.test(out) || (opts.actor !== undefined && !['jerry', 'ban', 'nu'].includes(opts.actor)))
    throw Error('node still.cjs <beat> <seconds> <out.png> [--wide] [--head-shuttle] [--no-fx] [--actor jerry|ban|nu]');
  if (fs.existsSync(out)) throw Error('Refusing to overwrite ' + out);

  const scripts = fs.realpathSync(__dirname);
  const base = path.resolve(scripts, '../assets/net-hai');
  const files = new Map(['index.js', 'rig.js', 'motion.js', 'san.png', 'san-ngang.png']
    .map((name) => ['/' + name, path.join(base, name)]));
  files.set('/Be.ttf', path.resolve(scripts, '../../jerry-whatif/assets/kit/fonts/BeVietnamPro-Black.ttf'));
  const lib = process.env.LIB || path.join(os.homedir(), 'lemo-opuscar');
  const cache = path.join(os.homedir(), 'AppData', 'Local', 'ms-playwright');
  if (process.platform === 'win32' && !process.env.PLAYWRIGHT_BROWSERS_PATH && fs.existsSync(cache))
    process.env.PLAYWRIGHT_BROWSERS_PATH = cache;
  const { chromium } = require(require.resolve('playwright-core', { paths: [path.resolve('frontend'), lib] }));
  const browser = await chromium.launch({ headless: true, executablePath: process.env.PLAYWRIGHT_CHROME || undefined });
  try {
    const page = await browser.newPage();
    await page.route('**/*', (route) => {
      const { origin, pathname } = new URL(route.request().url());
      if (origin !== 'http://fixture.test') return route.abort();
      if (pathname === '/') return route.fulfill({
        contentType: 'text/html; charset=utf-8',
        body: '<style>@font-face{font-family:BVP;src:url(/Be.ttf);font-weight:900}</style><canvas></canvas>',
      });
      const file = files.get(pathname);
      return file ? route.fulfill({ path: file }) : route.abort();
    });
    await page.goto('http://fixture.test/');
    const png = await page.evaluate(async ({ beat, seconds, opts }) => {
      const { beats, createNetHai } = await import('/index.js');
      if (!Object.hasOwn(beats, beat)) throw Error('Expected one of ' + Object.keys(beats).join(', '));
      if (seconds > beats[beat].duration) throw Error('Maximum local time is ' + beats[beat].duration + ' s');
      if (opts.actor && beat === 'flight') throw Error('flight has no actor');
      const c = document.querySelector('canvas');
      [c.width, c.height] = opts.wide ? [1920, 1080] : [1080, 1920];
      const style = await createNetHai(c.getContext('2d', { alpha: false }));
      style.shot(beat, seconds, {
        cast: opts.actor ? { [beat === 'serve' ? 'nu' : 'jerry']: opts.actor } : {},
        headShuttle: !!opts['head-shuttle'],
        fxText: !opts['no-fx'],
      });
      return c.toDataURL('image/png').split(',')[1];
    }, { beat, seconds, opts });
    fs.mkdirSync(path.dirname(out), { recursive: true });
    fs.writeFileSync(out, Buffer.from(png, 'base64'), { flag: 'wx' });
    console.log(path.resolve(out));
  } finally {
    await browser.close();
  }
}

main().catch((error) => { console.error(error.message); process.exitCode = 1; });
