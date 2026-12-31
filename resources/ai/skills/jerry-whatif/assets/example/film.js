// Tập mẫu đã được duyệt (11/12/2026): "Nếu quả cầu không bao giờ chậm lại?". Đọc để học cách dàn cảnh; không chép cốt truyện, gag hay thứ tự cảnh.
import * as K from './kit.js';
const { g, buf, W, H, INK, YEL, EX, STAND, READY, WIND, DROP, OVER, FOLL, BLOCK, SIT, stroke, clamp, lerp, seg, ss, eo, ei, eio, back, mulberry, hash, vnoise, TAU, pal, mixc, rgba, lit, figure, shuttle, shuttlePath, wind, hole, beam, gymSide, rays, dust, vignette, shadow, trail, backView, keys, mixEx, sweet, rr, ln, tube, blob, head, racket, CAST, words, text, title, chip, bars, cam, shake, toBuf, blurBg, L, fig, blink, st, leap, insertHit, endCard, film, many } = K;

// ---------- one timeline ----------
const VO = { a1: .15, a2: 2.35, a3: 5.75, b1: 7.3, c1: 10.5, c2: 13.1, c3: 15.5, c4: 17.0, d1: 19.0, d2: 21.5, e1: 25.3, e2: 27.0, f1: 33.5, f2: 38.0, g1: 41.5, g2: 44.75, h1: 50.95 };
const CUT = { s1: 0, s2: 1.55, s3: 2.25, s4: 4.25, s5: 4.58, s6: 7.0, s7: 10.3, s8: 15.3, s9: 18.9, s10: 21.3, s11: 25.2, s12: 27.15, s13: 28.1, s14: 31.0, s15: 33.4, s16: 37.0, s17: 41.2, s18: 45.75, s19: 50.8, s20: 54.2 };
const DUR = 57.6;
// [words spoken, caption]; *key* words are yellow; \u00A0 keeps two words on one line
const CAP = {
  a1: [[4, 'Đối thủ bật nhảy.'], [1, '*Đập!*']], a2: [[3, 'Bạn giơ vợt.'], [2, '*Kịp rồi!*']], a3: [[1, 'Ờ.'], [2, '*Không kịp.*']],
  c1: [[2, 'Bình thường,'], [5, 'cú đập rời vợt ở'], [5, '*300 km/h*']], c2: [[3, 'Bay tới bạn,'], [5, 'còn *chưa tới 40*']],
  c3: [[6, 'Vì không khí *phanh* nó lại.']], c4: [[6, 'Giờ, *bỏ cái phanh* đó đi.']],
  d1: [[2, '300.'], [3, '*Vẫn 300.*']], d2: [[7, '*0,12 giây* là tới.'], [7, 'Phản xạ của bạn cần *gấp đôi.*']],
  e1: [[6, 'Thôi thì *phông\u00A0cầu* cho chắc.']], e2: [[4, 'Nó bay khỏi sân.'], [4, 'Khỏi nhà thi đấu.'], [4, '*Hơn 200 mét.*']],
  f1: [[5, 'Không ai đỡ được ai.'], [5, 'Mỗi điểm, *đúng một cú.*']], f2: [[6, 'Không còn *pha\u00A0cầu* nào nữa.']],
  g1: [[2, 'Hóa ra,'], [5, '*16 chiếc lông* này'], [6, 'không làm quả cầu yếu đi.']], g2: [[7, 'Chúng để dành cho bạn *một nhịp.*'], [3, '*Để đánh trả.*']],
  h1: [[6, 'Còn nếu mất nhịp đó thật?'], [4, 'Bạn *đỡ*, hay *né*?']],
};

// ---------- follow the shuttle over 10 m: mode 0 = real drag (L = 4.6 m), mode 1 = none ----------
const V0 = 300 / 3.6, LD = 4.6, PX = 300;
const fly = (mode, u) => { if (mode) return { d: 10 * u, v: 300 }; const T = LD / V0 * (Math.exp(10 / LD) - 1) * u; return { d: LD * Math.log(1 + V0 * T / LD), v: 300 / (1 + V0 * T / LD) }; };
function follow(t, mode) {
  const k = mode, P = pal(k), BC = sweet(0, 1620, 830, OVER, true), JB = { ...BLOCK, hn: [2.4, -6.1], rk: .35 }, JC = sweet(0, 1620, 830, JB, false), t0 = mode ? 19.0 : 11.9, t1 = mode ? 20.72 : 14.75, u = seg(t, t0, t1), { d, v } = fly(mode, u), wx = 1500 - d * PX, z = 1.12, hy = 1330;
  const cx = Math.max(-1440, lerp(1500, wx + (mode ? 30 : -60), ss(seg(t, t0, t0 + .3)))), y = lerp(BC[1], mode ? 660 : JC[1], Math.pow(d / 10, 1.4)), sx = x => 540 + (x - cx) * z, flying = u > 0 && u < 1;
  const sp = flying ? 44 * v / 300 : 0, op = { t, k, net: 0 }; g.save(); const [hx, hj] = mode ? shake(t, t1, 32) : shake(t, t0, 18); cam(1.06, 540, 960, hx, hj);
  if (sp > 4) { toBuf(b => gymSide(b, P, cx, hy, z, op)); for (let i = 0; i < 7; i++) { g.globalAlpha = 1 / (i + 1); g.drawImage(buf.canvas, (i / 6 - .5) * sp * 1.4, 0); } g.globalAlpha = 1; } else gymSide(g, P, cx, hy, z, op);
  const li = { ...L(P), rimW: 8, shA: k ? .5 : .32 }, fy = 1620;
  if (cx > 300) { const q = t - t0; shadow(g, sx(1500) - BC[0], fy, 200, P.shade, .4); fig('ban', sx(1500) - BC[0], fy, 830, q < 0 ? keys(q, [[-1.5, READY], [-.8, WIND], [-.18, DROP], [0, OVER, ei]]) : keys(q, [[.045, OVER], [.28, FOLL, eo]]), EX.yell, { flip: true }, { ...li, dir: [-1, -.8] }); }
  if (cx < -300) {
    const tap = t - 14.95; const JX = sx(-1500) - JC[0] - 34; shadow(g, JX, fy, 200, P.shade, .4);
    const p = mode ? READY : keys(tap, [[-.9, READY], [-.35, { ...BLOCK, hn: [1.7, -5.9], rk: .1 }], [0, JB], [.35, { ...BLOCK, hn: [2.5, -6.3], rk: .5 }]]);
    fig('jerry', JX, fy, 830, p, mode ? { ...EX.focus, look: [.8, -.1] } : mixEx(EX.focus, EX.cocky, seg(tap, -.4, 0)), { blow: mode && t > t1 - .02 ? 1 : 0, t }, li);
  }
  const x = sx(wx);
  if (!mode && (flying || t >= t1)) {
    const a = seg(t, t1, 14.95), b = seg(t, 14.95, 15.5), X = x - 26 * a + 800 * b, Y = y + Math.sin(t * 3) * 5 - 620 * b;
    wind(g, X, Y, Math.PI - .1, 74, t, .95 * (1 - b)); if (v > 90) trail(g, X + 90 + 500 * v / 300, Y - 30, X + 70, Y, 16, .5 * v / 300);
    shuttle(g, X, Y, b > 0 ? -.6 : Math.PI - .14 - .25 * (d / 10), 74, { spin: t * 4 });
  } else if (mode && flying) { trail(g, x + 900, y - 60, x + 60, y, 46); shuttle(g, x, y, Math.PI - .06, 74, { glow: 1, spin: t * 12 }); }
  else if (mode && t >= t1) trail(g, 1300, y - 40, -100, y + 20, 40, 1 - seg(t, t1, t1 + .45));
  else { const q = seg(t, t0 - (mode ? .45 : 1.3), t0); shuttle(g, sx(1500) + 160 * (1 - q), y - 620 * (1 - q * q), 2.1, 74, { glow: k }); }
  g.restore(); vignette(g, P.shade, k ? .5 : .3);
  chip('TỐC ĐỘ CẦU', String(Math.round(v)), 'km/h', mode ? 1 : seg(t, t0, t0 + .18), mode, mode && flying ? (vnoise(t * 40) - .5) * 12 : 0);
}

