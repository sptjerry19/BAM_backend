// "Nếu cả thế giới chỉ còn 1 quả cầu?" — 16:9, long form. Chapter 0: the cold open.
import * as K from './kit.js';
import { bokeh, flood, crowd, rail, liveBug, tvCam, tvWall, safeFront, glove, pillow, chapterCard, court, fall as fallG, feathers, NIGHT } from './world.js';
import ch1 from './ch1.js';
import ch2 from './ch2.js';
import ch3 from './ch3.js';
import ch4 from './ch4.js';
import ch5 from './ch5.js';
import ch6 from './ch6.js';
import ch7 from './ch7.js';
const { g, W, H, INK, YEL, EX, CAST, STAND, READY, clamp, lerp, seg, ss, eo, ei, eio, back, hash, vnoise, TAU, pal, mixc, rgba, lit, head, figure, shuttle, feather, gymSide, dust, vignette, shadow, trail, keys, mixEx, racket, rr, ln, words, text, title, chip, cam, shake, blurBg, toBuf, L, fig, blink, endCard, film, many } = K;

const VO = { a1: .2, a2: 2.2, a3: 5.15, a4: 8.2, a5: 18.6, a6: 20.5, t1: 23.1, a7: 27.1 };
const CUT = { s1: 0, s2: 2.0, s3: 5.0, s4: 8.0, s5: 9.7, s6: 10.8, s7: 14.0, s8: 15.2, s9: 16.6, s10: 20.3, s11: 22.7, s12: 26.8, c1: 29.8 };
const CAP = {
  a1: [[3, 'Cả thế giới'], [4, 'đang xem *trực tiếp.*']], a2: [[5, 'Một kèo cầu Chủ nhật.'], [4, 'Ở *sân phường* bạn.']],
  a3: [[4, 'Trong két sắt là'], [7, '*quả cầu cuối cùng* trên Trái Đất.']], a4: [[3, 'Bạn *phát cầu.*']], a5: [[5, 'Một chiếc lông *vừa rụng.*']],
  a6: [[4, 'Và *tám tỷ người*'], [4, 'vừa nhìn nó rơi.']], a7: [[4, 'Để hiểu chuyện này,'], [5, 'quay lại *một tuần trước.*']],
};
const at = (id, i) => VO[id] + Math.max(0, (words[id][i] || words[id][words[id].length - 1])[0]);
let clock = 33.4; // chapter 0 is laid out by hand above; from here every line follows the one before
const EST = {}, MISSING = []; // lines not recorded yet: timed by estimate (0.24 s a word), left silent and uncaptioned, so the picture can be checked meanwhile
const T = { VO, CUT, CAP, words, dur: K.dur, at: (id, i) => EST[id] ? EST[id].t + .24 * i : at(id, i), end: id => EST[id] ? EST[id].t + EST[id].d : VO[id] + K.dur[id], get clock() { return clock; }, MISSING,
  say(id, gap = .3) { const t = clock + gap; if (!K.dur[id]) { const n = K.lines.find(l => l.id === id).text.split(/\s+/).length; EST[id] = { t, d: .24 * n + .1 }; MISSING.push(id); clock = t + EST[id].d; return t; } VO[id] = t; clock = t + K.dur[id]; return t; },
  cut(id, t = clock) { CUT[id] = t; return t; }, wait(s) { clock += s; return clock; }, to(t) { clock = t; return t; },
  cap(id, { sub = [], key = [], max = 6 } = {}) { // captions from the spoken line: split at punctuation, long pieces in two; sub = [[spoken, shown]], key = shown words in yellow
    if (EST[id]) return; const l = K.lines.find(x => x.id === id), out = []; for (const c of l.text.split(/(?<=[.,:?!])\s+/)) { const w = c.split(/\s+/); if (w.length > max + 1) { const m = Math.ceil(w.length / 2); out.push(w.slice(0, m).join(' '), w.slice(m).join(' ')); } else out.push(c); }
    CAP[id] = out.map(c => { let x = c; for (const [a, b] of sub) x = x.replace(a, b); for (const k of key) x = x.replace(k, `*${k}*`); return [c.split(/\s+/).length, x]; });
  } };
