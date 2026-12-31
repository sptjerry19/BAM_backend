// Props and places for 16:9 films (first written for "Nếu cả thế giới chỉ còn 1 quả cầu?"). Everything draws into the context it is given.
import * as K from './kit.js';
const { W, H, INK, YEL, TAU, lerp, clamp, seg, hash, vnoise, mixc, rgba, rr, ln, tube, blob, racket, shuttle, feather, text, font, CAST } = K;

// ---------- light ----------
export function bokeh(G, t, cols, n = 26, seed = 3, a = .55) { // out-of-focus stadium lights and phones
  G.save(); G.globalCompositeOperation = 'screen';
  for (let i = 0; i < n; i++) { const x = (hash(i * 7 + seed) * (W + 300) + t * 8 * (hash(i) - .5)) % (W + 300) - 150, y = hash(i * 13 + seed) * H * .8, r = 30 + 90 * hash(i * 3 + seed), c = cols[i % cols.length], gr = G.createRadialGradient(x, y, r * .55, x, y, r); gr.addColorStop(0, rgba(c, a * (.4 + .6 * vnoise(t * .7 + i)))); gr.addColorStop(1, rgba(c, 0)); G.fillStyle = gr; G.beginPath(); G.arc(x, y, r, 0, TAU); G.fill(); }
  G.restore();
}
export function flood(G, x, y, col, a, len = 1300, spread = .5) { // one stadium lamp pouring down
  G.save(); G.globalCompositeOperation = 'screen'; const gr = G.createLinearGradient(x, y, x, y + len); gr.addColorStop(0, rgba(col, a)); gr.addColorStop(1, rgba(col, 0)); G.fillStyle = gr; G.beginPath(); G.moveTo(x - 30, y); G.lineTo(x + 30, y); G.lineTo(x + len * spread, y + len); G.lineTo(x - len * spread, y + len); G.closePath(); G.fill(); G.restore();
  G.fillStyle = '#FFFBEA'; rr(G, x - 46, y - 16, 92, 30, 8); G.fill();
}

// ---------- people as a crowd ----------
const TEES = ['#D8432F', '#2F6FA8', '#E0A33A', '#3E8E5E', '#8A5AA8', '#C9D3D6', '#E8536A', '#4F9BD8', '#B9763A'], SKIN = ['#EDBB92', '#F8CBA6', '#E6B088', '#D59A6E', '#FBD3B8'], HAIR = ['#1D1B22', '#2A211E', '#573A2C', '#3A2A22', '#8E8B88'];
// a row of people seen from the front: base = shoulder line, s = head radius, k = night 0..1, up = how far heads tilt up (0..1), phones 0..1
export function crowd(G, P, base, s, n, seed, t, { k = 1, up = 0, phones = .3, x0 = -40, x1 = W + 40, mouth = 0, rim = null } = {}) {
  for (let i = 0; i < n; i++) {
    const h = hash(i * 17 + seed), x = lerp(x0, x1, (i + .5 + (h - .5) * .5) / n), y = base + (hash(i * 5 + seed) - .5) * s * .6 + Math.sin(t * 1.3 + i) * s * .03, sh = s * (1 + .2 * hash(i + seed * 3));
    const dark = (c) => mixc(c, P.shade, .55 * k);
    G.beginPath(); G.ellipse(x, y + sh * 1.9, sh * 1.75, sh * 1.5, 0, Math.PI, TAU); G.lineTo(x + sh * 1.75, y + sh * 4); G.lineTo(x - sh * 1.75, y + sh * 4); G.closePath(); G.fillStyle = dark(TEES[(i + seed) % TEES.length]); G.fill(); G.strokeStyle = INK; G.lineWidth = s * .09; G.stroke();
    const hy = y - up * s * .1; G.beginPath(); G.ellipse(x, hy, sh * .86, sh, 0, 0, TAU); G.fillStyle = dark(SKIN[(i * 3 + seed) % SKIN.length]); G.fill(); G.stroke();
    G.beginPath(); G.ellipse(x, hy - sh * .3 - up * sh * .1, sh * .9, sh * .78, 0, Math.PI * 1.02, TAU * .99); G.fillStyle = dark(HAIR[(i * 7 + seed) % HAIR.length]); G.fill();
    if (mouth > 0 && hash(i * 11 + seed) < .8) { G.beginPath(); G.ellipse(x + sh * .05, hy + sh * (.42 - up * .1), sh * .14 * mouth, sh * .2 * mouth, 0, 0, TAU); G.fillStyle = '#3A1420'; G.fill(); }
    if (rim) { G.save(); G.globalAlpha = .7; G.beginPath(); G.ellipse(x, hy, sh * .86, sh, 0, Math.PI * 1.1, Math.PI * 1.6); G.strokeStyle = rim; G.lineWidth = s * .12; G.stroke(); G.restore(); }
    if (hash(i * 23 + seed) < phones) { const px = x + sh * (hash(i) > .5 ? 1 : -1) * .9, py = hy - sh * 1.6; G.fillStyle = '#1D1B22'; rr(G, px - sh * .32, py - sh * .55, sh * .64, sh * 1.1, sh * .1); G.fill(); G.fillStyle = '#E8FBFF'; rr(G, px - sh * .25, py - sh * .47, sh * .5, sh * .94, sh * .06); G.fill(); const gr = G.createRadialGradient(px, py, 2, px, py, sh * 1.8); gr.addColorStop(0, 'rgba(230,250,255,.45)'); gr.addColorStop(1, 'rgba(230,250,255,0)'); G.fillStyle = gr; G.fillRect(px - sh * 2, py - sh * 2, sh * 4, sh * 4); }
  }
}
// the barrier people lean on, at screen y
export function rail(G, y, col = '#C9D3D6') { G.fillStyle = INK; G.fillRect(-10, y - 6, W + 20, 26); G.fillStyle = col; G.fillRect(-10, y - 2, W + 20, 14); for (let x = 30; x < W; x += 180) { G.fillStyle = INK; G.fillRect(x - 7, y, 14, 400); G.fillStyle = col; G.fillRect(x - 3, y, 6, 400); } }

