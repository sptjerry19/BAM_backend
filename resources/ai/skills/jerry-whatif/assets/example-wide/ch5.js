// Chapter 5 — "Cái giá": every rally costs a feather; the easiest smash of a life is not played; the last feather falls.
import * as K from './kit.js';
import { court, label, chapterCard, NIGHT, feathers, crowd, rail, rally, scoreboard, glove, liveBug, fall, cork } from './world.js';
import { contacts } from './ch1.js';
const { g, W, H, INK, YEL, EX, CAST, STAND, READY, WIND, OVER, BLOCK, air, lerp, clamp, seg, ss, eo, ei, back, hash, TAU, shuttle, feather, dust, vignette, keys, cam, blurBg, fig, lit, head, text, rr, ln, many, shadow, mixEx, sweet, racket, rays, shake } = K;

export default function ch5(T) {
  const { VO, CUT, say, cut, wait, cap, at } = T, ev = [], texts = [], stop = [];
  cut('F0'); wait(3.7);
  cut('F1'); say('f1', .5); const d1 = at('f1', 4); wait(.6);
  cut('F2'); say('f2', .3); wait(.6);
  cut('F3'); say('f3', .3); const d3 = at('f3', 5); wait(.6);
  cut('F4'); say('f4', .3); wait(.5);
  cut('F4a'); say('f4a', .3); wait(.9);
  cut('F5'); say('f5', .4); wait(1.8);
  cut('F6'); say('f6', .3); wait(.4);
  cut('F7'); say('f7', .3); wait(.5);
  cut('F8'); say('f8', .3); wait(1.6);
  cut('F9'); say('f9', .3); wait(1.0);
  cut('F10'); say('f10', .3); wait(.6);
  cut('F11'); say('f11', .3); wait(.4);
  cut('F12'); T.wait(4.0); say('f12', .9); wait(1.0);
  cut('F13'); say('f13', .6); say('f14', .5); wait(6.5);
  cap('f1', { key: ['Thêm một chiếc.'] }); T.CAP.f2 = [[3, 'Pha thứ năm.'], [3, 'Còn *11.*']]; cap('f3', { key: ['vẫn rụng.'] }); cap('f4', { key: ['run tay.'] }); cap('f4a', { key: ['nín thở.'] }); cap('f5', { key: ['quyết định.'] }); cap('f6', { key: ['bổng lên,'] }); cap('f7', { key: ['dễ nhất đời'] });
  cap('f8'); cap('f9', { key: ['thật nhẹ.'] }); T.CAP.f10 = [[3, 'Còn *2 chiếc.*']]; T.CAP.f11 = [[1, '*1.*']]; cap('f12', { key: ['Không còn'] }); T.CAP.f13 = [[5, 'Bạn đã giữ quả cầu'], [5, 'cuối cùng *rất cẩn thận.*']]; T.CAP.f14 = [[4, 'Cẩn thận tới mức'], [8, '*quên mất* mình giữ nó để làm gì.']];
  texts.push({ id: 'f-card', text: 'CHƯƠNG 5 CÁI GIÁ', t0: CUT.F0 + .3, t1: CUT.F1, box: [620, 400, 1800, 680] }, { id: 'f-score', text: 'ĐIỂM QUYẾT ĐỊNH 20 – 20', t0: CUT.F5 + .2, t1: CUT.F6, box: [660, 380, 1260, 640] });
  stop.push(CUT.F12);
  const P = NIGHT, after = t => { dust(g, t, P.beam, .45); vignette(g, P.shade, .5); }, wide = (t, z = 1, o = {}) => { g.save(); cam(z, 960, 560); court(g, t, { P, hy: 640, z: .72, ...o }); };
  const R1 = CUT.F1 + .2, per = 2.8;
  const shots = {
    F0: t => chapterCard(g, t, CUT.F0, 5, 'CÁI GIÁ', 'Chủ nhật, trực tiếp'),
    F1: t => { wide(t, 1.05, { up: .3 }); const p = rally(g, t, P, { t0: R1, period: per, arc: 330, glove: '#FFFFFF', n: t < d1 ? 15 : 14 }); g.restore(); const C = K.sweet(1400, 880, 330, OVER, true); fall(g, t, d1, C[0] - 30, C[1], 870, 2.6, 30, .5); after(t); feathers(t, -1, t < d1 ? 15 : 14); liveBug(g, t); },
    F2: t => { wide(t, 1.05, { up: .5 }); rally(g, t, P, { t0: R1, period: per * .95, arc: 300, glove: '#FFFFFF', n: 11 }); for (let i = 0; i < 5; i++) feather(g, 420 + hash(i * 3) * 1100, 880 + hash(i) * 40, (hash(i * 7) - .5) * .6, 26, { glow: .3 }); g.restore(); after(t); feathers(t, -1, 11); liveBug(g, t); },
    F3: t => { // softer and softer: it still sheds
      const q = t - CUT.F3, h = d3 - CUT.F3; blurBg(9, b => court(b, t, { P, hy: 560, z: .85, up: .5 })); fig('jerry', 640, 1500, 1350, keys(q - h, [[-.9, READY], [-.2, { ...BLOCK, hn: [1.4, -6.0] }], [0, BLOCK, ei], [.6, READY]]), { ...EX.worry, look: [.8, -.3] }, { glove: '#FFFFFF' }, { ...K.L(P), rimW: 10 });
      const C = sweet(640, 1500, 1350, BLOCK, false); if (q < h) shuttle(g, lerp(1500, C[0] + 40, q / h), lerp(300, C[1], q / h), 2.9, 34, { glow: .5, n: 11 }); else { shuttle(g, C[0] + 40 + (q - h) * 600, C[1] - (q - h) * 380, -.6, 34, { glow: .5, n: 10 }); fall(g, t, d3, C[0] + 20, C[1] - 40, 1200, 3, 60, .5); }
      after(t); feathers(t, -1, q < h ? 11 : 10);
    },
    F4: t => { // the trembling hand
      const q = t - CUT.F4, tr = Math.sin(t * 47) * .03 + Math.sin(t * 31) * .02; blurBg(14, b => court(b, t, { P, hy: 700, z: 1, up: .8 })); g.save(); g.translate(1050, 760); g.rotate(tr); g.translate(-1050, -760);
      g.save(); g.translate(1050, 760); g.scale(230, 230); racket(g, 0, 0, -.3, '#F4A056', .03); g.restore(); glove(g, 1050 + 130, 760 + 60, 120, Math.PI + .9, 1, CAST.ban.skin, CAST.ban.shirt); g.restore();
      for (let i = 0; i < 3; i++) { const a = (q * 1.5 + i / 3) % 1; ln(g, [[1350 + a * 40, 600 + i * 60], [1390 + a * 60, 600 + i * 60]], 6, `rgba(255,248,228,${1 - a})`); } after(t);
    },
    F4a: t => { // the crowd holds its breath; a feather drifts past their faces
      const q = t - CUT.F4a; blurBg(10, b => court(b, t, { P, hy: 760, z: 1, up: .6, phones: .4 })); g.save(); cam(1 + q * .03, 960, 500); const ex = { ...EX.worry, m: 'flat', look: [.2, -.5] };
      for (const [who, x, fl] of [['ba', 280, false], ['be', 640, false], ['tt', 1010, true], ['bv', 1330, true], ['khach', 1680, true]]) fig(who, x, 1650, who === 'be' ? 1150 : 1450, { ...STAND, hd: -.15, hn: [1.3, -6.2], hf: [1.6, -6.3] }, ex, { flip: fl, racket: false }, { ...K.L(P), rimW: 8, shA: .4 });
      K.feather(g, 900 + 80 * Math.sin(q * 2), 100 + q * 160, .5 + Math.sin(q * 3) * .6, 60, { glow: .7 }); g.restore(); after(t); feathers(t, -1, 9);
    },
    F5: t => { blurBg(10, b => court(b, t, { P, hy: 640, z: .72, up: 1, mouth: .3 })); g.fillStyle = 'rgba(4,21,28,.35)'; g.fillRect(0, 0, W, H); g.save(); g.translate(960, 520); g.scale(1.7, 1.7); scoreboard(g, 0, 0, 20, 20, 'ĐIỂM QUYẾT ĐỊNH', seg(t, CUT.F5, CUT.F5 + .3)); g.restore(); feathers(t, -1, 4); after(t); },
    F6: t => { // it pops up, right in front of the net, in slow motion
      const q = t - CUT.F6, u = seg(q, 0, 3); wide(t, 1.3, { up: 1 }); fig('ban', 1250, 880, 330, READY, EX.shock, { flip: true }, { ...K.L(P), rimW: 5 }); fig('jerry', 560, 880, 330, BLOCK, EX.worry, { glove: '#FFFFFF' }, { ...K.L(P), rimW: 5 });
      shuttle(g, lerp(1000, 1120, u), lerp(640, 380, Math.sin(u * Math.PI / 2)), -1.5 + u * .6, 30, { glow: 1, n: 4 }); g.restore(); after(t); feathers(t, -1, 4);
    },
    F7: t => { // the jump: against the lights
      const q = t - CUT.F7, j = seg(q, 0, .8), y = 1250 - 240 * j * (2 - j); g.fillStyle = '#0B2A33'; g.fillRect(0, 0, W, H); rays(g, 960, 260, '#FFF3C4', .35, t, 11, 1500); crowd(g, P, 960, 60, 14, 4, t, { up: 1, phones: .6, rim: '#FFF3C4' });
      fig('ban', 960, y, 900, keys(q, [[0, READY], [.4, air(WIND)], [.9, air({ ...WIND, hn: [-2.6, -8.6] })]]), EX.yell, { flip: true }, { rim: '#FFF3C4', rimW: 12, shade: P.shade, shA: .55, shW: 60, dir: [0, -1] });
      shuttle(g, 1180, 230, -1.2, 34, { glow: 1, n: 3 }); vignette(g, P.shade, .5); feathers(t, -1, 3);
    },
    F8: t => { // the racket up; one heartbeat, then another
      const q = t - CUT.F8, z = 1 + .04 * Math.max(0, Math.sin(q * 6)); g.fillStyle = '#0B2A33'; g.fillRect(0, 0, W, H); rays(g, 960, 200, '#FFF3C4', .3, t, 9, 1300); g.save(); cam(z + q * .05, 960, 540); const m = g.getTransform();
      lit(g, a => { a.setTransform(m); a.translate(820, 640); a.scale(150, 150); a.save(); a.translate(-.2, -1.8); racket(a, 1.4, 1.2, -.35, '#F4A056', .03); a.restore(); head(a, CAST.ban, { ...EX.focus, look: [-.2, -.9], lid: .2 }, .04); }, { rim: '#FFF3C4', rimW: 12, shade: P.shade, shA: .45, shW: 60, dir: [.2, -1] });
      g.restore(); shuttle(g, 1300, 260, -1.3, 40, { glow: 1, n: 3 }); vignette(g, P.shade, .55); feathers(t, -1, 3);
    },
    F9: t => { // a touch, barely
      const q = t - CUT.F9, h = at('f9', 3) - CUT.F9; wide(t, 1.35, { up: .2, mouth: seg(q, h, h + .3) }); fig('ban', 1180, 880, 330, keys(q - h, [[-1, air({ ...WIND, hn: [-2.6, -8.6] })], [-.3, air(OVER)], [0, { ...BLOCK, hn: [2.2, -8.0], rk: -.2 }], [.8, READY]]), q < h ? EX.focus : EX.sad, { flip: true }, { ...K.L(P), rimW: 5 });
      fig('jerry', 560, 880, 330, READY, EX.shock, { glove: '#FFFFFF' }, { ...K.L(P), rimW: 5 }); const sx = q < h ? 1080 : lerp(1080, 940, seg(q, h, h + 1.2)), sy = q < h ? lerp(380, 430, q / h) : lerp(430, 520, seg(q, h, h + 1.2)); shuttle(g, sx, sy, 2.6, 26, { glow: 1, n: 3 }); g.restore(); after(t); feathers(t, -1, 2);
    },
    F10: t => { const q = t - CUT.F10; g.fillStyle = '#0B2A33'; g.fillRect(0, 0, W, H); rays(g, 960, 540, YEL, .15, t, 9, 1200); shuttle(g, 900 + q * 40, 540, Math.PI * .95, 110, { glow: .7, n: 2 }); vignette(g, P.shade, .5); feathers(t, -1, 2); },
    F11: t => { const q = t - CUT.F11; g.fillStyle = '#0B2A33'; g.fillRect(0, 0, W, H); shuttle(g, 900 + q * 30, 540, Math.PI * .95, 120, { glow: .7, n: 1 }); vignette(g, P.shade, .6); feathers(t, -1, 1); },
    F12: t => { // the last feather goes; the cork falls like a stone. Silence.
      const q = t - CUT.F12, sep = .5, drop = seg(q, sep, sep + .5), y = 300 + drop * drop * 460; T.floorMacro(t, .3);
      if (q < sep) shuttle(g, 960, 300, Math.PI / 2, 70, { glow: .6, n: 1 }); else { fall(g, t, CUT.F12 + sep, 930, 250, 740, 5, 110, .9); const b = seg(q, sep + .5, sep + 1.4); cork(g, 960 + b * 180, Math.min(y, 760) - 60 * Math.sin(b * Math.PI) * (1 - b), Math.PI / 2 + b * 6, 70); }
      vignette(g, P.shade, .6); feathers(t, -1, q < sep ? 1 : 0);
    },
    F13: t => { // wide, still: two players, a bare cork, a silent crowd
      const q = t - CUT.F13; g.save(); cam(1 + q * .006, 960, 560); court(g, t, { P, hy: 640, z: .72, up: .6, phones: .6 }); fig('jerry', 560, 880, 330, { ...STAND, hd: .3 }, EX.sad, { glove: '#FFFFFF' }, { ...K.L(P), rimW: 5 }); fig('ban', 1360, 880, 330, { ...STAND, hd: .3 }, EX.sad, { flip: true }, { ...K.L(P), rimW: 5 });
      g.save(); g.globalCompositeOperation = 'screen'; const l = g.createRadialGradient(1130, 900, 10, 1130, 900, 260); l.addColorStop(0, 'rgba(255,243,196,.45)'); l.addColorStop(1, 'rgba(0,0,0,0)'); g.fillStyle = l; g.fillRect(800, 640, 700, 440); g.restore(); cork(g, 1130, 900, Math.PI / 2 + .3, 18); g.restore(); vignette(g, P.shade, .55); feathers(t, -1, 0);
    },
  };
  ev.push({ t: CUT.F0, type: 'boom', v: .6 }, ...contacts(R1, per, CUT.F1, CUT.F2).map((t, i) => ({ t, type: 'tok', i })), { t: d1, type: 'gasp' }, ...contacts(R1, per * .95, CUT.F2, CUT.F3).map((t, i) => ({ t, type: 'tok', i })), { t: d3, type: 'tok', v: .4 }, { t: d3 + .1, type: 'gasp', v: .7 },
    ...many([0, .9, 1.8].map(x => CUT.F5 + x), 'heart'), { t: CUT.F7 + .15, type: 'jump' }, ...many([0, .8, 1.6].map(x => CUT.F8 + x), 'heart'), { t: at('f9', 3), type: 'tok', v: .25 }, { t: at('f9', 3) + .2, type: 'gasp', v: 1.2 },
    { t: CUT.F12 + .5, type: 'rip', v: .25 }, { t: CUT.F12 + 1.05, type: 'boom', v: .5 }, ...many([1.3, 1.55, 1.75].map(x => CUT.F12 + x), 'tok').map(e => ({ ...e, v: .3 })));
  return { shots, ev, texts, stop };
}
