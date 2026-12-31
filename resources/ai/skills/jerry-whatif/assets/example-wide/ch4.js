// Chapter 4 — "Luật mới": the ward protects the shuttle until badminton is barely badminton; then the world tunes in.
import * as K from './kit.js';
import { court, board, label, chapterCard, town, TNIGHT, room, HOLD, NIGHT, feathers, crowd, rail, rally, whiteboard, scoreboard, counter, glove, liveBug, tvCam, flood, safeFront } from './world.js';
import { contacts } from './ch1.js';
const { g, W, H, INK, YEL, EX, CAST, STAND, READY, WIND, OVER, SIT, lerp, clamp, seg, ss, eo, ei, back, hash, TAU, shuttle, feather, dust, vignette, keys, cam, blurBg, fig, lit, head, text, rr, ln, many, shadow, mixEx } = K;

export default function ch4(T) {
  const { VO, CUT, say, cut, wait, cap, at } = T, ev = [], texts = [], stop = [];
  cut('E0'); wait(3.7);
  cut('E1'); say('e1', .4); wait(.5);
  cut('E2'); say('e2', .2); say('e3', .4); say('e4', .4); say('e5', .4); wait(.6);
  cut('E6'); say('e6', .3); wait(.8);
  cut('E7'); say('e7', .3); wait(.4);
  cut('E8'); say('e8', .2); wait(.6);
  cut('E9'); say('e9', .3); wait(1.2);
  cut('E10'); say('e10', .3); wait(.9);
  cut('E11'); say('e11', .3); wait(.5);
  cut('E11a'); say('e11a', .3); wait(.7);
  cut('E11b'); say('e11b', .3); wait(1.0);
  cut('E12'); say('e12', .3); wait(.4);
  cut('E13'); say('e13', .3); wait(.5);
  cut('E14'); say('e14', .3); wait(3.4);
  cut('E15'); wait(3.6);
  cap('e1', { key: ['họp.'] }); cap('e2', { key: ['Luật mới'] }); cap('e3', { key: ['Cấm đập.'] }); cap('e4', { key: ['két sắt.'] }); T.CAP.e5 = [[1, 'Ba.'], [5, 'Chỉ người *đeo găng trắng*'], [3, 'mới được cầm.']];
  cap('e6', { key: ['là bạn.'] }); cap('e7', { key: ['dài ra.'] }); T.CAP.e8 = [[3, '*200 lượt.*'], [3, '*300 lượt.*']]; cap('e9', { key: ['thật cao, thật nhẹ.'] }); cap('e10', { key: ['đánh mạnh.'] }); T.CAP.e11 = [[5, 'Cầu lông thành môn'], [4, '*lịch sự nhất* thế giới.']];
  cap('e11a', { key: ['ngủ gật.'] }); cap('e11b', { key: ['tới sáng.'] }); cap('e12', { key: ['cả thế giới'] }); T.CAP.e13 = [[5, 'Kèo Chủ nhật của bạn'], [5, 'được *truyền hình trực tiếp.*']]; cap('e14', { key: ['pha đầu tiên'] });
  texts.push({ id: 'e-card', text: 'CHƯƠNG 4 LUẬT MỚI', t0: CUT.E0 + .3, t1: CUT.E1, box: [620, 400, 1800, 680] }, { id: 'e-rules', text: 'LUẬT SÂN PHƯỜNG 1. CẤM ĐẬP 2. CẦU Ở TRONG KÉT 3. GĂNG TRẮNG MỚI ĐƯỢC CẦM', t0: CUT.E2 + 1, t1: CUT.E6, box: [140, 120, 1300, 860] });
  const P = NIGHT, after = t => { dust(g, t, P.beam, .45); vignette(g, P.shade, .45); }, wide = (t, z = 1, o = {}) => { g.save(); cam(z, 960, 560); court(g, t, { P, hy: 640, z: .72, ...o }); };
  const rows = [['LUẬT SÂN PHƯỜNG', '#1F5F6B', 70], ['1. CẤM ĐẬP', '#D8432F', 64], ['2. CẦU Ở TRONG KÉT', INK, 64], ['3. GĂNG TRẮNG MỚI ĐƯỢC CẦM', INK, 64]];
  const lob = 3.6, R7 = CUT.E7 + .3;
  const shots = {
    E0: t => chapterCard(g, t, CUT.E0, 4, 'LUẬT MỚI', 'Tối thứ Năm'),
    E1: t => { // the meeting, seen from the board: plastic chairs, every face
      const q = t - CUT.E1; court(g, t, { P, hy: 520, z: .55, people: false, beams: .4 }); g.save(); cam(1 + q * .02, 960, 600);
      for (let r = 0; r < 3; r++) { crowd(g, P, 560 + r * 150, 30 + r * 12, 12 - r * 2, r * 7 + 1, t, { phones: 0, rim: P.rim, x0: 80 + r * 60, x1: W - 80 - r * 60 }); g.fillStyle = ['#D8432F', '#2F6FA8', '#E0A33A'][r]; for (let i = 0; i < 12 - r * 2; i++) { const x = lerp(80 + r * 60, W - 80 - r * 60, (i + .5) / (12 - r * 2)); rr(g, x - 50 - r * 10, 690 + r * 190, 100 + r * 20, 18 + r * 6, 6); g.fill(); } }
      g.restore(); after(t);
    },
    E2: t => { // the rules go up on the board, one per line
      const q = t - CUT.E2; room(g, t, { wall: '#1E4A52', floor: '#14343A' }); whiteboard(g, 140, 120, 1160, 720, rows, t, [VO.e2 ?? CUT.E2 + .2, at('e3', 1), at('e4', 1), at('e5', 1)].map(x => x - .1));
      const writing = [at('e3', 1), at('e4', 1), at('e5', 1)].some(x => t > x && t < x + .4); fig('jerry', 1580, 1480, 1300, { ...STAND, hn: writing ? [-2.6, -7.8 + Math.sin(t * 30) * .1] : [-1.8, -6.2], en: -1, hf: [1.0, -3.9] }, { ...EX.focus, look: [-.8, -.2] }, { flip: true, racket: false }, { ...K.L(P), rimW: 9, dir: [-1, -.6] }); after(t);
    },
    E6: t => { // everyone points: it's you. The gloves go on.
      const q = t - CUT.E6, k = ss(seg(q, .1, .5)); room(g, t, { wall: '#1E4A52', floor: '#14343A' }); g.save(); cam(1 + q * .03, 960, 560);
      fig('jerry', 960, 1500, 1350, { ...HOLD, hn: [2.3, -6.2], hf: [2.7, -6.5], en: 1 }, mixEx(EX.calm, EX.shock, k), { racket: false, glove: '#FFFFFF' }, { ...K.L(P), rimW: 10 });
      for (const [x, d] of [[60, 1], [1860, -1], [260, 1], [1660, -1]]) { const u = 120; glove(g, x - d * 60 * (1 - k), 640 + (x % 3) * 60, 70, d > 0 ? -.15 : Math.PI + .15, 1, ['#EDBB92', '#F8CBA6', '#E6B088'][x % 3], ['#8A5AA8', '#E8536A', '#5B7FA6', '#C9D3D6'][x % 4]); }
      g.restore(); after(t);
    },
    E7: t => { wide(t, 1, { people: true, phones: .1 }); rally(g, t, P, { t0: R7, period: lob, arc: 520, glove: '#FFFFFF', exJ: EX.calm, exB: EX.calm }); g.restore(); counter(g, 330, 190, 'LƯỢT', Math.floor(40 + (t - CUT.E7) * 22), 1, .8); after(t); },
    E8: t => { blurBg(10, b => { b.save(); court(b, t, { P, hy: 640, z: .72 }); b.restore(); }); const n = t < at('e8', 3) ? (t < at('e8', 0) ? 180 : 200) : 300; g.save(); g.translate(960, 500); const z = back(seg(t, n === 300 ? at('e8', 3) : at('e8', 0), (n === 300 ? at('e8', 3) : at('e8', 0)) + .3), 1.6); g.scale(1.5 * (.7 + .3 * z), 1.5 * (.7 + .3 * z)); counter(g, 0, 0, 'LƯỢT', n, 1); g.restore(); after(t); },
    E9: t => { // high and soft, all night
      wide(t, 1, { people: true, phones: .05, up: .4 }); rally(g, t, P, { t0: R7, period: lob * 1.15, arc: 660, glove: '#FFFFFF', exJ: { ...EX.dead, lid: .5 }, exB: { ...EX.dead, lid: .55 } }); g.restore(); after(t);
    },
    E10: t => { // Bạn sân winds up; the guard blows the whistle
      const q = t - CUT.E10, w = ss(seg(q, 0, .5)), stopk = seg(q, .9, 1.3); blurBg(9, b => court(b, t, { P, hy: 560, z: .85 }));
      fig('ban', 1250, 1500, 1350, keys(q, [[0, READY], [.5, { ...WIND, hn: [-2.6, -8.4] }], [1.4, { ...WIND, hn: [-2.6, -8.4] }], [1.9, READY]]), q < .9 ? EX.yell : EX.shock, { flip: true }, { ...K.L(P), rimW: 10, dir: [-1, -.6] });
      fig('bv', 430, 1450, 1100, { ...STAND, hn: [1.2, -8.0], hf: [3.0, -6.4], ef: 1 }, { ...EX.yell, look: [1, 0] }, { racket: false }, { ...K.L(P), rimW: 9 });
      if (q > .85) label(g, 'TUÝT!', 760, 300, 90, '#FFF8E4', 'center', seg(q, .85, 1.1) * 2); after(t);
    },
    E11: t => { // the politest sport on Earth: a bow across the net
      const q = t - CUT.E11, b = Math.sin(clamp(q / 1.4) * Math.PI) * .7; wide(t, 1.2, { people: true, phones: .05 }); const bow = { ...STAND, lean: b, hd: b * .4, hn: [1.0, -3.4], hf: [-.6, -3.6] };
      fig('jerry', 760, 880, 330, bow, EX.smile, { glove: '#FFFFFF' }, { ...K.L(P), rimW: 5 }); fig('ban', 1160, 880, 330, bow, EX.smile, { flip: true }, { ...K.L(P), rimW: 5 }); g.restore(); after(t);
    },
    E11a: t => { // the crowd asleep at the rail
      const q = t - CUT.E11a; blurBg(10, b => court(b, t, { P, hy: 760, z: 1, phones: 0 })); g.save(); cam(1 + q * .02, 960, 500);
      [['ba', 280, false], ['be', 640, false], ['tt', 1010, true], ['bv', 1330, true], ['khach', 1680, true]].forEach(([who, x, fl], i) => { fig(who, x, 1650, who === 'be' ? 1150 : 1450, { ...STAND, hd: .35 + .05 * Math.sin(t * 2 + i), hn: [1.3, -6.0], hf: [1.6, -6.1] }, { ...EX.dead, lid: 1, m: 'o' }, { flip: fl, racket: false }, { ...K.L(P), rimW: 8, shA: .4 }); const u = ((q * .6 + i * .27) % 1); g.globalAlpha = 1 - u; text('z', x + 120 + u * 60, 330 - u * 160, 60 + u * 40, '#FFF8E4', { st: 12 }); g.globalAlpha = 1; });
      rail(g, 860); g.restore(); after(t);
    },
    E11b: t => { // still lobbing at dawn
      const q = t - CUT.E11b, k = 1 - .55 * ss(seg(q, 0, 2)), Pk = K.pal(k); g.save(); cam(1, 960, 560); court(g, t, { P: Pk, k, hy: 640, z: .72, phones: 0 }); rally(g, t, Pk, { t0: R7, period: lob * 1.2, arc: 640, glove: '#FFFFFF', exJ: { ...EX.dead, lid: .6 }, exB: { ...EX.dead, lid: .6 } }); g.restore(); counter(g, 330, 190, 'LƯỢT', '4.812', 1, .8); dust(g, t, Pk.beam, .5); vignette(g, Pk.shade, .45);
    },
    E12: t => { // broadcast vans in the alley
      const q = t - CUT.E12; town(g, TNIGHT, 600 + q * 25, 780, t, 1); g.fillStyle = '#0F2E36'; g.fillRect(0, 780, W, H);
      for (let i = 0; i < 3; i++) { const x = -300 + ((q * 260 + i * 700) % 2600) - 300 * i, y = 920; rr(g, x, y - 230, 520, 230, 20); g.fillStyle = ['#E9EEF0', '#F4EFE2', '#DDE3E4'][i]; g.fill(); g.lineWidth = 8; g.strokeStyle = INK; g.stroke(); g.fillStyle = '#5FB7D6'; g.fillRect(x + 360, y - 200, 130, 90); g.fillStyle = '#D8432F'; g.fillRect(x + 20, y - 120, 320, 26);
        for (const wx of [x + 110, x + 420]) { g.beginPath(); g.arc(wx, y, 46, 0, TAU); g.fillStyle = '#2A2A30'; g.fill(); g.stroke(); } g.save(); g.translate(x + 160, y - 250); g.rotate(-.6); g.beginPath(); g.ellipse(0, 0, 90, 34, 0, 0, TAU); g.fillStyle = '#C9D3D6'; g.fill(); g.stroke(); g.restore(); text('TV', x + 180, y - 140, 60, INK); }
      after(t);
    },
    E13: t => { const q = t - CUT.E13; g.save(); cam(1 + q * .015, 960, 600); court(g, t); for (const [who, x, flip] of [['jerry', 640, false], ['ban', 1290, true]]) { shadow(g, x, 820, 70, P.shade, .5); fig(who, x, 820, 290, READY, EX.focus, { flip, glove: who === 'jerry' ? '#FFFFFF' : null }, { ...K.L(P), rimW: 5, shA: .45 }); } tvCam(g, 190, 1050, 62, t); crowd(g, P, 1000, 74, 8, 7, t, { phones: .5, x0: 380, x1: W + 120, rim: P.rim }); g.restore(); flood(g, 380, -20, '#FFF3C4', .2); flood(g, 1540, -20, '#FFF3C4', .2); after(t); liveBug(g, t); },
    E14: t => { // the first rally again: we know this feather
      const q = t - CUT.E14, S = T.S; g.save(); if (q < 1.2) S.s4(CUT.s4 + .5 + q); else if (q < 1.9) S.s5(CUT.s5 + (q - 1.2)); else if (q < 4.2) S.s6(CUT.s6 + .3 + (q - 1.9) * 1.15); else S.s9(at('a5', 4) + .2 + (q - 4.2)); g.restore();
      g.save(); g.globalCompositeOperation = 'saturation'; g.fillStyle = 'rgba(128,128,128,.55)'; g.fillRect(0, 0, W, H); g.restore(); rr(g, W - 430, 50, 370, 62, 10); g.fillStyle = rgba(INK, .85); g.fill(); text('PHA ĐẦU TIÊN', W - 245, 95, 34, '#FFFFFF', { w: 800 });
    },
    E15: t => { // someone picks it up (we will see her again)
      const q = t - CUT.E15, d = ss(seg(q, .6, 1.6)), up = ss(seg(q, 1.8, 2.8)); T.floorMacro(t, .2); const fx = 1010 + up * 200, fy = 640 - up * 700; feather(g, fx, fy, .06 + up * .4, 150, { glow: .4 });
      glove(g, lerp(1700, fx + 320, d) + up * 200, lerp(-200, fy - 120, d) - up * 0, 120, lerp(2.4, 2.75, d), seg(q, 1.5, 1.8), CAST.ba.skin, CAST.ba.shirt); feathers(t, -1, 15);
    },
  };
  const rgba = K.rgba;
  ev.push({ t: CUT.E0, type: 'boom', v: .6 }, { t: CUT.E1, type: 'crowd', d: 2.6 }, ...[at('e3', 1), at('e4', 1), at('e5', 1)].map(x => ({ t: x, type: 'zip', d: .35, v: .5 })), { t: CUT.E6 + .2, type: 'cloth' },
    ...contacts(R7, lob, CUT.E7, CUT.E8).map((t, i) => ({ t, type: 'tok', i, v: .5 })), { t: at('e8', 0), type: 'flip' }, { t: at('e8', 3), type: 'flip' }, ...contacts(R7, lob * 1.15, CUT.E9, CUT.E10).map((t, i) => ({ t, type: 'tok', i, v: .4 })),
    { t: CUT.E10 + .3, type: 'swing', v: .5 }, { t: CUT.E10 + .9, type: 'whistle' }, ...many([.3, .5, .7, .9, 1.1, 1.3].map(x => CUT.E11 + x), 'tok').map(e => ({ ...e, v: .25 })), { t: CUT.E12, type: 'crowd', d: 2.5 }, { t: CUT.E13, type: 'crowd', d: 3 },
    { t: CUT.E14, type: 'rewind', d: .5 }, { t: CUT.E14 + 2.7, type: 'drip' }, { t: CUT.E15 + 2.2, type: 'cloth' });
  return { shots, ev, texts, stop };
}