// ---------- broadcast ----------
export function liveBug(G, t, line = 'KÈO CHỦ NHẬT • SÂN PHƯỜNG', k = 1) {
  if (k <= 0) return; G.save(); G.globalAlpha = k; rr(G, 60, 50, 230, 62, 10); G.fillStyle = '#D8432F'; G.fill(); G.fillStyle = '#fff'; G.beginPath(); G.arc(96, 81, 11, 0, TAU); G.globalAlpha = k * (.5 + .5 * (Math.sin(t * 6) > 0)); G.fill(); G.globalAlpha = k;
  text('TRỰC TIẾP', 190, 95, 34, '#FFFFFF', { w: 900 }); G.font = font(30, 800); const w = G.measureText(line).width + 50; rr(G, 290, 50, w, 62, [0, 10, 10, 0]); G.fillStyle = rgba(INK, .9); G.fill(); text(line, 290 + w / 2, 93, 30, '#FFFFFF', { w: 800 }); G.restore();
}
export function tvCam(G, x, y, s, t, face = 1) { // broadcast camera on a tripod, lens towards +x (face -1: towards −x)
  G.save(); G.translate(x, y); G.scale(s * face, s); const ol = .05;
  for (const a of [-.45, 0, .45]) ln(G, [[0, -2.6], [Math.sin(a) * 2.2, 0]], .16), ln(G, [[0, -2.6], [Math.sin(a) * 2.2, 0]], .08, '#5E6B73');
  rr(G, -1.6, -4.1, 2.9, 1.5, .25); blob(G, '#2A2F36', ol); rr(G, 1.2, -3.85, 1.0, 1.0, .1); blob(G, '#1D1B22', ol); G.beginPath(); G.ellipse(2.22, -3.35, .14, .45, 0, 0, TAU); G.fillStyle = '#5FB7D6'; G.fill();
  rr(G, -1.3, -4.55, 1.6, .45, .12); blob(G, '#3B424B', ol); G.beginPath(); G.arc(-1.2, -3.85, .12, 0, TAU); G.fillStyle = Math.sin(t * 5) > 0 ? '#FF4B3A' : '#7A1E16'; G.fill();
  ln(G, [[-1.6, -3.3], [-2.6, -2.9]], .14); G.restore();
}
export function tvWall(G, x, y, cw, ch, cols, rows, draw, t) { // a shop wall of screens; draw(G, i, w, h) paints one screen
  for (let r = 0; r < rows; r++) for (let c = 0; c < cols; c++) { const i = r * cols + c, X = x + c * (cw + 18), Y = y + r * (ch + 18); rr(G, X - 10, Y - 10, cw + 20, ch + 20, 10); G.fillStyle = '#16181D'; G.fill(); G.save(); G.beginPath(); G.rect(X, Y, cw, ch); G.clip(); G.translate(X, Y); draw(G, i, cw, ch); G.restore(); G.strokeStyle = 'rgba(255,255,255,.08)'; G.lineWidth = 2; for (let yy = Y; yy < Y + ch; yy += 6) { G.beginPath(); G.moveTo(X, yy); G.lineTo(X + cw, yy); G.stroke(); } }
}