// ---------- city at night: the clear that keeps going ----------
const HX = 300, RANGE = 257, M = 13; // px per metre
function city(t) {
  const q = t - 28.1, u = seg(q, .12, 2.75), m = RANGE * u, fy = v => 1120 - 2232 * v * (1 - v), X = HX + m * M, Y = fy(u), cx = lerp(0, X - 560, ss(seg(q, .35, 1.1))), cy = Math.min(0, Y - 760) * .55;
  let gr = g.createLinearGradient(0, 0, 0, H); gr.addColorStop(0, '#071B2B'); gr.addColorStop(.55, '#12505C'); gr.addColorStop(.8, '#E08A4A'); g.fillStyle = gr; g.fillRect(0, 0, W, H);
  for (let i = 0; i < 60; i++) { g.globalAlpha = .3 + .6 * vnoise(t * 2 + i); g.fillStyle = '#FFF6DA'; g.beginPath(); g.arc(hash(i) * W, hash(i * 3 + 1) * 900, 1.5 + 2 * hash(i * 7), 0, TAU); g.fill(); } g.globalAlpha = 1;
  g.fillStyle = '#FFF1C4'; g.beginPath(); g.arc(820 - cx * .03, 560 - cy * .1, 74, 0, TAU); g.fill();
  [[.25, 1250, 200, 330, '#17505B', '#2C7480'], [.5, 1400, 220, 360, '#0F3A46', '#F2B45A'], [1, 1640, 260, 330, '#0A2630', '#FFD27A']].forEach(([par, base, hmin, hv, col, win], li) => {
    const bw = [120, 150, 190][li], off = cx * par;
    for (let i = Math.floor(off / bw) - 1; i < (off + W) / bw + 1; i++) { // tube houses: narrow, balconies, water tanks, aerials
      if (li === 2 && i * bw > HX - 620 && i * bw < HX + 430) continue;
      const hh = hmin + hv * hash(i * 13 + li * 5), x = i * bw - off, w = bw - 6 - 26 * hash(i + li), y = base - hh - cy * par; g.fillStyle = col; g.fillRect(x, y, w, H);
      if (hash(i * 5 + li) > .45) { g.fillRect(x + w * .2, y - 34, w * .34, 22); g.fillRect(x + w * .24, y - 14, 5, 16); g.fillRect(x + w * .46, y - 14, 5, 16); } else { g.fillRect(x + w * .7, y - 60, 4, 60); g.fillRect(x + w * .58, y - 52, w * .26, 4); }
      for (let r = 0; r < 12; r++) for (let c = 0; c < 2; c++) if (hash(i * 31 + r * 7 + c * 3 + li) > .48) { g.fillStyle = win; g.globalAlpha = .35 + .6 * hash(i + r * 3 + c); g.fillRect(x + w * (.16 + c * .4), y + 26 + r * 64, w * .26, 32); } g.globalAlpha = 1;
      if (li === 2) for (let r = 0; r < 6; r++) { g.fillStyle = '#14404A'; g.fillRect(x - 4, y + 70 + r * 128, w + 8, 8); }
    }
  });
  const gx = HX - cx, gy = 1250 - cy; // the gym, its roof open
  g.beginPath(); g.moveTo(gx - 420, H); g.lineTo(gx - 420, gy); g.quadraticCurveTo(gx, gy - 300, gx + 420, gy); g.lineTo(gx + 420, H); g.fillStyle = '#071C24'; g.fill();
  g.beginPath(); g.moveTo(gx - 420, gy); g.quadraticCurveTo(gx, gy - 300, gx + 420, gy); g.strokeStyle = '#9BF0E2'; g.lineWidth = 6; g.stroke();
  for (let i = -2; i <= 2; i++) { g.fillStyle = '#2E7C86'; rr(g, gx + i * 150 - 44, gy + 60, 88, 170, [44, 44, 0, 0]); g.fill(); } text('NHÀ THI ĐẤU', gx, gy + 12, 50, '#FFF1C4');
  if (q > .1) { beam(g, gx, gy - 150, -1.2, 26, 130, 800, YEL, .55); for (let i = 0; i < 12; i++) { const a = -2.6 + hash(i) * 2, vv = 300 + 400 * hash(i * 3), w = q - .12; if (w > 0 && w < 1.2) { g.fillStyle = '#2E7C86'; g.fillRect(gx + Math.cos(a) * vv * w, gy - 150 + Math.sin(a) * vv * w + 600 * w * w, 18, 12); } } }
  if (u > 0) {
    g.lineCap = 'round';
    for (const [w, a, c] of [[34, .18, YEL], [16, .5, YEL], [6, 1, '#fff']]) { g.strokeStyle = c; g.lineWidth = w; let pv = null; for (let i = 0; i <= 36; i++) { const v = Math.max(0, u - .42 * (1 - i / 36)), p = [HX + RANGE * v * M - cx, fy(v) - cy]; if (pv) { g.globalAlpha = a * i / 36; g.beginPath(); g.moveTo(...pv); g.lineTo(...p); g.stroke(); } pv = p; } } g.globalAlpha = 1;
    shuttle(g, X - cx, Y - cy, Math.atan2(-2232 * (1 - 2 * u), RANGE * M), 48, { glow: 1, spin: t * 9 });
  }
  vignette(g, '#04151C', .4); chip('ĐÃ BAY', String(Math.round(m)), 'm', seg(q, .12, .3), 1);
}

