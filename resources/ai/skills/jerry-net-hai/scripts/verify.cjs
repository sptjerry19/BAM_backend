// Offline browser regression check against the approved Canvas source, before MP4 compression.
// Run from the workspace root. The route handler serves only the required fixture files.
const fs = require('node:fs'),
  path = require('node:path'),
  os = require('node:os');
const root = process.cwd(),
  base = path.join(__dirname, '../assets/net-hai');
const reference = path.join(root, 'preview-jerry-2d/demo');
const lib = process.env.LIB || path.join(os.homedir(), 'lemo-opuscar');
const cache = path.join(os.homedir(), 'AppData', 'Local', 'ms-playwright');
if (process.platform === 'win32' && !process.env.PLAYWRIGHT_BROWSERS_PATH && fs.existsSync(cache))
  process.env.PLAYWRIGHT_BROWSERS_PATH = cache;
const { chromium } = require(
  require.resolve('playwright-core', { paths: [path.join(root, 'frontend'), lib] }),
);
const files = new Map();
for (const p of ['index.html', 'film.js', 'levels.js', 'san.png', 'Be.ttf'])
  files.set('/' + p, path.join(reference, p));
for (const p of fs.readdirSync(base))
  if (/\.(png|js)$/.test(p)) files.set('/style/' + p, path.join(base, p));
const types = {
  '.png': 'image/png',
  '.html': 'text/html; charset=utf-8',
  '.js': 'text/javascript; charset=utf-8',
  '.ttf': 'font/ttf',
};
const all = process.argv.includes('--all');
async function check() {
  const browser = await chromium.launch({
    headless: true,
    // Keep the visible demo canvas and offscreen canvas on the same raster backend.
    // The demo has already drawn frame zero once by the time window.ready resolves.
    args: ['--disable-accelerated-2d-canvas'],
    executablePath: process.env.PLAYWRIGHT_CHROME || undefined,
  });
  try {
    const page = await browser.newPage();
    await page.route('**/*', (route) => {
      const url = new URL(route.request().url()),
        file = files.get(url.pathname);
      if (url.host !== 'fixture.test' || !file) return route.abort();
      return route.fulfill({ path: file, contentType: types[path.extname(file)] });
    });
    await page.goto('http://fixture.test/index.html');
    const result = await page.evaluate(async (all) => {
      await window.ready;
      // Disable only dialogue text. K.film owns that layer and draws it after each shot.
      window.cap = () => {};
      const { createNetHai, beats, sample, cue, moment, racketCenter } = await import('/style/index.js');
      function canvas(w, h) {
        const c = document.createElement('canvas');
        c.width = w;
        c.height = h;
        return c.getContext('2d', { alpha: false });
      }
      const a = document.querySelector('canvas').getContext('2d'),
        b = canvas(1080, 1920),
        w = canvas(1920, 1080);
      const portrait = await createNetHai(b, { font: 'Be' }),
        wide = await createNetHai(w, { font: 'Be' });
      const frames = all
        ? Array.from({ length: 396 }, (_, i) => i)
        : [8, 34, 75, 108, 117, 123, 145, 175, 183, 201, 226, 250, 253, 284, 311, 367];
      const failures = [];
      let worst = 0;
      for (const i of frames) {
        const time = i / 30,
          key = Object.keys(beats)
            .filter((name) => time >= beats[name].start)
            .at(-1),
          seconds = time - beats[key].start;
        const opt = { open: window.levels[i], headShuttle: true };
        window.draw(i);
        portrait.shot(key, seconds, opt);
        const x = new Uint32Array(a.getImageData(0, 0, 1080, 1920).data.buffer),
          y = new Uint32Array(b.getImageData(0, 0, 1080, 1920).data.buffer);
        let diff = 0;
        for (let n = 0; n < x.length; n++) if (x[n] !== y[n]) diff++;
        worst = Math.max(worst, diff);
        if (diff) failures.push([i, diff]);
        if (!all || i % 12 === 0) wide.shot(key, seconds, opt);
      }
      for (const fps of [24, 30])
        for (const cut of [0, 2.1, 13.747, 418.65]) {
          const impact = cue('serve', cut, fps);
          const st = sample('serve', moment('serve', impact, cut, fps));
          const { x, y, z, pose } = st.actors.nu;
          const [rx, ry] = racketCenter(x, y, z, pose);
          if (
            Math.hypot(rx - st.ball[0], ry - st.ball[1]) > 1e-6 ||
            Math.abs(impact * fps - Math.round(impact * fps)) > 1e-6
          )
            throw Error('Off-grid contact');
        }
      if (w.getTransform().a !== 1 || b.getTransform().a !== 1) throw Error('Leaking camera transform');
      return {
        frames: frames.length,
        identical: frames.length - failures.length,
        worst,
        examples: failures.slice(0, 6),
        contacts: 8,
      };
    }, all);
    console.log(JSON.stringify(result));
    if (result.worst > 0) process.exitCode = 1;
  } finally {
    await browser.close();
  }
}
check().catch((e) => {
  console.error(e);
  process.exitCode = 1;
});