// ---------- the safe and what it keeps ----------
export function safeFront(G, cx, cy, s, dial, t) { // close on the door: dial angle in rad
  const steel = G.createLinearGradient(0, cy - 4 * s, 0, cy + 4 * s); steel.addColorStop(0, '#6E7D86'); steel.addColorStop(1, '#3A464E'); rr(G, cx - 6 * s, cy - 4.2 * s, 12 * s, 8.4 * s, .5 * s); G.fillStyle = steel; G.fill(); G.lineWidth = .1 * s; G.strokeStyle = INK; G.stroke();
  rr(G, cx - 5.4 * s, cy - 3.7 * s, 10.8 * s, 7.4 * s, .3 * s); G.strokeStyle = 'rgba(255,255,255,.18)'; G.lineWidth = .08 * s; G.stroke();
  for (const [bx, by] of [[-5, -3.3], [5, -3.3], [-5, 3.3], [5, 3.3]]) { G.beginPath(); G.arc(cx + bx * s, cy + by * s, .2 * s, 0, TAU); G.fillStyle = '#9AA9AE'; G.fill(); G.strokeStyle = INK; G.lineWidth = .05 * s; G.stroke(); }
  G.beginPath(); G.arc(cx, cy, 2.3 * s, 0, TAU); G.fillStyle = '#C9D3D6'; G.fill(); G.lineWidth = .1 * s; G.strokeStyle = INK; G.stroke(); G.beginPath(); G.arc(cx, cy, 1.9 * s, 0, TAU); G.fillStyle = '#2A2F36'; G.fill();
  G.save(); G.translate(cx, cy); G.rotate(dial); for (let i = 0; i < 40; i++) { const a = i / 40 * TAU, l = i % 5 ? .18 : .36; ln(G, [[Math.cos(a) * 1.85 * s, Math.sin(a) * 1.85 * s], [Math.cos(a) * (1.85 - l) * s, Math.sin(a) * (1.85 - l) * s]], .05 * s, '#E9EEF0'); }
  G.beginPath(); G.arc(0, 0, .9 * s, 0, TAU); G.fillStyle = '#9AA9AE'; G.fill(); G.strokeStyle = INK; G.lineWidth = .06 * s; G.stroke(); G.restore();
  G.beginPath(); G.moveTo(cx - .12 * s, cy - 2.45 * s); G.lineTo(cx + .12 * s, cy - 2.45 * s); G.lineTo(cx, cy - 2.15 * s); G.closePath(); G.fillStyle = '#D8432F'; G.fill();
}
export function glove(G, x, y, s, ang = 0, grip = 0, col = '#FFFFFF', cuff = '#F4EFE2') { // a white-gloved hand (or a bare one: col = skin, cuff = sleeve), wrist at x,y, fingers towards ang
  G.save(); G.translate(x, y); G.rotate(ang); const ol = .06 * s;
  tube(G, [[-1.6 * s, 0], [-.2 * s, 0]], 1.25 * s, cuff, ol); G.beginPath(); G.ellipse(.5 * s, 0, .95 * s, .78 * s, 0, 0, TAU); blob(G, col, ol);
  for (let i = 0; i < 4; i++) { const yy = (-.5 + i * .34) * s, c = grip * .9; tube(G, [[1.1 * s, yy], [(1.9 - c * .5) * s, yy + c * .3 * s], [(2.3 - c * 1.1) * s, yy + c * .75 * s]], .3 * s, col, ol); }
  tube(G, [[.6 * s, -.6 * s], [1.3 * s, -1.05 * s], [1.85 * s, -1.0 * s]], .34 * s, col, ol); G.restore();
}
export function pillow(G, x, y, s, col = '#B8243A') { // velvet cushion, top centre at x,y
  G.beginPath(); G.moveTo(x - 3 * s, y + .3 * s); G.quadraticCurveTo(x, y - .5 * s, x + 3 * s, y + .3 * s); G.quadraticCurveTo(x + 3.4 * s, y + 1.2 * s, x + 3 * s, y + 2 * s); G.quadraticCurveTo(x, y + 2.5 * s, x - 3 * s, y + 2 * s); G.quadraticCurveTo(x - 3.4 * s, y + 1.2 * s, x - 3 * s, y + .3 * s); G.closePath();
  const gr = G.createLinearGradient(0, y - .5 * s, 0, y + 2.5 * s); gr.addColorStop(0, mixc(col, '#FFFFFF', .25)); gr.addColorStop(1, mixc(col, '#000000', .35)); G.fillStyle = gr; G.fill(); G.strokeStyle = INK; G.lineWidth = .08 * s; G.stroke();
  for (const d of [-1, 1]) { ln(G, [[x + d * 3 * s, y + .3 * s], [x + d * 3.4 * s, y + 1.1 * s]], .1 * s, '#F2C14E'); G.beginPath(); G.arc(x + d * 3.45 * s, y + 1.2 * s, .16 * s, 0, TAU); G.fillStyle = '#F2C14E'; G.fill(); }
}

// ---------- a chapter card: number in a shuttle-shaped badge, name, one feather drifting ----------
export function chapterCard(G, t, t0, n, name, sub = '') {
  const q = t - t0, k = K.back(seg(q, 0, .35), 1.4); G.fillStyle = '#0B2A33'; G.fillRect(0, 0, W, H);
  K.dust(G, t, '#9BF0E2', .5, 40); const fx = 1450 + 40 * Math.sin(q * 1.4), fy = lerp(-120, 1180, (q % 4.5) / 4.5); feather(G, fx, fy, 1.2 + .5 * Math.sin(q * 2), 70, { glow: .3 });
  G.save(); G.translate(420, 540); G.scale(k, k); G.beginPath(); G.arc(0, 0, 130, 0, TAU); G.fillStyle = YEL; G.fill(); G.lineWidth = 12; G.strokeStyle = INK; G.stroke(); text(String(n), 0, 62, 170, INK, { w: 900 }); G.restore();
  G.font = font(104); const px = Math.min(104, Math.floor(104 * 1180 / G.measureText(name).width));
  G.save(); G.globalAlpha = seg(q, .15, .4); text(`CHƯƠNG ${n}`, 620, 450, 44, '#9BD6CE', { w: 800, al: 'left' }); text(name, 620, 450 + px * 1.15, px, '#FFFFFF', { al: 'left' }); if (sub) text(sub, 620, 450 + px * 1.15 + 70, 42, '#9BD6CE', { w: 700, al: 'left' }); G.restore();
  K.vignette(G, '#04151C', .5);
}

// ================= chapters 1–7 =================
const { pal, gymSide, sweet, keys, stroke, READY, OVER, figure, fig, L, shadow, EX, ss, eo, ei, back, dust, vignette } = K;
// ---------- explainer board: dark teal, a faint grid ----------
export function board(G, t, col = '#0E2F38') {
  G.fillStyle = col; G.fillRect(0, 0, W, H); G.strokeStyle = 'rgba(255,255,255,.05)'; G.lineWidth = 2; G.beginPath(); for (let x = 0; x <= W; x += 80) { G.moveTo(x, 0); G.lineTo(x, H); } for (let y = 0; y <= H; y += 80) { G.moveTo(0, y); G.lineTo(W, y); } G.stroke();
  dust(G, t, '#9BF0E2', .3, 30); vignette(G, '#04151C', .5);
}
export function label(G, s, x, y, px = 52, col = '#FFFFFF', al = 'center', k = 1) { if (k <= 0) return; G.save(); G.globalAlpha = Math.min(1, k); G.translate(x, y); const z = back(Math.min(1, k), 1.4); G.scale(z, z); text(s, 0, 0, px, col, { al, st: px * .22 }); G.restore(); }
// dimension line with arrows and a label
export function dim(G, x0, y0, x1, y1, s, col = YEL, k = 1) {
  if (k <= 0) return; const xe = lerp(x0, x1, ss(k)), ye = lerp(y0, y1, ss(k)); ln(G, [[x0, y0], [xe, ye]], 14); ln(G, [[x0, y0], [xe, ye]], 6, col); const a = Math.atan2(y1 - y0, x1 - x0);
  for (const [x, y, d] of [[x0, y0, 1], [xe, ye, -1]]) { G.save(); G.translate(x, y); G.rotate(a); G.beginPath(); G.moveTo(0, 0); G.lineTo(d * 30, -18); G.lineTo(d * 30, 18); G.closePath(); G.fillStyle = col; G.fill(); G.lineWidth = 4; G.strokeStyle = INK; G.stroke(); G.restore(); }
  if (k > .6) label(G, s, (x0 + x1) / 2, (y0 + y1) / 2 - 36, 54, col, 'center', (k - .6) / .4);
}