const chapters = [ch1(T), ch2(T), ch3(T), ch4(T), ch5(T), ch6(T), ch7(T)];
const DUR = clock;
const N = NIGHT, LIGHTS = ['#FFF3C4', '#9BF0E2', '#E8FBFF', '#FFE9AE'];
const SERVE = { ...READY, hip: [0, -4.0], lean: .1, hd: .12, hn: [-1.5, -3.5], rk: 3.9, hf: [1.75, -4.9], fn: [-1.0, 0], ff: [1.2, 0] };
const SWUNG = { ...SERVE, lean: .18, hn: [1.9, -4.6], rk: .7, hf: [.9, -4.4] };
const fall = (...a) => fallG(g, ...a);

const S = Object.assign({},
...chapters.map(c => c.shots), {
  s1: t => { // close: the dial turns under a white glove
    const q = t - CUT.s1, d = -q * 1.4 - seg(q, 1.1, 1.6) * 1.2; g.fillStyle = '#0A1E26'; g.fillRect(0, 0, W, H); bokeh(g, t, LIGHTS, 24, 5, .45);
    g.save(); cam(1 + q * .03, 960, 540); safeFront(g, 960, 560, 95, d, t); g.save(); g.translate(960, 560); g.rotate(d * .25); g.translate(-960, -560); glove(g, 1160, 400, 70, 2.5, .85); g.restore(); g.restore();
    flood(g, 960, -40, '#FFF3C4', .18, 900, .7); vignette(g, '#04151C', .6); liveBug(g, t, 'KÈO CHỦ NHẬT • SÂN PHƯỜNG', seg(q, .3, .6));
  },
  s2: t => { // wide: the neighbourhood court, packed, on air
    const q = t - CUT.s2; g.save(); cam(1 + q * .015, 960, 600); court(g, t);
    for (const [who, x, flip] of [['jerry', 640, false], ['ban', 1290, true]]) { shadow(g, x, 820, 70, N.shade, .5); fig(who, x, 820, 290, { ...READY, hd: -.05 * Math.sin(t + x) }, who === 'jerry' ? EX.focus : EX.cocky, { flip, glove: who === 'jerry' ? '#FFFFFF' : null }, { ...L(N), rimW: 5, shA: .45 }); }
    tvCam(g, 190, 1050, 62, t); crowd(g, N, 1000, 74, 8, 7, t, { phones: .5, x0: 380, x1: W + 120, rim: N.rim }); g.restore();
    flood(g, 380, -20, '#FFF3C4', .2); flood(g, 1540, -20, '#FFF3C4', .2); dust(g, t, N.beam, .5); vignette(g, N.shade, .45); liveBug(g, t);
  },
  s3: t => { // inside the safe: the last shuttle on velvet; the glove takes it
    const q = t - CUT.s3, lift = ss(seg(q, 2.3, 2.9)); g.fillStyle = '#0B1A20'; g.fillRect(0, 0, W, H);
    const gr = g.createRadialGradient(960, 560, 40, 960, 560, 760); gr.addColorStop(0, '#3E3A26'); gr.addColorStop(1, '#0B1A20'); g.fillStyle = gr; rr(g, 330, 90, 1260, 900, 30); g.fill(); g.lineWidth = 16; g.strokeStyle = '#4A5860'; g.stroke();
    K.rays(g, 960, 520, YEL, .22, t, 10, 900); g.save(); cam(1 + q * .035, 960, 600); pillow(g, 960, 660, 120);
    const sy = 560 - lift * 520; shuttle(g, 960, sy, Math.PI / 2, 70, { glow: 1 });
    const u = ss(seg(q, 1.0, 2.2)); glove(g, lerp(1260, 1110, u), lerp(-180, sy - 150, u) - 0, 70, lerp(2.2, 2.6, u), seg(q, 2.0, 2.3) * .9);
    g.restore(); g.fillStyle = '#56646C'; g.beginPath(); g.moveTo(0, 0); g.lineTo(330, 90); g.lineTo(330, 990); g.lineTo(0, H); g.closePath(); g.fill(); g.strokeStyle = INK; g.lineWidth = 8; g.stroke();
    dust(g, t, YEL, .5, 40); vignette(g, '#04151C', .55);
  },
  s4: t => { // medium: Jerry serves, gloves on
    const q = t - CUT.s4, u = 135, x = 620, y = 1500; blurBg(8, b => { b.save(); b.translate(0, -60); court(b, t, { cx: 300, hy: 640, z: .7 }); figure(b, 'ban', 1500, 880, 330, READY, EX.cocky, { flip: true }); b.restore(); });
    const p = keys(q, [[0, SERVE], [1.15, SERVE], [1.7, SWUNG, ei]]), drop = seg(q, 1.15, 1.6);
    g.save(); cam(1 + q * .02, 700, 500);
    const hx = x + 1.75 * u, hy = y - 4.9 * u; if (q < 1.6) shuttle(g, hx + 8, hy + 52 + 600 * drop * drop, Math.PI / 2, 26, { glow: .9 });
    fig('jerry', x, y, 1350, p, { ...EX.focus, look: [.7, .6], lid: Math.max(.2, blink(q, .5)) }, { ol: .045, glove: '#FFFFFF' }, { ...L(N), rimW: 10, shW: 60, shA: .45 });
    g.restore(); dust(g, t, N.beam, .45); vignette(g, N.shade, .45);
  },
  s5: t => { // insert: strings meet cork; one feather lets go
    const q = t - CUT.s5, h = .4, U = 167, hand = [700, 1000], C = [960, 560]; g.fillStyle = '#0A1E26'; g.fillRect(0, 0, W, H); bokeh(g, t, LIGHTS, 24, 9, .5);
    const slow = q < h ? 0 : (q - h) * .3, ang = q < h ? lerp(-1.7, .534, ei(seg(q, 0, h))) : .534 + slow * 2.2;
    if (q >= h) { const s = slow * 1500; trail(g, C[0], C[1], C[0] + s * .55, C[1] - s * .8, 22, .8); shuttle(g, C[0] + s * .55, C[1] - s * .8, -.97, 30, { glow: .7, n: 15 }); }
    else shuttle(g, C[0], lerp(240, C[1], ei(seg(q, 0, h))), Math.PI / 2, 30, { glow: .7 });
    g.save(); g.translate(...shake(t, CUT.s5 + h, 14)); g.save(); g.translate(...hand); g.scale(U, U); racket(g, 0, 0, ang, '#1FA7A0', .03); g.restore();
    glove(g, hand[0] - 40 * Math.cos(ang), hand[1] - 40 * Math.sin(ang), 75, ang, 1); g.restore();
    if (q >= h) fall(t, CUT.s5 + h, 925, 470, 1300, 6, 44, .8);
    if (q >= h && q < h + .09) { g.fillStyle = 'rgba(255,250,230,.75)'; g.fillRect(0, 0, W, H); }
    vignette(g, '#04151C', .5);
  },
  s6: t => { // slow motion, wide: the shuttle crosses; a feather comes down in the light
    const q = t - CUT.s6, u = seg(q, 0, 3.2); g.save(); cam(1 + q * .02, 960, 560); court(g, t, { cx: 0, hy: 640, z: .72, up: seg(q, .4, 1.2) });
    for (const [who, x, flip, ex] of [['jerry', 560, false, EX.focus], ['ban', 1400, true, EX.focus]]) fig(who, x, 880, 330, x < 900 ? SWUNG : READY, ex, { flip, glove: who === 'jerry' ? '#FFFFFF' : null }, { ...L(N), rimW: 5, shA: .45 });
    shuttle(g, lerp(700, 1220, u), 470 - 230 * Math.sin(u * Math.PI), lerp(-.5, .5, u), 32, { glow: .8, n: 15 });
    g.restore(); K.beam(g, 760, -40, 1.45, 30, 140, 1200, '#FFF3C4', .35); fall(t, CUT.s6 - .7, 740, 300, 870, 6.5, 52, .9);
    dust(g, t, N.beam, .6); vignette(g, N.shade, .5); feathers(t, CUT.s6 + .6, 16);
  },
  s7: t => { // Jerry's face
    const q = t - CUT.s7; blurBg(14, b => court(b, t, { hy: 700, z: .9, up: 1, mouth: 1 })); g.save(); cam(1 + q * .04, 960, 520); const m = g.getTransform();
    lit(g, a => { a.setTransform(m); a.translate(900, 600); a.scale(150, 150); head(a, CAST.jerry, { ...EX.shock, look: [.3, .9], glint: seg(q, .3, .8) }, .04); }, { rim: N.rim, rimW: 12, shade: N.shade, shA: .4, shW: 60, dir: [.8, -1] });
    g.restore(); vignette(g, N.shade, .5); feathers(t, -1, 16);
  },
  s8: t => { // the people by the rail, every mouth open (they come back in chapter 6)
    const q = t - CUT.s8; blurBg(10, b => court(b, t, { hy: 760, z: 1, up: 1, mouth: 1, phones: .6 }));
    g.save(); cam(1 + q * .03, 960, 500); const look = { ...EX.shock, look: [.1, -.6] };
    for (const [who, x, fl] of [['ba', 280, false], ['be', 640, false], ['tt', 1010, true], ['bv', 1330, true], ['khach', 1680, true]]) fig(who, x, 1650, who === 'be' ? 1150 : 1450, { ...STAND, hd: -.2, hn: [1.3, -6.2], hf: [1.6, -6.3], en: 1, ef: 1 }, look, { flip: fl, racket: false }, { ...L(N), rimW: 8, shA: .4 });
    rail(g, 860); g.restore(); vignette(g, N.shade, .5); feathers(t, -1, 16);
  },
  s9: t => { // the floor: it lands. 16 → 15 on "rụng"
    const q = t - CUT.s9; floorMacro(t); fall(t, CUT.s9, 1010, -160, 640, 1.9, 150, .5); feathers(t, -1, t < at('a5', 4) ? 16 : 15);
  },
  s10: t => { // a shop wall of screens in the street: everyone is watching the same feather
    const q = t - CUT.s10; g.fillStyle = '#071B2B'; g.fillRect(0, 0, W, H); g.save(); cam(1 + q * .03, 960, 470);
    tvWall(g, 360, 110, 360, 210, 3, 3, (G, i, w, h) => { G.fillStyle = mixc('#0B2A33', '#123B47', hash(i)); G.fillRect(0, 0, w, h); const u = ((t - CUT.s10) * .45 + hash(i * 3)) % 1; K.feather(G, w * (.45 + .1 * Math.sin(u * 6 + i)), lerp(-30, h * .8, u), .5 + Math.sin(u * 7) * .7, 26, { glow: .6 }); G.fillStyle = '#D8432F'; G.fillRect(0, h - 34, w, 34); G.font = K.font(20, 800); G.fillStyle = '#fff'; G.textAlign = 'left'; G.fillText('TIN NÓNG • LÔNG CẦU RỤNG', 10, h - 11); }, t);
    g.restore(); g.fillStyle = '#04151C'; for (const [x, s] of [[520, 1.1], [980, 1.25], [1420, 1.05]]) { g.beginPath(); g.ellipse(x, 900 - 150 * s, 80 * s, 92 * s, 0, 0, TAU); g.fill(); g.beginPath(); g.ellipse(x, 1100, 210 * s, 240 * s, 0, Math.PI, TAU); g.fill(); }
    vignette(g, '#04151C', .5);
  },
  s11: t => { // title over the fallen feather
    floorMacro(t, .55); feather(g, 1250, 800, .06, 150, { glow: .5 }); g.fillStyle = 'rgba(4,21,28,.35)'; g.fillRect(0, 0, W, H);
    title(t, VO.t1, words.t1, [['NẾU CẢ THẾ GIỚI', 0, 92, 250, '#FFF8E4', INK], ['CHỈ CÒN 1', 4, 150, 430, YEL, INK], ['QUẢ CẦU?', 7, 140, 600, '#FFF8E4', INK]]);
  },
  s12: t => { // rewind a week: the film runs backwards, fast
    const q = t - CUT.s12, u = Math.pow(seg(q, 0, 2.6), 1.3), src = lerp(CUT.s11 - .01, CUT.s3 + .5, u); let id = 's3'; for (const n of ['s3', 's4', 's5', 's6', 's7', 's8', 's9', 's10', 's11']) if (src >= CUT[n]) id = n;
    g.save(); S[id](src); g.restore(); g.save(); g.globalCompositeOperation = 'color'; g.fillStyle = 'rgba(40,120,130,.55)'; g.fillRect(0, 0, W, H); g.restore();
    for (let i = 0; i < 5; i++) { const y = (hash(i + Math.floor(t * 12)) * H); g.fillStyle = 'rgba(255,255,255,.18)'; g.fillRect(0, y, W, 6 + 10 * hash(i * 3)); }
    g.fillStyle = '#FFFFFF'; for (const dx of [0, 46]) { g.beginPath(); g.moveTo(1640 + dx, 70); g.lineTo(1640 + dx, 130); g.lineTo(1596 + dx, 100); g.closePath(); g.fill(); } text('1 TUẦN TRƯỚC', 1500, 120, 44, '#FFFFFF', { al: 'right', st: 10 });
  },
  c1: t => chapterCard(g, t, CUT.c1, 1, 'BÌNH THƯỜNG THÌ SAO', 'Tối thứ Ba, một tuần trước'),
});
T.S = S; T.floorMacro = (...a) => floorMacro(...a); // chapters may replay the cold open
function floorMacro(t, dim = 0) { // the court floor up close, one white line, a pool of lamp light
  const gr = g.createLinearGradient(0, 0, 0, H); gr.addColorStop(0, '#0C3A38'); gr.addColorStop(1, '#15564F'); g.fillStyle = gr; g.fillRect(0, 0, W, H);
  g.save(); g.translate(0, 0); g.fillStyle = N.line; g.beginPath(); g.moveTo(-50, 820); g.lineTo(W + 50, 690); g.lineTo(W + 50, 760); g.lineTo(-50, 900); g.closePath(); g.fill(); g.restore();
  for (let i = 0; i < 30; i++) { g.fillStyle = 'rgba(255,255,255,.04)'; g.fillRect(hash(i) * W, hash(i * 3) * H, 2 + 200 * hash(i * 7), 2); }
  g.save(); g.globalCompositeOperation = 'screen'; const l = g.createRadialGradient(1000, 620, 40, 1000, 640, 700); l.addColorStop(0, rgba('#FFF3C4', .45 * (1 - dim))); l.addColorStop(1, 'rgba(0,0,0,0)'); g.fillStyle = l; g.fillRect(0, 0, W, H); g.restore();
  dust(g, t, '#FFF3C4', .4, 30); vignette(g, '#04151C', .55);
}

