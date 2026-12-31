// Chapter 6 — "Mười sáu chiếc lông": the feathers come back, one person at a time; the shuttle is rebuilt, and smashed.
import * as K from './kit.js';
import { court, label, chapterCard, town, TNIGHT, room, HOLD, NIGHT, DAY, feathers, crowd, rally, glove, doorway, cork, crooked, fall } from './world.js';
const { g, W, H, INK, YEL, EX, CAST, STAND, READY, WIND, OVER, SIT, air, lerp, clamp, seg, ss, eo, ei, back, hash, TAU, pal, shuttle, feather, dust, vignette, keys, cam, blurBg, fig, lit, head, text, rr, ln, many, shadow, mixEx, sweet, racket, rays, shake, stroke, trail } = K;

export default function ch6(T) {
  const { VO, CUT, say, cut, wait, cap, at } = T, ev = [], texts = [], stop = [];
  cut('G0'); wait(3.7);
  cut('G1'); say('g1', .6); wait(.9);
  cut('G2'); say('g2', .3); wait(.5);
  cut('G3'); say('g3', .3); wait(.4);
  cut('G4'); say('g4', .3); wait(.6);
  cut('G5'); say('g5', .4); wait(.4);
  cut('G6'); say('g6', .3); cut('G6b', at('g6', 2)); wait(.5);
  cut('G7'); say('g7', .3); wait(.7);
  cut('G8'); say('g8', .6); wait(1.2);
  cut('G9'); say('g9', .3); wait(.8);
  cut('G10'); say('g10', .3); wait(.5);
  cut('G10a'); say('g10a', .3); wait(.9);
  cut('G11'); say('g11', 1.2); wait(1.0);
  cut('G12'); say('g12', .3); wait(.4);
  cut('G13'); say('g13', .3); const hit = T.wait(.35); cut('G13b', hit - .25); wait(1.8);
  cut('G14'); say('g14', .5); wait(1.0);
  cut('G15'); say('g15', .4); wait(2.2);
  cap('g1', { key: ['gõ cửa.'] }); cap('g2', { key: ['trà đá.'] }); cap('g3', { key: ['một chiếc lông.'] }); cap('g4', { key: ['pha đầu tiên.'] }); cap('g5'); cap('g6'); T.CAP.g7 = [[5, 'Ai đứng xem hôm đó'], [5, 'cũng *giữ lại một chiếc.*']];
  T.CAP.g8 = [[2, '*16.*']]; cap('g9', { key: ['cả đêm.'] }); cap('g10', { key: ['méo.'] }); cap('g10a', { key: ['Nhưng nó bay.'] }); cap('g11', { key: ['nắng lên.'] }); cap('g12', { key: ['thật cao.'] }); cap('g13', { key: ['đập.'] }); cap('g14', { key: ['Cả sân cười.'] }); T.CAP.g15 = [[4, 'Quả cầu sinh ra'], [4, 'là để *được đánh.*']];
  texts.push({ id: 'g-card', text: 'CHƯƠNG 6 MƯỜI SÁU CHIẾC LÔNG', t0: CUT.G0 + .3, t1: CUT.G1, box: [620, 400, 1800, 680] });
  stop.push(hit);
  const P = NIGHT, after = (t, Pp = P) => { dust(g, t, Pp.beam, .45); vignette(g, Pp.shade, .45); };
  const outside = (G, t, k = 0) => { town(G, TNIGHT, 200, 760, t, .9); G.fillStyle = '#0F2E36'; G.fillRect(0, 760, W, H); if (k) crowd(G, P, 640, 30, 18, 11, t, { phones: 0, rim: P.rim }); };
  const visitor = (t, who, h, ex, k = 0) => { doorway(g, t, 500, 120, 920, 900, 1, G => outside(G, t, k)); const u = h / 10; fig(who, 1100, 1500, h, { ...HOLD, hn: [2.4, -6.4], hf: [.4, -4.0] }, ex, { racket: false, flip: true }, { rim: P.rim, rimW: 9, shade: P.shade, shA: .35, dir: [-1, -.6] }); feather(g, 1100 - 2.4 * u - 20, 1500 - 6.4 * u - 10, -1.9, 60, { glow: .8 }); vignette(g, '#3A1A0A', .35); };
  const table = (G, t, y = 700) => { G.fillStyle = '#2A3A40'; G.fillRect(0, 0, W, H); G.fillStyle = '#7A5236'; G.fillRect(0, y, W, H); for (let i = 0; i < 7; i++) { G.fillStyle = 'rgba(0,0,0,.1)'; G.fillRect(0, y + 20 + i * 60, W, 4); } G.save(); G.globalCompositeOperation = 'screen'; const l = G.createRadialGradient(960, y, 30, 960, y, 900); l.addColorStop(0, 'rgba(255,233,174,.4)'); l.addColorStop(1, 'rgba(0,0,0,0)'); G.fillStyle = l; G.fillRect(0, 0, W, H); G.restore(); };
  const shots = {
    G0: t => chapterCard(g, t, CUT.G0, 6, 'MƯỜI SÁU CHIẾC LÔNG', 'Ba ngày sau'),
    G1: t => { // a bare cork on the table, a knock at the door
      const q = t - CUT.G1; room(g, t, { wall: '#1E4A52', floor: '#14343A', win: 1 }); rr(g, 600, 760, 760, 40, 8); g.fillStyle = '#6B4A32'; g.fill(); g.fillStyle = INK; g.fillRect(640, 800, 26, 300); g.fillRect(1294, 800, 26, 300); cork(g, 980, 735, -Math.PI / 2, 40);
      fig('jerry', 520, 1180, 700, { ...SIT, hd: .4 }, EX.sad, { racket: false }, { ...K.L(P), rimW: 7 }); const k = [.6, .85, 1.1].some(x => q > x && q < x + .08); if (k) label(g, 'CỐC CỐC', 1500, 300, 70, '#FFF8E4', 'center', 1); after(t);
    },
    G2: t => visitor(t, 'ba', 1300, { ...EX.smile, look: [.5, 0] }),
    G3: t => { const q = t - CUT.G3; doorway(g, t, 500, 120, 920, 900, 1, G => outside(G, t)); g.fillStyle = 'rgba(4,21,28,.35)'; g.fillRect(0, 0, W, H); g.save(); cam(1 + q * .04, 960, 540); glove(g, 1500, 640, 150, Math.PI + .25, .6, CAST.ba.skin, CAST.ba.shirt); feather(g, 1250, 560, -2.4, 140, { glow: .9 }); g.restore(); vignette(g, '#04151C', .4); },
    G4: t => { const q = t - CUT.G4; T.S.E15(CUT.E15 + .8 + q * .8); g.save(); g.globalCompositeOperation = 'saturation'; g.fillStyle = 'rgba(128,128,128,.6)'; g.fillRect(0, 0, W, H); g.restore(); rr(g, W - 430, 50, 370, 62, 10); g.fillStyle = K.rgba(INK, .85); g.fill(); text('PHA ĐẦU TIÊN', W - 245, 95, 34, '#FFFFFF', { w: 800 }); },
    G5: t => visitor(t, 'be', 1000, { ...EX.smile, look: [.5, 0] }),
    G6: t => visitor(t, 'tt', 1300, { ...EX.smile, look: [.5, 0] }),
    G6b: t => visitor(t, 'bv', 1300, { ...EX.smile, look: [.5, 0] }),
    G7: t => { // the whole street, each with one feather
      const q = t - CUT.G7; g.save(); cam(1 + q * .02, 960, 600); town(g, TNIGHT, 300, 700, t, 1); g.fillStyle = '#0F2E36'; g.fillRect(0, 700, W, H);
      for (let r = 0; r < 3; r++) { const base = 700 + r * 110, s = 22 + r * 14, n = 14 - r * 3; crowd(g, P, base, s, n, r * 5 + 3, t, { phones: 0, rim: P.rim }); for (let i = 0; i < n; i++) { if (hash(i * 5 + r) > .55) continue; const x = lerp(-40, W + 40, (i + .5 + (hash(i * 17 + r * 5 + 3) - .5) * .5) / n); feather(g, x + s * 1.2, base - s * 1.8, -1.6 + .3 * Math.sin(t * 2 + i), s * 1.4, { glow: .9 }); } }
      g.restore(); after(t);
    },
    G8: t => { // sixteen again
      const q = t - CUT.G8; table(g, t); for (let i = 0; i < 16; i++) { const a = i / 16 * TAU - Math.PI / 2, k = seg(q, i * .04, i * .04 + .3); feather(g, 960 + Math.cos(a) * lerp(320, 120, k), 560 + Math.sin(a) * lerp(320, 120, k) * .55, a, 120, { glow: .5 }); } cork(g, 960, 560, -Math.PI / 2, 50); vignette(g, '#04151C', .4); feathers(t, CUT.G8 + .2, 16);
    },
    G9: t => { // all night at the table; the clock runs
      const q = t - CUT.G9; table(g, t, 760); g.beginPath(); g.arc(1600, 240, 110, 0, TAU); g.fillStyle = '#FBFBF6'; g.fill(); g.lineWidth = 10; g.strokeStyle = INK; g.stroke(); ln(g, [[1600, 240], [1600 + Math.sin(q * 6) * 80, 240 - Math.cos(q * 6) * 80]], 10); ln(g, [[1600, 240], [1600 + Math.sin(q * .5) * 50, 240 - Math.cos(q * .5) * 50]], 14);
      fig('jerry', 600, 960, 900, { ...SIT, hd: .45, hn: [2.7, -2.4], hf: [3.0, -2.5] }, { ...EX.focus, look: [.6, .8] }, { racket: false }, { ...K.L(P), rimW: 8 }); fig('ban', 1320, 960, 900, { ...SIT, hd: .45, hn: [2.7, -2.4], hf: [3.0, -2.5] }, { ...EX.focus, look: [.6, .8], lid: Math.max(.3, blinkish(t)) }, { flip: true, racket: false }, { ...K.L(P), rimW: 8, dir: [-1, -.6] });
      crooked(g, 960, 740, -Math.PI / 2, 40, .4, Math.min(16, 6 + Math.floor(q * 4))); after(t);
    },
    G10: t => { const q = t - CUT.G10; table(g, t); g.save(); cam(1 + q * .03, 960, 540); crooked(g, 960, 600, -Math.PI / 2 + Math.sin(q * 1.5) * .12, 110, .5); g.restore(); vignette(g, '#04151C', .4); feathers(t, -1, 16); },
    G10a: t => { // a test toss across the room: it wobbles, it flies
      const q = t - CUT.G10a, u = seg(q, .2, 1.9); table(g, t, 800); fig('ban', 1560, 960, 900, { ...SIT, hd: .2, hn: [2.7, -2.4], hf: [3.0, -2.5] }, mixEx(EX.calm, EX.joy, seg(q, 1.6, 2.0)), { flip: true, racket: false }, { ...K.L(P), rimW: 8, dir: [-1, -.6] });
      fig('jerry', 380, 960, 900, { ...SIT, hd: .1, hn: [lerp(2.7, 3.8, seg(q, 0, .25)), lerp(-2.4, -4.4, seg(q, 0, .25))], hf: [3.0, -2.5] }, { ...EX.focus, look: [1, -.3] }, { racket: false }, { ...K.L(P), rimW: 8 });
      if (q < .2) crooked(g, 700, 700, -Math.PI / 2, 26, .3); else if (u < 1) crooked(g, lerp(700, 1300, u), 700 - 380 * Math.sin(Math.PI * u) + 30 * Math.sin(u * 20), -1.0 + u * 2 + .4 * Math.sin(u * 17), 26, .3); else crooked(g, 1300, 700, 2.0, 26, .3); after(t);
    },
    G11: t => { // morning: the gym turns back to day
      const q = t - CUT.G11, k = 1 - ss(seg(q, .3, 2.2)), Pk = pal(k); court(g, t, { P: Pk, k, hy: 640, z: .72, people: false, beams: 1 - k }); g.fillStyle = `rgba(2,10,14,${.3 * k})`; g.fillRect(0, 0, W, H); dust(g, t, Pk.beam, .6); vignette(g, Pk.shade, .4);
    },
    G12: t => { const P0 = DAY; g.save(); cam(1, 960, 560); court(g, t, { P: P0, k: 0, hy: 640, z: .72, people: true, phones: 0 }); const h = CUT.G12 + .5; fig('jerry', 560, 880, 330, stroke(t - h), EX.smile, {}, { ...K.L(P0), rimW: 5 }); fig('ban', 1400, 880, 330, READY, EX.cocky, { flip: true }, { ...K.L(P0), rimW: 5 });
      const C = sweet(560, 880, 330, OVER, false), u = seg(t, h, h + 2.4); if (t < h) crooked(g, lerp(900, C[0], seg(t, CUT.G12, h)), lerp(500, C[1], seg(t, CUT.G12, h)), 2.8, 13, 0); else crooked(g, lerp(C[0], 1360, u), lerp(C[1], 300, u) - 520 * Math.sin(Math.PI * u), -1.2 + u * 2.4, 13, 0); g.restore(); after(t, P0); },
    G13: t => { // the smash: against the sun
      const q = t - CUT.G13, j = seg(q, 0, .5), y = 1250 - 240 * j * (2 - j); g.fillStyle = '#F0A95E'; g.fillRect(0, 0, W, H); rays(g, 960, 260, '#FFF3C4', .5, t, 11, 1500); crowd(g, DAY, 960, 60, 14, 4, t, { k: 0, up: 1, phones: 0, rim: '#FFF3C4' });
      fig('ban', 960, y, 900, keys(q, [[0, READY], [.25, air(WIND)], [.45, air({ ...WIND, hn: [-2.6, -8.6] })]]), EX.yell, { flip: true }, { rim: '#FFF3C4', rimW: 12, shade: '#7A3E1E', shA: .5, shW: 60, dir: [0, -1] });
      crooked(g, 1180, 230, -1.2, 40, .3); vignette(g, '#7A3E1E', .3);
    },
    G13b: t => { // contact: the glued shuttle bursts
      const q = t - CUT.G13b, h = .25, a = seg(q, h, h + 1.4); g.fillStyle = q > h && q < h + .09 ? YEL : '#FBD894'; g.fillRect(0, 0, W, H); if (q > h + .09 && q < h + .17) { g.fillStyle = INK; g.fillRect(0, 0, W, H); return; }
      rays(g, 960, 540, '#FFF3C4', .4, t, 12, 1400); g.save(); g.translate(...shake(t, CUT.G13b + h, 30)); g.save(); g.translate(560, 900); g.scale(200, 200); racket(g, 0, 0, lerp(-1.5, .55, ei(seg(q, 0, h))) + a * .6, '#F4A056', .03); g.restore();
      if (q < h) crooked(g, 960, lerp(300, 520, q / h), 2.2, 70, .2); else { cork(g, 960 + a * 900, 520 + a * 500, 2.2 + a * 8, 70); for (let i = 0; i < 3; i++) { const an = -2.4 + i * .9; feather(g, 960 + Math.cos(an) * a * 700, 520 + Math.sin(an) * a * 500 + a * a * 300, an + a * 6, 90); } crooked(g, 960 + a * 900, 520 + a * 500, 2.2 + a * 8, 70, 0, 13); }
      g.restore(); vignette(g, '#7A3E1E', .3);
    },
    G14: t => { // everyone laughing
      const q = t - CUT.G14, P0 = DAY; blurBg(10, b => court(b, t, { P: P0, k: 0, hy: 760, z: 1, people: true, phones: 0 })); g.save(); cam(1 + q * .03, 960, 500); const bob = i => Math.abs(Math.sin(t * 9 + i)) * .25;
      [['ba', 200], ['be', 520], ['jerry', 820], ['ban', 1120], ['tt', 1420], ['bv', 1720]].forEach(([who, x], i) => fig(who, x, 1650 - bob(i) * 60, who === 'be' ? 1150 : 1400, { ...STAND, hd: -.25, lean: -.1, hn: [1.3, -6.0], hf: [1.6, -6.2] }, { ...EX.joy }, { flip: i > 2, racket: false }, { ...K.L(P0), rimW: 8, shA: .3 }));
      g.restore(); after(t, P0);
    },
    G15: t => { // in the sun, on the floor: a broken, glued, beaten shuttle
      const q = t - CUT.G15, P0 = DAY; const gr = g.createLinearGradient(0, 0, 0, H); gr.addColorStop(0, P0.floor); gr.addColorStop(1, P0.floorD); g.fillStyle = gr; g.fillRect(0, 0, W, H); g.fillStyle = P0.line; g.beginPath(); g.moveTo(-50, 820); g.lineTo(W + 50, 690); g.lineTo(W + 50, 760); g.lineTo(-50, 900); g.closePath(); g.fill();
      rays(g, 1500, -200, '#FFF3C4', .35, t, 8, 1600); g.save(); cam(1 + q * .03, 960, 600); crooked(g, 960, 640, -Math.PI / 2 + .9, 110, .2, 13); for (let i = 0; i < 3; i++) feather(g, 520 + i * 360, 860 + i * 30, (hash(i) - .5) * 1.2, 80); g.restore(); dust(g, t, '#FFF3C4', .6); vignette(g, P0.shade, .3); feathers(t, -1, 13, 0);
    },
  };
  const blinkish = t => (t % 3.1) < .12 ? .9 : 0;
  ev.push({ t: CUT.G0, type: 'boom', v: .6 }, ...many([.6, .85, 1.1].map(x => CUT.G1 + x), 'tok').map(e => ({ ...e, v: 1.2 })), { t: CUT.G2, type: 'cloth' }, { t: CUT.G3 + .3, type: 'glint' }, { t: CUT.G4, type: 'rewind', d: .5 }, { t: CUT.G5, type: 'glint' }, { t: CUT.G6, type: 'glint' }, { t: CUT.G6b, type: 'glint' },
    { t: CUT.G7, type: 'crowd', d: 3 }, ...many(Array.from({ length: 16 }, (_, i) => CUT.G8 + i * .04 + .2), 'count'), ...many([.4, 1.2, 2.0, 2.8].map(x => CUT.G9 + x), 'tick'), { t: CUT.G12 + .5, type: 'tok' }, { t: CUT.G13, type: 'jump' }, { t: hit, type: 'smash', v: 1.1 }, { t: hit, type: 'debris' },
    { t: CUT.G14, type: 'laugh', d: 3 });
  return { shots, ev, texts, stop };
}