// ---------- shuttle tube and the bin ----------
// tube standing at x, bottom at y, s = radius-ish unit; n shuttles inside (seen through a window); lid 0 on .. 1 off
export function canister(G, x, y, s, n = 12, lid = 1) {
  const w = 2.3 * s, h = 9.5 * s, top = y - h; G.save();
  rr(G, x - w / 2, top, w, h, .35 * s); G.fillStyle = '#F4EFE2'; G.fill(); G.lineWidth = .12 * s; G.strokeStyle = INK; G.stroke();
  G.fillStyle = '#1FA7A0'; G.fillRect(x - w / 2 + .06 * s, top + 1.1 * s, w - .12 * s, .5 * s); G.fillRect(x - w / 2 + .06 * s, y - 1.3 * s, w - .12 * s, .5 * s);
  rr(G, x - w * .32, top + 2.0 * s, w * .64, h - 3.7 * s, .2 * s); G.fillStyle = '#0E2F38'; G.fill(); G.stroke();
  G.save(); rr(G, x - w * .32, top + 2.0 * s, w * .64, h - 3.7 * s, .2 * s); G.clip(); for (let i = 0; i < n; i++) shuttle(G, x, top + 2.4 * s + i * .52 * s, -Math.PI / 2, .62 * s, { ol: .09 }); G.restore();
  if (n === 0) { G.save(); G.globalAlpha = .5; ln(G, [[x - w * .2, top + 3 * s], [x - w * .1, top + 6 * s]], .12 * s, '#FFFFFF'); G.restore(); }
  const ly = top - .5 * s - lid * 1.2 * s, lx = x + lid * 2.2 * s; G.save(); G.translate(lx, ly); G.rotate(lid * .5); rr(G, -w / 2 - .1 * s, -.25 * s, w + .2 * s, .75 * s, .2 * s); G.fillStyle = '#1FA7A0'; G.fill(); G.lineWidth = .12 * s; G.stroke(); G.restore();
  G.restore();
}
export function bin(G, x, y, s, n = 0, seed = 1) { // a wire bin, bottom centre at x,y
  const R = K.mulberry(seed); for (let i = 0; i < n; i++) shuttle(G, x + (R() - .5) * 2.2 * s, y - 3.6 * s - R() * .9 * s, -Math.PI / 2 + (R() - .5) * 1.6, .5 * s, { n: R() < .5 ? 14 : 16 });
  G.beginPath(); G.moveTo(x - 1.6 * s, y - 3.8 * s); G.lineTo(x + 1.6 * s, y - 3.8 * s); G.lineTo(x + 1.25 * s, y); G.lineTo(x - 1.25 * s, y); G.closePath(); G.fillStyle = 'rgba(40,50,58,.55)'; G.fill(); G.lineWidth = .1 * s; G.strokeStyle = INK; G.stroke();
  G.strokeStyle = 'rgba(200,210,214,.8)'; G.lineWidth = .05 * s; G.beginPath(); for (let i = 1; i < 8; i++) { const q = i / 8; G.moveTo(lerp(x - 1.6 * s, x + 1.6 * s, q), y - 3.8 * s); G.lineTo(lerp(x - 1.25 * s, x + 1.25 * s, q), y); } for (let j = 1; j < 4; j++) { const q = j / 4; G.moveTo(lerp(x - 1.6 * s, x - 1.25 * s, q), lerp(y - 3.8 * s, y, q)); G.lineTo(lerp(x + 1.6 * s, x + 1.25 * s, q), lerp(y - 3.8 * s, y, q)); } G.stroke();
  ln(G, [[x - 1.65 * s, y - 3.8 * s], [x + 1.65 * s, y - 3.8 * s]], .16 * s, '#8E9AA0');
}

