// Chapter 1 — "Bình thường thì sao": the normal world, where a shuttle is the thing nobody looks at.
import * as K from './kit.js';
import { court, rally, canister, bin, board, label, dim, goose, racketBag, glove, DAY, NIGHT, fall } from './world.js';
const { g, W, H, INK, YEL, EX, CAST, STAND, READY, clamp, lerp, seg, ss, eo, ei, back, hash, TAU, pal, shuttle, feather, dust, vignette, keys, cam, blurBg, fig, figure, text, rr, ln, many } = K;

export const contacts = (t0, period, a, b) => { const o = []; for (let t = t0; t < b; t += period / 2) if (t >= a) o.push(t); return o; };
const tiny = (G, x, y, w, h, lit = 1) => { G.fillStyle = '#2F7A5B'; G.fillRect(x, y, w, h); G.strokeStyle = 'rgba(255,248,228,.9)'; G.lineWidth = Math.max(1, w / 60); G.strokeRect(x + w * .06, y + h * .08, w * .88, h * .84); G.beginPath(); G.moveTo(x + w / 2, y + h * .08); G.lineTo(x + w / 2, y + h * .92); G.stroke(); if (lit) { G.fillStyle = `rgba(255,243,196,${.25 * lit})`; G.fillRect(x, y, w, h); } };

