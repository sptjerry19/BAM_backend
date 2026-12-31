// Series kit for "Nếu như…": everything an episode's film.js needs besides its own story.
// film.js imports from here, declares VO / CAP / CUT / DUR, draws its shots, then calls film({...}).
import { clamp, lerp, seg, ss, eo, ei, back, vnoise, TAU } from '/core/lib.js';
import * as E from './engine.js';
export * from '/core/lib.js';
export * from './engine.js';
const { W, H, WIDE, INK, YEL, READY, pal, lit, figure, shuttle, hole, rays, dust, vignette, shadow, trail, backView, gymEnd, netFront, keys, sweet, racket, tube, blob, ln, rr, rgba, EX } = E;

export const g = document.getElementById('c').getContext('2d');
export const buf = document.createElement('canvas').getContext('2d'); buf.canvas.width = W; buf.canvas.height = H;
await Promise.all([900, 800, 700].map(w => document.fonts.load(`${w} 40px BVP`, 'ẦữặỢệĐ0')));
const json = async f => { const r = await fetch(f); if (!r.ok) throw new Error(`${f} missing: run tts.py first`); return r.json(); };
// words[id] = [[start, length, word], …] seconds from the start of the line; dur[id] = seconds
export const words = await json('voice/words.json'), dur = await json('voice/dur.json'), lines = await json('lines.json');

// ---------- poses (see engine.js for STAND and READY) ----------
export const WIND = { ...READY, hip: [-.3, -4.0], lean: -.28, hd: -.15, hn: [-2.5, -8.0], hf: [2.0, -8.3], en: -1, ef: 1, rk: -1.2, fn: [-1.5, 0], ff: [1.1, 0] };
export const DROP = { ...WIND, hn: [-2.3, -7.7], rk: -2.4 };
export const OVER = { ...READY, hip: [.25, -4.2], lean: .2, hd: .02, hn: [.5, -9.6], hf: [1.0, -5.2], en: -1, ef: 1, rk: .42 };
export const FOLL = { ...READY, hip: [.6, -3.8], lean: .5, hd: .1, hn: [2.6, -5.1], hf: [-.6, -5.0], en: .7, ef: -1, rk: 2.1 };
export const BLOCK = { ...READY, hip: [.1, -3.9], lean: .1, hn: [2.2, -6.3], hf: [1.4, -4.6], rk: .12 };
export const SIT = { hip: [0, -.8], lean: .3, hd: .3, hn: [1.75, -2.35], hf: [2.1, -2.3], fn: [2.25, 0], ff: [2.7, 0], tn: 0, tf: 0, en: 1, ef: 1, rk: 0 };
export const air = p => ({ ...p, fn: [-1.7, -.75], ff: [.6, -.35], tn: .7, tf: .5 }); // legs tucked under a jump
// one overhead stroke around contact at q = 0; OVER is held for a frame so the eye sees the hit
export const stroke = q => keys(q, [[-.75, READY], [-.4, WIND], [-.13, DROP], [0, OVER, ei], [.045, OVER], [.2, FOLL, eo], [.52, READY]]);