// ---------- shuttles that are not quite shuttles ----------
export function broken(G, x, y, ang, s, glow = 0) { shuttle(G, x, y, ang, s, { glow, n: 15 }); G.save(); G.translate(x, y); G.rotate(ang); K.feather(G, -.9 * s, -.55 * s, -2.55, s * .55); G.restore(); }
export function crooked(G, x, y, ang, s, glow = 0, n = 16) { // the glued-back shuttle: feathers all different
  G.save(); G.translate(x, y); G.rotate(ang); for (let i = 0; i < Math.ceil(n / 2); i++) { const v = (i + .5) / 8 * 2 - 1, a = Math.PI + v * .55 + (hash(i * 7) - .5) * .35; K.feather(G, -.05 * s, v * .3 * s, a, s * (.85 + .3 * hash(i * 3)), { glow: glow * .6 }); }
  G.beginPath(); G.arc(.2 * s, 0, .4 * s, -Math.PI / 2, Math.PI / 2); G.lineTo(-.05 * s, .38 * s); G.lineTo(-.05 * s, -.38 * s); G.closePath(); G.fillStyle = '#FFFFFF'; G.fill(); G.lineWidth = .14 * s; G.strokeStyle = INK; G.stroke(); G.fillStyle = '#1FA7A0'; G.fillRect(-.05 * s, -.36 * s, .15 * s, .72 * s);
  ln(G, [[-.25 * s, -.5 * s], [-.25 * s, .5 * s]], .06 * s, '#D8432F'); G.restore();
}
export function fake(G, kind, x, y, ang, s) { // 0 plastic bag, 1 chicken feathers, 2 bottle cork with chopsticks
  G.save(); G.translate(x, y); G.rotate(ang); const ol = .07 * s;
  if (kind === 0) { G.beginPath(); G.moveTo(.1 * s, 0); G.bezierCurveTo(-.6 * s, -1.6 * s, -2.4 * s, -1.2 * s, -2.2 * s, -.2 * s); G.bezierCurveTo(-2.5 * s, .3 * s, -2.0 * s, 1.5 * s, -1.1 * s, 1.1 * s); G.bezierCurveTo(-.6 * s, 1.2 * s, -.2 * s, .6 * s, .1 * s, 0); G.fillStyle = 'rgba(235,245,250,.85)'; G.fill(); G.lineWidth = ol * 1.5; G.strokeStyle = INK; G.stroke(); ln(G, [[-.8 * s, -.6 * s], [-1.6 * s, .4 * s]], .05 * s, 'rgba(120,140,150,.7)'); ln(G, [[-.4 * s, -.2 * s], [-1.3 * s, .9 * s]], .05 * s, 'rgba(120,140,150,.7)'); G.beginPath(); G.arc(.25 * s, 0, .32 * s, 0, TAU); G.fillStyle = '#D8432F'; G.fill(); G.stroke(); }
  else if (kind === 1) { const C = ['#B9763A', '#7A3E1E', '#E0A33A', '#2A211E', '#C9854F']; for (let i = 0; i < 5; i++) { const a = Math.PI + (i - 2) * .32 + (hash(i * 5) - .5) * .3; G.save(); G.rotate(a); G.beginPath(); G.ellipse(1.1 * s, 0, 1.1 * s, .28 * s, 0, 0, TAU); G.fillStyle = C[i]; G.fill(); G.lineWidth = ol; G.strokeStyle = INK; G.stroke(); ln(G, [[.1 * s, 0], [2.1 * s, 0]], .04 * s, 'rgba(0,0,0,.4)'); G.restore(); } G.beginPath(); G.arc(.2 * s, 0, .38 * s, 0, TAU); G.fillStyle = '#F4EFE2'; G.fill(); G.lineWidth = ol * 1.5; G.stroke(); }
  else { for (const d of [-1, 1]) { G.save(); G.rotate(Math.PI + d * .35); rr(G, 0, -.07 * s, 2.6 * s, .14 * s, .05 * s); G.fillStyle = '#D9B98A'; G.fill(); G.lineWidth = ol * .8; G.strokeStyle = INK; G.stroke(); G.restore(); } rr(G, -.35 * s, -.42 * s, .8 * s, .84 * s, .12 * s); G.fillStyle = '#B9763A'; G.fill(); G.lineWidth = ol * 1.4; G.strokeStyle = INK; G.stroke(); for (let i = 0; i < 6; i++) { G.fillStyle = 'rgba(80,40,20,.5)'; G.fillRect(-.3 * s + hash(i) * .6 * s, -.35 * s + hash(i * 3) * .7 * s, .06 * s, .06 * s); } }
  G.restore();
}