if (MISSING.length) console.warn('NOT RECORDED YET (silent, no captions): ' + MISSING.join(' '));
for (const id of MISSING) delete CAP[id];
K.lines.splice(0, K.lines.length, ...K.lines.filter(l => l.id in VO)); // building chapter by chapter: lines not placed yet are left out
film({
  VO, CAP, CUT, DUR, shots: S, stop: [CUT.s11, CUT.c1, ...chapters.flatMap(c => c.stop || [])],
  ev: [...chapters.flatMap(c => c.ev || []), ...many([.3, .62, .9, 1.15, 1.35, 1.52, 1.66, 1.78], 'tick'), { t: 1.85, type: 'twang' }, { t: CUT.s2, type: 'crowd', d: 3 }, { t: CUT.s3 + .1, type: 'boom', v: .4 }, { t: CUT.s3 + 2.25, type: 'glint' },
    { t: CUT.s4 + 1.5, type: 'swing' }, { t: CUT.s5 + .4, type: 'tok' }, { t: CUT.s5 + .42, type: 'ping' }, { t: CUT.s6 + .5, type: 'gasp', v: 1.6 }, { t: CUT.s9 + 1.85, type: 'drip' }, { t: CUT.s12, type: 'rewind', d: 2.8 }, { t: CUT.c1, type: 'boom', v: .6 }],
  texts: [...chapters.flatMap(c => c.texts || []), { id: 'title', text: 'NẾU CẢ THẾ GIỚI CHỈ CÒN 1 QUẢ CẦU?', t0: VO.t1 + .3, t1: CUT.s12, box: [500, 160, 1420, 640] }, { id: 'c1', text: 'CHƯƠNG 1 BÌNH THƯỜNG THÌ SAO', t0: CUT.c1 + .3, t1: DUR, box: [760, 420, 1800, 670] }],
});