// ---------- somebody's dinner ----------
function pho(t) {
  const q = t - 31, h = .62, s = q - h, [sx, sy] = shake(t, 31 + h, 22); g.save(); g.translate(sx, sy);
  let gr = g.createLinearGradient(0, 0, 0, 1300); gr.addColorStop(0, '#0B2630'); gr.addColorStop(1, '#2A5A58'); g.fillStyle = gr; g.fillRect(-40, -40, W + 80, H + 80);
  for (let i = 0; i < 16; i++) { g.globalAlpha = .3; g.fillStyle = ['#F2B45A', '#7FE7D9', '#E86F4A'][i % 3]; g.beginPath(); g.arc(hash(i) * W, 260 + hash(i * 3) * 700, 30 + 50 * hash(i * 5), 0, TAU); g.fill(); } g.globalAlpha = 1;
  for (let i = 0; i < 9; i++) { g.fillStyle = i % 2 ? '#F7E7C4' : '#C2482E'; g.beginPath(); g.moveTo(i * 130 - 40, -40); g.lineTo(i * 130 + 90, -40); g.lineTo(i * 130 + 90, 150); g.arc(i * 130 + 25, 150, 65, 0, Math.PI); g.fill(); }
  rr(g, 60, 270, 360, 170, 22); g.fillStyle = '#F7E7C4'; g.fill(); g.lineWidth = 10; g.strokeStyle = INK; g.stroke(); text('PHỞ', 240, 402, 128, '#C2482E');
  const bx = 820 + Math.sin(t * 1.7) * 14 + (s > 0 ? 30 * Math.exp(-s * 2) * Math.sin(s * 9) : 0); ln(g, [[800, -20], [bx, 330]], 6, INK);
  gr = g.createRadialGradient(bx, 380, 10, bx, 380, 760); gr.addColorStop(0, 'rgba(255,214,130,.85)'); gr.addColorStop(.12, 'rgba(255,190,100,.4)'); gr.addColorStop(1, 'rgba(255,170,80,0)'); g.save(); g.globalCompositeOperation = 'screen'; g.fillStyle = gr; g.fillRect(-40, -40, W + 80, H); g.restore();
  g.fillStyle = INK; rr(g, bx - 26, 320, 52, 44, 8); g.fill(); g.beginPath(); g.arc(bx, 388, 40, 0, TAU); g.fillStyle = '#FFF3C4'; g.fill();
  const e = s < 0 ? { ...EX.smile, look: [.4, .9], lid: .3 } : s < .28 ? { ...EX.shock, lid: .9 } : { ...EX.dead, look: s > 1.0 ? [.3, -.9] : [0, 0], lid: blink(s, .7) || .4 }, hY = s < 0 ? -5.0 - .15 * Math.sin(q * 6) : -5.3;
  fig('khach', 400, 2240, 1650, { ...STAND, lean: .12, hd: s < 0 ? .16 : -.03, hn: [2.35, hY], hf: [.6, -4.2] }, e, { racket: false, noodle: s > .02 ? eo(seg(s, .02, .14)) : 0, t: s < 1.2 ? t : 0, ol: .042 }, { rim: '#FFE0A0', rimW: 11, shade: '#1B1420', shA: .4, shW: 60, dir: [.5, -1] });
  const hx = 400 + 2.35 * 165, hy = 2240 + hY * 165; ln(g, [[hx - 70, hy - 60], [hx + 150, hy + 150]], 13, '#8A4A2A'); ln(g, [[hx - 40, hy - 80], [hx + 180, hy + 130]], 13, '#A85E33');
  g.fillStyle = '#6B3A22'; g.fillRect(-40, 1640, W + 80, 400); g.fillStyle = '#8C4E2D'; g.fillRect(-40, 1640, W + 80, 34);
  const by = 1560, B = 250, bX = 740;
  lit(g, a => {
    a.translate(sx, sy); a.beginPath(); a.ellipse(bX, by - 60, B, 62, 0, 0, TAU); blob(a, '#F4EFE2', 5); a.save(); a.beginPath(); a.ellipse(bX, by - 56, B - 24, 48, 0, 0, TAU); a.fillStyle = '#D98A3C'; a.fill(); a.clip();
    for (let i = 0; i < 9; i++) { a.beginPath(); a.ellipse(bX - 130 + i * 32, by - 50, 46, 22, i, 0, TAU); a.strokeStyle = '#FFF6E0'; a.lineWidth = 9; a.stroke(); }
    for (let i = 0; i < 14; i++) { a.fillStyle = i % 3 ? '#58A14A' : '#B4553A'; a.beginPath(); a.ellipse(bX - 190 + hash(i) * 380, by - 80 + hash(i * 3) * 48, i % 3 ? 11 : 34, i % 3 ? 7 : 13, i, 0, TAU); a.fill(); } a.restore();
    if (s > .05) shuttle(a, bX + 10, by - 60 + 5 * Math.sin(t * 5) * Math.exp(-s), Math.PI / 2 + .15, 62);
    a.beginPath(); a.moveTo(bX - B, by - 58); a.bezierCurveTo(bX - B + 20, by + 130, bX - 130, by + 150, bX - 100, by + 160); a.lineTo(bX + 100, by + 160); a.bezierCurveTo(bX + 130, by + 150, bX + B - 20, by + 130, bX + B, by - 58); a.bezierCurveTo(bX + B - 40, by + 26, bX - B + 40, by + 26, bX - B, by - 58); blob(a, '#F4EFE2', 5);
    a.beginPath(); a.moveTo(bX - 205, by + 52); a.quadraticCurveTo(bX, by + 100, bX + 205, by + 52); a.strokeStyle = '#1FA7A0'; a.lineWidth = 14; a.stroke();
  }, { rim: '#FFE0A0', rimW: 8, shade: '#5A2A1A', shA: .25, shW: 40, dir: [.3, -1] });
  if (s < 0) {
    for (let i = 0; i < 5; i++) { const ph = (t * .5 + i * .2) % 1; g.globalAlpha = .3 * Math.sin(ph * Math.PI); g.fillStyle = '#fff'; g.beginPath(); g.arc(bX - 110 + i * 52 + Math.sin(ph * 6 + i) * 20, by - 90 - ph * 260, 24 + 40 * ph, 0, TAU); g.fill(); } g.globalAlpha = 1;
    const u = seg(q, h - .09, h); if (u > 0) trail(g, 300, -700, lerp(420, bX, u), lerp(-400, by - 70, u), 52);
  } else if (s < 1) for (let i = 0; i < 34; i++) { const a = -Math.PI / 2 + (hash(i) - .5) * 2.1, v = 900 + 1100 * hash(i * 3); g.beginPath(); g.ellipse(bX + Math.cos(a) * v * s, by - 70 + Math.sin(a) * v * s + 2600 * s * s, 10 + 18 * hash(i * 7), 12 + 24 * hash(i * 7), a, 0, TAU); g.fillStyle = i % 4 ? '#E89A48' : '#58A14A'; g.fill(); g.lineWidth = 4; g.strokeStyle = INK; g.stroke(); }
  g.restore(); vignette(g, '#07141A', .5);
}

