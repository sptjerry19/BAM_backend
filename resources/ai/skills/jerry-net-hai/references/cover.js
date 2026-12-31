// Copy into a new episode or prepared Short as cover.js. Keep What If's covers.py.
import { g, WIDE, YEL, INK, fit, text } from './kit.js';

const key = new URLSearchParams(location.search).get('cover');
const art = (await (await fetch('covers.json')).json())[key];
const episode = await (await fetch('episode.json')).json();
const { createNetHai } = await import(
  episode.mode === 'short' ? './source/assets/net-hai/index.js' : './assets/net-hai/index.js'
);
const nh = await createNetHai(g);
// The intersection of the approved cast and the original covers.py whitelist.
if (!['jerry', 'ban'].includes(art.who)) throw Error('Set cover ' + key + ' who to jerry or ban');
const faces = {
  calm: { grin: 0.16 },
  cocky: { grin: 0.94, lid: 0.69, brow: 8 },
  focus: { eyes: 'angry', grin: -0.3, lift: -3 },
  shock: { eyes: 'round', lift: 9, mouth: 'o', open: 1, sweat: 1 },
  dead: { lid: 0.85, brow: 4 },
  worry: { eyes: 'worry', mouth: 'wobble', sweat: 1, lift: 6 },
  yell: { eyes: 'angry', open: 1, grin: -0.93 },
  smile: { grin: 0.9, open: 0.6 },
  joy: { eyes: 'laugh', grin: 1, open: 1, blush: 0.8 },
  sad: { eyes: 'worry', grin: -1, gy: 5 },
};

window.render = () => {
  g.setTransform(1, 0, 0, 1, 0, 0);
  nh.stage(
    ({ actor, shuttle, sparks }, w, h) => {
      g.fillStyle = art.night ? '#061a3db5' : '#14233e45';
      g.fillRect(0, 0, w, h);
      const scale = WIDE ? 2.15 : 1.83;
      actor(art.who, WIDE ? 956 : 453, (WIDE ? 342 : 707) + scale * 465, scale, {
        tilt: -0.13,
        gx: -5,
        gy: -2,
        ...faces[art.face],
        arms: WIDE
          ? []
          : [
              [-120, -286, -106, -231, null, 1, 'point'],
              [84, -193],
            ],
      });
      const n = art.count;
      for (let i = 0; i < n; i++) {
        const d = i - (n - 1) / 2;
        const x = WIDE ? 365 + d * 136 : 151 - 10 * Math.abs(d);
        const y = WIDE ? 313 + Math.abs(d) * 18 : 647 + d * 120;
        const z = (WIDE ? 3.48 : 2.08) / Math.sqrt(n);
        const angle = (WIDE ? -0.63 : -0.47) + d * 0.12;
        if (n === 1) sparks(x, y, 0.46, WIDE ? 1.17 : 0.88, 9);
        shuttle(x, y, angle, z);
      }
    },
    { bg: [1.18, 0, 18, -0.026] },
  );
  art.copy.filter(Boolean).forEach((line, i) => {
    const y = (WIDE ? 737 : 309) + (WIDE ? 176 : 137) * i;
    text(line, WIDE ? 514 : 521, y, fit(line, WIDE ? 154 : 130, WIDE ? 906 : 856), i ? YEL : '#fff8e4', {
      st: 25,
      sc: INK,
    });
  });
};
window.render();
window.READY = true;