// ---------- type ----------
export const font = (px, w = 900) => `${w} ${px}px BVP`;
export function text(s, x, y, px, fill, { w = 900, al = 'center', st = 0, sc = INK } = {}) {
  g.font = font(px, w); g.textAlign = al; g.textBaseline = 'alphabetic'; g.lineJoin = 'round';
  if (st) { g.strokeStyle = sc; g.lineWidth = st; g.strokeText(s, x, y); }
  g.fillStyle = fill; g.fillText(s, x, y);
}
export const fit = (s, px, max) => { g.font = font(px); const w = g.measureText(s).width; return w > max ? Math.floor(px * max / w) : px; };
// rows: [text, index of the word it lands on, px, baseline y, fill, outline]
export function title(t, vo, ws, rows) {
  for (const [s, i, px, y, f, o] of rows) {
    const a = vo + Math.max(0, ws[i][0]) - .03, k = seg(t, a, a + .2); if (k <= 0) continue; const z = lerp(1.35, 1, eo(k));
    g.save(); g.translate(W / 2, y); g.scale(z, z); g.globalAlpha = seg(t, a, a + .08); text(s, 0, 0, fit(s, px, W * .87), f, { st: 24, sc: o }); g.restore();
  }
}
// the number that carries the story; hot = 1 when the what-if rule is on. 9:16: top centre; 16:9: top centre, smaller
export function chip(label, num, unit, k, hot = 0, jx = 0) {
  if (k <= 0) return; g.save(); g.translate(W / 2 + jx, WIDE ? 122 : 292); if (WIDE) g.scale(.72, .72); const s = back(k, 1.6);
  g.font = font(112); const aw = g.measureText(num).width; g.font = font(44, 800); const uw = unit ? g.measureText(unit).width + 16 : 0; g.font = font(30, 800); const w = Math.max(480, aw + uw + 90, g.measureText(label).width + 90); g.scale(s, s);
  rr(g, -w / 2, -92, w, 184, 40); g.fillStyle = hot ? YEL : INK; g.fill(); g.lineWidth = 8; g.strokeStyle = hot ? INK : '#FFF8E4'; g.stroke();
  const c = hot ? INK : '#FFF8E4', x0 = -(aw + uw) / 2; text(label, 0, -44, 30, hot ? INK : '#BFD8D2', { w: 800 });
  text(num, x0, 62, 112, c, { al: 'left' }); if (unit) text(unit, x0 + aw + 16, 62, 44, c, { w: 800, al: 'left' }); g.restore();
}
// comparison panel: rows [label, value, colour]; now = current value on the shared scale, full = right end of the bars
export function bars(rows, now, full, k = 1, { y = WIDE ? 330 : 1012, unit = ' s', dec = 2 } = {}) {
  const x = W / 2 - 430, w = 820; g.save(); g.translate(0, (1 - k) * 120); g.globalAlpha = k; rr(g, x - 34, y - 34, w + 68, 40 + rows.length * 128, 36); g.fillStyle = rgba(INK, .94); g.fill(); g.lineWidth = 6; g.strokeStyle = '#9BF0E2'; g.stroke();
  rows.forEach(([lb, v, c], i) => {
    const yy = y + i * 128, val = clamp(now, 0, v), bw = w * val / full;
    text(lb, x, yy + 30, 36, '#FFFFFF', { al: 'left', w: 800 }); text(val.toFixed(dec).replace('.', ',') + unit, x + w, yy + 34, 46, c, { al: 'right' });
    rr(g, x, yy + 52, w, 34, 17); g.fillStyle = '#2B3A42'; g.fill(); if (bw < 4) return;
    g.save(); g.clip(); g.fillStyle = c; g.fillRect(x, yy + 52, bw, 34); g.restore(); if (now >= v) { g.fillStyle = '#fff'; g.fillRect(x + bw - 4, yy + 44, 8, 50); }
  }); g.restore();
}

// ---------- camera and layers ----------
export const cam = (z, x = W / 2, y = H / 2, dx = 0, dy = 0) => { g.translate(x + dx, y + dy); g.scale(z, z); g.translate(-x, -y); };
export const shake = (t, t0, a, d = .4) => { const k = t < t0 ? 0 : Math.pow(1 - seg(t, t0, t0 + d), 2) * a; return [k * (vnoise(t * 31) - .5) * 2, k * (vnoise(t * 29 + 50) - .5) * 2]; };
export const toBuf = draw => { buf.setTransform(1, 0, 0, 1, 0, 0); buf.globalAlpha = 1; buf.clearRect(0, 0, W, H); buf.save(); draw(buf); buf.restore(); };
export const blurBg = (px, draw) => { toBuf(draw); g.save(); g.filter = `blur(${px}px)`; g.drawImage(buf.canvas, -40, -60, W + 80, H + 120); g.restore(); };
// light settings for a palette, and a lit figure under the active camera
export const L = P => ({ rim: P.rim, shade: P.shade, dir: [1, -.8] });
export const fig = (who, x, y, h, p, ex, o, li) => { const m = g.getTransform(); lit(g, a => { a.setTransform(m); figure(a, who, x, y, h, p, ex, o); }, li); };
export const blink = (t, ...at) => at.some(a => t > a && t < a + .12) ? .9 : 0;
export const st = t => Math.floor(t * 12) / 12; // on twos