// ---------- a wall that has lost every rally ----------
const HOLES = (() => { const R = mulberry(77), o = []; let n = 0; while (o.length < 26 && n++ < 4000) { const h = { x: (R() - .5) * 960, y: 330 + R() * 880, s: 28 + R() * 15, a: (R() < .5 ? 0 : Math.PI) + (R() - .5) * .7, seed: o.length + 2, c: '#FFF3C0' }; if (o.every(p => Math.hypot(p.x - h.x, p.y - h.y) > 135)) o.push(h); } return o; })();
const FLIPS = Array.from({ length: 13 }, (_, i) => 35.4 + 1.45 * (1 - Math.pow(1 - i / 13, 1.5)));
function board(t) {
  const P = pal(1), n = Math.max(1, FLIPS.filter(f => t >= f).length), f = FLIPS[n - 1], [sx, sy] = shake(t, f, 12, .14), u = seg(t, f, f + .09), z = 1.12; g.save(); cam(1.03, 540, 960, sx, sy);
  const hs = HOLES.slice(0, n * 2); gymSide(g, P, 0, 1540, z, { t, k: 1, beams: 0, holes: hs.map((h, i) => ({ ...h, k: back(seg(t, FLIPS[i >> 1], FLIPS[i >> 1] + .1), 1.5) })) });
  hs.forEach(h => beam(g, 540 + h.x * z, 1540 - h.y * z, 1.1, 14, 56, 700, '#FFF3C0', .2));
  const hh = hs[hs.length - 1]; if (u < 1) trail(g, 540 + (n % 2 ? 900 : -900), 300, 540 + hh.x * z, 1540 - hh.y * z, 34, 1 - u);
  g.translate(540, 760); rr(g, -330, -210, 660, 400, 34); g.fillStyle = '#4A3428'; g.fill(); g.lineWidth = 10; g.strokeStyle = INK; g.stroke();
  [Math.ceil(n / 2) + 7, Math.floor(n / 2) + 7].forEach((v, i) => {
    const x = i ? 20 : -300, on = (n % 2 ? 0 : 1) === i && u < 1; rr(g, x, -170, 280, 310, 20); g.fillStyle = on ? YEL : '#FFF8E4'; g.fill(); g.lineWidth = 8; g.strokeStyle = INK; g.stroke();
    g.save(); g.translate(x + 140, 0); if (on) g.scale(1, lerp(.3, 1, u)); text(String(v), 0, 62, 200, i ? '#D9803A' : '#137C77'); g.restore(); g.fillStyle = rgba(INK, .25); g.fillRect(x, -18, 280, 5);
  });
  for (const x of [-230, -90, 90, 230]) ln(g, [[x, -225], [x, -165]], 14, '#C9D3D6'); g.restore(); vignette(g, P.shade, .5);
}

// ---------- sixteen feathers ----------
function hand(t) {
  const q = t - 41.2, k = 1 - ss(seg(t, 43.9, 45.4)), P = pal(k * .86), w = ss(seg(t, 43.8, 44.8)); blurBg(16, b => gymSide(b, P, -200, 1500, 1.5, { t, k })); beam(g, 1190, -220, 2.05, 90, 360, 2300, mixc('#FFE9AE', '#FFF3C0', k), .5);
  g.save(); cam(1 + q * .022, 540, 800);
  fig('jerry', 250, 2780, 2050, { ...STAND, lean: .1, hd: .1, hn: [-1.2, -4.0], hf: [.8, -3.8] }, { ...mixEx({ ...EX.sad, look: [.8, .5] }, { ...EX.smile, look: [.85, .4] }, seg(t, 43.6, 44.4)), lid: Math.max(lerp(.35, .1, w), blink(q, 1.3, 3.4)) }, { racket: false, ol: .04 }, { rim: '#FFF3C0', rimW: 13, shade: P.shade, shA: .42, shW: 80, dir: [1, -.8], blur: 3 });
  const m = g.getTransform(), X = 745, Y = 1010 + Math.sin(t * 1.8) * 6, ro = -.1 + .1 * Math.sin(t * .9), sk = '#FBD3B8'; wind(g, X, Y - 110, Math.PI / 2 + ro, 130, t, w * .9);
  lit(g, a => {
    a.setTransform(m); a.translate(X, Y); a.rotate(ro); tube(a, [[470, 1300], [70, 210]], 150, sk, 8); a.beginPath(); a.ellipse(48, 170, 112, 104, .2, 0, TAU); blob(a, sk, 8);
    for (const [x, y] of [[112, 74], [128, 122]]) tube(a, [[96, 190], [x + 34, y + 34], [x - 34, y + 6]], 56, sk, 7);
    shuttle(a, 0, 0, Math.PI / 2, 158, { spin: t * .25, ol: .045 }); tube(a, [[-20, 190], [-84, 120], [-38, 46]], 62, sk, 7); tube(a, [[110, 130], [112, 78], [48, 40]], 54, sk, 7);
  }, { rim: '#FFF8DC', rimW: 11, shade: P.shade, shA: .3, shW: 40, dir: [.7, -1] });
  wind(g, X, Y - 130, Math.PI / 2 + ro, 150, t + .5, w * .6);
  const c0 = VO.g1 + words.g1[2][0]; // the sixteen, counted round the skirt
  for (let i = 0; i < 16; i++) { const a0 = c0 + i * .05, kk = seg(t, a0, a0 + .12) * (1 - seg(t, 43.5, 43.8)); if (kk <= 0) continue; const an = -Math.PI * (.04 + .92 * i / 15), r = 330 + 24 * back(kk, 2); g.beginPath(); g.arc(X + Math.cos(an) * r * .78, Y - 150 + Math.sin(an) * r, 13 * kk, 0, TAU); g.fillStyle = YEL; g.fill(); g.lineWidth = 5; g.strokeStyle = INK; g.stroke(); }
  g.restore(); dust(g, t, '#FFF3C0', .8, 60); vignette(g, P.shade, .45);
}