export default function ch1(T) {
  const { VO, CUT, say, cut, wait, cap, at, end } = T, ev = [], texts = [], stop = [];
  // ---------- timeline ----------
  cut('B1'); say('b1', .4); wait(.8);
  cut('B2'); say('b2', .3); wait(.4);
  cut('B3'); say('b3', .3); const gay = at('b3', 6); wait(.9);
  cut('B4'); say('b4', .3); wait(.3);
  cut('B5'); say('b5', .2); wait(.6);
  cut('B6'); say('b6', .4); wait(.5);
  cut('B7'); say('b7', .2); wait(1.1);
  cut('B8'); say('b8', .2); wait(.8);
  cut('B9'); say('b9', .3); wait(.8);
  cut('B10'); say('b10', .3); wait(.7);
  cut('B11'); say('b11', .3); wait(1.0);
  cut('B12'); say('b12', .4); wait(.4);
  cut('B13a'); say('b13', .3); cut('B13b', at('b13', 2) - .1); cut('B13c', at('b13', 4) - .1); cut('B13d', at('b13', 7) - .1); wait(1.1);
  cut('B14'); say('b14', .3); wait(.6);
  cut('B15'); say('b15', .3); wait(.4);
  cut('B16'); say('b16', .3); wait(2.4);
  cap('b1', { key: ['Kèo quen.'] }); cap('b2', { sub: [['mười hai', '12']], key: ['12 quả.'] }); cap('b3', { key: ['gãy.'] }); cap('b4', { key: ['vào thùng.'] }); cap('b5');
  cap('b6', { key: ['nhìn kỹ'] }); cap('b7', { sub: [['Mười sáu', '16']], key: ['16 chiếc lông.'] }); cap('b8', { sub: [['sáu tới bảy phân', '6–7 phân']], key: ['6–7 phân.'] }); cap('b9', { sub: [['sáu gam', '6 gam']], key: ['chưa tới 6 gam.'] });
  cap('b10', { key: ['cùng một bên cánh.'] }); cap('b11', { key: ['hơn một con ngỗng.'] }); cap('b12', { key: ['nửa ống.'] }); cap('b13', { key: ['Cả thế giới.'] });
  T.CAP.b14 = [[4, 'Quả cầu là thứ'], [7, 'mình *ít để ý nhất* trên sân.']]; T.CAP.b15 = [[2, 'Hôm đó,'], [6, 'bạn nhét một quả còn tốt'], [3, 'vào *ngăn túi.*']]; cap('b16', { key: ['quên mất.'] });

  const P = DAY, R1 = CUT.B1 + .35, per = 2.4, rallyAt = (t, o = {}) => rally(g, t, P, { t0: R1, period: per, ...o }), wide = (t, z = 1) => { g.save(); cam(z, 960, 560); court(g, t, { P, k: 0, hy: 640, z: .72, people: false, beams: 1 }); };
  const after = (t) => { dust(g, t, P.beam, .55); vignette(g, P.shade, .35); };
  ev.push(...contacts(R1, per, CUT.B1, CUT.B2).map((t, i) => ({ t, type: 'tok', i })), ...contacts(R1, per, CUT.B3, gay + .01).map((t, i) => ({ t, type: 'tok', i })), { t: gay, type: 'twang', v: .6 }, ...contacts(R1, per, CUT.B5, CUT.B6).map((t, i) => ({ t, type: 'tok', i })));
  const shots = {
    B1: t => { wide(t, 1 + (t - CUT.B1) * .012); rallyAt(t); g.restore(); after(t); },
    B2: t => { // the tube: lid off, one shuttle out
      const q = t - CUT.B2; blurBg(10, b => court(b, t, { P, k: 0, hy: 560, z: .9, people: false })); g.save(); cam(1 + q * .02, 960, 600);
      const s = 66, top = 1040 - 9.5 * s; canister(g, 960, 1040, s, 11, ss(seg(q, 0, .5))); const u = ss(seg(q, .55, 1.5)), sy = lerp(top + 120, top - 250, u), sx = 960 + 40 * u;
      shuttle(g, sx, sy, -Math.PI / 2, .9 * s * .7, {}); glove(g, sx + 170, sy - 120, 62, 2.45, .9, CAST.jerry.skin, CAST.jerry.shirt); g.restore(); after(t);
    },
    B3: t => { wide(t, 1.18); rallyAt(t, { n: t < gay ? 16 : 15 }); const C = K.sweet(1400, 880, 330, K.OVER, true); fall(g, t, gay, C[0] - 20, C[1], 870, 2.6, 30, .15); g.restore(); after(t); },
    B4: t => { // into the bin; a new tube pops open
      const q = t - CUT.B4, u = 72, x = 520, y = 1040, th = at('b4', 1), op = at('b4', 6); blurBg(8, b => court(b, t, { P, k: 0, hy: 600, z: .85, people: false })); g.save(); cam(1 + q * .015, 900, 600);
      const p = keys(t - th, [[-1, { ...STAND, hf: [1.4, -5.2], rk: .5 }], [-.15, { ...STAND, hf: [.6, -5.6], rk: .5 }], [.15, { ...STAND, hf: [2.6, -6.2], rk: .5, lean: .12 }, eo], [.8, STAND]]);
      bin(g, 1350, 1010, 62, 9); fig('jerry', x, y, 720, p, t < th + .8 ? EX.calm : EX.smile, {}, { ...K.L(P), rimW: 7, shA: .35 });
      const a = seg(t, th, th + .8), hx = x + 1.4 * u, hy = y - 5.2 * u; if (t < th) K.shuttle(g, hx, hy, -1.2, 22, { n: 15 }); else if (a < 1) K.shuttle(g, lerp(hx + 80, 1350, a), lerp(hy - 30, 820, a) - 260 * Math.sin(Math.PI * a), a * 6, 22, { n: 15 });
      canister(g, 1700, 1030, 34, 10, ss(seg(t, op, op + .3))); g.restore(); after(t);
    },
    B5: t => { wide(t); rallyAt(t, { exJ: EX.calm, exB: EX.calm }); g.restore(); bin(g, 1760, 1120, 80, 13, 3); after(t); },
    B6: t => { const q = t - CUT.B6; board(g, t); g.save(); cam(1 + q * .04, 960, 540); shuttle(g, 1000, 560, Math.PI, 125, { spin: q * .5, glow: .2 }); g.restore(); },
    B7: t => { // sixteen feathers, counted
      const q = t - CUT.B7, t0 = VO.b7, n = Math.min(16, Math.floor(seg(t, t0, t0 + 1.3) * 16 + (t >= t0 ? 1 : 0))); board(g, t);
      for (let i = 0; i < n; i++) { const a = i / 16 * TAU - Math.PI / 2, k = seg(t, t0 + i * 1.3 / 16, t0 + i * 1.3 / 16 + .25); feather(g, 960 + Math.cos(a) * lerp(60, 150, k), 540 + Math.sin(a) * lerp(60, 150, k), a, 150, { glow: .1 }); }
      g.beginPath(); g.arc(960, 540, 110, 0, TAU); g.fillStyle = '#FFFFFF'; g.fill(); g.lineWidth = 10; g.strokeStyle = INK; g.stroke(); text(String(Math.max(1, n)), 960, 590, 140, INK);
    },
    B8: t => { const k = seg(t, at('b8', 3), at('b8', 3) + .5); board(g, t); feather(g, 600, 520, 0, 300, { glow: .15 }); dim(g, 570, 720, 1260, 720, '62–70 mm', '#FFF8E4', k); },
    B9: t => { // on a kitchen scale
      const q = t - CUT.B9, d = ss(seg(q, .1, .5)); board(g, t); rr(g, 560, 700, 800, 220, 40); g.fillStyle = '#E9EEF0'; g.fill(); g.lineWidth = 10; g.strokeStyle = INK; g.stroke(); rr(g, 520, 660, 880, 50, 20); g.fillStyle = '#C9D3D6'; g.fill(); g.stroke();
      rr(g, 800, 760, 320, 110, 14); g.fillStyle = '#1D2B22'; g.fill(); g.stroke(); const v = t < CUT.B9 + .5 ? '0,0' : (Math.min(5.1, (q - .5) * 12)).toFixed(1).replace('.', ','); text(v + ' g', 960, 838, 70, '#9BF0B2');
      shuttle(g, 960, lerp(200, 540, d), Math.PI / 2, 60, {}); label(g, '< 6 GAM', 960, 230, 90, '#FFF8E4', 'center', seg(t, at('b9', 5), at('b9', 5) + .3) * 2);
    },
    B10: t => { // one wing
      const q = t - CUT.B10, w = seg(t, at('b10', 9) - .3, at('b10', 9) + .2); board(g, t); goose(g, 640, 900, 120, t, w);
      for (let i = 0; i < 4; i++) { const k = ss(seg(t, at('b10', 9) + i * .12, at('b10', 9) + .9 + i * .12)); if (k > 0) feather(g, lerp(560, 1250 + i * 70, k), lerp(680, 380 + i * 60, k) - 120 * Math.sin(k * Math.PI), lerp(2.6, .1, k), 110, { glow: .2 }); }
      label(g, 'CÙNG MỘT BÊN CÁNH', 1400, 760, 60, '#FFF8E4', 'center', seg(t, at('b10', 6), at('b10', 6) + .3) * 2);
    },
    B11: t => { // more than one goose for one shuttle
      board(g, t); const a = seg(t, at('b11', 7), at('b11', 7) + .3), b = seg(t, at('b11', 10), at('b11', 10) + .3);
      goose(g, 420, 840, 85, t, .6); g.save(); g.globalAlpha = .25 + .75 * a; goose(g, 800, 840, 85, t + 1, .6); g.restore();
      if (a > 0) label(g, '+', 640, 600, 120, '#FFF8E4', 'center', a * 2); label(g, '→', 1080, 640, 150, '#FFF8E4', 'center', b * 2); if (b > 0) shuttle(g, 1430, 560, Math.PI / 2, 90 * back(Math.min(1, b * 1.5), 1.4), { glow: .3 });
      label(g, '> 1 CON NGỖNG', 600, 230, 72, '#FFF8E4', 'center', a * 2); label(g, '1 QUẢ CẦU', 1430, 230, 72, '#FFF8E4', 'center', b * 2);
    },
    B12: t => { blurBg(9, b => { b.save(); court(b, t, { P, k: 0, hy: 600, z: .8, people: false }); b.restore(); }); canister(g, 470, 1060, 46, 6, 1); bin(g, 1500, 1060, 80, 18, 5); after(t); },
    B13a: t => { // the ward: four courts from above
      const q = t - CUT.B13a; g.fillStyle = '#3A3F38'; g.fillRect(0, 0, W, H); g.save(); cam(1 - q * .05, 960, 540); for (let i = 0; i < 4; i++) { const x = 380 + (i % 2) * 620, y = 150 + Math.floor(i / 2) * 420; tiny(g, x, y, 540, 340); for (let j = 0; j < 2; j++) { const u = ((t * .7 + hash(i * 3 + j)) % 1); g.fillStyle = '#FFFFFF'; g.beginPath(); g.arc(x + 270 + Math.sin(u * TAU) * 230, y + 170 + 60 * (j - .5), 6, 0, TAU); g.fill(); } bin(g, x + 520, y + 330, 16, 6, i); } g.restore(); vignette(g, '#04151C', .5);
    },
    B13b: t => { const q = t - CUT.B13b; g.fillStyle = '#1F2A26'; g.fillRect(0, 0, W, H); g.save(); cam(1.1 - q * .06, 960, 540); for (let r = 0; r < 18; r++) for (let c = 0; c < 30; c++) if (hash(r * 31 + c) > .35) tiny(g, 30 + c * 64, 40 + r * 56, 50, 34, .5 + .5 * Math.sin(t * 3 + r + c)); g.restore(); vignette(g, '#04151C', .55); },
    B13c: t => { // the world, lit court by court
      const q = t - CUT.B13c; g.fillStyle = '#071B2B'; g.fillRect(0, 0, W, H); const R = 400; g.beginPath(); g.arc(960, 560, R, 0, TAU); g.fillStyle = '#1B5A66'; g.fill(); g.lineWidth = 10; g.strokeStyle = INK; g.stroke();
      g.save(); g.beginPath(); g.arc(960, 560, R, 0, TAU); g.clip(); g.strokeStyle = 'rgba(255,255,255,.12)'; g.lineWidth = 3; for (let i = -3; i <= 3; i++) { g.beginPath(); g.ellipse(960, 560, R * Math.cos(i * .4), R, 0, 0, TAU); g.stroke(); g.beginPath(); g.moveTo(560, 560 + i * 110); g.lineTo(1360, 560 + i * 110); g.stroke(); }
      for (let i = 0; i < 260; i++) { const a = hash(i) * TAU + q * .25, r = Math.sqrt(hash(i * 3)) * R, x = 960 + Math.cos(a) * r, y = 560 + Math.sin(a) * r * .95; if (Math.cos(a) < -.2) continue; g.globalAlpha = .5 + .5 * Math.sin(t * 4 + i); g.fillStyle = '#FFF3C4'; g.beginPath(); g.arc(x, y, 4, 0, TAU); g.fill(); } g.restore(); g.globalAlpha = 1; dust(g, t, '#9BF0E2', .5, 40); vignette(g, '#04151C', .5);
    },
    B13d: t => { // every evening: the odometer of shuttles used
      const q = t - CUT.B13d; board(g, t, '#0B2A33'); const v = Math.floor(Math.pow(10, 3 + q * 2.4)) % 1e9, s = String(v).padStart(9, '0').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
      text('CẦU ĐÃ DÙNG', 960, 380, 48, '#9BD6CE', { w: 800 }); rr(g, 330, 430, 1260, 230, 30); g.fillStyle = INK; g.fill(); g.lineWidth = 8; g.strokeStyle = '#FFF8E4'; g.stroke(); text(s, 960, 600, 150, '#FFF8E4');
      for (let i = 0; i < 6; i++) { const u = (q * 1.3 + i / 6) % 1; shuttle(g, 200 + i * 300, lerp(1150, 720, u), -Math.PI / 2, 26, {}); }
    },
    B14: t => { // floor level: a foot sends a shuttle under the bench
      const q = t - CUT.B14, gr = g.createLinearGradient(0, 0, 0, H); gr.addColorStop(0, P.wallB); gr.addColorStop(.45, P.dado); gr.addColorStop(.46, P.floorD); gr.addColorStop(1, P.floor); g.fillStyle = gr; g.fillRect(0, 0, W, H);
      g.fillStyle = '#6B4A32'; g.fillRect(1380, 520, 560, 60); g.fillStyle = INK; for (const x of [1430, 1880]) g.fillRect(x, 580, 30, 360); g.fillStyle = 'rgba(0,0,0,.25)'; g.fillRect(1380, 900, 560, 60);
      const ph = q * 7.5, walk = { ...STAND, hip: [0, -4.1], lean: .06, fn: [Math.sin(ph) * 1.3, -Math.max(0, Math.cos(ph)) * .7], ff: [-Math.sin(ph) * 1.3, -Math.max(0, -Math.cos(ph)) * .7], tn: .3 * Math.max(0, Math.cos(ph)), tf: .3 * Math.max(0, -Math.cos(ph)) };
      const kick = seg(q, .95, 1.8), sx = lerp(900, 1650, eo(kick)); shuttle(g, sx, 900 - 60 * Math.sin(Math.PI * kick), .25 + kick * 9, 40, { n: 14 });
      fig('jerry', -350 + q * 760, 990, 2400, walk, EX.calm, { racket: false }, { ...K.L(P), rimW: 8, shA: .3 }); vignette(g, P.shade, .35);
    },
    B15: t => { // into the pocket, zipped shut
      const q = t - CUT.B15, iz = at('b15', 8), u = ss(seg(t, CUT.B15 + .2, iz)), op = 1 - ss(seg(t, iz + .1, iz + .9)); board(g, t, '#2A3A3A'); g.save(); cam(1 + q * .03, 960, 600);
      const s = 110, px = (lerp(-4.3, 2.0, op) - 4.3) / 2 * s + 960, py = 640 - 1.0 * s; racketBag(g, 960, 640, s, op);
      if (u < 1) { const sy = lerp(80, py - 10, u); shuttle(g, px, sy, Math.PI / 2, 40, {}); glove(g, px + 140, sy - 170, 64, 2.2, .9, CAST.jerry.skin, CAST.jerry.shirt); } g.restore(); vignette(g, '#04151C', .4);
    },
    B16: t => { // the lights go off; something in the pocket keeps one
      const q = t - CUT.B16, k = ss(seg(q, .2, 1.8)), Pk = pal(k); g.save(); court(g, t, { P: Pk, k, hy: 640, z: .72, people: false, beams: 1 - k }); g.restore(); g.fillStyle = `rgba(2,10,14,${.35 * k})`; g.fillRect(0, 0, W, H);
      g.fillStyle = mixBench(k); g.fillRect(1180, 880, 620, 34); racketBag(g, 1490, 850, 40, 0); const gl = seg(q, 1.9, 2.6); if (gl > 0) { g.save(); g.globalCompositeOperation = 'screen'; const r = g.createRadialGradient(1400, 812, 2, 1400, 812, 90); r.addColorStop(0, K.rgba(YEL, .8 * gl)); r.addColorStop(1, K.rgba(YEL, 0)); g.fillStyle = r; g.fillRect(1300, 720, 200, 200); g.restore(); }
      dust(g, t, Pk.beam, .4); vignette(g, Pk.shade, .45 + .2 * k);
    },
  };
  const mixBench = k => K.mixc('#6B4A32', '#0C2A34', k);
  ev.push({ t: at('b4', 1) + .75, type: 'tok', v: .5 }, { t: at('b4', 6), type: 'pop' }, { t: CUT.B2 + .1, type: 'pop', v: .7 }, ...many(Array.from({ length: 16 }, (_, i) => VO.b7 + i * 1.3 / 16), 'count'), { t: CUT.B8 + .2, type: 'cloth' }, { t: at('b8', 3), type: 'zip', d: .4 },
    { t: CUT.B9 + .5, type: 'tok', v: .5 }, { t: at('b10', 9), type: 'glint' }, { t: at('b11', 10), type: 'pop' }, ...['B13a', 'B13b', 'B13c', 'B13d'].map(id => ({ t: CUT[id], type: 'swing', v: .6 })),
    ...many([0, .55, 1.1, 1.65].map(x => CUT.B14 + x), 'step'), { t: CUT.B14 + 1.0, type: 'tok', v: .4 }, { t: at('b15', 8) + .1, type: 'zip', d: .7 }, ...[.25, .8, 1.35].map(x => ({ t: CUT.B16 + x, type: 'boom', v: .25 })), { t: CUT.B16 + 1.95, type: 'glint' });
  texts.push({ id: 'b-count', text: 'CẦU ĐÃ DÙNG', t0: CUT.B13d, t1: CUT.B14, box: [330, 330, 1590, 660] });
  return { shots, ev, texts, stop };
}