// ---------- shots that belong to the series ----------
// behind Jerry, the other player goes up against the light: u 0..1 through the jump (contact at .97), k 0 day .. 1 night
export function leap(t, u, k, sh = [0, 0]) {
  if (WIDE) throw new Error('leap() is a 9:16 shot; compose a wide shot instead (references/wide.md)');
  const P = pal(k), [sx, sy] = sh; g.save(); cam(lerp(1, 1.09, ss(u)), 540, 700, sx, sy);
  const { cx, wy } = gymEnd(g, P, { k }); rays(g, cx, wy, P.beam, .34 * (1 - k * .4), t);
  const pz = keys(u, [[0, { ...READY, hip: [0, -3.2] }], [.16, { ...READY, hip: [0, -3.0], lean: .3 }], [.42, air(WIND)], [.78, air(DROP)], [.97, air(OVER), ei], [1.2, air(FOLL), eo]]);
  const j = seg(u, .14, .75), y = 1150 - 300 * j * (2 - j); shadow(g, 560, 1160, 120 - 50 * j, P.shade, .4);
  fig('ban', 545, y, 560, pz, u < .3 ? EX.focus : EX.yell, { flip: true }, { rim: k > .5 ? P.rim : '#FFFDF0', rimW: 10, shade: P.shade, shA: .5, shW: 46, dir: [-.15, -1] });
  if (u < .97) { const q = seg(u, .1, .97), C = sweet(545, 850, 560, OVER, true); shuttle(g, lerp(C[0] + 210, C[0] - 12, q), lerp(-200, C[1], q * q * .4 + q * .6), 1.9, 26, { glow: k }); }
  netFront(g, P, 1085, 90, 990, 165); g.restore();
  g.save(); cam(lerp(1, 1.04, u), 540, 1920, sx * 1.6, sy * 1.6); const m = g.getTransform();
  lit(g, a => { a.setTransform(m); backView(a, 250, 1480 + 14 * Math.sin(t * 2.4), 150, { arm: [2.3, 2.1], rk: .25, tilt: -.05 + .05 * u }); }, { rim: P.rim, rimW: 11, shade: P.shade, shA: .55, shW: 90, dir: [.5, -1] });
  g.restore(); dust(g, t, P.beam, .5); vignette(g, P.shade, .45);
}
// extreme close-up of the hit: from t0, contact at h
export function insertHit(t, t0, h, k = 0) {
  if (WIDE) throw new Error('insertHit() is a 9:16 shot; compose a wide shot instead (references/wide.md)');
  const P = pal(k), u = seg(t, t0, h), a = seg(t, h, h + .3), U = 330, sk = '#F8CBA6', C = [480, 690]; blurBg(16, b => gymEnd(b, P, { k })); rays(g, 540, 560, P.beam, .4, t);
  g.save(); g.translate(...shake(t, h, 34)); const ang = lerp(-1.75, -.16, ei(u)) + a * .75, m = g.getTransform();
  lit(g, b => { b.setTransform(m); b.translate(660 + a * 60, 1640); b.scale(U, U); racket(b, 0, 0, ang, '#F4A056', .035); tube(b, [[1.9, 1.5], [.25, .22]], .85, sk, .035); b.beginPath(); b.arc(.08, .02, .52, 0, TAU); blob(b, sk, .035); for (let i = 0; i < 4; i++) tube(b, [[-.28, -.26 + i * .2], [.2, -.3 + i * .2]], .2, sk, .03); }, { rim: k ? P.rim : '#FFFDF0', rimW: 12, shade: P.shade, shA: .4, shW: 50, dir: [-.4, -1] });
  if (t < h) shuttle(g, lerp(690, C[0], u), lerp(330, C[1], u), 2.1, 92, { glow: k });
  else { const q = eo(a); trail(g, ...C, lerp(C[0], -300, q), lerp(C[1], 1700, q), 60, 1 - a * .6); shuttle(g, lerp(C[0], -380, q), lerp(C[1], 1800, q), 2.2, 92 + 160 * q, { glow: .6 }); for (let i = 0; i < 16; i++) { const an = i / 16 * TAU + .2, r0 = 120 + 420 * q, r1 = r0 + 150 * (1 - a); ln(g, [[C[0] + Math.cos(an) * r0, C[1] + Math.sin(an) * r0], [C[0] + Math.cos(an) * r1, C[1] + Math.sin(an) * r1]], 12 * (1 - a) + .1, '#FFFFFF'); } }
  g.restore(); vignette(g, P.shade, .4);
}
// the sign-off of every episode: the question to the viewer. Give it at least 3.2 s (16:9: leave 10–20 s for YouTube's end screen)
export function endCard(t, t0, l1, l2) {
  const q = t - t0; if (q < .08) { g.fillStyle = YEL; g.fillRect(0, 0, W, H); trail(g, W + 320, -100, W * .28, H * .62, 90); return; }
  g.fillStyle = '#0B2A33'; g.fillRect(0, 0, W, H); const z = back(seg(q, .08, .4), 1.2);
  // 16:9: the question on the left, the shuttle on the right, and the lower right kept clear for end-screen elements
  const [hx, hy, tx, y1, y2, s1, s2, by] = WIDE ? [W * .74, H * .42, W * .36, 360, 560, 150, 136, 760] : [470, 1070, 540, 365, 575, 165, 150, 1330];
  rays(g, hx + 150, hy - 110, YEL, .3 * z, t, 12, 1300); if (z>0) shuttle(g,hx,hy+12*Math.sin(3*q),-.52,(WIDE?128:152)*z,{glow:1,spin:q}); dust(g, t, YEL, .7, 50); vignette(g, '#04151C', .6);
  for (const [s, y, px, c, a] of [[l1, y1, s1, '#FFFFFF', .3], [l2, y2, s2, YEL, .55]]) { const k = back(seg(q, a, a + .25), 1.5); g.save(); g.translate(tx, y); g.scale(k, k); text(s, 0, 0, fit(s, px, WIDE ? 1080 : 900), c, { st: 26 }); g.restore(); }
  g.globalAlpha = seg(q, .7, 1); text('Jerry Badminton', tx, by, 58, '#FFFFFF'); text('@jerrybadminton', tx, by + 70, 42, '#9BD6CE', { w: 700 }); g.globalAlpha = 1;
}