// ---------- the rally: no words, air on ----------
const HITS = [46.0, 46.85, 47.7, 48.6, 49.5, 50.4];
function rally(t) {
  const P = pal(0), hy = 1330, fy = 1590, jx = 235, bx = 845, hh = 620;
  if (t > 48.35 && t < 49.35) {
    const q = t - 48.35; blurBg(10, b => gymSide(b, P, -300 + q * 60, 1500, 1.45, { t })); g.save(); cam(1 + q * .03, 540, 800);
    fig('jerry', 380, 2330, 1750, keys(q, [[0, READY], [.45, { ...READY, hn: [1.2, -6.2], rk: .2, hip: [.1, -3.9] }], [1, { ...WIND, hf: [1.8, -7.2] }]]), q < .55 ? EX.joy : { ...EX.smile, m: 'big', look: [.6, -.6] }, { ol: .042 }, { ...L(P), rimW: 12, shW: 60 });
    const u = seg(q, .25, 1); if (u > 0) { const x = lerp(1180, 820, u), y = lerp(-60, 430, u * u); wind(g, x, y, 2.3, 50, t, .9); shuttle(g, x, y, 2.2, 56); } g.restore(); dust(g, t, '#FFF3C4', .9, 60); vignette(g, P.shade, .3); return;
  }
  let i = -1; while (i < HITS.length - 1 && t >= HITS[i + 1]) i++; // even hits: Jerry → Bạn sân
  const pose = jerry => { const h = HITS.filter((_, n) => (n % 2 === 0) === jerry).reduce((a, b) => Math.abs(b - t) < Math.abs(a - t) ? b : a); return stroke(t - h); };
  const late = t >= 49.35, q = t - (late ? 49.35 : 45.75); g.save(); cam(late ? lerp(1.06, 1, eio(seg(q, 0, 1.4))) : 1 + q * .02, 540, 1200);
  gymSide(g, P, 0, hy, 1, { t, net: 0, beams: late ? 1.5 : 1.1 });
  const [X0, Y0] = sweet(jx, fy, hh, OVER, false), X1 = sweet(bx, fy, hh, OVER, true)[0], arc = (n, v) => { const r = n % 2 === 0, e = 1 - Math.pow(1 - v, 1.7); return [lerp(r ? X0 : X1, r ? X1 : X0, e), Y0 - 1180 * v * (1 - v) * (.8 + .4 * v)]; };
  shadow(g, jx, fy, 130, P.shade, .35); shadow(g, bx, fy, 130, P.shade, .35);
  fig('jerry', jx, fy, hh, pose(true), t > 46.4 ? EX.joy : EX.focus, {}, { ...L(P), rimW: 7 }); fig('ban', bx, fy, hh, pose(false), { ...EX.smile, m: 'big' }, { flip: true }, { ...L(P), rimW: 7, dir: [-1, -.8] });
  const n = Math.max(i, 0), v = i < 0 ? 0 : seg(t, HITS[n], HITS[n + 1] ?? HITS[n] + .9), s0 = 1 - seg(t, 45.75, 46), p = i < 0 ? [X0 + 60 * s0, Y0 - 260 * s0] : arc(n, v), nx = arc(n, Math.min(1, v + .02)), an = i < 0 ? 2 : Math.atan2(nx[1] - p[1], nx[0] - p[0]);
  g.fillStyle = '#FFFFFF'; for (let j = 1; j < 16 && i >= 0; j++) { const vv = v - j * .035; if (vv > 0) { const a = arc(n, vv); g.globalAlpha = .8 * (1 - j / 16); g.beginPath(); g.arc(a[0], a[1], 7 - j * .3, 0, TAU); g.fill(); } } g.globalAlpha = 1;
  wind(g, ...p, an, 30, t, .8); shuttle(g, ...p, an, 40); g.restore(); dust(g, t, '#FFF3C4', .9, 60); vignette(g, P.shade, .3);
}