// ---------- animals and things ----------
export function goose(G, x, y, s, t, wing = 0, flip = false) { // standing goose; wing 0..1 lights up the left wing
  G.save(); G.translate(x, y); G.scale(flip ? -s : s, s); const ol = .06;
  for (const d of [-.35, .3]) { ln(G, [[d, -1.1], [d, 0]], .14, INK); ln(G, [[d, -1.1], [d, 0]], .08, '#F2A33A'); G.beginPath(); G.moveTo(d - .3, 0); G.lineTo(d + .35, 0); G.lineTo(d, -.18); G.closePath(); G.fillStyle = '#F2A33A'; G.fill(); G.lineWidth = ol; G.strokeStyle = INK; G.stroke(); }
  G.beginPath(); G.ellipse(0, -1.8, 1.55, .95, -.12, 0, TAU); K.blob(G, '#F4F1EA', ol);
  const nb = Math.sin(t * 2) * .05; K.tube(G, [[1.0, -2.2], [1.45, -3.0], [1.55 + nb, -3.8]], .5, '#F4F1EA', ol); G.beginPath(); G.arc(1.6 + nb, -3.95, .38, 0, TAU); K.blob(G, '#F4F1EA', ol);
  G.beginPath(); G.moveTo(1.9 + nb, -4.05); G.lineTo(2.45 + nb, -3.9); G.lineTo(1.92 + nb, -3.75); G.closePath(); G.fillStyle = '#F2A33A'; G.fill(); G.lineWidth = ol; G.strokeStyle = INK; G.stroke(); G.beginPath(); G.arc(1.7 + nb, -4.02, .07, 0, TAU); G.fillStyle = INK; G.fill();
  G.beginPath(); G.moveTo(-1.2, -2.2); G.quadraticCurveTo(-.2, -2.7, .9, -2.0); G.quadraticCurveTo(.1, -1.2, -1.35, -1.4); G.closePath(); K.blob(G, wing ? mixc('#DCD6CA', YEL, wing) : '#DCD6CA', ol);
  for (let i = 0; i < 4; i++) ln(G, [[-1.15 + i * .2, -1.55 - i * .06], [-.6 + i * .3, -2.1 - i * .05]], .04, 'rgba(60,50,40,.4)');
  if (wing) { G.save(); G.globalCompositeOperation = 'screen'; const gr = G.createRadialGradient(-.2, -1.9, .1, -.2, -1.9, 2); gr.addColorStop(0, rgba(YEL, .5 * wing)); gr.addColorStop(1, rgba(YEL, 0)); G.fillStyle = gr; G.fillRect(-2.5, -4, 5, 4); G.restore(); }
  G.restore();
}
export function phone(G, x, y, s, ang, draw) { // phone centre x,y; draw(G, w, h) paints the screen
  G.save(); G.translate(x, y); G.rotate(ang); rr(G, -1.1 * s, -2.1 * s, 2.2 * s, 4.2 * s, .3 * s); G.fillStyle = '#1D1B22'; G.fill(); G.lineWidth = .08 * s; G.strokeStyle = INK; G.stroke();
  G.save(); rr(G, -.98 * s, -1.9 * s, 1.96 * s, 3.8 * s, .18 * s); G.clip(); G.translate(-.98 * s, -1.9 * s); draw(G, 1.96 * s, 3.8 * s); G.restore(); G.restore();
}
export function racketBag(G, x, y, s, open = 0, glow = 0, t = 0) { // lying bag, centre x,y; the pocket opens on top
  G.save(); G.translate(x, y); rr(G, -6 * s, -1.4 * s, 12 * s, 2.8 * s, 1.4 * s); G.fillStyle = '#1F5F6B'; G.fill(); G.lineWidth = .12 * s; G.strokeStyle = INK; G.stroke();
  G.fillStyle = '#17505B'; rr(G, -4.6 * s, -1.0 * s, 7 * s, 1.6 * s, .6 * s); G.fill(); G.stroke(); ln(G, [[-4.3 * s, -1.0 * s], [lerp(-4.3, 2.1, 1) * s, -1.0 * s]], .1 * s, '#C9D3D6');
  const zx = lerp(-4.2, 2.0, open) * s; G.fillStyle = '#E9EEF0'; rr(G, zx - .15 * s, -1.2 * s, .5 * s, .9 * s, .1 * s); G.fill(); G.stroke();
  if (open > 0) { G.beginPath(); G.ellipse(lerp(-4.3, zx / s, .5) * s, -1.0 * s, Math.abs(zx / s + 4.3) * .5 * s, .45 * open * s, 0, 0, TAU); G.fillStyle = '#071B20'; G.fill(); if (glow) { G.save(); G.globalCompositeOperation = 'screen'; K.rays(G, lerp(-4.3, zx / s, .5) * s, -1.0 * s, YEL, .3 * glow, t, 9, 900); G.restore(); } }
  ln(G, [[-6.2 * s, -.2 * s], [6.2 * s, -.2 * s]], .08 * s, 'rgba(255,255,255,.15)'); G.restore();
}
// a house door seen from inside: hinge on the left; open 0..1; what is outside is drawn by out(G)
export function doorway(G, t, x, y, w, h, open, out) {
  G.fillStyle = '#F2D6A2'; G.fillRect(0, 0, W, H); G.fillStyle = '#E2BE82'; G.fillRect(0, y + h - 10, W, H); for (let i = 0; i < 12; i++) { G.fillStyle = 'rgba(120,80,40,.08)'; G.fillRect(0, y + h + 30 + i * 40, W, 3); }
  G.save(); G.beginPath(); G.rect(x, y, w, h); G.clip(); out(G); G.restore();
  G.fillStyle = '#8A5A34'; G.fillRect(x - 40, y - 40, w + 80, 40); G.fillRect(x - 40, y - 40, 40, h + 40); G.fillRect(x + w, y - 40, 40, h + 40);
  const dw = w * Math.cos(open * 1.3); G.beginPath(); G.moveTo(x, y); G.lineTo(x + dw, y + 30 * open); G.lineTo(x + dw, y + h - 30 * open); G.lineTo(x, y + h); G.closePath(); G.fillStyle = '#B9763A'; G.fill(); G.lineWidth = 6; G.strokeStyle = INK; G.stroke();
  if (dw > 60) { G.beginPath(); G.arc(x + dw - 50, y + h * .52, 14, 0, TAU); G.fillStyle = '#F2C14E'; G.fill(); G.stroke(); }
}
// the cork, alone, with nothing to slow it
export function cork(G, x, y, ang, s) { G.save(); G.translate(x, y); G.rotate(ang); G.beginPath(); G.arc(.2 * s, 0, .4 * s, -Math.PI / 2, Math.PI / 2); G.lineTo(-.1 * s, .38 * s); G.lineTo(-.1 * s, -.38 * s); G.closePath(); G.fillStyle = '#FFFFFF'; G.fill(); G.lineWidth = .1 * s; G.strokeStyle = INK; G.stroke(); G.fillStyle = '#1FA7A0'; G.fillRect(-.1 * s, -.36 * s, .18 * s, .72 * s); for (let i = 0; i < 8; i++) ln(G, [[-.1 * s, (-.3 + i * .085) * s], [-.22 * s, (-.3 + i * .085) * s]], .04 * s, INK); G.restore(); }
export function whiteboard(G, x, y, w, h, rows, t, t0s) { // rows: [text, colour]; each appears at t0s[i]
  rr(G, x - 14, y - 14, w + 28, h + 28, 16); G.fillStyle = '#C9D3D6'; G.fill(); G.lineWidth = 6; G.strokeStyle = INK; G.stroke(); G.fillStyle = '#FBFBF6'; G.fillRect(x, y, w, h);
  rows.forEach(([s, c, px = 64], i) => { const k = seg(t, t0s[i], t0s[i] + .3); if (k <= 0) return; G.save(); G.beginPath(); G.rect(x, y, 40 + (w - 40) * k, h); G.clip(); G.font = font(px, 900); G.fillStyle = c; G.textAlign = 'left'; G.fillText(s, x + 50, y + 100 + i * (px * 1.4)); G.restore(); });
}
export function scoreboard(G, x, y, a, b, sub, k = 1) { if (k <= 0) return; G.save(); G.translate(x, y); const z = back(Math.min(1, k), 1.4); G.scale(z, z); rr(G, -300, -90, 600, 180, 24); G.fillStyle = INK; G.fill(); G.lineWidth = 8; G.strokeStyle = '#FFF8E4'; G.stroke(); text(`${a} – ${b}`, 0, 40, 110, '#FFF8E4'); if (sub) text(sub, 0, -48, 30, '#9BD6CE', { w: 800 }); G.restore(); }