// ---------- the film ----------
// VO {line id: start}, CAP {line id: [[spoken words, caption with *key* words], …]}, CUT {shot id: start}, DUR seconds, shots {shot id: t => draw},
// ev [{t, type, …}] sounds, texts [{id, text, t0, t1, box:[x0,y0,x1,y1]}] for the reading check, stop [t] = captions leave here
export function film({ VO, CAP, CUT, DUR, shots, ev = [], texts = [], stop = [] }) {
  const bad = [], order = Object.entries(CUT).sort((a, b) => a[1] - b[1]), vo = Object.entries(VO).sort((a, b) => a[1] - b[1]);
  for (const l of lines) if (VO[l.id] === undefined) bad.push(`VO has no start for line ${l.id}`);
  vo.forEach(([id, t], i) => { if (!dur[id]) return bad.push(`no voice for ${id}`); const n = vo[i + 1]; if (n && t + dur[id] > n[1] - .02) bad.push(`${id} ends at ${(t + dur[id]).toFixed(2)}, over ${n[0]} at ${n[1]}`); if (t + dur[id] > DUR) bad.push(`${id} runs past the end`); });
  for (const [id] of order) if (!shots[id]) bad.push(`no shot ${id}`);
  const cues = [];
  for (const [id, t0] of vo) {
    if (!words[id]) continue;
    if (!CAP[id]) { cues.push({ t0, t1: t0 + dur[id] + .6, s: lines.find(l => l.id === id)?.text || '', hide: 1 }); continue; } // spoken under a title: .srt only
    const n = CAP[id].reduce((a, c) => a + c[0], 0); if (n !== words[id].length) { bad.push(`CAP.${id} counts ${n} words, the voice speaks ${words[id].length}: ${words[id].map(w => w[2]).join(' ')}`); continue; }
    let i = 0; for (const [k, s] of CAP[id]) { cues.push({ t0: t0 + Math.max(0, words[id][i][0] + .06), s }); i += k; } cues[cues.length - 1].t1 = t0 + dur[id] + .35;
  }
  if (order.length===0 || order[0][1]!==0 || order.some(([,a])=>!Number.isFinite(a)||a<0||a>=DUR)) bad.push("Invalid cut range");
  if (bad.length) throw new Error('timeline:\n' + bad.join('\n'));
  cues.forEach((c, i) => { const n = cues[i + 1]; if (c.t1 === undefined) c.t1 = n.t0; else if (n) c.t1 = Math.min(c.t1, n.t0); for (const x of stop) if (c.t0 < x && c.t1 > x) c.t1 = x; });
  for (const c of cues) c.t1=Math.min(c.t1,DUR);
  const caption = t => { if (window.JERRY_CLEAN) return;
    const c = cues.find(c => !c.hide && t >= c.t0 && t < c.t1); if (!c) return; const [px, mw, by, lh, sw] = WIDE ? [56, 1300, H - 92, 68, 15] : [76, 800, 1440, 92, 20], toks = []; g.font = font(px);
    c.s.split('*').forEach((s, i) => { for (const w of s.split(/( +)/)) if (w) toks.push([w, i % 2]); });
    const wrap = max => { const ls = [[]]; let x = 0; for (const tk of toks) { const w = g.measureText(tk[0]).width; if (x + w > max && tk[0].trim()) { ls.push([]); x = 0; } if (!x && !tk[0].trim()) continue; ls[ls.length - 1].push([...tk, x, w]); x += w; } return ls; };
    let ls = wrap(mw); if (ls.length > 1) for (let m = 300; m < mw; m += 20) { const l = wrap(m); if (l.length === ls.length) { ls = l; break; } }
    const z = lerp(.8, 1, back(seg(t, c.t0, c.t0 + .16), 2.2)); g.save(); g.translate(W / 2 - (WIDE ? 0 : 25), by - (ls.length - 1) * lh / 2); g.scale(z, z); g.globalAlpha = seg(t, c.t0, c.t0 + .06);
    ls.forEach((l, i) => { const last = l[l.length - 1], wd = last[2] + (last[0].trim() ? last[3] : 0); for (const p of [0, 1]) for (const [s, key, X] of l) { g.font = font(px); g.textAlign = 'left'; g.lineJoin = 'round'; if (!p) { g.strokeStyle = INK; g.lineWidth = sw; g.strokeText(s, X - wd / 2, i * lh); } else { g.fillStyle = key ? YEL : '#fff'; g.fillText(s, X - wd / 2, i * lh); } } }); g.restore();
  };
  window.DUR = DUR;
  window.EV = [...ev, ...vo.map(([id, t]) => ({ t, type: 'vo', id })), ...cues.map(c => ({ t: c.t0, t1: c.t1, type: 'cap', text: c.s.replace(/\*/g, '') })), ...order.map(([id, t]) => ({ t, type: 'cut', id }))].sort((a, b) => a.t - b.t);
  window.JERRY_TEXTS = texts;
  window.TEXTS = t => texts.filter(x => t >= x.t0 && t < x.t1).map(({ id, text, box: [x0, y0, x1, y1] }) => ({ id, text, x0, y0, x1, y1 }));
  window.render = t => {
    t = clamp(t, 0, DUR - 1e-4); let id = order[0][0]; for (const [n, a] of order) if (t >= a - 1e-6) id = n;
    g.setTransform(1, 0, 0, 1, 0, 0); g.globalAlpha = 1; g.globalCompositeOperation = 'source-over'; g.filter = 'none'; g.fillStyle = '#000'; g.fillRect(0, 0, W, H); g.save(); shots[id](t); g.restore(); caption(t);
  };
  window.render(0); window.READY = true;
}
export const many = (ts, type) => ts.map((t, i) => ({ t, type, i })); // a run of the same sound