// ---------- shots ----------
const S = {
  s1: t => leap(t, seg(t, -.28, 1.95), 0),
  s2: t => { insertHit(t, 1.55, 1.95); chip('TỐC ĐỘ CẦU', '300', 'km/h', seg(t, 1.97, 2.15)); },
  s3: t => {
    const P = pal(0), q = t - 2.25; blurBg(9, b => gymSide(b, P, -500 + q * 14, 1500, 1.35, { t })); g.save(); cam(1 + q * .025, 540, 900);
    const p = keys(q, [[0, { ...READY, hn: [1.3, -4.6], rk: 1.1 }], [.25, { ...READY, hn: [1.1, -4.3], rk: 1.3 }], [.62, { ...BLOCK, hn: [2.65, -6.6], rk: -.05 }, x => back(x, 1.4)], [2.4, { ...BLOCK, hn: [2.6, -6.55], rk: .02, hd: -.1 }]]), e = mixEx(EX.focus, EX.cocky, seg(q, 1.1, 1.35));
    fig('jerry', 400, 2560, 2150, p, { ...e, lid: Math.max(e.lid, blink(q, .75)), glint: seg(q, 1.35, 1.8) % 1 }, { ol: .042 }, { ...L(P), rimW: 11, shW: 60 }); g.restore(); dust(g, t, '#FFF3C4', .6); vignette(g, P.shade, .35); chip('TỐC ĐỘ CẦU', '300', 'km/h', 1);
  },
  s4: t => { // impact: ink on yellow, then the streak
    const q = t - 4.25, f = Math.floor(q * 24 + .01), R = mulberry(f + 3), c1 = f < 2 ? INK : YEL; g.fillStyle = f < 2 ? YEL : f < 4 ? INK : '#0D2A33'; g.fillRect(0, 0, W, H);
    for (let i = 0; i < 46; i++) { const y = R() * H, d = Math.abs(y - 900) / 900, x = R() * W - 300, w = 300 + R() * 900; g.fillStyle = rgba(c1, .25 + .7 * d * R()); g.beginPath(); g.moveTo(x, y); g.lineTo(x + w, y - 3 - 10 * d); g.lineTo(x + w, y + 3 + 10 * d); g.fill(); }
    const x = lerp(900, -900, seg(q, 0, .2)); trail(g, Math.max(x, -200) + 1500, 470, x, 490, 80);
    lit(g, a => figure(a, 'jerry', 380 - f * 9, 2560, 2150, { ...BLOCK, hn: [2.5, -6.5], rk: -.15 - q, hd: -.1 - q * .6, lean: .05 - q * .5 }, EX.shock, { ol: .042, hole: 1, blow: 1, t }), f < 4 ? { flat: c1 } : { rim: YEL, rimW: 14, shade: '#04151C', shA: .6, shW: 80, dir: [1, 0] });
  },
  s5: t => {
    const P = pal(0), q = t - 4.58, se = eo(seg(q, 0, .5)); blurBg(14, b => gymSide(b, P, -800, 1500, 1.7, { t })); g.save(); cam(lerp(1.08, 1, se) + q * .012, 540, 900); const m = g.getTransform();
    const e = q < 1.15 ? { ...EX.shock, lid: blink(q, .7, .95) } : mixEx(EX.shock, { ...EX.dead, look: q > 2.0 ? [-.9, .1] : [0, .1] }, seg(q, 1.15, 1.3));
    lit(g, a => {
      a.setTransform(m); a.save(); a.translate(495, 2560); a.scale(300, 300); tube(a, [[0, -4.4], [0, -3.2]], .9, '#EDB08F', .03); a.beginPath(); a.moveTo(-2.6, 0); a.quadraticCurveTo(-2.5, -3.2, -.8, -3.5); a.lineTo(.9, -3.5); a.quadraticCurveTo(2.5, -3.2, 2.6, 0); blob(a, '#1FA7A0', .03); a.restore();
      a.translate(430, 850); a.rotate(-.06 + .05 * Math.exp(-q * 4) * Math.sin(q * 30)); a.scale(292, 292); head(a, CAST.jerry, e, .03, { blow: lerp(1, .55, se), askew: .16, t: q < .7 ? st(q) : 0 });
    }, { rim: P.rim, rimW: 14, shade: P.shade, shA: .3, shW: 70 });
    const sw = Math.exp(-q * 3.2) * Math.sin(q * 26) * .035; lit(g, a => { a.setTransform(m); a.translate(590, 860 + 3.06 * 600); a.rotate(sw); a.scale(600, 600); racket(a, 0, 0, 0, '#1FA7A0', .02, { hole: 1.12 }); }, { rim: P.rim, rimW: 8 });
    for (let i = 0; i < 12; i++) { const a = i / 12 * TAU, ph = (q * .55 + hash(i)) % 1; g.globalAlpha = .34 * Math.sin(ph * Math.PI) * (1 - q * .22); g.fillStyle = '#FFF8E8'; g.beginPath(); g.arc(590 + Math.cos(a) * 345 + Math.sin(ph * 5 + i) * 18, 860 + Math.sin(a) * 370 - ph * 240, 14 + 44 * ph, 0, TAU); g.fill(); } g.globalAlpha = 1;
    g.restore(); vignette(g, P.shade, .4);
  },
  s6: t => {
    const P = pal(0), q = t - 7, fl = .8 + .2 * vnoise(t * 3); g.save(); cam(lerp(1.1, 1, eio(seg(q, 0, 3))), 540, 940); gymSide(g, P, 230, 1420, 1.5, { t, beams: .35 });
    hole(g, 640, 960, Math.PI + .06, 150, 1, '#FFFDEB', 3, '#6B3418'); beam(g, 700, 960, 1.15, 60, 330, 1300, '#FFF6C8', .75 * fl); beam(g, 760, 960, 1.3, 30, 160, 1100, '#FFFFFF', .5 * fl);
    const m = g.getTransform(); shadow(g, 430, 1822, 170, P.shade, .35);
    lit(g, a => { a.setTransform(m); backView(a, 430, 1240 + Math.sin(q * 3) * 4, 54, { tilt: .08 + .12 * ss(seg(q, .6, 1)) - .12 * ss(seg(q, 1.9, 2.3)), ol: .08 }); }, { rim: '#FFFBE0', rimW: 8, shade: P.shade, shA: .5, shW: 30, dir: [1, -.7] });
    g.restore(); dust(g, t, '#FFF6C8', .9, 70); vignette(g, P.shade, .35);
    title(t, VO.b1, words.b1, [['NẾU QUẢ CẦU', 0, 92, 340, INK, '#FFF8E4'], ['KHÔNG BAO GIỜ', 3, 104, 462, YEL, INK], ['CHẬM LẠI?', 6, 136, 612, INK, '#FFF8E4']]);
  },
  s7: t => follow(t, 0), s9: t => follow(t, 1),
  s8: t => { // the air lets go: the world changes through a shuttle-shaped opening
    const q = t - 15.3, fl = 18.28, off = eo(seg(t, fl - .1, fl + .5)), w = seg(t, fl, fl + .42), P = pal(w), A = Math.PI - .12; const bg = k => blurBg(13, b => gymSide(b, pal(k), 200 - q * 46, 1560, 1.6, { t, k })); bg(w >= 1 ? 1 : 0);
    if (w > 0 && w < 1) { g.save(); g.save(); g.translate(540, 840); g.rotate(A); shuttlePath(g, 60 + 2600 * ei(w) + 900 * w); g.restore(); g.clip(); bg(1); g.restore(); }
    const [sx, sy] = shake(t, fl, 26, .5); g.save(); cam(1 + q * .03, 540, 850, sx, sy + Math.sin(t * 2.2) * 12 * (1 - w)); wind(g, 560, 850, A, 190, t, 1, off); shuttle(g, 470, 861, A, 235, { spin: t * .8 + Math.max(0, t - fl) * 3, glow: w, ol: .035 }); wind(g, 500, 856, A, 225, t + .4, .55, off);
    if (w > 0 && w < 1) for (let i = 0; i < 18; i++) { const a = hash(i) * TAU, r = 260 + 900 * eo(seg(t, fl, fl + .5)) * (.5 + hash(i * 3)); ln(g, [[540 + Math.cos(a) * r, 850 + Math.sin(a) * r], [540 + Math.cos(a) * (r + 90), 850 + Math.sin(a) * (r + 90)]], 9 * (1 - w) + .1, '#fff'); }
    g.restore(); vignette(g, P.shade, .45);
  },
  s10: t => {
    const P = pal(1), q = t - 21.3, A = 21.6, hit = 22.7, re = A + (hit - A) * .26 / .12, late = t > re, gone = t > hit; blurBg(8, b => gymSide(b, P, -900, 1560, 1.5, { t, k: 1, holes: gone ? [{ x: -1130, y: 870, a: Math.PI, s: 74, seed: 4, c: '#FFE96B' }] : [] })); if (gone) beam(g, 190, 270, 1.0, 40, 170, 900, YEL, .4);
    g.save(); cam(1 + q * .012, 540, 700, ...shake(t, hit, 24)); const pop = late ? (1 - seg(t, re, re + .25)) * -26 : 0;
    fig('jerry', 470, 2085 + pop, 1660, late ? { ...BLOCK, hn: [2.5, -6.8], rk: -.1, lean: -.06 } : { ...READY, lean: .12, hn: [1.9, -4.9], rk: .85 }, late ? EX.shock : { ...EX.focus, look: [.7, 0] }, { ol: .04, blow: gone ? lerp(1, .5, seg(t, hit, hit + .7)) : 0, askew: gone ? .1 : 0, t: t < hit + .6 ? t : 0 }, { rim: P.rim, rimW: 11, shade: P.shade, shA: .5, shW: 70 }); g.restore();
    const z = seg(t, hit - .07, hit + .07); if (z > 0 && z < 1) trail(g, lerp(1300, 900, z) + 400, 250, lerp(1200, -400, z), 262, 46); else if (z === 1) trail(g, 1300, 250, 170, 262, 22, .8 * (1 - seg(t, hit, hit + .5)));
    vignette(g, P.shade, .5); bars([['CẦU TỚI', .12, YEL], ['BẠN PHẢN XẠ', .26, '#7FE7D9']], (t - A) / (hit - A) * .12, .3, eo(seg(t, 21.32, 21.6)));
  },
  s11: t => {
    const P = pal(1), q = t - 25.2, h = 1.5, HIT = { ...OVER, rk: .3 }, C = sweet(460, 1640, 900, HIT, false); g.save(); cam(1 + .05 * q, 480, 1300, ...shake(t, 25.2 + h, 26)); gymSide(g, P, -700, 1430, 1.15, { t, k: 1, holes: [{ x: -960, y: 760, a: Math.PI, s: 50, seed: 4, c: '#FFE96B' }] }); shadow(g, 460, 1640, 230, P.shade, .6);
    fig('jerry', 460, 1640, 900, keys(q, [[0, READY], [.45, WIND], [1.15, { ...WIND, hip: [-.5, -3.8] }], [1.34, DROP], [1.5, HIT, ei], [1.545, HIT], [1.78, FOLL, eo]]), q < 1.2 ? EX.focus : EX.yell, {}, { ...L(P), rimW: 9, shA: .45 });
    if (q < h) { const u = seg(q, .1, h); shuttle(g, lerp(900, C[0], u), lerp(-120, C[1], u * u), 2.1, 36, { glow: 1 }); } else { const u = seg(q, h, h + .14); trail(g, ...C, lerp(C[0], 1250, u), lerp(C[1], -700, u), 34, 1 - seg(q, h + .14, h + .45)); }
    g.restore(); dust(g, t, P.beam, .5); vignette(g, P.shade, .5);
  },
  s12: t => { // the roof from below
    const q = t - 27.15, h = .16, vx = 540, vy = 780; g.save(); g.translate(...shake(t, 27.15 + h, 30)); const gr = g.createLinearGradient(0, 0, 0, H); gr.addColorStop(0, '#0B2A33'); gr.addColorStop(1, '#15505A'); g.fillStyle = gr; g.fillRect(-60, -60, W + 120, H + 120);
    for (let i = 0; i < 14; i++) { const a = i / 14 * TAU + .1; ln(g, [[vx + Math.cos(a) * 60, vy + Math.sin(a) * 60], [vx + Math.cos(a) * 1500, vy + Math.sin(a) * 1500]], 26, '#071C24'); } g.strokeStyle = '#071C24';
    for (const r of [210, 420, 720, 1120]) { g.beginPath(); for (let i = 0; i <= 14; i++) { const a = i / 14 * TAU + .1; g[i ? 'lineTo' : 'moveTo'](vx + Math.cos(a) * r, vy + Math.sin(a) * r); } g.lineWidth = 12 + r * .02; g.stroke(); }
    if (q > h) { hole(g, 560, 700, -1.1, 150, back(seg(q, h, h + .12), 1.4), '#FFE96B', 8, '#04151C'); beam(g, 560, 720, 1.5, 70, 420, 1500, YEL, .55); for (let i = 0; i < 18; i++) { const a = hash(i) * TAU, v = 260 + 520 * hash(i * 3), u = q - h, s = 16 + 26 * hash(i * 7); g.save(); g.translate(560 + Math.cos(a) * v * u, 700 + Math.sin(a) * v * u + 1300 * u * u); g.rotate(a + u * 9); g.fillStyle = i % 3 ? '#0A252E' : '#2E7C86'; g.fillRect(-s / 2, -s / 3, s, s * .66); g.restore(); } }
    else { const u = seg(q, 0, h); trail(g, 540, 2100, lerp(540, 560, u), lerp(1900, 700, u), 60); } g.restore(); vignette(g, '#04151C', .5);
  },
  s13: city, s14: pho,
  s15: t => {
    const c = [33.4, 34.05, 34.6, 35.0, 35.35]; let i = 0; while (i < 4 && t >= c[i + 1]) i++; if (i === 4) return board(t);
    const P = pal(1), j = i % 2 === 0, h = c[i] + .2, f = j ? 1 : -1, after = t > h; blurBg(7, b => gymSide(b, P, j ? -900 : 900, 1540, 1.5, { t, k: 1, holes: Array.from({ length: 2 + i * 2 }, (_, n) => ({ x: (j ? -900 : 900) + (hash(n * 3 + (j ? 1 : 0)) - .5) * 640, y: 420 + 560 * hash(n * 7 + 2), a: j ? Math.PI : 0, s: 46, seed: n + 2, c: '#FFE96B' })) }));
    g.save(); g.translate(...shake(t, h, 30)); fig(j ? 'jerry' : 'ban', 540 - f * 90, 2060 + i * 10, 1560, after ? { ...BLOCK, lean: -.15, hd: -.25, hn: [2.0, -7.2], rk: -.5 } : READY, after ? EX.shock : EX.focus, { flip: !j, blow: after ? 1 : 0, t, hole: i > 1 || after ? 1 : 0, ol: .045 }, { rim: after ? YEL : P.rim, rimW: 11, shade: P.shade, shA: .5, shW: 60, dir: [f, -.6] }); g.restore();
    const u = seg(t, h - .04, h + .07); if (u > 0) trail(g, 540 + f * 900, 600 + i * 40, 540 + f * lerp(700, -900, u), 620 + i * 40, 52, 1 - seg(t, h + .07, h + .35)); vignette(g, P.shade, .5);
  },
  s16: t => { // what it cost
    const P = pal(.86), q = t - 37, z = 1.02; g.save(); cam(1 + q * .014, 540, 1050); gymSide(g, P, 0, 1070, z, { t, k: 1, beams: 0, net: 0, holes: HOLES });
    HOLES.forEach((h, i) => beam(g, 540 + h.x * z, 1070 - h.y * z, 1.0 + .28 * hash(i + 2), 14, 62, 760 + 260 * hash(i), '#FFF3C0', (.2 + .12 * vnoise(t * .8 + i * 4)) * seg(q, 0, .5)));
    const li = { rim: '#FFF3C0', rimW: 6, shade: P.shade, shA: .5, shW: 26, dir: [-.2, -1] }, br = Math.sin(t * 1.5) * .03; shadow(g, 235, 1288, 170, P.shade, .6); shadow(g, 850, 1288, 170, P.shade, .6);
    fig('jerry', 310, 1290, 680, { ...SIT, lean: .28 + br, hd: .28 + br }, { ...EX.sad, lid: Math.max(.38, blink(q, 1.1, 3.0)) }, { flip: true, racket: false }, li); fig('ban', 775, 1290, 680, { ...SIT, lean: .24 - br, hd: .24 - br }, { ...EX.sad, lid: Math.max(.42, blink(q, 2.0)) }, { racket: false }, li);
    const m = g.getTransform(); for (const [x, a, c] of [[250, 1.9, '#1FA7A0'], [840, -1.75, '#F4A056']]) lit(g, b => { b.setTransform(m); b.translate(x, 1610); b.scale(80, 46); racket(b, 0, 0, a, c, .09, { hole: 1 }); }, { rim: '#FFF3C0', rimW: 4 });
    g.restore(); dust(g, t, '#FFF3C0', .8, 70); vignette(g, P.shade, .6);
  },
  s17: hand, s18: rally,
  s19: t => { const u = t < 53.4 ? .78 * eo(seg(t, 50.8, 53.4)) : lerp(.78, .97, seg(t, 53.4, 54.2)); leap(t, u, ss(seg(t, 51.55, 52.1)), shake(t, 51.6, 10, .6)); },
  s20: t => endCard(t, 54.2, 'ĐỠ,', 'HAY NÉ?'),
};

