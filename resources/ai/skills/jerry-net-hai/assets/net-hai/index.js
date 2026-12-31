// Jerry Nét Hài • Canvas ES module. No timeline is installed here: the episode owns it.
import { createRig } from './rig.js';
import { sample, pulse, ease as s } from './motion.js';
export { sample, beats, moment, cue, keys, blink, pulse, ease } from './motion.js';
export { tip, hair, racketCenter } from './rig.js';
const { sin, cos, max, PI } = Math;

export async function createNetHai(g, { font = 'BVP', court } = {}) {
  const { width, height } = g.canvas,
    wide = width > height,
    W = wide ? 1280 : 720,
    H = wide ? 720 : 1280;
  if (Math.abs(width * H - height * W) > Math.max(W, H)) throw Error('Use a 9:16 or 16:9 canvas');
  const gym = new Image();
  gym.src = court ?? new URL(wide ? './san-ngang.png' : './san.png', import.meta.url).href;
  await Promise.all([gym.decode(), document.fonts.load('900 50px ' + font, 'Đỡ')]);
  const rig = createRig(g, font);
  const { group, line, path, paint, rays, sparks, shuttle, label, actor } = rig;
  function backdrop(z = 1, x = 0, y = 0, r = 0, flip = false) {
    g.save();
    g.fillStyle = '#20375c';
    g.fillRect(0, 0, W, H);
    group(W / 2 + x, H / 2 + y, r, z, () => {
      if (flip) g.scale(-1, 1);
      g.drawImage(gym, -W / 2, -H / 2, W, H);
    });
    g.restore();
  }
  // Custom shots use design units. Preserve K.film's backing store and caption state.
  function stage(draw, { bg = [], view = [W / 2, H / 2, 1, 0, 0], vignette = true } = {}) {
    g.save();
    try {
      g.setTransform(width / W, 0, 0, width / W, 0, 0);
      g.lineCap = 'round';
      g.lineJoin = 'round';
      g.fillStyle = '#1d3349';
      g.fillRect(0, 0, W, H);
      if (typeof bg === 'function') bg(g, W, H);
      else backdrop(...bg);
      const [cx = W / 2, cy = H / 2, zoom = 1, dx = 0, dy = 0, rot = 0] = view;
      let result;
      group(cx + dx, cy + dy, rot, zoom, () => {
        g.translate(-cx, -cy);
        result = draw(rig, W, H);
      });
      if (vignette) {
        const v = wide
          ? g.createRadialGradient(640, 318, 308, 640, 337, 818)
          : g.createRadialGradient(360, 588, 308, 360, 610, 818);
        v.addColorStop(0, '#17203a00');
        v.addColorStop(1, '#11163736');
        g.fillStyle = v;
        g.fillRect(0, 0, W, H);
      }
      return result;
    } finally {
      g.restore();
    }
  }
  function fx(t, a, b, str, x, y, size, r) {
    if (t >= a && t < b) {
      let u = (t - a) / (b - a);
      g.save();
      g.globalAlpha = 1 - s(u, 0.74, 1);
      label(
        str,
        x,
        y - u * 26,
        size * (0.6 + 0.52 * s(u, 0, 0.21) - 0.12 * s(u, 0.21, 0.46)),
        '#ffda4e',
        r,
      );
      g.restore();
    }
  }
  // Recompose at 16:9. The same uniform transform is applied to arms, racket, cork and impact.
  function reframe(st, draw) {
    if (!wide) return draw();
    const { beat, t, actors } = st;
    const [scale, x, y] = {
      boast: [0.7, 560, 362],
      serve: [0.69, 706, 338],
      flight: [0.92, 640, 336],
      miss: [0.71, 621, 345],
      bonk: [0.705, 646, 403],
      duo: [0.72, 640, 335],
    }[beat];
    if (beat === 'duo') {
      actors.ban.x += 117;
      actors.jerry.x -= 118;
    }
    if (beat === 'flight') st.ball[0] += 390 * ((t - 4.33) / 0.97 - 0.5);
    group(x, y, 0, scale, () => {
      g.translate(-360, -640);
      draw();
    });
  }
  function background(st) {
    const [z, x, y, r, flip] = st.bg;
    if (!wide) return st.bg;
    if (st.beat === 'flight') return [z, x * 1.85, y * 0.46, r, flip];
    return [z, x * 1.25, y * 0.46, r, flip];
  }
  // A beat can be recast or given a different expression. Choreography & camera stay synchronized.
  function shot(
    beat,
    seconds,
    { open = 0, cast = {}, faces = {}, headShuttle = false, fxText = true, bg, overlay } = {},
  ) {
    const st = sample(beat, seconds, open);
    const { actors, t, view, ball, shake } = st;
    const anchors = {};
    function drawRole(id) {
      const { x, y, z, pose } = actors[id];
      const name = cast[id] ?? id;
      anchors[id] = actor(name, x, y, z, { ...pose, ...faces[id] }, t);
      return anchors[id];
    }
    return stage(
      () => {
        reframe(st, () => {
          const [cx, cy, zoom, dx, dy] = view;
          group(cx + dx, cy + dy, 0, zoom, () => {
            g.translate(-cx, -cy);
            switch (beat) {
              case 'boast': {
                drawRole('jerry');
                if (t > 0.64 && t < 1.39) {
                  const u = pulse(t, 0.64, 0.72, 1.12, 1.39);
                  for (let i = 0; i < 3; i++) {
                    const d = -1.1 + 0.59 * i;
                    line(
                      580 + 27 * cos(d),
                      340 + 27 * sin(d),
                      580 + (28 + 33 * u) * cos(d),
                      340 + (28 + 33 * u) * sin(d),
                      '#ffcf44',
                      9 * u,
                    );
                  }
                }
                break;
              }
              case 'serve': {
                const { strings } = drawRole('nu');
                const { x, y, pose } = actors.nu;
                const ang = pose.arms[0][4];
                const [hx, hy] = st.contact;
                if (t === 3.9 && (!strings || Math.hypot(strings[0] - hx, strings[1] - hy) > 0.001))
                  throw Error('Serve missed the racket face');
                if (t > 3.9) {
                  const u = (t - 3.9) / 0.6,
                    [px, py] = ball;
                  path(
                    'M' + hx + ' ' + hy + ' Q' + (px - 50 * u) + ' ' + (py + 100 * u) + ' ' + px + ' ' + py,
                    null,
                    '#ffffe763',
                    5,
                  );
                }
                shuttle(...ball);
                if (t >= 3.77 && t < 4.2) {
                  let start = -3.24 + max(0, t - 3.92) * 6.8;
                  g.save();
                  g.globalAlpha = pulse(t, 3.77, 3.87, 4.01, 4.2);
                  for (let r = 175; r <= 211; r += 18) {
                    let p = new Path2D();
                    p.arc(x - 105, y - 255, r, start - PI / 2, max(start, ang) - PI / 2);
                    paint(p, null, '#fff9e3bd', r === 193 ? 7 : 3);
                  }
                  g.restore();
                }
                if (t >= 3.9 && t < 4.17) sparks(hx, hy, (t - 3.9) / 0.27, 0.78);
                break;
              }
              case 'flight': {
                const [x, y, r] = ball,
                  u = (t - 4.33) / 0.97;
                for (let i = 0; i < (wide ? 34 : 17); i++) {
                  const f = (i * 0.151 + 0.4 * t) % 1;
                  let x0 = wide ? ((i * 119) % 1520) - 384 : ((i * 119) % 770) - 40,
                    y0 = 1500 * f - 150;
                  line(x0, y0, x0 - 52, y0 + 113 - 101 * u, '#fffed751', 3 + (i % 3));
                }
                group(x, y, r, 1, () => {
                  for (let i = -1; i <= 1; i += 2) line(i * 61, -100, i * 77, -220, '#ffffff99', 6);
                });
                shuttle(...ball);
                break;
              }
              case 'miss': {
                rays(281, 686, shake);
                drawRole('jerry');
                if (t >= 5.96 && t <= 6.4) {
                  g.save();
                  g.globalAlpha = pulse(t, 5.96, 6.05, 6.15, 6.39);
                  for (let r of [272, 293, 318]) {
                    let p = new Path2D();
                    p.arc(345, 637, r, 2.29, 4.47);
                    paint(p, null, '#fffdecc9', r === 293 ? 8 : 3);
                  }
                  g.restore();
                }
                break;
              }
              case 'duo':
              case 'bonk': {
                if (beat === 'duo') {
                  drawRole('ban');
                  const u = t - 10.1;
                  if (u > 0.72 && u < 2.72) {
                    for (let i = 0; i < 2; i++) {
                      let xx = actors.ban.x + 96 + i * 9,
                        yy = 433 + i * 28 + sin(u * 18) * 6;
                      line(xx, yy, xx + 20, yy - 16 + i * 11, '#ffda4b', 6);
                    }
                  }
                }
                const {
                  hair: [hx, hy],
                } = drawRole('jerry');
                const [dx, dy, angle, size] = st.onHead;
                if (headShuttle) shuttle(hx + dx, hy + dy, angle, size);
                const u = t - 8.33;
                if (beat === 'bonk' && u >= 0 && u < 0.31) {
                  sparks(hx, hy, u / 0.31, 1.1, 9);
                  rays(hx, hy, 0.69 * shake);
                }
                break;
              }
            }
            if (overlay) overlay(rig, anchors, st);
          });
          if (fxText) {
            if (beat === 'serve') fx(t, 3.9, 4.43, 'PÓC!', 183, 704, 59, -0.23);
            if (beat === 'miss') fx(t, 6.02, 6.49, 'VÚT!', 175, 387, 59, -0.25);
            if (beat === 'bonk') fx(t, 8.33, 8.85, 'CỘP!', 535, 329, 59, 0.2);
          }
        });
        return anchors;
      },
      { bg: bg ?? background(st) },
    );
  }
  return { stage, shot, wide, W, H };
}
