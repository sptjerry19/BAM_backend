// Chapter 3 — "Quả cầu đắt nhất thế giới": the offers, the fakes, and why sixteen feathers can't be faked.
import * as K from './kit.js';
import { court, board, label, dim, chapterCard, town, TNIGHT, phone, room, WALK, HOLD, NIGHT, feathers, crowd, fake, bike, doorway, pillow } from './world.js';
const { g, W, H, INK, YEL, EX, CAST, STAND, READY, OVER, lerp, clamp, seg, ss, eo, ei, back, hash, TAU, shuttle, wind, trail, dust, vignette, keys, cam, blurBg, fig, lit, head, text, rr, ln, rays, many, stroke, sweet, shadow } = K;

export default function ch3(T) {
  const { VO, CUT, say, cut, wait, cap, at } = T, ev = [], texts = [], stop = [];
  cut('D0'); wait(3.7);
  cut('D1'); say('d1', .4); wait(.5);
  cut('D2'); say('d2', .3); wait(.6);
  cut('D3'); say('d3', .3); say('d4', .3); wait(.6);
  cut('D5'); say('d5', .3); wait(.5);
  cut('D6'); say('d6', .3); wait(.4);
  cut('D7'); say('d7', .3); wait(.9);
  cut('D8'); say('d8', .3); wait(.3);
  cut('D9'); say('d9', .2); cut('D10', T.clock + .15); say('d10', .3); cut('D11', T.clock + .15); say('d11', .3); wait(.4);
  cut('D12'); say('d12', .3); wait(.8);
  cut('D13'); say('d13', .4); wait(.4);
  cut('D14'); say('d14', .3); say('d15', .3); wait(.6);
  cut('D16'); say('d16', .3); wait(.9);
  cut('D17'); say('d17', .3); wait(1.0);
  cut('D18'); say('d18', .3); wait(.5);
  cut('D19'); say('d19', .4); wait(1.4);
  cap('d1', { key: ['cú đập.'] }); cap('d2', { key: ['đầu ngõ.'] }); cap('d3', { key: ['Bà bán trà đá'] }); cap('d4', { sub: [['Một năm', '1 năm']], key: ['1 năm trà đá'] }); cap('d5', { key: ['chìa khóa xe máy.'] }); cap('d6', { key: ['giấy tờ nhà.'] }); cap('d7', { key: ['lắc đầu.'] });
  cap('d8', { key: ['tự làm cầu.'] }); cap('d9'); cap('d10'); cap('d11'); cap('d12', { key: ['rơi như đá.'] }); T.CAP.d13 = [[6, 'Hóa ra *16 chiếc lông*'], [3, 'làm *hai việc.*']]; cap('d14', { key: ['lật đế cầu'] }); cap('d15', { key: ['rất nhanh.'] }); cap('d16', { key: ['phanh.'] });
  T.CAP.d17 = [[8, 'Một cú đập bay hết chiều dài sân,'], [7, 'mất *hơn 9/10 tốc độ.*']]; T.CAP.d18 = [[4, 'Nhờ cái phanh đó,'], [4, 'mới có *bỏ nhỏ,*'], [3, 'có *phông cầu,*'], [3, 'có *cứu cầu.*']];
  T.CAP.d19 = [[6, 'Không có *16 chiếc lông,*'], [4, 'không có cầu lông.']];
  texts.push({ id: 'd-card', text: 'CHƯƠNG 3 QUẢ CẦU ĐẮT NHẤT THẾ GIỚI', t0: CUT.D0 + .3, t1: CUT.D1, box: [620, 400, 1800, 680] }, { id: 'd-flip', text: '1. LẬT ĐẾ CẦU', t0: CUT.D14 + .3, t1: CUT.D16, box: [160, 80, 900, 200] }, { id: 'd-brake', text: '2. PHANH', t0: CUT.D16 + .3, t1: CUT.D17, box: [160, 80, 900, 200] });
  const P = NIGHT, after = t => { dust(g, t, P.beam, .45); vignette(g, P.shade, .45); };
  const outside = (G, t) => { town(G, TNIGHT, 200, 760, t, .9); G.fillStyle = '#0F2E36'; G.fillRect(0, 760, W, H); crowd(G, P, 640, 30, 22, 9, t, { phones: .3, rim: P.rim }); };
  const offer = (t, who, x, h, p, ex, prop) => { doorway(g, t, 500, 120, 920, 900, 1, G => outside(G, t)); fig(who, x, 1500, h, p, ex, { racket: false, flip: true }, { rim: P.rim, rimW: 9, shade: P.shade, shA: .35, dir: [-1, -.6] }); prop && prop(); vignette(g, '#3A1A0A', .35); };
  const shots = {
    D0: t => chapterCard(g, t, CUT.D0, 3, 'QUẢ CẦU ĐẮT NHẤT THẾ GIỚI', 'Trưa thứ Tư'),
    D1: t => { // the photo spreads, phone after phone
      const q = t - CUT.D1; g.fillStyle = '#0B2A33'; g.fillRect(0, 0, W, H);
      for (let i = 0; i < 15; i++) { const k = seg(q, i * .09, i * .09 + .25); if (k <= 0) continue; const x = 170 + (i % 5) * 395, y = 220 + Math.floor(i / 5) * 330; phone(g, x, y, 70 * back(k, 1.6), (hash(i) - .5) * .3, (G, w, h) => { G.fillStyle = '#071B20'; G.fillRect(0, 0, w, h); shuttle(G, w / 2, h * .45, Math.PI / 2, 24, { glow: 1 }); G.fillStyle = '#D8432F'; G.beginPath(); G.arc(w * .8, h * .1, 16, 0, TAU); G.fill(); }); }
      vignette(g, '#04151C', .4);
    },
    D2: t => { // the queue to the end of the alley
      const q = t - CUT.D2; g.save(); cam(1 + q * .03, 960, 600); town(g, TNIGHT, 300 + q * 20, 700, t, 1); g.fillStyle = '#0F2E36'; g.fillRect(0, 700, W, H);
      for (let r = 0; r < 4; r++) crowd(g, P, 640 + r * 80, 14 + r * 9, 24 - r * 3, r * 5 + 2, t, { phones: .25, rim: P.rim, x0: 900 - r * 300, x1: W + 100 }); g.restore();
      after(t);
    },
    D3: t => offer(t, 'ba', 1100, 1300, { ...HOLD, hn: [2.4, -6.2], hf: [2.4, -6.0] }, { ...EX.smile, look: [.5, 0] }, () => { const u = 130, hx = 1100 - 2.4 * u, hy = 1500 - 6.2 * u; rr(g, hx - 160, hy - 20, 240, 30, 10); g.fillStyle = '#C9D3D6'; g.fill(); g.lineWidth = 5; g.strokeStyle = INK; g.stroke(); for (let i = 0; i < 3; i++) { rr(g, hx - 140 + i * 72, hy - 110, 56, 92, 8); g.fillStyle = 'rgba(233,205,140,.85)'; g.fill(); g.stroke(); } label(g, '1 NĂM TRÀ ĐÁ', 520, 300, 72, YEL, 'center', seg(t, at('d4', 0), at('d4', 0) + .3) * 2); }),
    D5: t => offer(t, 'bv', 1150, 1300, { ...HOLD, hn: [2.5, -6.6], hf: [.5, -4.0] }, { ...EX.cocky, look: [.5, 0] }, () => { bike(g, 760, 1010, 95, t, '#D8432F', 0); const u = 130, hx = 1150 - 2.5 * u, hy = 1500 - 6.6 * u; g.save(); g.translate(hx, hy); g.rotate(Math.sin(t * 6) * .15); g.beginPath(); g.arc(0, 0, 26, 0, TAU); g.lineWidth = 10; g.strokeStyle = YEL; g.stroke(); rr(g, -8, 20, 16, 70, 4); g.fillStyle = YEL; g.fill(); g.restore(); }),
    D6: t => offer(t, 'khach', 1150, 1300, { ...HOLD, hn: [2.5, -6.3], hf: [2.3, -6.4] }, { ...EX.cocky, look: [.5, 0] }, () => { const u = 130, hx = 1150 - 2.5 * u, hy = 1500 - 6.3 * u; g.save(); g.translate(hx - 40, hy - 60); g.rotate(-.08); rr(g, -150, -190, 300, 380, 10); g.fillStyle = '#FBFBF6'; g.fill(); g.lineWidth = 6; g.strokeStyle = INK; g.stroke(); g.beginPath(); g.moveTo(-70, -20); g.lineTo(0, -90); g.lineTo(70, -20); g.lineTo(70, 60); g.lineTo(-70, 60); g.closePath(); g.fillStyle = YEL; g.fill(); g.stroke(); for (let i = 0; i < 3; i++) ln(g, [[-110, 100 + i * 26], [110, 100 + i * 26]], 6, '#9AA9AE'); text('NHÀ', 0, -120, 40, INK); g.restore(); }),
    D7: t => { // no
      const q = t - CUT.D7, sh = Math.sin(q * 14) * .3 * (q < 1.2); room(g, t, { wall: '#1E4A52', floor: '#14343A' }); g.save(); cam(1 + q * .03, 960, 560); const m = g.getTransform();
      lit(g, a => { a.setTransform(m); a.translate(960, 600); a.rotate(sh * .3); a.scale(150, 150); head(a, CAST.jerry, { ...EX.calm, look: [sh * 2, 0], bt: .4 }, .04); }, { rim: P.rim, rimW: 12, shade: P.shade, shA: .4, shW: 60, dir: [.8, -1] }); g.restore(); feathers(t, -1, 16); after(t);
    },
    D8: t => { // workbench: everyone making their own
      const q = t - CUT.D8; g.fillStyle = '#3A2A1E'; g.fillRect(0, 0, W, H); g.fillStyle = '#6B4A32'; g.fillRect(0, 640, W, H); for (let i = 0; i < 8; i++) { g.fillStyle = 'rgba(0,0,0,.1)'; g.fillRect(0, 660 + i * 60, W, 4); }
      for (let i = 0; i < 3; i++) fake(g, i, 420 + i * 560, 760, -Math.PI / 2 + Math.sin(q * 2 + i) * .1, 80);
      g.save(); g.globalCompositeOperation = 'screen'; const l = g.createRadialGradient(960, 300, 40, 960, 500, 900); l.addColorStop(0, 'rgba(255,233,174,.35)'); l.addColorStop(1, 'rgba(0,0,0,0)'); g.fillStyle = l; g.fillRect(0, 0, W, H); g.restore(); vignette(g, '#1A0F08', .5);
    },
    D9: t => { board(g, t); fake(g, 0, 1000, 560, Math.PI, 150); label(g, 'TÚI NI LÔNG', 960, 220, 60, '#FFF8E4', 'center', seg(t, CUT.D9, CUT.D9 + .3) * 2); },
    D10: t => { board(g, t); fake(g, 1, 1000, 560, Math.PI, 150); label(g, 'LÔNG GÀ', 960, 220, 60, '#FFF8E4', 'center', seg(t, CUT.D10, CUT.D10 + .3) * 2); },
    D11: t => { board(g, t); fake(g, 2, 1060, 560, Math.PI, 150); label(g, 'NÚT CHAI + ĐŨA', 960, 220, 60, '#FFF8E4', 'center', seg(t, CUT.D11, CUT.D11 + .3) * 2); },
    D12: t => { // hit them: they tumble and drop like stones
      const q = t - CUT.D12; g.save(); cam(1.6, 760, 640); court(g, t, { P, hy: 640, z: .72, up: 0, people: false });
      const h0 = .4; fig('jerry', 520, 880, 330, stroke(q - h0), q < h0 + .3 ? EX.focus : EX.shock, {}, { ...K.L(P), rimW: 5, shA: .45 }); const C = sweet(520, 880, 330, OVER, false);
      for (let i = 0; i < 3; i++) { const u = clamp((q - h0 - i * .05) / 1.1); if (q < h0) { if (i === 0) fake(g, 0, lerp(800, C[0], q / h0), lerp(300, C[1], q / h0), 2.6, 16); continue; } const x = C[0] + u * (220 + i * 60), y = C[1] + u * u * 520 - u * 120; fake(g, i, x, Math.min(y, 870), u * (14 + i * 4), 16); }
      g.restore(); after(t);
    },
    D13: t => { board(g, t); shuttle(g, 960, 520, Math.PI, 120, { glow: .3, spin: t * .4 }); label(g, '1', 640, 860, 90, YEL, 'center', seg(t, at('d13', 6), at('d13', 6) + .3) * 2); label(g, '2', 1280, 860, 90, YEL, 'center', seg(t, at('d13', 7), at('d13', 7) + .3) * 2); },
    D14: t => { // turnover: hit feathers-first, it flips cork-first
      const q = t - CUT.D14; board(g, t); text('1. LẬT ĐẾ CẦU', 160, 170, 72, YEL, { al: 'left', st: 16 });
      const cyc = (q % 2.6) / 2.6, x = lerp(260, 1700, cyc), y = 560 + Math.sin(cyc * Math.PI) * -120, ang = lerp(Math.PI, 0, ss(seg(cyc, .05, .22))) + .0;
      for (let i = 1; i <= 5; i++) { const c = cyc - i * .035; if (c < 0) continue; g.save(); g.globalAlpha = .15; shuttle(g, lerp(260, 1700, c), 560 + Math.sin(c * Math.PI) * -120, lerp(Math.PI, 0, ss(seg(c, .05, .22))), 60); g.restore(); }
      shuttle(g, x, y, ang, 60, { glow: .4 }); ln(g, [[260, 760], [1700, 760]], 6, 'rgba(255,255,255,.25)'); label(g, 'ĐẾ CẦU', 260, 830, 44, '#9BD6CE', 'center', 1);
    },
    D16: t => { // the brake: wind clings to the skirt
      const q = t - CUT.D16; board(g, t); text('2. PHANH', 160, 170, 72, YEL, { al: 'left', st: 16 }); g.save(); g.translate(1000 - q * 80, 560); wind(g, 0, 0, 0, 70, t, 1, 0, '#9BF0E2'); shuttle(g, 0, 0, 0, 70, { glow: .2 }); g.restore();
    },
    D17: t => { // one smash, the length of the court: speed bleeding away (v = v0·e^(−x/L), L ≈ 4.3 m)
      const q = t - CUT.D17, u = seg(q, .3, 2.6), xm = 13.4 * (1 - Math.exp(-u * 3)) / (1 - Math.exp(-3)), v = Math.exp(-xm / 4.3); board(g, t);
      const x0 = 220, x1 = 1700, X = m => lerp(x0, x1, m / 13.4); rr(g, x0, 560, x1 - x0, 240, 10); g.fillStyle = '#2F7A5B'; g.fill(); g.lineWidth = 8; g.strokeStyle = '#FFF8E4'; g.stroke(); ln(g, [[X(6.7), 530], [X(6.7), 830]], 10, '#FFF8E4');
      dim(g, x0, 880, x1, 880, '13,4 m', '#FFF8E4', seg(q, 0, .4)); trail(g, X(0), 480, X(xm), 480, 30 * v + 4, .9); shuttle(g, X(xm), 480, 0, 40, { glow: .5 });
      rr(g, 760, 140, 400, 200, 24); g.fillStyle = INK; g.fill(); g.lineWidth = 6; g.strokeStyle = '#FFF8E4'; g.stroke(); text('TỐC ĐỘ CÒN', 960, 200, 34, '#9BD6CE', { w: 800 }); text(Math.round(v * 100) + '%', 960, 310, 110, v < .1 ? YEL : '#FFF8E4');
    },
    D18: t => { // three things only a brake allows
      const q = t - CUT.D18; g.fillStyle = '#0B2A33'; g.fillRect(0, 0, W, H); const names = ['BỎ NHỎ', 'PHÔNG CẦU', 'CỨU CẦU'], ws = [7, 10, 13];
      names.forEach((nm, i) => { const k = seg(t, at('d18', ws[i] - 1) - .1, at('d18', ws[i] - 1) + .2); if (k <= 0) return; const x = 320 + i * 640; g.save(); g.beginPath(); g.rect(x - 300, 120, 600, 760); g.clip(); court(g, t, { P, cx: [-1000, 0, 800][i], hy: 520, z: .55, people: false, beams: .3 });
        const p = i === 0 ? { ...READY, hip: [0, -3.2], lean: .5, hn: [2.8, -4.0], rk: 1.6, fn: [-1.6, 0], ff: [2.0, 0] } : i === 1 ? stroke(.1) : { ...READY, hip: [0, -1.8], lean: .9, hn: [3.4, -2.2], rk: 1.9, fn: [-2.4, 0], ff: [2.6, 0], hd: -.3 };
        fig(i === 1 ? 'ban' : 'jerry', x - 60, 760, 330, p, EX.focus, { flip: i === 1 }, { ...K.L(P), rimW: 5 }); const sx = x + [90, -40, 170][i], sy = [470, 330, 700][i]; shuttle(g, sx, sy, [1.2, -.8, 1.4][i], 24, { glow: .6 }); g.restore(); label(g, nm, x, 200, 56, YEL, 'center', k * 2); });
      g.fillStyle = INK; for (const x of [640, 1280]) g.fillRect(x - 6, 120, 12, 760); vignette(g, '#04151C', .4);
    },
    D19: t => { const q = t - CUT.D19; g.fillStyle = '#071B20'; g.fillRect(0, 0, W, H); rays(g, 960, 600, YEL, .2, t, 10, 1000); g.save(); cam(1 + q * .03, 960, 600); pillow(g, 960, 700, 110); shuttle(g, 960, 600, Math.PI / 2, 70, { glow: 1 }); g.restore(); dust(g, t, YEL, .5, 40); vignette(g, '#04151C', .5); feathers(t, -1, 16); },
  };
  ev.push({ t: CUT.D0, type: 'boom', v: .6 }, ...many(Array.from({ length: 15 }, (_, i) => CUT.D1 + i * .09), 'pop'), { t: CUT.D3 + .2, type: 'tick' }, { t: CUT.D5 + .3, type: 'ping', v: .5 }, { t: CUT.D6 + .3, type: 'cloth' },
    { t: CUT.D9, type: 'pop' }, { t: CUT.D10, type: 'pop' }, { t: CUT.D11, type: 'pop' }, { t: CUT.D12 + .4, type: 'smash', v: .5 }, ...many([1.2, 1.3, 1.42].map(x => CUT.D12 + x), 'step'), { t: CUT.D14 + .2, type: 'swing' }, { t: CUT.D16, type: 'brake', d: 1.4 }, { t: CUT.D17 + .3, type: 'fly', d: 2.2 }, { t: CUT.D19 + .1, type: 'glint' });
  return { shots, ev, texts, stop };
}