// ---------- long films: lines that follow one another ----------
// T = timeline({ VO, CUT, CAP }, start): T.say(id, gap) places a line after the previous one (real length from tts.py), T.cut(id) starts a shot now,
// T.wait(s), T.at(id, i) = time of word i, T.cap(id, {sub, key}) = captions from the spoken text. A line not recorded yet is timed by
// estimate (0.24 s a word) and left silent and uncaptioned (T.MISSING), so the picture can be checked while tts.py still runs.
// Before film(): T.done() drops the lines not placed, and warns about the missing ones.
export function timeline({ VO = {}, CUT = {}, CAP = {} } = {}, start = 0) {
  let clock = start; const EST = {}, MISSING = [], at0 = (id, i) => VO[id] + Math.max(0, (words[id][i] || words[id][words[id].length - 1])[0]);
  const T = { VO, CUT, CAP, MISSING, get clock() { return clock; },
    at: (id, i) => EST[id] ? EST[id].t + .24 * i : at0(id, i), end: id => EST[id] ? EST[id].t + EST[id].d : VO[id] + dur[id],
    say(id, gap = .3) { const t = clock + gap, l = lines.find(x => x.id === id); if (!l) throw new Error(`no line ${id} in lines.json`); if (!dur[id]) { EST[id] = { t, d: .24 * l.text.split(/\s+/).length + .1 }; MISSING.push(id); clock = t + EST[id].d; return t; } VO[id] = t; clock = t + dur[id]; return t; },
    cut(id, t = clock) { CUT[id] = t; return t; }, wait(s) { clock += s; return clock; }, to(t) { clock = t; return t; },
    cap(id, { sub = [], key = [], max = 6 } = {}) { // split at punctuation, long pieces in two; sub = [[spoken, shown]], key = shown words in yellow
      if (EST[id]) return; const l = lines.find(x => x.id === id), out = []; for (const c of l.text.split(/(?<=[.,:?!])\s+/)) { const w = c.split(/\s+/); if (w.length > max + 1) { const m = Math.ceil(w.length / 2); out.push(w.slice(0, m).join(' '), w.slice(m).join(' ')); } else out.push(c); }
      CAP[id] = out.map(c => { let x = c; for (const [a, b] of sub) x = x.replace(a, b); for (const k of key) x = x.replace(k, `*${k}*`); return [c.split(/\s+/).length, x]; });
    },
    done() { for (const id of MISSING) delete CAP[id]; if (MISSING.length) console.warn('NOT RECORDED YET (silent, no captions): ' + MISSING.join(' ')); const out = lines.filter(l => !(l.id in VO) && !MISSING.includes(l.id)); if (out.length) console.warn('in lines.json but never said: ' + out.map(l => l.id).join(' ')); lines.splice(0, lines.length, ...lines.filter(l => l.id in VO)); return clock; },
  };
  return T;
}
export * from './direction.js';