// ---------- a rally, seen from the side: Jerry left, Bạn sân right ----------
// period = seconds for a there-and-back; t0 = Jerry's first contact; arc = px the shuttle rises; n = feathers
export function rally(G, t, P, { t0 = 0, period = 2.6, jx = 560, bx = 1400, y = 880, h = 330, arc = 300, n = 16, glow = 0, exJ = EX.focus, exB = EX.focus, glove = null, stop = 1e9, extra = null } = {}) {
  const half = period / 2, CJ = sweet(jx, y, h, OVER, false), CB = sweet(bx, y, h, OVER, true), q = (t - t0) / half, i = Math.floor(q), u = q - i;
  const own = (t1) => { const k = Math.round((t - t1) / period), d = t - (t1 + k * period); return d > -.75 && d < .52 ? stroke(d) : READY; };
  for (const [who, x, flip, p, ex] of [['jerry', jx, false, t < stop ? own(t0) : READY, exJ], ['ban', bx, true, t < stop ? own(t0 + half) : READY, exB]]) { shadow(G, x, y, h * .22, P.shade, .45); fig(who, x, y, h, p, ex, { flip, glove: who === 'jerry' ? glove : null }, { ...L(P), rimW: 5, shA: .4 }); }
  if (t < t0 || t >= stop) return null; const [A, B] = i % 2 ? [CB, CJ] : [CJ, CB], X = lerp(A[0], B[0], u), Y = lerp(A[1], B[1], u) - arc * Math.sin(Math.PI * u), dx = B[0] - A[0], dy = B[1] - A[1] - arc * Math.PI * Math.cos(Math.PI * u);
  (extra || shuttle)(G, X, Y, Math.atan2(dy, dx), h / 13, { glow, n }); return [X, Y];
}

// ---------- shared by every chapter ----------
export const NIGHT = pal(1), DAY = pal(0);
// the court seen from the side; crowd: people behind the rail (only once the world is watching)
export function court(G, t, { P = NIGHT, k = 1, cx = 0, hy = 600, z = .6, up = 0, phones = .45, mouth = 0, people = true, beams = .7 } = {}) {
  gymSide(G, P, cx, hy, z, { t, k, net: 0, beams }); if (people) { crowd(G, P, hy - 40 * z / .6, 26 * z / .6, 34, 2, t, { k, up, phones, rim: P.rim, mouth }); rail(G, hy + 40 * z / .6); }
}
// a feather falling under a lamp from x0,y0 at t0, landing on y1 after dur s
export function fall(G, t, t0, x0, y0, y1, dur, s, glow = .7) { if (t < t0) return 0; const u = clamp((t - t0) / dur), e = 1 - Math.pow(1 - u, 1.6), x = x0 + 60 * Math.sin(u * 7) * (1 - u * .7), y = lerp(y0, y1, e), a = .4 + .9 * Math.sin(u * 7 + .5) * (1 - u); feather(G, x, y, u < 1 ? a : .06, s, { glow }); return u; }
export const feathers = (t, t0, n, hot = 1) => K.chip('LÔNG CÒN LẠI', String(n), '', seg(t, t0, t0 + .25), hot);

