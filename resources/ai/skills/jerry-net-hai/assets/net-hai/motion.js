// Local time in seconds. Keep the original phase of secondary motion even when reordering beats.
import { tip } from './rig.js';
const { sin, cos, abs, min, max } = Math,
  PI = Math.PI;
const clamp = (x) => min(1, max(0, x)),
  mix = (a, b, t) => a + (b - a) * t,
  S = (t) => clamp(t) ** 2 * (3 - 2 * clamp(t)),
  s = (t, a, b) => S((t - a) / (b - a)),
  pulse = (t, a, b, c, d) => s(t, a, b) * (1 - s(t, c, d)),
  bl = (t, ...ts) => max(...ts.map((v) => 1 - S(abs(t - v) / 0.09))),
  k = (t, ...arr) => {
    for (let i = 2; i < arr.length; i += 2)
      if (t <= arr[i]) return mix(arr[i - 1], arr[i + 1], s(t, arr[i - 2], arr[i]));
    return arr.at(-1);
  };

export { k as keys, s as ease, pulse, bl as blink };
export const beats = Object.freeze({
  boast: { start: 0, duration: 2.1 },
  serve: { start: 2.1, duration: 2.23, mark: 1.8 },
  flight: { start: 4.33, duration: 0.97 },
  miss: { start: 5.3, duration: 2.63, mark: 0.78 },
  bonk: { start: 7.93, duration: 2.17, mark: 0.4 },
  duo: { start: 10.1, duration: 3.1 },
});
// Snap a global event (not a shot length) to the output frame grid.
export function cue(beat, cut = 0, fps = 24) {
  const b = beats[beat];
  if (!b || b.mark == null || !(fps > 0)) throw Error('Expected a beat with a mark and positive fps');
  return Math.round((cut + b.mark) * fps) / fps;
}
export function moment(beat, clock, cut, fps = 24) {
  return beats[beat]?.mark == null ? clock - cut : beats[beat].mark + (clock - cue(beat, cut, fps));
}
// Read-only sampling. A caller may vary the fresh pose object before drawing it.
export function sample(beat, seconds, open = 0) {
  const b = beats[beat];
  if (!b || !Number.isFinite(seconds)) throw Error('Invalid beat/time: ' + beat + ' ' + seconds);
  const raw = b.start + min(b.duration, max(0, seconds));
  // Recover the reference's exact n/30 value after subtraction of the cut.
  // Preserve continuous time at 24 fps and at arbitrary subframes.
  const nearest = Math.round(raw * 30) / 30;
  const t = Math.abs(raw - nearest) < 1e-9 ? nearest : +raw.toFixed(10);
  const state = { beat, t, actors: {}, bg: [], view: [360, 640, 1, 0, 0] };
  function bg(...a) {
    state.bg = a;
  }
  function player(id, x, y, z, pose) {
    state.actors[id] = { x, y, z, pose };
  }
  const hit = 3.9;
  const bonk = 8.33;
  switch (beat) {
    case 'boast': {
      const push = s(t, 0.56, 0.8),
        close = s(t, 0.57, 0.72),
        breath = sin(t * 5),
        tilt = k(t, 0, -0.03, 0.22, 0.11, 0.56, 0.08, 0.74, -0.2, 1.22, -0.08, 1.63, -0.16, 2, -0.1);
      const w = pulse(t, 0.09, 0.39, 1.38, 1.87);
      bg(1.19 + 0.18 * push, -7 + 26 * push, 51 + 62 * push, 0.016 * sin(4 * t));
      let x = 370,
        z = 1.42 + 0.43 * push + 0.04 * t,
        y = 515 + z * 465 - 24 * push;
      player('jerry', x, y, z, {
        tilt,
        nod: breath * 3 - 5 * w,
        gx: 4,
        grin: 0.86,
        blink: max(close, bl(t, 0.42)),
        brow: 7 - 11 * push,
        lift: 6,
        lid: 0.53 * (1 - close),
        open: open,
        arms: [
          [-90 - 36 * w, -227 - 12 * w, -96, -236, -2.76 + 0.22 * sin(4 * t), 0.87],
          [75 + 88 * w, -198 - 129 * w, 93 + 2 * w, -235, undefined, 1, 'point'],
        ],
      });

      break;
    }
    case 'serve': {
      let back = pulse(t, 2.68, 3.63, 3.68, 3.94),
        swing = s(t, 3.65, 4.08),
        q = pulse(t, 3.9, 3.94, 3.96, 4.09),
        sq = pulse(t, 3.08, 3.65, 3.72, 4.07);
      const z = 1.13,
        x = 429,
        y = 1044,
        tilt = k(t, 2.1, 0.17, 2.43, -0.15, 2.89, -0.09, 3.32, 0.1, 3.77, 0.16, 4.1, -0.14, 4.53, -0.04);
      const gripX = k(t, 2.1, -75, 2.85, -80, 3.54, -28, 3.7, -30, 3.9, -93, 4.11, -161, 4.45, -130),
        gripY = k(t, 2, -214, 3, -204, 3.56, -175, 3.75, -143, 3.9, -229, 4.14, -319, 4.45, -293);
      const ang = k(t, 2, -2.72, 3.55, -3.44, 3.72, -3.37, 3.9, -2.17, 4.1, -0.63, 4.44, -0.84);
      const [hx, hy] = tip(-93, -229, -2.17, 0.76),
        raise = pulse(t, 2.12, 2.43, 2.83, 3.5);
      const free = k(t, 2.1, -134, 2.8, -160, 3.55, hx + 10, 3.61, hx + 10, 3.84, 92, 4.1, 149);
      const fy = -305 - 54 * raise + 30 * s(t, 2.9, 3.55) + 40 * s(t, 3.59, 3.88);
      bg(
        1.22 + t * 0.01 + q * 0.044,
        35 - 13 * swing,
        37 + 8 * q,
        0.025 * (1 - swing) - 0.02 * swing,
        true,
      );
      const zoom = 1.21 - 0.21 * s(t, 2.75, 3.17) + 0.07 * q;

      state.view = [360, 570, zoom, q * 5, -4 * q];
      player('nu', x, y, z, {
        shift: 24 * back - 52 * swing,
        hip: -12 * swing,
        nod: 4 * sin(t * 6),
        drop: sq * 26,
        feet: 51 + 29 * s(t, 3.05, 3.47),
        tilt,
        tail: -0.15 + 0.3 * sin(t * 6) * 0.48 + 0.48 * back - 0.94 * pulse(t, 3.85, 4.1, 4.11, 4.55),
        gx: -4,
        gy: 2 + 1 * back,
        grin: 0.83,
        open: open,
        blink: bl(t, 2.86, 3.93),
        brow: 8 - 16 * s(t, 2.25, 2.61),
        lid: 0.76 - 0.71 * s(t, 2.7, 3.39),
        eyes: t > 3.1 ? 'angry' : 'bean',
        arms: [
          [gripX, gripY, -48 - 12 * swing, -235 + 50 * back, ang, 0.76],
          [free, fy, 92, -203 - 8 * raise],
        ],
      });

      if (t <= hit) {
        const u = clamp((t - 3.57) / 0.33);
        state.ball = [
          x + z * (t < 3.57 ? free - 13 : hx - 3 * (1 - u)),
          y + z * (t < 3.57 ? fy - 10 : mix(-285, hy, u * u)),
          -0.19 + 0.19 * u,
          1.04,
        ];
      } else {
        const u = (t - hit) / 0.6;
        state.ball = [
          x + hx * z + 142 * u + 94 * u * u,
          y + hy * z - 1605 * u + 257 * u * u,
          3.28 + 0.15 * u,
          1.04 + 0.61 * u,
        ];
      }
      state.contact = [x + z * hx, y + z * hy];
      break;
    }
    case 'flight': {
      const u = (t - 4.33) / 0.97;
      bg(2.64 - 0.6 * u, 160 - 324 * u, 949 - 303 * u + 0.6 * sin(t * 30), -0.104 + 0.23 * u);
      const x = 185 + 363 * u,
        y = 711 - 985 * u + 899 * u * u;

      const r = k(u, 0, 3.36, 0.27, 4.13, 0.5, 4.68, 0.71, 5.66, 1, 6.17);
      state.ball = [x, y, r, 2.98 + 0.33 * sin(u * PI)];
      break;
    }
    case 'miss': {
      const wind = pulse(t, 5.36, 5.84, 5.92, 6.15),
        hitS = pulse(t, 5.88, 6.14, 6.24, 6.72),
        lean = k(t, 5.3, 8, 5.9, 40, 6.14, -67, 6.3, -51, 6.64, 11, 6.98, 0);
      const gripX = k(t, 5.3, -132, 5.84, -114, 6, -159, 6.18, -121, 6.32, -84, 6.69, -91, 7.85, -86);
      const gripY = k(t, 5.3, -245, 5.87, -369, 6, -378, 6.17, -212, 6.33, -181, 6.72, -190);
      const angle = k(
        t,
        5.3,
        -0.44,
        5.87,
        0.07,
        6,
        -0.15,
        6.18,
        -2.97,
        6.33,
        -3.45,
        6.63,
        -2.77,
        7.13,
        -2.85,
        7.83,
        -2.99,
      );
      const z = 1.18,
        x = 408,
        y = 1043;
      let shake = pulse(t, 6.03, 6.08, 6.09, 6.29),
        push = s(t, 6.56, 6.75),
        seek = k(t, 6.4, 0, 6.73, -5, 7.16, -5, 7.34, 5, 7.74, 4, 7.94, 0);
      bg(1.18 + push * 0.21 + shake * 0.07, 8 * shake, 49 + 60 * push, 0.022 * wind - 0.032 * hitS);

      state.view = [360, 562, 1 + 0.25 * push, 7 * shake * sin(t * 125), 0];
      state.shake = shake;
      player('jerry', x, y, z, {
        tilt: k(
          t,
          5.3,
          -0.07,
          5.87,
          0.2,
          6.19,
          -0.31,
          6.38,
          -0.25,
          6.66,
          0.02,
          7,
          -0.07,
          7.4,
          0.15,
          7.85,
          0.02,
        ),
        shift: lean,
        drop: wind * 19 + hitS * 32,
        nod: 3 * sin(8 * t),
        hip: lean * 0.45,
        feet: 65,
        bend: 5 + 13 * wind,
        footR: -24 * hitS,
        eyes: t < 6.51 ? 'bean' : t < 6.95 ? 'round' : 'worry',
        gx: seek,
        dx: 2.8 * seek,
        blink: max(1 - s(t, 6.35, 6.56), bl(t, 7.23)),
        lift: 8 * push,
        brow: 5 * push,
        grin: 1 - s(t, 6.04, 6.39) * 1.23,
        open: open,
        mouth: t >= 6.52 && t < 6.99 ? 'o' : 'line',
        arms: [
          [gripX, gripY, -90 + lean, -251 - 18 * wind, angle, 0.84 - 0.15 * shake],
          [88 + 69 * wind + 72 * hitS, -200 - 97 * wind - 27 * hitS, 124 + lean * 0.3, -225],
        ],
      });

      break;
    }
    case 'bonk': {
      let u = t - bonk,
        sq = pulse(u, 0, 0.095, 0.112, 0.36),
        bounce = pulse(u, 0.24, 0.38, 0.39, 0.54);
      let zoom = 1 + 0.16 * s(u, 0.61, 0.74) + 0.03 * s(u, 0.8, 1.73),
        jolt = pulse(u, 0, 0.04, 0.06, 0.17);
      bg(1.33 + 0.14 * zoom, 26 * sin(t), 119 + 6 * sin(u * 94) * jolt, 0.032 * jolt);
      let rise = pulse(u, 0.36, 0.52, 0.62, 0.83),
        tilt = k(u, -0.44, 0.1, 0, -0.02, 0.16, 0.08, 0.41, -0.06, 0.57, 0.04, 1.13, -0.095, 1.8, -0.095);

      state.view = [360, 581, zoom, 7 * sin(u * 100) * jolt, 7 * sin(u * 113) * jolt];
      state.shake = jolt;
      player('jerry', 360, 1317, 1.62, {
        drop: sq * 42 - 4 * bounce,
        nod: 9 * sq,
        tilt,
        squash: 0.095 * sq,
        blink: bl(u, 0.57, 1.38),
        brow: 9 * s(u, 0.65, 0.77),
        lift: s(u, 0.46, 0.76) * 6,
        eyes: u > 0.01 && u < 0.38 ? 'tight' : u < 0.51 ? 'round' : 'bean',
        gy: -8 * s(u, 0.43, 0.63),
        dy: -6 * rise,
        grin: -0.12,
        mouth: u < 0 ? 'o' : u < 0.4 ? 'wobble' : 'line',
        open: 0,
        blush: 0.5 * s(u, 1.12, 1.33),
        sweat: pulse(u, 0.72, 0.94, 1.64, 1.88),
        arms: [
          [-78 - 54 * sq, -204 - 27 * sq, -95, -266, -2.8 + 0.48 * sq, 0.86],
          [80 + 70 * sq, -197 - 29 * sq],
        ],
      });
      let h =
        u < 0
          ? -u * 1325 + 320 * u * u
          : u < 0.34
            ? 70 * sin((PI * u) / 0.34)
            : u < 0.49
              ? 14 * sin((PI * (u - 0.34)) / 0.15)
              : 0;

      state.onHead = [
        u < 0 ? 65 * abs(u) * 3 : 0,
        -h - 11,
        tilt + 0.07 + 0.34 * sin(29 * u) * Math.exp(-max(u, 0) * 4),
        1.42,
      ];
      break;
    }
    case 'duo': {
      let u = t - 10.1,
        beat = sin(u * 18),
        laugh = s(u, 0.47, 0.83),
        lift = pulse(u, 0.98, 1.58, 2.28, 2.85);
      const k1 = s(u, 1.48, 1.72),
        dt = sin(t * 5);
      bg(1.15 + u * 0.012, 18, 38, 0);

      state.view = [361, 634, 1 + 0.03 * s(u, 0.33, 0.88) + 0.065 * k1, 0, 0];
      player('ban', 546, 944, 0.97, {
        nod: 6 * beat * laugh,
        tilt: -0.12 - 0.13 * laugh + 0.07 * beat * laugh,
        shift: -12 - 22 * laugh,
        drop: 8 + 8 * beat * laugh,
        eyes: u < 0.54 ? 'round' : 'laugh',
        blink: bl(t, 10.44),
        gx: -5,
        gy: -6,
        grin: laugh,
        open: 0.12 + 0.82 * laugh * (0.68 + 0.32 * beat),
        mouth: u < 0.47 ? 'o' : 'line',
        blush: 0.73 * laugh,
        arms: [
          [
            -85 + 41 * laugh,
            -210 - 187 * laugh + 5 * beat * laugh,
            -110,
            -265,
            null,
            0.8,
            'fist',
            u > 0.62,
          ],
          [81 + 5 * beat, -198 - 35 * laugh, 103, -212],
        ],
      });

      const tilt = -0.078 + 0.18 * lift + 0.05 * dt;
      player('jerry', 227, 1064, 1.19, {
        tilt,
        shift: 5 * dt,
        drop: 5 + 4 * dt,
        blink: bl(t, 10.7, 12.13),
        lid: 0.55 * k1,
        gx: 5 - 4 * lift,
        gy: -5 * (1 - lift),
        brow: 8,
        grin: 0.93 * s(u, 0.23, 0.5),
        sweat: 1 - s(u, 0.62, 0.84),
        blush: 0.57,
        open: open,
        arms: [
          [-70, -196, -80, -235, -2.86 + 0.048 * dt, 0.78],
          [75 + 61 * lift, -207 - 122 * lift, 109, -214, null, 1, lift > 0.4 ? 'point' : 'fist'],
        ],
      });

      state.onHead = [0, -10, tilt + 0.036 * sin(9 * u), 1.14];
      break;
    }
    default:
      throw Error('Unknown beat ' + beat);
  }
  return state;
}