film({
  VO, CAP, CUT, DUR, shots: S, stop: [4.25, 54.2],
  ev: [
  { t: .06, type: 'jump' }, { t: 1.7, type: 'swing' }, { t: 1.95, type: 'smash' }, { t: 2.6, type: 'cloth' }, { t: 3.62, type: 'glint' }, { t: 4.25, type: 'boom', v: 1 }, { t: 4.62, type: 'twang' }, { t: 6.1, type: 'ping' }, { t: 7.0, type: 'debris' },
  { t: 11.9, type: 'smash' }, { t: 11.95, type: 'brake', d: 2.8 }, { t: 14.95, type: 'tok' }, { t: 15.3, type: 'wind', d: 3.0 }, { t: 18.28, type: 'rip' }, { t: 19.0, type: 'smash' }, { t: 19.0, type: 'zip', d: 1.75 }, { t: 20.72, type: 'boom', v: .7 },
  { t: 22.7, type: 'boom', v: .6 }, { t: 21.6 + 1.1 * .26 / .12, type: 'gasp' }, { t: 26.5, type: 'swing' }, { t: 26.7, type: 'smash' }, { t: 27.31, type: 'boom', v: .8 }, { t: 27.4, type: 'debris' }, { t: 28.2, type: 'fly', d: 2.8 }, { t: 31.62, type: 'splash' }, ...many([32.35, 32.75], 'drip'),
  ...[33.6, 34.25, 34.8, 35.2].map(t => ({ t, type: 'boom', v: .45 })), ...many(FLIPS, 'flip'), { t: 39.75, type: 'ping' }, ...many(Array.from({ length: 16 }, (_, i) => VO.g1 + words.g1[2][0] + i * .05), 'count'), { t: 43.8, type: 'wind', d: 2.0 }, ...many(HITS, 'tok'),
  { t: 51.6, type: 'rip', v: .6 }, { t: 53.95, type: 'swing' }, { t: 54.2, type: 'boom', v: 1.1 }],
  texts: [{ id: 'title', text: 'NẾU QUẢ CẦU', t0: VO.b1 + .3, t1: CUT.s7, box: [180, 250, 900, 360] }, { id: 'bars', text: 'CẦU TỚI 0,12 BẠN PHẢN XẠ 0,26', t0: 21.6, t1: CUT.s11, box: [76, 978, 964, 1274] }, { id: 'end', text: 'ĐỠ, HAY NÉ?', t0: 55.3, t1: DUR, box: [140, 240, 940, 590] }],
});