// ---------- the street (from "Nếu mỗi điểm thua…") ----------
export const TNIGHT = { a: '#071B2B', b: '#12505C', c: '#2E6E70', h: ['#17505B', '#0F3A46'], w: ['#2C7480', '#F2B45A'] };
export const TDAY = { a: '#F0A95E', b: '#FBD894', c: '#FFF0C8', h: ['#E7B176', '#C9854F'], w: ['#FFE9B8', '#FFF6DA'] };
export function town(G, T, cx, base, t, z = 1) { // sky and two rows of tube houses; base = street level
  const s = G.createLinearGradient(0, 0, 0, base); s.addColorStop(0, T.a); s.addColorStop(.7, T.b); s.addColorStop(1, T.c); G.fillStyle = s; G.fillRect(-60, -60, W + 120, base + 80); if (T === TNIGHT) { for (let i = 0; i < 40; i++) { G.globalAlpha = .3 + .5 * vnoise(t * 2 + i); G.fillStyle = '#FFF6DA'; G.beginPath(); G.arc(hash(i) * W, hash(i * 3 + 1) * base * .5, 2, 0, TAU); G.fill(); } G.globalAlpha = 1; }
  [[.35, 130, 330, 300], [.7, 180, 240, 330]].forEach(([par, bw, h0, hv], li) => { const off = cx * par; bw *= z; for (let i = Math.floor(off / bw) - 1; i < (off + W) / bw + 1; i++) { const hh = (h0 + hv * hash(i * 13 + li * 5)) * z, x = i * bw - off, w = bw - 6, y = base - hh - (li ? 0 : 60 * z); G.fillStyle = T.h[li]; G.fillRect(x, y, w, hh + 200); if (hash(i * 5 + li) > .5) { G.fillRect(x + w * .2, y - 30 * z, w * .36, 20 * z); G.fillRect(x + w * .26, y - 12 * z, 5, 14 * z); } else G.fillRect(x + w * .7, y - 54 * z, 4, 56 * z); for (let r = 0; r < 9; r++) for (let c = 0; c < 2; c++) if (hash(i * 31 + r * 7 + c * 3 + li) > .42 && 26 + r * 62 < hh / z - 20) { G.fillStyle = T.w[li]; G.globalAlpha = .35 + .55 * hash(i + r * 3 + c); G.fillRect(x + w * (.16 + c * .4), y + (26 + r * 62) * z, w * .26, 32 * z); } G.globalAlpha = 1; } });
}
export function bike(G, x, y, s, t, col = '#D8432F', spin = 0, o = {}) { // a plain scooter, no badge
  G.save(); G.translate(x, y); G.rotate(o.rot || 0); G.scale(s, s); const ol = .06; for (const wx of [-1.55, 1.6]) { G.beginPath(); G.arc(wx, -.62, .62, 0, TAU); blob(G, '#2A2A30', ol); G.beginPath(); G.arc(wx, -.62, .34, 0, TAU); G.fillStyle = '#C9D3D6'; G.fill(); for (let i = 0; i < 3; i++) { const a = spin + i * TAU / 3; ln(G, [[wx, -.62], [wx + Math.cos(a) * .5, -.62 + Math.sin(a) * .5]], .07, '#2A2A30'); } }
  ln(G, [[1.6, -.62], [1.15, -2.5]], .26); ln(G, [[1.6, -.62], [1.15, -2.5]], .14, '#C9D3D6'); G.beginPath(); G.moveTo(-2.2, -1.5); G.quadraticCurveTo(-1.6, -2.0, -.4, -1.75); G.lineTo(.25, -.95); G.lineTo(.8, -.95); G.lineTo(1.05, -2.2); G.lineTo(1.42, -2.1); G.quadraticCurveTo(1.5, -1.2, .95, -.6); G.lineTo(-.6, -.55); G.quadraticCurveTo(-1.2, -1.2, -2.2, -1.15); G.closePath(); blob(G, col, ol); rr(G, -1.95, -2.02, 1.7, .34, .16); blob(G, '#2A2A30', ol); G.beginPath(); G.arc(1.42, -2.28, .22, 0, TAU); blob(G, '#FFF3C4', ol); ln(G, [[1.12, -2.5], [.8, -2.85]], .16); ln(G, [[-1.5, -.45], [-2.35, -.5]], .2, '#8E9AA0'); G.restore();
}
// ---------- poses shared by chapters ----------
export const WALK = ph => ({ ...K.STAND, hip: [0, -4.1 - .1 * Math.abs(Math.cos(ph))], lean: .06, hn: [-.5 + .9 * Math.sin(ph), -3.8], hf: [1.0 - .9 * Math.sin(ph), -3.9], fn: [Math.sin(ph) * 1.3, -Math.max(0, Math.cos(ph)) * .7], ff: [-Math.sin(ph) * 1.3, -Math.max(0, -Math.cos(ph)) * .7], tn: .3 * Math.max(0, Math.cos(ph)), tf: .3 * Math.max(0, -Math.cos(ph)) });
export const CALL = { ...K.STAND, hd: .05, hf: [-.85, -8.35], ef: -1, hn: [-.4, -3.7] };   // phone in the far hand, behind the head: the face stays clear   // phone at the ear (near hand)
export const HOLD = { ...K.STAND, hn: [1.9, -6.0], en: 1, hf: [2.2, -6.1], ef: 1 };   // both hands out in front, at chest height
// a room: wall, skirting, floor; light = window glow on the wall
export function room(G, t, { wall = '#2B5560', floor = '#1A3A40', win = 0, light = '#9BF0E2' } = {}) {
  G.fillStyle = wall; G.fillRect(0, 0, W, H); G.fillStyle = floor; G.fillRect(0, 820, W, H); G.fillStyle = 'rgba(0,0,0,.25)'; G.fillRect(0, 812, W, 14);
  if (win) { G.fillStyle = K.rgba(light, .25 * win); rr(G, 1250, 150, 420, 420, 20); G.fill(); G.strokeStyle = 'rgba(0,0,0,.35)'; G.lineWidth = 14; G.stroke(); G.beginPath(); G.moveTo(1460, 150); G.lineTo(1460, 570); G.moveTo(1250, 360); G.lineTo(1670, 360); G.stroke(); }
}
export const callPhone = (G, x, y, h, flip) => { const u = h / 10, hx = x + (flip ? .85 : -.85) * u, hy = y - 8.35 * u; phone(G, hx, hy - .2 * u, u * .32, flip ? .25 : -.25, (P, w, hh) => { P.fillStyle = '#0E2F38'; P.fillRect(0, 0, w, hh); }); };
export function counter(G, x, y, lab, num, k = 1, z = 1) { if (k <= 0) return; G.save(); G.translate(x, y); const s = back(Math.min(1, k), 1.5) * z; G.scale(s, s); rr(G, -230, -110, 460, 220, 26); G.fillStyle = INK; G.fill(); G.lineWidth = 8; G.strokeStyle = '#FFF8E4'; G.stroke(); text(lab, 0, -52, 36, '#9BD6CE', { w: 800 }); text(String(num), 0, 72, 120, '#FFF8E4'); G.restore(); }
