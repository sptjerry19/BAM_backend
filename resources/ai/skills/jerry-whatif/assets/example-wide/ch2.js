// Chapter 2 — "Buổi sáng không còn cầu": every shuttle is gone, except one.
import * as K from './kit.js';
import { court, canister, bin, board, label, racketBag, chapterCard, town, TNIGHT, phone, room, tvWall, WALK, CALL, HOLD, NIGHT, feathers, crowd, callPhone } from './world.js';
const { g, W, H, INK, YEL, EX, CAST, STAND, lerp, seg, ss, eo, ei, back, hash, TAU, shuttle, dust, vignette, keys, cam, blurBg, fig, lit, head, text, rr, ln, rays, many, mixEx, blink } = K;

export default function ch2(T) {
  const { VO, CUT, say, cut, wait, cap, at } = T, ev = [], texts = [], stop = [];
  cut('C0'); wait(3.7);
  cut('C1'); say('c1', .5); wait(.4);
  cut('C2'); say('c2', .4); wait(.6);
  cut('C3'); say('c3', .3); wait(.5);
  cut('C4'); say('c4', .3); wait(.6);
  cut('C5'); say('c5', .4); wait(.6);
  cut('C6'); say('c6', .3); wait(.5);
  cut('C6a'); say('c6a', .3); wait(.6);
  cut('C6b'); say('c6b', .3); wait(.9);
  cut('C7'); say('c7', .4); wait(.2);
  cut('C8'); say('c8', .2); wait(.3);
  cut('C9'); say('c9', .3); wait(.5);
  cut('C10'); say('c10', .3); wait(.6);
  cut('C11'); say('c11', .9); wait(.4);
  cut('C12'); say('c12', .2); wait(1.6);
  cap('c1', { key: ['mua cầu.'] }); cap('c2', { key: ['rỗng.'] }); cap('c3', { key: ['tiếng gió.'] }); cap('c4', { key: ['cũng rỗng.'] });
  T.CAP.c5 = [[3, 'Ti vi báo:'], [2, 'đêm qua,'], [4, '*mọi quả cầu lông*'], [3, 'trên Trái Đất'], [3, '*đã biến mất.*']];
  cap('c6'); cap('c6a', { key: ['hoãn.'] }); cap('c6b', { key: ['đóng cửa'] }); cap('c7', { key: ['Bạn sân'] }); T.CAP.c8 = [[7, '“Ê, nhà ông còn *quả nào* không?”']]; cap('c9', { key: ['không.'] }); cap('c10', { key: ['ngăn túi.'] }); cap('c11', { key: ['cuối cùng'] }); cap('c12', { key: ['túi vợt'] });
  texts.push({ id: 'c-card', text: 'CHƯƠNG 2 BUỔI SÁNG KHÔNG CÒN CẦU', t0: CUT.C0 + .3, t1: CUT.C1, box: [620, 400, 1800, 680] }, { id: 'c-news', text: 'MỌI QUẢ CẦU ĐÃ BIẾN MẤT', t0: CUT.C5 + .5, t1: CUT.C6, box: [200, 700, 1720, 900] });
  const P = NIGHT, after = t => { dust(g, t, P.beam, .45); vignette(g, P.shade, .45); };
  const shop = (G, t, x, y) => { G.fillStyle = '#163E48'; G.fillRect(x, y - 520, 720, 520); G.fillStyle = '#D8432F'; G.beginPath(); G.moveTo(x - 30, y - 420); G.lineTo(x + 750, y - 420); G.lineTo(x + 700, y - 330); G.lineTo(x + 20, y - 330); G.closePath(); G.fill(); G.lineWidth = 6; G.strokeStyle = INK; G.stroke(); for (let i = 0; i < 8; i++) { G.fillStyle = i % 2 ? '#F4EFE2' : '#D8432F'; G.fillRect(x + 20 + i * 85, y - 330, 85, 26); }
    rr(G, x + 120, y - 510, 480, 80, 10); G.fillStyle = '#FFF3C4'; G.fill(); G.stroke(); text('CẦU LÔNG – VỢT', x + 360, y - 452, 46, INK); G.fillStyle = '#0B2A33'; G.fillRect(x + 60, y - 290, 600, 290); for (let r = 0; r < 3; r++) for (let c = 0; c < 9; c++) canister(G, x + 110 + c * 62, y - 200 + r * 80, 7, 0, 0); };
  const shots = {
    C0: t => chapterCard(g, t, CUT.C0, 2, 'BUỔI SÁNG KHÔNG CÒN CẦU', 'Sáng thứ Tư'),
    C1: t => { // the street, the shop, Jerry walking in
      const q = t - CUT.C1; town(g, TNIGHT, 400 + q * 30, 820, t, 1); g.fillStyle = '#0F2E36'; g.fillRect(0, 820, W, H); g.fillStyle = 'rgba(255,255,255,.08)'; g.fillRect(0, 900, W, 8);
      shop(g, t, 1050, 822); fig('jerry', 200 + q * 260, 1000, 600, WALK(q * 7), EX.calm, { racket: false }, { ...K.L(P), rimW: 6, shA: .35 }); after(t);
    },
    C2: t => { // empty tubes on the shelf
      const q = t - CUT.C2, lift = ss(seg(q, .3, 1.0)); room(g, t, { wall: '#1E4A52', floor: '#14343A' }); g.fillStyle = '#6B4A32'; for (const y of [330, 620, 910]) g.fillRect(140, y, 1640, 26);
      for (let r = 0; r < 3; r++) for (let c = 0; c < 12; c++) { if (r === 1 && c === 6) continue; canister(g, 230 + c * 135, 330 + r * 290, 26, 0, 0); }
      g.save(); cam(1 + q * .05, 1040, 560); canister(g, 1040, 620 - lift * 160, 26 * (1 + lift * .7), 0, 0); g.restore(); after(t);
    },
    C3: t => { // the shopkeeper shakes them: wind
      const q = t - CUT.C3, sh = Math.sin(q * 26) * .35; room(g, t, { wall: '#1E4A52', floor: '#14343A' }); g.fillStyle = '#6B4A32'; g.fillRect(0, 760, W, 340); g.fillStyle = INK; g.fillRect(0, 752, W, 12);
      const p = { ...HOLD, hn: [2.0, -6.9 + sh], hf: [2.3, -6.6 - sh], hd: .1 }; fig('khach', 760, 1500, 1350, p, { ...EX.worry, look: [.8, .2] }, { racket: false }, { ...K.L(P), rimW: 9, shA: .35 });
      const u = 135; for (const [hx, hy] of [[760 + 2.0 * u, 1500 + (-6.9 + sh) * u], [760 + 2.3 * u, 1500 + (-6.6 - sh) * u]]) { g.save(); g.translate(hx + 30, hy - 120); g.rotate(sh * .3); canister(g, 0, 300, 24, 0, 1); g.restore(); }
      for (let i = 0; i < 6; i++) { const a = (q * 2 + i / 6) % 1; ln(g, [[1180 + a * 300, 560 + i * 30], [1240 + a * 360, 560 + i * 30]], 8, `rgba(155,240,226,${1 - a})`); } after(t);
    },
    C4: t => { const q = t - CUT.C4; blurBg(9, b => court(b, t, { P, hy: 560, z: .85, people: false })); g.save(); cam(1 + q * .04, 1000, 700); bin(g, 1000, 1000, 110, 0); fig('jerry', 560, 1400, 1250, { ...STAND, lean: .3, hd: .3, hn: [1.5, -5.5], hf: [2.0, -6.5] }, { ...EX.shock, look: [.9, .6] }, { racket: false }, { ...K.L(P), rimW: 9 }); g.restore(); after(t); },
    C5: t => { // the news
      const q = t - CUT.C5; g.fillStyle = '#123B6B'; g.fillRect(0, 0, W, H); for (let i = 0; i < 14; i++) { g.fillStyle = `rgba(255,255,255,${.03 + .02 * Math.sin(t + i)})`; g.fillRect(i * 150, 0, 70, H); }
      rr(g, 1080, 120, 700, 440, 24); g.fillStyle = '#0B2A33'; g.fill(); g.lineWidth = 8; g.strokeStyle = '#FFF8E4'; g.stroke(); g.beginPath(); g.arc(1430, 340, 170, 0, TAU); g.fillStyle = '#1B5A66'; g.fill(); g.stroke(); for (let i = 0; i < 12; i++) { const a = hash(i) * TAU, r = 140 * Math.sqrt(hash(i * 3)); text('?', 1430 + Math.cos(a) * r, 360 + Math.sin(a) * r, 54, YEL); }
      fig('tt', 520, 1450, 1250, { ...STAND, hn: [1.6, -5.3], hf: [2.0, -5.2] }, { ...EX.calm, lid: Math.max(.12, blink(q, .8, 2.6)), m: Math.sin(q * 14) > 0 ? 'o' : 'flat' }, { racket: false }, { rim: '#9BD6FF', rimW: 8, shade: '#0B1F3A', shA: .3, dir: [1, -.8] });
      g.fillStyle = '#6B3A2A'; rr(g, 0, 860, W, 220, 0); g.fill(); g.fillStyle = '#D8432F'; g.fillRect(0, 720, W, 120); text('TIN NÓNG', 160, 800, 54, '#FFFFFF', { al: 'left' }); g.fillStyle = '#FFFFFF'; g.fillRect(440, 735, 1480, 90); text('MỌI QUẢ CẦU ĐÃ BIẾN MẤT', 480, 805, 62, INK, { al: 'left' });
    },
    C6: t => { // nobody knows why: three people, three empty tubes
      const q = t - CUT.C6; g.fillStyle = '#0B2A33'; g.fillRect(0, 0, W, H);
      [['ba', 320], ['be', 960], ['bv', 1600]].forEach(([who, x], i) => { g.save(); g.beginPath(); g.rect(x - 310, 0, 620, H); g.clip(); g.fillStyle = ['#17505B', '#1E4A52', '#12404A'][i]; g.fillRect(x - 310, 0, 620, H); const k = seg(q, i * .2, i * .2 + .3); fig(who, x, 1450, who === 'be' ? 1050 : 1250, { ...HOLD, hn: [2.2, -6.6], hf: [-1.2, -8.8 + k] }, { ...EX.worry, look: [.3, .2] }, { racket: false }, { ...K.L(P), rimW: 8 }); canister(g, x + 2.2 * 125 + 20, 1450 - 6.6 * 125 + 140, 16, 0, 1); text('?', x - 150, 300, 160, YEL, { st: 20 }); g.restore(); });
      g.fillStyle = INK; for (const x of [640, 1280]) g.fillRect(x - 6, 0, 12, H); vignette(g, '#04151C', .4);
    },
    C6a: t => { // every tournament, stamped
      const q = t - CUT.C6a; g.fillStyle = '#0B2A33'; g.fillRect(0, 0, W, H); rr(g, 360, 110, 1200, 780, 24); g.fillStyle = '#16323A'; g.fill(); g.lineWidth = 8; g.strokeStyle = '#FFF8E4'; g.stroke(); text('LỊCH THI ĐẤU', 960, 200, 56, '#9BD6CE', { w: 800 });
      ['GIẢI PHƯỜNG', 'GIẢI THÀNH PHỐ', 'GIẢI TOÀN QUỐC', 'GIẢI THẾ GIỚI'].forEach((n, i) => { const y = 330 + i * 150; text(n, 440, y, 58, '#FFF8E4', { al: 'left' }); const k = seg(q, .25 + i * .22, .4 + i * .22); if (k <= 0) return; g.save(); g.translate(1330, y - 20); g.rotate(-.12); g.scale(lerp(1.8, 1, k), lerp(1.8, 1, k)); g.globalAlpha = k; rr(g, -150, -55, 300, 100, 12); g.lineWidth = 10; g.strokeStyle = '#D8432F'; g.stroke(); text('HOÃN', 0, 28, 70, '#D8432F'); g.restore(); });
      vignette(g, '#04151C', .4);
    },
    C6b: t => { // shutters come down, one shop after another
      const q = t - CUT.C6b; town(g, TNIGHT, 900, 820, t, 1); g.fillStyle = '#0F2E36'; g.fillRect(0, 820, W, H); g.save(); g.translate(-300, 0); shop(g, t, 300, 822); shop(g, t, 1150, 822); g.restore();
      for (const [x, d] of [[60, 0], [910, .5]]) { const k = ss(seg(q, d, d + .9)); g.fillStyle = '#8E9AA0'; g.fillRect(x, 530, 600, 290 * k); g.fillStyle = 'rgba(0,0,0,.25)'; for (let y = 540; y < 530 + 290 * k; y += 22) g.fillRect(x, y, 600, 5); }
      after(t);
    },
    C7: t => { // the phone buzzes on the table
      const q = t - CUT.C7, bz = Math.sin(q * 60) * 6 * (Math.sin(q * 5) > 0); g.fillStyle = '#5A3A24'; g.fillRect(0, 0, W, H); for (let i = 0; i < 9; i++) { g.fillStyle = 'rgba(0,0,0,.08)'; g.fillRect(0, i * 130, W, 4); }
      phone(g, 960 + bz, 540, 150, -.2, (G, w, h) => { G.fillStyle = '#0E2F38'; G.fillRect(0, 0, w, h); G.beginPath(); G.arc(w / 2, h * .32, 70, 0, TAU); G.fillStyle = '#F4A056'; G.fill(); text('BẠN SÂN', w / 2, h * .52, 40, '#FFFFFF'); text('đang gọi…', w / 2, h * .58, 28, '#9BD6CE', { w: 700 }); G.beginPath(); G.arc(w * .3, h * .85, 36, 0, TAU); G.fillStyle = '#D8432F'; G.fill(); G.beginPath(); G.arc(w * .7, h * .85, 36, 0, TAU); G.fillStyle = '#3E8E5E'; G.fill(); });
      for (const d of [-1, 1]) for (let i = 0; i < 3; i++) ln(g, [[960 + d * (250 + i * 30), 380 + i * 40], [960 + d * (280 + i * 30), 340 + i * 40]], 8, `rgba(255,243,196,${.8 * (Math.sin(q * 5) > 0)})`); vignette(g, '#1A0F08', .5);
    },
    C8: t => { const q = t - CUT.C8; room(g, t, { wall: '#C9854F', floor: '#8A5A34', win: 1, light: '#FFF3C4' }); fig('ban', 1250, 1500, 1350, CALL, { ...EX.yell, m: Math.sin(q * 16) > 0 ? 'yell' : 'o', look: [-.2, 0] }, { flip: true, racket: false }, { rim: '#FFF3C4', rimW: 9, shade: '#7A3E1E', shA: .35, dir: [-1, -.6] }); callPhone(g, 1250, 1500, 1350, true); vignette(g, '#3A1A0A', .4); },
    C9: t => { const q = t - CUT.C9; room(g, t, { wall: '#1E4A52', floor: '#14343A', win: 1 }); fig('jerry', 640, 1500, 1350, CALL, { ...EX.calm, m: q > .5 && q < .9 ? 'o' : 'flat', look: [.4, 0] }, { racket: false }, { ...K.L(P), rimW: 9 }); callPhone(g, 640, 1500, 1350, false); after(t); },
    C10: t => { // his eyes go to the bag
      const q = t - CUT.C10, k = ss(seg(q, .2, .8)); room(g, t, { wall: '#1E4A52', floor: '#14343A' }); racketBag(g, 1500, 900, 40, 0); g.save(); cam(1 + q * .05, 700, 540); const m = g.getTransform();
      lit(g, a => { a.setTransform(m); a.translate(700, 560); a.scale(140, 140); head(a, CAST.jerry, { ...EX.calm, b: .2 * k, look: [lerp(.2, 1, k), lerp(0, .7, k)], glint: seg(q, .9, 1.4) }, .04); }, { rim: P.rim, rimW: 12, shade: P.shade, shA: .4, shW: 60, dir: [.8, -1] }); g.restore(); after(t);
    },
    C11: t => { // the zip opens: light
      const q = t - CUT.C11, op = ss(seg(q, 0, .8)), up = ss(seg(q, .8, 1.8)); g.fillStyle = '#071B20'; g.fillRect(0, 0, W, H); g.save(); cam(1 + q * .03, 960, 560); racketBag(g, 960, 760, 110, op, op, t);
      const px = (lerp(-4.3, 2.0, op) - 4.3) / 2 * 110 + 960; if (op > .5) shuttle(g, px, lerp(660, 420, up), Math.PI / 2, 60, { glow: 1 }); g.restore(); dust(g, t, YEL, .6, 50); vignette(g, '#04151C', .5); feathers(t, VO.c11 ? VO.c11 + .3 : CUT.C11 + 1.2, 16);
    },
    C12: t => { // his face in yellow light
      const q = t - CUT.C12; g.fillStyle = '#071B20'; g.fillRect(0, 0, W, H); rays(g, 960, 1200, YEL, .25, t, 9, 1400); g.save(); cam(1 + q * .04, 960, 560); const m = g.getTransform();
      lit(g, a => { a.setTransform(m); a.translate(960, 600); a.scale(160, 160); head(a, CAST.jerry, { ...EX.shock, look: [0, .8], glint: seg(q, .3, .9) }, .04); }, { rim: YEL, rimW: 14, shade: '#04151C', shA: .5, shW: 70, dir: [0, 1] }); g.restore(); vignette(g, '#04151C', .5); feathers(t, -1, 16);
    },
  };
  ev.push({ t: CUT.C0, type: 'boom', v: .6 }, ...many([0, .55, 1.1, 1.65, 2.2].map(x => CUT.C1 + x), 'step'), { t: CUT.C2 + .35, type: 'pop', v: .6 }, { t: CUT.C3 + .1, type: 'wind', d: 1.6 }, { t: CUT.C5, type: 'ping', v: .8 },
    ...many([0, .4, 1.6, 2.0].map(x => CUT.C7 + x), 'tick'), { t: CUT.C10 + .9, type: 'glint' }, { t: CUT.C11 + .05, type: 'zip', d: .8 }, { t: CUT.C11 + .85, type: 'glint' }, { t: CUT.C11 + .9, type: 'boom', v: .35 });
  return { shots, ev, texts, stop };
}
