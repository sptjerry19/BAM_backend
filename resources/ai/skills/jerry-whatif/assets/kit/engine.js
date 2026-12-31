// Drawing kit for "Nếu như…": the channel's cast as jointed 3/4 figures, shuttle, racket, gym, light.
import { clamp, lerp, seg, ss, eo, ei, eio, back, mulberry, hash, vnoise, TAU } from '/core/lib.js';
// The canvas in index.html sets the format: 1080×1920 (9:16, TikTok) or 1920×1080 (16:9, YouTube).
const CV = document.getElementById('c');
export const W = CV.width, H = CV.height, WIDE = W > H, INK = '#17181F', YEL = '#FFDB3A';

// ---------- colour ----------
const hex = h => [1, 3, 5].map(i => parseInt(h.slice(i, i + 2), 16));
export const mixc = (a, b, k) => { const A = hex(a), B = hex(b); return '#' + A.map((v, i) => Math.round(lerp(v, B[i], clamp(k))).toString(16).padStart(2, '0')).join(''); };
export const rgba = (h, a) => { const c = hex(h); return `rgba(${c[0]},${c[1]},${c[2]},${a})`; };
const DAY = { wallT: '#E9A95A', wallB: '#F8D79A', win: '#FFF6DA', winB: '#FFE3A0', frame: '#B9763A', dado: '#A85E33', dadoD: '#874524', floor: '#4FA077', floorD: '#2F7A5B', line: '#FFF8E4', post: '#4A3428', net: '#FFF8E4', shade: '#7A3E1E', rim: '#FFF3C4', beam: '#FFE9AE' };
const NIT = { wallT: '#081A22', wallB: '#12404A', win: '#2E7C86', winB: '#1B5A66', frame: '#0A252E', dado: '#0C2A34', dadoD: '#071C24', floor: '#15564F', floorD: '#0A3035', line: '#8FC9BF', post: '#06141A', net: '#9ED2C8', shade: '#04151C', rim: '#9BF0E2', beam: '#6FD6CC' };
// k = 0: the sunny gym, air brakes on. k = 1: no brakes.
export const pal = k => { const o = {}; for (const n in DAY) o[n] = mixc(DAY[n], NIT[n], k); return o; };

// ---------- layers ----------
const mk = () => { const c = document.createElement('canvas'); c.width = W; c.height = H; return c.getContext('2d'); };
const LA = mk(), LB = mk();
// draw something, then give it one core shadow and one rim light taken from its own silhouette
export function lit(g, draw, { rim, rimW = 7, shade, shA = .32, dir = [1, -.6], shW = 34, blur = 0, alpha = 1, flat = null } = {}) {
  LA.setTransform(1, 0, 0, 1, 0, 0); LA.globalCompositeOperation = 'source-over'; LA.globalAlpha = 1; LA.clearRect(0, 0, W, H); LA.save(); draw(LA); LA.restore();
  const strip = (dx, dy, col, a, mode) => {
    LB.setTransform(1, 0, 0, 1, 0, 0); LB.globalCompositeOperation = 'source-over'; LB.globalAlpha = 1; LB.clearRect(0, 0, W, H);
    LB.drawImage(LA.canvas, 0, 0); LB.globalCompositeOperation = 'destination-out'; LB.drawImage(LA.canvas, dx, dy);
    LB.globalCompositeOperation = 'source-over'; if (dx > 0) LB.clearRect(0, 0, dx + 1, H); else LB.clearRect(W + dx - 1, 0, 1 - dx, H); if (dy > 0) LB.clearRect(0, 0, W, dy + 1); else LB.clearRect(0, H + dy - 1, W, 1 - dy);
    LB.globalCompositeOperation = 'source-in'; LB.fillStyle = col; LB.fillRect(0, 0, W, H);
    LA.setTransform(1, 0, 0, 1, 0, 0); LA.globalCompositeOperation = mode; LA.globalAlpha = a; LA.drawImage(LB.canvas, 0, 0); LA.globalAlpha = 1;
  };
  if (flat) { LA.setTransform(1, 0, 0, 1, 0, 0); LA.globalCompositeOperation = 'source-atop'; LA.fillStyle = flat; LA.fillRect(0, 0, W, H); }
  const n = Math.hypot(...dir), ux = dir[0] / n, uy = dir[1] / n; // dir points to the light
  if (shade) strip(ux * shW, uy * shW, shade, shA, 'source-atop');
  if (rim) strip(-ux * rimW, -uy * rimW, rim, .95, 'source-atop');
  g.save(); g.setTransform(1, 0, 0, 1, 0, 0); g.globalAlpha = alpha; if (blur) g.filter = `blur(${blur}px)`; g.drawImage(LA.canvas, 0, 0); g.restore();
}

// ---------- primitives (current units) ----------
const path = (g, pts) => { g.beginPath(); pts.forEach((p, i) => i ? g.lineTo(p[0], p[1]) : g.moveTo(p[0], p[1])); };
function tube(g, pts, w, fill, ol) { g.lineCap = 'round'; g.lineJoin = 'round'; path(g, pts); g.strokeStyle = INK; g.lineWidth = w + 2 * ol; g.stroke(); path(g, pts); g.strokeStyle = fill; g.lineWidth = w; g.stroke(); }
function blob(g, fill, ol) { g.fillStyle = fill; g.fill(); g.strokeStyle = INK; g.lineWidth = ol * 2; g.lineJoin = 'round'; g.stroke(); g.fill(); }
const ln = (g, pts, w, col = INK) => { g.lineCap = 'round'; g.lineJoin = 'round'; path(g, pts); g.strokeStyle = col; g.lineWidth = w; g.stroke(); };
export const rr = (g, x, y, w, h, r) => { g.beginPath(); g.roundRect(x, y, w, h, r); };

// ---------- shuttle: cork leads, ang = direction of travel (rad, 0 = right) ----------
export function shuttlePath(g, s) { // silhouette, cork at +x
  g.beginPath(); g.moveTo(.1 * s, -.34 * s); g.lineTo(-1.75 * s, -.98 * s);
  for (let i = 0; i < 6; i++) { const y0 = -.98 + i * 1.96 / 6, y1 = y0 + 1.96 / 6; g.quadraticCurveTo(-2.12 * s, (y0 + y1) / 2 * s, -1.78 * s, y1 * s); }
  g.lineTo(.1 * s, .34 * s); g.lineTo(.3 * s, .36 * s); g.arc(.3 * s, 0, .36 * s, Math.PI / 2, -Math.PI / 2, true); g.closePath();
}
export function shuttle(g, x, y, ang, s, { glow = 0, spin = 0, ol = .07, n = 16 } = {}) { // n = feathers left of 16
  g.save(); g.translate(x, y); g.rotate(ang);
  if (glow) { const r = s * 4.2, gr = g.createRadialGradient(-.5 * s, 0, 0, -.5 * s, 0, r); gr.addColorStop(0, rgba(YEL, .55 * glow)); gr.addColorStop(1, rgba(YEL, 0)); g.fillStyle = gr; g.fillRect(-r * 1.2, -r, r * 2.4, r * 2); }
  const nf = 8, f = [];
  for (let i = 0; i < nf; i++) { const a = (i + .5) / nf * Math.PI + spin % (Math.PI / nf); f.push(-Math.cos(a)); }
  const main = glow ? mixc('#FFFDF4', '#FFE96B', glow) : '#FFFDF4', dk = glow ? mixc('#E5DBC5', '#F2B91F', glow) : '#E2D6BC';
  // far side of the skirt, seen between the feathers
  if (n >= 11) { g.beginPath(); g.moveTo(0, -.3 * s); g.lineTo(-1.55 * s, -.84 * s); g.lineTo(-1.55 * s, .84 * s); g.lineTo(0, .3 * s); g.closePath(); g.fillStyle = dk; g.fill(); g.strokeStyle = INK; g.lineWidth = ol * 2 * s; g.lineJoin = 'round'; g.stroke(); g.fill(); }
  const gone = [3, 6, 1, 4, 7, 0, 5, 2].slice(0, 8 - Math.ceil(n / 2)), order = f.map((v, i) => [v, i]).sort((a, b) => Math.abs(b[0]) - Math.abs(a[0]));
  for (const [v, fi] of order) { if (gone.includes(fi)) continue; // one feather: bare shaft, then a vane with a rounded tip
    const y0 = v * .3, y1 = v * .98, w = .2 * Math.sqrt(1 - v * v * .75) + .06, at = (q, o) => [(-.05 - q * 1.75) * s, (lerp(y0, y1, q) + o) * s];
    ln(g, [at(0, 0), at(.5, 0)], .06 * s, INK);
    const a = at(.36, -w * .35), b = at(.92, -w), c = at(1.1, 0), d = at(.92, w), e = at(.36, w * .35);
    g.beginPath(); g.moveTo(...a); g.lineTo(...b); g.quadraticCurveTo(c[0], c[1] - w * s * .7, c[0], c[1]); g.quadraticCurveTo(c[0], c[1] + w * s * .7, ...d); g.lineTo(...e); g.closePath();
    g.fillStyle = main; g.fill(); g.strokeStyle = INK; g.lineWidth = ol * .8 * s; g.stroke(); ln(g, [at(.36, 0), at(1.02, 0)], .035 * s, 'rgba(60,50,40,.55)');
  }
  if (n > 0) for (const q of [.16, .3]) { const yy = lerp(.3, .98, q); g.beginPath(); g.ellipse((-.05 - q * 1.75) * s, 0, .07 * s, yy * s, 0, -Math.PI / 2, Math.PI / 2); g.strokeStyle = INK; g.lineWidth = .05 * s; g.stroke(); }
  g.beginPath(); g.moveTo(-.02 * s, -.36 * s); g.lineTo(.2 * s, -.38 * s); g.arc(.2 * s, 0, .38 * s, -Math.PI / 2, Math.PI / 2); g.lineTo(-.02 * s, .36 * s); g.closePath(); g.fillStyle = '#FFFFFF'; g.strokeStyle = INK; g.lineWidth = ol * 2 * s; g.stroke(); g.fill();
  g.fillStyle = '#1FA7A0'; g.fillRect(-.02 * s, -.355 * s, .15 * s, .71 * s);
  g.restore();
}
// one loose feather: quill at x,y, ang = where the tip points, about 2 s long
export function feather(g, x, y, ang, s, { ol = .07, glow = 0 } = {}) {
  g.save(); g.translate(x, y); g.rotate(ang);
  if (glow) { const r = s * 2.4, gr = g.createRadialGradient(s, 0, 0, s, 0, r); gr.addColorStop(0, rgba(YEL, .5 * glow)); gr.addColorStop(1, rgba(YEL, 0)); g.fillStyle = gr; g.fillRect(s - r, -r, 2 * r, 2 * r); }
  const w = .34, at = (q, o) => [q * 2 * s, o * s]; ln(g, [at(-.05, 0), at(.5, 0)], .1 * s, INK); ln(g, [at(-.05, 0), at(.5, 0)], .05 * s, '#F4EEDD');
  const a = at(.36, -w * .35), b = at(.92, -w), c = at(1.1, 0), d = at(.92, w), e = at(.36, w * .35);
  g.beginPath(); g.moveTo(...a); g.lineTo(...b); g.quadraticCurveTo(c[0], c[1] - w * s * .7, c[0], c[1]); g.quadraticCurveTo(c[0], c[1] + w * s * .7, ...d); g.lineTo(...e); g.closePath();
  g.fillStyle = glow ? mixc('#FFFDF4', '#FFE96B', glow) : '#FFFDF4'; g.fill(); g.save(); g.clip(); for (let i = 0; i < 14; i++) { const q = .38 + i * .05; for (const sg of [-1, 1]) ln(g, [at(q, 0), at(q + .09, sg * w)], .018 * s, 'rgba(120,105,80,.45)'); } g.restore(); g.strokeStyle = INK; g.lineWidth = ol * .9 * s; g.lineJoin = 'round'; g.stroke(); ln(g, [at(.36, 0), at(1.04, 0)], .045 * s, 'rgba(60,50,40,.6)');
  g.restore();
}
// wind that clings to the shuttle: the brake. k 0..1 presence, off 0..1 = torn away
export function wind(g, x, y, ang, s, t, k, off = 0, col = '#FFFFFF') {
  if (k <= 0) return; g.save(); g.translate(x, y); g.rotate(ang); g.lineCap = 'round';
  for (let i = 0; i < 9; i++) {
    const v = (i - 4) / 4, sg = v < 0 ? -1 : 1, a = Math.abs(v), ph = (t * 1.9 + hash(i + 3)) % 1, o = off * (3 + 5 * hash(i * 7 + 1));
    g.beginPath();
    for (let j = 0; j <= 26; j++) { const q = j / 26, px = lerp(1.5, -4.6, q), bulge = Math.exp(-Math.pow((px + 1.3) / 1.5, 2)), py = sg * (a * .55 + bulge * (.85 + a * .55) + .13 * Math.sin(q * 9 - t * 9 + i) * q * 1.6); const X = (px - o * 1.4) * s, Y = (py + sg * o * .9 + (a < .1 ? -.2 : 0)) * s; j ? g.lineTo(X, Y) : g.moveTo(X, Y); }
    g.setLineDash([s * 2.1, s * .8, s * .5, s * .7]); g.lineDashOffset = -ph * s * 4.1; g.strokeStyle = col; g.globalAlpha = k * (1 - off) * (.85 - a * .3); g.lineWidth = s * .075; g.stroke();
  }
  g.restore();
}
// hole in the exact shape of a shuttle, cracks, and the day behind it
export function hole(g, x, y, ang, s, k = 1, light = '#FFF7D6', seed = 1, crack = INK) {
  if (k <= 0) return; g.save(); g.translate(x, y); g.rotate(ang); g.scale(k, k);
  const R = mulberry(seed * 91 + 7); g.lineCap = 'round';
  for (let i = 0; i < 9; i++) { let a = i / 9 * TAU + R() * .5, px = -.8 * s + Math.cos(a) * s * 1.0, py = Math.sin(a) * s * .85; const pts = [[px, py]]; for (let j = 0; j < 3; j++) { a += (R() - .5) * 1.1; const d = s * (.22 + R() * .34); px += Math.cos(a) * d; py += Math.sin(a) * d; pts.push([px, py]); } ln(g, pts, s * .055, crack); }
  shuttlePath(g, s * 1.1); g.strokeStyle = crack; g.lineWidth = s * .2; g.lineJoin = 'round'; g.stroke(); shuttlePath(g, s * 1.1); g.fillStyle = light; g.fill();
  g.restore();
}
export function beam(g, x, y, ang, w0, w1, len, col, a) {
  if (a <= 0) return; g.save(); g.globalCompositeOperation = 'screen'; g.translate(x, y); g.rotate(ang); const gr = g.createLinearGradient(0, 0, len, 0); gr.addColorStop(0, rgba(col, a)); gr.addColorStop(1, rgba(col, 0)); g.fillStyle = gr; g.beginPath(); g.moveTo(0, -w0); g.lineTo(len, -w1); g.lineTo(len, w1); g.lineTo(0, w0); g.closePath(); g.fill(); g.restore();
}

// ---------- racket: hand at 0,0, ang from up (cw+), units ----------
export function racket(g, x, y, ang, accent, ol, { hole: hk = 0, face = 1 } = {}) {
  g.save(); g.translate(x, y); g.rotate(ang);
  tube(g, [[0, -.6], [0, -1.95]], .12, '#3B3F4A', ol * .8); tube(g, [[0, .5], [0, -.62]], .27, '#F3EEE2', ol);
  for (let i = 0; i < 4; i++) ln(g, [[-.12, .3 - i * .24], [.12, .2 - i * .24]], .035, 'rgba(60,50,40,.5)');
  tube(g, [[0, -1.9], [-.2 * face, -2.12]], .1, '#3B3F4A', ol * .7); tube(g, [[0, -1.9], [.2 * face, -2.12]], .1, '#3B3F4A', ol * .7);
  const rx = .82 * face, ry = 1.08, cy = -3.06; g.save(); g.beginPath(); g.ellipse(0, cy, rx, ry, 0, 0, TAU); g.clip();
  if (hk > 0) { g.beginPath(); g.rect(-2, cy - 2, 4, 4); const R = mulberry(5); for (let i = 0; i <= 18; i++) { const a = -i / 18 * TAU, r = .5 * hk * (1 + .3 * (R() - .5) * (i % 18 ? 1 : 0)); g[i ? 'lineTo' : 'moveTo'](Math.cos(a) * r * face, cy + Math.sin(a) * r * 1.1); } g.clip('evenodd'); }
  g.fillStyle = 'rgba(255,255,255,.16)'; g.fillRect(-1, cy - 1.2, 2, 2.4); g.strokeStyle = 'rgba(255,255,255,.92)'; g.lineWidth = .035; g.beginPath();
  for (let i = -5; i <= 5; i++) { g.moveTo(i * .15 * face, cy - 1.2); g.lineTo(i * .15 * face, cy + 1.2); } for (let j = -7; j <= 7; j++) { g.moveTo(-1, cy + j * .15); g.lineTo(1, cy + j * .15); } g.stroke(); g.restore();
  if (hk > 0) { const R = mulberry(9); for (let i = 0; i < 13; i++) { const a = i / 13 * TAU, r = .5 * hk; const p = [Math.cos(a) * r * face, cy + Math.sin(a) * r * 1.1]; ln(g, [p, [p[0] * (.72 + R() * .1) + (R() - .5) * .12, cy + (p[1] - cy) * .74 + .1 * R()]], .035, '#fff'); } }
  g.beginPath(); g.ellipse(0, cy, rx, ry, 0, 0, TAU); g.strokeStyle = INK; g.lineWidth = .17 + 2 * ol * .9; g.stroke(); g.strokeStyle = '#3B3F4A'; g.lineWidth = .17; g.stroke();
  g.beginPath(); g.ellipse(0, cy, rx, ry, 0, 3.7, 5.2); g.strokeStyle = accent; g.lineWidth = .17; g.stroke();
  g.restore();
}

// ---------- cast (channel designs: colours, hair, glasses) ----------
export const CAST = {
  jerry: { shirt: '#1FA7A0', shirtD: '#137C77', shorts: '#2A2A30', hair: '#1D1B22', skin: '#FBD3B8', skinD: '#EDB08F', glasses: 1, accent: '#1FA7A0', hs: 'j' },
  ban: { shirt: '#F4A056', shirtD: '#D9803A', shorts: '#2B3A67', hair: '#573A2C', skin: '#F8CBA6', skinD: '#E2A47C', glasses: 0, accent: '#F4A056', hs: 'b' },
  khach: { shirt: '#C9D3D6', shirtD: '#9AA9AE', shorts: '#4B5560', hair: '#8E8B88', skin: '#EDBB92', skinD: '#D59A6E', glasses: 0, accent: '#fff', hs: 'k' },
  ba: { shirt: '#8A5AA8', shirtD: '#6B4285', shorts: '#2A2A30', hair: '#B9B4B0', skin: '#EDBB92', skinD: '#D59A6E', glasses: 0, accent: '#F2C14E', hs: 'u' }, // bà trà đá
  be: { shirt: '#E8536A', shirtD: '#C23A52', shorts: '#2B4A67', hair: '#2A211E', skin: '#F8CBA6', skinD: '#E2A47C', glasses: 0, accent: '#E8536A', hs: 'c', cap: '#4F9BD8' }, // đứa nhỏ xin đánh ké
  bv: { shirt: '#5B7FA6', shirtD: '#456489', shorts: '#2B3140', hair: '#2A2A30', skin: '#E6B088', skinD: '#CB9068', glasses: 0, accent: '#FFFFFF', hs: 'c', cap: '#33475F' }, // chú giữ xe
  tt: { shirt: '#F4EFE2', shirtD: '#D5CCB8', shorts: '#2A2A30', hair: '#3A2A22', skin: '#F3C49E', skinD: '#DBA077', glasses: 0, accent: '#D8432F', hs: 'b' }, // trọng tài biên
};
// expression: brow raise b0 b1 (+up), tilt bt (+worried −cocky), lids 0 open..1 shut, mouth name, look
export const EX = {
  calm: { b: 0, bt: 0, lid: .12, m: 'flat', look: [.2, 0] }, cocky: { b: .12, bt: -.5, lid: .3, m: 'smirk', look: [.5, 0] }, focus: { b: -.08, bt: -.8, lid: .18, m: 'flat', look: [.6, -.1] },
  shock: { b: .42, bt: .25, lid: 0, m: 'o', look: [0, 0], tiny: 1 }, dead: { b: .05, bt: .25, lid: .42, m: 'flat', look: [0, .1] }, worry: { b: .18, bt: .9, lid: .1, m: 'wavy', look: [.2, .4] },
  yell: { b: -.1, bt: -1, lid: .15, m: 'yell', look: [.5, 0] }, smile: { b: .2, bt: 0, lid: .1, m: 'smile', look: [.4, 0] }, joy: { b: .28, bt: 0, lid: 1, m: 'big', look: [0, 0] }, sad: { b: .05, bt: .9, lid: .38, m: 'frown', look: [.1, .7] },
};
export const mixEx = (a, b, k) => k <= 0 ? a : k >= 1 ? b : { ...(k < .5 ? a : b), b: lerp(a.b, b.b, k), bt: lerp(a.bt, b.bt, k), lid: lerp(a.lid, b.lid, k), look: [lerp(a.look[0], b.look[0], k), lerp(a.look[1], b.look[1], k)] };

// 3/4 head facing right; centre 0,0; about 2.9 wide × 3.1 tall
export function head(g, c, ex, ol, { blow = 0, askew = 0, t = 0, noodle = 0 } = {}) {
  const lw = ol * 1.5;
  if (c.hs === 'j' && blow) for (let i = 0; i < 6; i++) { const y = -1.5 + i * .42, w = Math.sin(t * 22 + i) * .05 * blow; g.beginPath(); g.moveTo(-.9, y - .25); g.lineTo(-1.7 - blow * (1.0 - i * .06), y - .35 * blow + w); g.lineTo(-.9, y + .35); g.closePath(); blob(g, c.hair, ol); }
  g.beginPath(); g.moveTo(-1.28, -.3); g.bezierCurveTo(-1.35, -1.75, 1.3, -1.8, 1.34, -.35); g.bezierCurveTo(1.43, .2, 1.4, .72, 1.14, 1.06); g.bezierCurveTo(.8, 1.5, -.1, 1.5, -.6, 1.2); g.bezierCurveTo(-1.1, .95, -1.3, .4, -1.28, -.3); g.closePath(); blob(g, c.skin, ol);
  g.beginPath(); g.ellipse(.16, .78, .3, .17, 0, 0, TAU); g.fillStyle = rgba('#F08A72', .33); g.fill();
  // eyes
  const ey = .08, E = [[.2, .46], [1.0, .3]];
  for (const [i, [cx, hw]] of E.entries()) {
    const hh = c.glasses ? .4 : .42, op = 1 - ex.lid;
    g.save();
    if (c.glasses) { g.translate(.6, ey); g.rotate(askew); g.translate(-.6, -ey); }
    const lens = () => c.glasses ? rr(g, cx - hw, ey - hh, hw * 2, hh * 2, .17) : (g.beginPath(), g.ellipse(cx, ey, hw * .8, hh, 0, 0, TAU));
    if (ex.lid >= .98) { if (c.glasses) { lens(); g.fillStyle = '#fff'; g.fill(); g.strokeStyle = INK; g.lineWidth = .13; g.stroke(); } g.beginPath(); g.moveTo(cx - hw * .62, ey + .12); g.quadraticCurveTo(cx, ey - .34, cx + hw * .62, ey + .12); g.strokeStyle = INK; g.lineWidth = lw * 1.25; g.lineCap = 'round'; g.stroke(); g.restore(); continue; }
    lens(); g.fillStyle = '#fff'; g.fill(); g.save(); lens(); g.clip();
    const pr = ex.tiny ? .085 : .15; g.beginPath(); g.ellipse(cx + ex.look[0] * hw * .42, ey + .02 + ex.look[1] * .2, pr * (i ? .8 : 1), pr * 1.35, 0, 0, TAU); g.fillStyle = INK; g.fill();
    if (!ex.tiny) { g.beginPath(); g.arc(cx + ex.look[0] * hw * .42 + .04, ey - .06 + ex.look[1] * .2, .045, 0, TAU); g.fillStyle = '#fff'; g.fill(); }
    if (ex.lid > .02) { const yy = ey - hh + ex.lid * hh * 2; g.fillStyle = c.skinD; g.fillRect(cx - hw, ey - hh - .1, hw * 2, yy - ey + hh + .1); ln(g, [[cx - hw, yy], [cx + hw, yy + .02]], lw); }
    g.restore(); lens(); g.strokeStyle = INK; g.lineWidth = c.glasses ? .13 : lw; g.stroke();
    if (c.glasses && ex.glint) { g.save(); lens(); g.clip(); const gx = lerp(-1, 1.2, ex.glint); g.beginPath(); g.moveTo(cx + gx - .2, -.5); g.lineTo(cx + gx + .12, -.5); g.lineTo(cx + gx - .16, .7); g.lineTo(cx + gx - .48, .7); g.fillStyle = 'rgba(255,255,255,.95)'; g.fill(); g.restore(); }
    g.restore();
  }
  if (c.glasses) { g.save(); g.translate(.6, ey); g.rotate(askew); g.translate(-.6, -ey); ln(g, [[.64, ey - .06], [.72, ey - .06]], .1); ln(g, [[-.26, ey - .1], [-.78, ey - .02]], .11); g.restore(); }
  ln(g, [[.74, .42], [.86, .56], [.7, .62]], lw * .9, c.skinD);
  // mouth
  const mx = .6, my = .95; g.lineCap = 'round';
  const mouth = { flat: () => ln(g, [[mx - .2, my], [mx + .2, my]], lw), smirk: () => { g.beginPath(); g.moveTo(mx - .28, my + .02); g.quadraticCurveTo(mx + .12, my + .2, mx + .36, my - .16); g.strokeStyle = INK; g.lineWidth = lw; g.stroke(); }, smile: () => { g.beginPath(); g.moveTo(mx - .32, my - .06); g.quadraticCurveTo(mx + .02, my + .3, mx + .32, my - .08); g.strokeStyle = INK; g.lineWidth = lw; g.stroke(); },
    o: () => { g.beginPath(); g.ellipse(mx, my + .04, .13, .18, 0, 0, TAU); blob(g, '#7A2E3A', ol * .7); }, wavy: () => ln(g, [[mx - .3, my], [mx - .15, my + .08], [mx, my - .03], [mx + .15, my + .08], [mx + .3, my]], lw), frown: () => { g.beginPath(); g.moveTo(mx - .24, my + .12); g.quadraticCurveTo(mx, my - .14, mx + .26, my + .1); g.strokeStyle = INK; g.lineWidth = lw; g.stroke(); },
    big: () => { g.beginPath(); g.moveTo(mx - .42, my - .14); g.quadraticCurveTo(mx, my + .72, mx + .4, my - .16); g.closePath(); blob(g, '#7A2E3A', ol * .8); }, yell: () => { g.beginPath(); g.ellipse(mx, my + .02, .3, .25, 0, 0, TAU); blob(g, '#7A2E3A', ol * .8); g.fillStyle = '#fff'; g.fillRect(mx - .2, my - .2, .4, .09); } };
  mouth[ex.m]();
  // ear, hair
  g.beginPath(); g.ellipse(-.72, .22, .25, .33, -.1, 0, TAU); blob(g, c.skin, ol * .85); ln(g, [[-.78, .12], [-.66, .24], [-.74, .36]], lw * .6, c.skinD);
  g.beginPath();
  if (c.hs === 'j') { g.moveTo(1.34, -.5); g.bezierCurveTo(1.5, -1.3, 1.1, -1.75, .62, -1.82); g.lineTo(.5, -2.02); g.lineTo(.12, -1.88); g.lineTo(-.18, -2.06); g.lineTo(-.48, -1.84); g.bezierCurveTo(-1.35, -1.7, -1.62, -.75, -1.42, .12); g.lineTo(-1.5, .34); g.lineTo(-1.22, .3); g.lineTo(-1.12, .56); g.lineTo(-.98, .05); g.lineTo(-.64, -.06); g.lineTo(-.52, -.62); g.lineTo(-.1, -.88); g.lineTo(.2, -.66); g.lineTo(.55, -.95); g.lineTo(.92, -.68); g.lineTo(1.1, -.86); g.closePath(); blob(g, c.hair, ol); g.beginPath(); g.moveTo(-1.08, -.95); g.quadraticCurveTo(-.72, -1.5, -.1, -1.55); g.strokeStyle = 'rgba(255,255,255,.28)'; g.lineWidth = .13; g.stroke(); }
  else if (c.hs === 'b') { g.moveTo(1.32, -.55); g.bezierCurveTo(1.5, -1.6, .6, -2.05, .1, -1.98); g.bezierCurveTo(.3, -2.5, .75, -2.5, .78, -2.35); g.bezierCurveTo(.2, -2.95, -.4, -2.6, -.4, -2.0); g.bezierCurveTo(-1.45, -1.75, -1.62, -.7, -1.42, .1); g.lineTo(-1.48, .36); g.lineTo(-1.16, .3); g.lineTo(-1.04, .52); g.lineTo(-.96, .04); g.lineTo(-.62, -.08); g.bezierCurveTo(-.6, -.6, -.35, -.95, .05, -1.12); g.bezierCurveTo(.1, -.95, .05, -.82, -.02, -.74); g.bezierCurveTo(.5, -.82, .72, -1.0, .8, -1.14); g.bezierCurveTo(.92, -.95, 1.1, -.7, 1.32, -.55); g.closePath(); blob(g, c.hair, ol); g.beginPath(); g.moveTo(-1.08, -.8); g.quadraticCurveTo(-.85, -1.42, -.2, -1.6); g.strokeStyle = 'rgba(255,220,180,.35)'; g.lineWidth = .12; g.stroke(); }
  else if (c.hs === 'u') { g.moveTo(1.3, -.6); g.bezierCurveTo(1.4, -1.5, .6, -1.95, -.2, -1.88); g.bezierCurveTo(-1.4, -1.8, -1.65, -.7, -1.36, .3); g.lineTo(-1.0, .5); g.lineTo(-.96, .04); g.lineTo(-.62, -.08); g.bezierCurveTo(-.5, -.9, .4, -1.05, 1.3, -.6); g.closePath(); blob(g, c.hair, ol); g.beginPath(); g.arc(-1.35, -1.35, .55, 0, TAU); blob(g, c.hair, ol); ln(g, [[-1.75, -1.75], [-.9, -1.0]], .1, '#8A4A2A'); for (const y of [.42, .56]) ln(g, [[1.16, y - .2], [1.3, y - .16]], lw * .5, c.skinD); }
  else if (c.hs === 'c') { g.moveTo(-.55, -.4); g.lineTo(-1.32, -.5); g.bezierCurveTo(-1.5, 0, -1.45, .3, -1.36, .42); g.lineTo(-1.02, .5); g.lineTo(-.96, .04); g.lineTo(-.6, -.08); g.closePath(); blob(g, c.hair, ol); g.beginPath(); g.moveTo(-1.42, -.46); g.bezierCurveTo(-1.6, -2.15, 1.25, -2.2, 1.3, -.66); g.lineTo(1.3, -.5); g.closePath(); blob(g, c.cap, ol); g.beginPath(); g.moveTo(.5, -.72); g.bezierCurveTo(1.2, -.95, 2.0, -.8, 2.12, -.52); g.bezierCurveTo(1.7, -.42, 1.0, -.46, .5, -.5); g.closePath(); blob(g, c.cap, ol); }
  else { g.moveTo(-.35, -1.52); g.bezierCurveTo(-1.5, -1.5, -1.75, -.5, -1.4, .6); g.lineTo(-1.02, .66); g.lineTo(-.98, 0); g.lineTo(-.6, -.12); g.lineTo(-.62, -.8); g.closePath(); blob(g, c.hair, ol); ln(g, [[.38, .74], [.62, .68], [.88, .74]], .17, c.hair); }
  for (const [i, [cx, hw]] of E.entries()) { const by = ey - .6 - ex.b, tl = ex.bt * .16, s = i ? 1 : -1; ln(g, [[cx + s * hw * .75, by + tl], [cx - s * hw * .62, by - tl]], .15, c.hs === 'b' ? '#3D261B' : c.hair); } // inner ends meet between the eyes
  if (noodle > 0) { g.lineCap = 'round'; for (let i = 0; i < 7; i++) { const x = -1.0 + i * .34, l = (.7 + hash(i + 4) * 1.3) * noodle, sw = Math.sin(t * 4 + i) * .06; g.beginPath(); g.moveTo(x - .3, -1.35 - .1 * Math.sin(i)); g.bezierCurveTo(x, -1.75, x + .25, -1.5, x + .2, -1.1); g.bezierCurveTo(x + .16, -.8, x + .3 + sw, -1.1 + l * .7, x + .2 + sw, -1.15 + l); g.strokeStyle = INK; g.lineWidth = .2; g.stroke(); g.strokeStyle = '#FFF6E0'; g.lineWidth = .12; g.stroke(); } g.beginPath(); g.ellipse(-.2, -1.6, .42, .17, -.3, 0, TAU); blob(g, '#58A14A', ol * .7); }
}
function ik(a, b, l1, l2, dir) { let dx = b[0] - a[0], dy = b[1] - a[1], d = Math.hypot(dx, dy) || 1e-6; const m = (l1 + l2) * .999; if (d > m) { dx *= m / d; dy *= m / d; d = m; } const q = (l1 * l1 - l2 * l2 + d * d) / (2 * d), h = Math.sqrt(Math.max(0, l1 * l1 - q * q)) * dir; return { j: [a[0] + dx / d * q - dy / d * h, a[1] + dy / d * q + dx / d * h], e: [a[0] + dx, a[1] + dy] }; }
const rot = (p, a) => [p[0] * Math.cos(a) - p[1] * Math.sin(a), p[0] * Math.sin(a) + p[1] * Math.cos(a)];
// Pose, in units (figure ≈ 10 tall, origin on the floor, facing right): hip, lean, head tilt, hands n(ear) f(ar), feet, toes, elbows, racket angle
export const STAND = { hip: [0, -4.15], lean: .04, hd: 0, hn: [-.5, -3.7], hf: [1.2, -3.8], fn: [-.65, 0], ff: [.75, 0], tn: 0, tf: 0, en: 1, ef: 1, rk: .6 };
export const READY = { hip: [0, -3.7], lean: .2, hd: -.08, hn: [1.75, -5.0], hf: [2.1, -4.5], fn: [-1.35, 0], ff: [1.35, 0], tn: 0, tf: 0, en: 1, ef: 1, rk: .5 };
export const mixPose = (a, b, k) => { const o = {}; for (const n in a) o[n] = Array.isArray(a[n]) ? a[n].map((v, i) => lerp(v, b[n][i], k)) : lerp(a[n], b[n], k); return o; };
export function keys(t, list) { if (t <= list[0][0]) return list[0][1]; for (let i = 1; i < list.length; i++) if (t < list[i][0]) return mixPose(list[i - 1][1], list[i][1], (list[i][2] || ss)(seg(t, list[i - 1][0], list[i][0]))); return list[list.length - 1][1]; }
export function figure(g, who, x, y, h, p, ex, o = {}) {
  const c = CAST[who], u = h / 10, ol = o.ol ?? clamp(5 / u, .045, .12); g.save(); g.translate(x, y); g.scale(o.flip ? -u : u, u); if (o.roll) { g.translate(0, -5); g.rotate(o.roll); g.translate(0, 5); }
  const hip = p.hip, up = a => rot(a, p.lean), ch = [hip[0] + up([0, -2.35])[0], hip[1] + up([0, -2.35])[1]];
  const sn = [ch[0] + up([-.62, .12])[0], ch[1] + up([-.62, .12])[1]], sf = [ch[0] + up([.78, .1])[0], ch[1] + up([.78, .1])[1]];
  const rkNear = o.rk !== 'far', rkOn = o.racket !== false;
  const leg = (root, foot, toe, near) => { const K = ik(root, [foot[0], foot[1] - .45], 2.0, 1.95, -1); tube(g, [root, K.j, K.e], .74, near ? c.skin : c.skinD, ol); const m = [lerp(root[0], K.j[0], .72), lerp(root[1], K.j[1], .72)];
    tube(g, [[lerp(K.j[0], K.e[0], .66), lerp(K.j[1], K.e[1], .66)], K.e], .72, '#FFFFFF', ol); g.save(); g.translate(K.e[0], K.e[1]); g.rotate(toe); g.beginPath(); g.moveTo(-.5, -.12); g.bezierCurveTo(-.62, .5, -.5, .48, -.3, .48); g.lineTo(1.05, .48); g.bezierCurveTo(1.28, .42, 1.1, .02, .62, -.02); g.lineTo(.36, -.24); g.closePath(); blob(g, near ? '#FFFFFF' : '#DDE3E4', ol); ln(g, [[-.46, .34], [1.08, .34]], .12, c.accent); g.restore(); return m; };
  const thigh = (root, m, near) => tube(g, [root, m], 1.12, near ? c.shorts : mixc(c.shorts, '#000000', .25), ol);
  const arm = (s, hd, e, near) => { const A = ik(s, hd, 1.62, 1.6, e), sk = near ? c.skin : c.skinD, sh = near ? c.shirt : c.shirtD;
    if (rkOn && near === rkNear) racket(g, A.e[0], A.e[1], p.rk, c.accent, ol, { hole: o.hole || 0, face: o.face ?? 1 });
    tube(g, [s, A.j, A.e], .56, sk, ol); tube(g, [s, [lerp(s[0], A.j[0], .78), lerp(s[1], A.j[1], .78)]], .92, sh, ol); g.beginPath(); g.arc(A.e[0], A.e[1], .4, 0, TAU); blob(g, o.glove || sk, ol); if (rkOn && near === rkNear) for (let i = 0; i < 3; i++) { const q = rot([.1, -.2 + i * .2], p.rk); ln(g, [[A.e[0] + q[0], A.e[1] + q[1]], [A.e[0] + q[0] + Math.cos(p.rk) * .24, A.e[1] + q[1] + Math.sin(p.rk) * .24]], ol, c.skinD); } };
  const rn = [hip[0] - .38, hip[1]], rf = [hip[0] + .42, hip[1]];
  arm(sf, p.hf, p.ef, false); const mf = leg(rf, p.ff, p.tf, false); thigh(rf, mf, false); const mn = leg(rn, p.fn, p.tn, true); thigh(rn, mn, true);
  g.save(); g.translate(hip[0], hip[1]); g.rotate(p.lean); rr(g, -1.0, -.62, 2.0, 1.0, .35); blob(g, c.shorts, ol);
  g.beginPath(); g.moveTo(-1.02, -.1); g.lineTo(-1.2, -2.1); g.quadraticCurveTo(-1.15, -2.62, -.5, -2.66); g.lineTo(.7, -2.66); g.quadraticCurveTo(1.22, -2.6, 1.22, -2.05); g.lineTo(1.04, -.1); g.quadraticCurveTo(0, .12, -1.02, -.1); g.closePath(); blob(g, c.shirt, ol);
  g.beginPath(); g.moveTo(-.1, -2.66); g.lineTo(.42, -2.1); g.lineTo(.82, -2.66); g.closePath(); g.fillStyle = c.shirtD; g.fill(); ln(g, [[-1.1, -.95], [1.12, -.95]], .16, '#FFFFFF'); g.restore();
  g.save(); g.translate(ch[0] + up([.12, -.25])[0], ch[1] + up([.12, -.25])[1]); g.rotate(p.lean * .4 + p.hd); tube(g, [[0, .1], [0, -.4]], .66, c.skinD, ol * .9); g.translate(0, -1.62); const hs = o.hs || 1.06; g.scale(hs, hs); head(g, c, ex, ol, o); g.restore();
  arm(sn, p.hn, p.en, true); g.restore();
}

// ---------- gym, seen from the side: cam = world x at screen centre, zoom, hy = where wall meets floor ----------
export function gymSide(g, P, cam, hy, z = 1, { net = null, holes = [], t = 0, streak = 0, beams = 1, k = 0 } = {}) {
  let gr = g.createLinearGradient(0, 0, 0, hy); gr.addColorStop(0, P.wallT); gr.addColorStop(1, P.wallB); g.fillStyle = gr; g.fillRect(0, 0, W, hy + 2);
  const sx = x => W / 2 + (x - cam) * z, pw = 460, n0 = Math.floor((cam - W / z) / pw) - 1, n1 = Math.ceil((cam + W / z) / pw) + 1;
  for (let i = n0; i <= n1; i++) { const x = sx(i * pw), w = 250 * z, y0 = hy - 1130 * z, h = 640 * z;
    g.fillStyle = P.frame; rr(g, x - w / 2 - 14 * z, y0 - 14 * z, w + 28 * z, h + 28 * z, [w / 2, w / 2, 8 * z, 8 * z]); g.fill(); gr = g.createLinearGradient(0, y0, 0, y0 + h); gr.addColorStop(0, P.win); gr.addColorStop(1, P.winB); g.fillStyle = gr; rr(g, x - w / 2, y0, w, h, [w / 2, w / 2, 2, 2]); g.fill();
    g.fillStyle = P.frame; g.fillRect(x - 5 * z, y0, 10 * z, h); g.fillRect(x - w / 2, y0 + h * .36, w, 9 * z); g.fillRect(x - w / 2, y0 + h * .68, w, 9 * z);
    g.fillStyle = rgba(P.shade, .1); g.fillRect(sx(i * pw + pw / 2) - 22 * z, 0, 44 * z, hy); }
  g.fillStyle = P.dado; g.fillRect(0, hy - 250 * z, W, 250 * z); g.fillStyle = P.dadoD; g.fillRect(0, hy - 250 * z, W, 14 * z); g.fillRect(0, hy - 26 * z, W, 26 * z);
  for (let i = Math.floor((cam - W / z) / 92) - 1; i < (cam + W / z) / 92 + 1; i++) { g.fillStyle = rgba(P.dadoD, .5); g.fillRect(sx(i * 92), hy - 236 * z, 4 * z, 210 * z); }
  for (const h of holes) hole(g, sx(h.x), hy - h.y * z, h.a || 0, h.s * z, h.k ?? 1, h.c || '#FFF9DE', h.seed || 1, rgba(P.shade, .9));
  gr = g.createLinearGradient(0, hy, 0, H); gr.addColorStop(0, P.floorD); gr.addColorStop(.35, P.floor); gr.addColorStop(1, P.floorD); g.fillStyle = gr; g.fillRect(0, hy, W, H - hy);
  // court lines in perspective: far sideline, near sideline, cross lines
  const fy = d => hy + (40 + d * 520) * z, fx = (x, d) => W / 2 + (x - cam) * z * (1 + d * .55); g.fillStyle = P.line;
  for (const d of [.08, .78]) { g.globalAlpha = .9; g.fillRect(0, fy(d), W, (7 + d * 12) * z); }
  for (const x of [-1340, -396, 396, 1340]) { g.beginPath(); g.moveTo(fx(x - 8, .08), fy(.08)); g.lineTo(fx(x + 8, .08), fy(.08)); g.lineTo(fx(x + 12, .78), fy(.78)); g.lineTo(fx(x - 12, .78), fy(.78)); g.fill(); } g.globalAlpha = 1;
  if (net !== null) netSide(g, P, fx, fy, z, net);
  if (beams) for (let i = n0; i <= n1; i++) beam(g, sx(i * pw), hy - 800 * z, 1.12, 130 * z, 230 * z, 1500 * z, P.beam, .3 * beams * (1 - k * .75));
}
function netSide(g, P, fx, fy, z, x) { // seen almost edge-on
  const a = [fx(x, .08), fy(.08)], b = [fx(x, .78), fy(.78)], h = 330 * z; g.lineCap = 'butt';
  g.save(); g.globalAlpha = .7; g.beginPath(); for (let i = 0; i <= 14; i++) { const q = i / 14, X = lerp(a[0], b[0], q), Y = lerp(a[1], b[1], q); g.moveTo(X, Y - h * (1 + q * .4)); g.lineTo(X, Y - h * .5 * (1 + q * .4)); } g.strokeStyle = P.net; g.lineWidth = 2; g.stroke(); g.restore();
  ln(g, [a, [a[0], a[1] - h]], 12 * z, P.post); ln(g, [[a[0], a[1] - h], [b[0], b[1] - h * 1.4]], 13 * z, P.net); ln(g, [b, [b[0], b[1] - h * 1.4]], 18 * z, P.post);
}
// gym seen from behind one player, over the net
export function gymEnd(g, P, { hy = WIDE ? 790 : 1010, sway = 0, sun = 1, k = 0, holes = [] } = {}) {
  const v = hy / 1010, cx = W / 2 + sway * .3, hw = WIDE ? 560 : 420; let gr = g.createLinearGradient(0, 0, 0, hy); gr.addColorStop(0, P.wallT); gr.addColorStop(1, P.wallB); g.fillStyle = gr; g.fillRect(0, 0, W, hy);
  // side walls converge
  g.fillStyle = rgba(P.shade, .28); g.beginPath(); g.moveTo(0, 0); g.lineTo(cx - hw, 130 * v); g.lineTo(cx - hw, hy); g.lineTo(0, hy + 330 * v); g.closePath(); g.fill(); g.beginPath(); g.moveTo(W, 0); g.lineTo(cx + hw, 130 * v); g.lineTo(cx + hw, hy); g.lineTo(W, hy + 330 * v); g.closePath(); g.fill();
  // rose window: one big light
  const wy = 545 * v, R = 330 * v; g.fillStyle = P.frame; g.beginPath(); g.arc(cx, wy, R + 20 * v, 0, TAU); g.fill(); gr = g.createRadialGradient(cx, wy, 20, cx, wy, R); gr.addColorStop(0, mixc('#FFFFFF', P.win, k)); gr.addColorStop(1, P.winB); g.fillStyle = gr; g.beginPath(); g.arc(cx, wy, R, 0, TAU); g.fill();
  g.strokeStyle = P.frame; g.lineWidth = 12 * v; g.beginPath(); for (let i = 0; i < 4; i++) { const a = i * Math.PI / 4 + .39; g.moveTo(cx - Math.cos(a) * R, wy - Math.sin(a) * R); g.lineTo(cx + Math.cos(a) * R, wy + Math.sin(a) * R); } g.stroke(); g.beginPath(); g.arc(cx, wy, R * .55, 0, TAU); g.stroke();
  g.fillStyle = P.dado; g.fillRect(cx - hw, hy - 90 * v, 2 * hw, 90 * v);
  for (const h of holes) hole(g, h.x, h.y, h.a, h.s, h.k ?? 1, '#FFF9DE', h.seed, rgba(P.shade, .9));
  gr = g.createLinearGradient(0, hy, 0, H); gr.addColorStop(0, P.floor); gr.addColorStop(1, P.floorD); g.fillStyle = gr; g.beginPath(); g.moveTo(cx - hw, hy); g.lineTo(cx + hw, hy); g.lineTo(W + 400, hy + 560 * v); g.lineTo(W + 400, H); g.lineTo(-400, H); g.lineTo(-400, hy + 560 * v); g.closePath(); g.fill();
  g.fillStyle = rgba(P.dadoD, .8); g.beginPath(); g.moveTo(cx - hw, hy); g.lineTo(0, hy + 330 * v); g.lineTo(0, hy + 260 * v); g.lineTo(cx - hw, hy - 20 * v); g.fill(); g.beginPath(); g.moveTo(cx + hw, hy); g.lineTo(W, hy + 330 * v); g.lineTo(W, hy + 260 * v); g.lineTo(cx + hw, hy - 20 * v); g.fill();
  const q = (x, d) => [cx + x * (hw / 420) * (300 + d * 900), hy + (40 + d * d * 520 + d * 330) * v]; for (const x of [-1, 0, 1]) { const a = q(x, 0), b = q(x, 1); g.beginPath(); g.moveTo(a[0] - 3, a[1]); g.lineTo(a[0] + 3, a[1]); g.lineTo(b[0] + 13, b[1]); g.lineTo(b[0] - 13, b[1]); g.fillStyle = P.line; g.fill(); } for (const d of [0, .3, .62]) { const a = q(-1, d), b = q(1, d); g.fillRect(a[0], a[1], b[0] - a[0], (5 + d * 10) * v); }
  // light on the floor
  g.save(); g.globalCompositeOperation = 'screen'; gr = g.createRadialGradient(cx, hy + 200 * v, 10, cx, hy + 260 * v, 620 * (WIDE ? 1.3 : 1)); gr.addColorStop(0, rgba(P.beam, .5 * sun)); gr.addColorStop(1, rgba(P.beam, 0)); g.fillStyle = gr; g.fillRect(0, hy - 200, W, 1100); g.restore();
  return { cx, wy, v };
}
export function netFront(g, P, y, x0, x1, h) { g.save(); g.strokeStyle = rgba(P.net, .55); g.lineWidth = 2; g.beginPath(); for (let x = x0; x <= x1; x += 17) { g.moveTo(x, y); g.lineTo(x, y + h); } for (let j = 0; j <= h; j += 17) { g.moveTo(x0, y + j); g.lineTo(x1, y + j); } g.stroke(); g.fillStyle = P.net; g.fillRect(x0, y - 9, x1 - x0, 20); ln(g, [[x0, y - 16], [x0, y + h * 2.1]], 17, P.post); ln(g, [[x1, y - 16], [x1, y + h * 2.1]], 17, P.post); g.restore(); }
export function rays(g, x, y, col, a, t, n = 9, len = 1700) { for (let i = 0; i < n; i++) { const an = i / n * TAU + .2 + .03 * Math.sin(t * .7 + i * 2); beam(g, x, y, an, 16, 90 + 60 * hash(i), len * (.7 + .4 * hash(i + 9)), col, a * (.6 + .4 * vnoise(t * 1.3 + i * 5))); } }
export function dust(g, t, col, a, n = 46, seed = 1) { g.save(); g.globalCompositeOperation = 'screen'; for (let i = 0; i < n; i++) { const x = (hash(i + seed) * (W + 220) + t * (6 + 14 * hash(i * 3)) - 100) % (W + 120) - 60, y = (hash(i * 5 + seed) * H + Math.sin(t * .6 + i) * 24 - t * 9 + H) % H, r = 1.5 + 4 * hash(i * 11); g.globalAlpha = a * (.35 + .65 * vnoise(t + i * 3)); g.fillStyle = col; g.beginPath(); g.arc(x, y, r, 0, TAU); g.fill(); } g.restore(); }
export function vignette(g, col, a) { const M = Math.max(W, H) / 1920, gr = g.createRadialGradient(W / 2, H * .46, 520 * M, W / 2, H * .5, 1250 * M); gr.addColorStop(0, rgba(col, 0)); gr.addColorStop(1, rgba(col, a)); g.fillStyle = gr; g.fillRect(0, 0, W, H); }
export function shadow(g, x, y, w, col, a = .35) { g.save(); g.globalAlpha = a; g.fillStyle = col; g.beginPath(); g.ellipse(x, y, w, w * .13, 0, 0, TAU); g.fill(); g.restore(); }
// speed trail of a shuttle that never slows
export function trail(g, x0, y0, x1, y1, w, a = 1) { g.save(); g.lineCap = 'round'; const gr = g.createLinearGradient(x0, y0, x1, y1); gr.addColorStop(0, rgba(YEL, 0)); gr.addColorStop(1, rgba(YEL, a)); for (const [m, al] of [[3.2, .16], [1.7, .35], [1, 1]]) { g.globalAlpha = al; g.strokeStyle = gr; g.lineWidth = w * m; g.beginPath(); g.moveTo(x0, y0); g.lineTo(x1, y1); g.stroke(); } g.globalAlpha = a; const g2 = g.createLinearGradient(x0, y0, x1, y1); g2.addColorStop(.3, 'rgba(255,255,255,0)'); g2.addColorStop(1, 'rgba(255,255,255,1)'); g.strokeStyle = g2; g.lineWidth = w * .35; g.beginPath(); g.moveTo(x0, y0); g.lineTo(x1, y1); g.stroke(); g.restore(); }
export { tube, blob, ln, path };

// a player from behind: head centre at x,y, u px per unit
export function backView(g, x, y, u, { who = 'jerry', tilt = 0, arm = null, rk = 0, ol = .05 } = {}) {
  const c = CAST[who]; g.save(); g.translate(x, y); g.scale(u, u);
  if (arm) { const A = ik([1.35, 2.35], arm, 1.9, 1.8, -1); racket(g, A.e[0], A.e[1], rk, c.accent, ol); tube(g, [[1.35, 2.35], A.j, A.e], .66, c.skin, ol); tube(g, [[1.35, 2.35], [lerp(1.35, A.j[0], .8), lerp(2.35, A.j[1], .8)]], 1.08, c.shirt, ol); g.beginPath(); g.arc(A.e[0], A.e[1], .46, 0, TAU); blob(g, c.skin, ol); }
  else { tube(g, [[1.4, 2.4], [1.95, 3.9], [1.7, 5.3]], .66, c.skin, ol); tube(g, [[1.4, 2.4], [1.85, 3.6]], 1.08, c.shirt, ol); }
  tube(g, [[-1.4, 2.4], [-1.95, 3.9], [-1.7, 5.3]], .66, c.skin, ol); tube(g, [[-1.4, 2.4], [-1.85, 3.6]], 1.08, c.shirt, ol);
  for (const s of [-1, 1]) { tube(g, [[s * .75, 6.8], [s * .85, 10]], .86, c.skin, ol); tube(g, [[s * .72, 6.3], [s * .77, 7.6]], 1.3, c.shorts, ol); tube(g, [[s * .85, 9.6], [s * .85, 10.2]], .84, '#FFFFFF', ol); rr(g, s * .9 - .62, 10, 1.24, .75, .34); blob(g, '#FFFFFF', ol); }
  rr(g, -1.42, 5.1, 2.84, 1.5, .3); blob(g, c.shorts, ol);
  g.beginPath(); g.moveTo(-1.5, 5.6); g.lineTo(-1.75, 2.6); g.quadraticCurveTo(-1.65, 1.75, -.6, 1.6); g.lineTo(.6, 1.6); g.quadraticCurveTo(1.65, 1.75, 1.75, 2.6); g.lineTo(1.5, 5.6); g.closePath(); blob(g, c.shirt, ol); ln(g, [[-1.6, 3.7], [1.6, 3.7]], .2, '#FFFFFF'); g.beginPath(); g.ellipse(0, 1.66, .68, .2, 0, 0, Math.PI); g.fillStyle = c.shirtD; g.fill();
  tube(g, [[0, 1.75], [0, 1.1]], .8, c.skinD, ol); g.rotate(tilt);
  for (const s of [-1, 1]) { g.beginPath(); g.ellipse(s * 1.42, .25, .24, .34, 0, 0, TAU); blob(g, c.skin, ol); }
  rr(g, -1.2, -.4, 2.4, 1.72, .8); blob(g, c.skin, ol);
  g.beginPath(); g.moveTo(-1.36, .42); g.bezierCurveTo(-1.65, -1.2, -1.0, -1.85, -.5, -1.86); g.lineTo(-.2, -2.06); g.lineTo(.1, -1.88); g.lineTo(.45, -2.04); g.lineTo(.6, -1.82); g.bezierCurveTo(1.1, -1.75, 1.65, -1.1, 1.36, .42); g.lineTo(1.05, .4); g.lineTo(.8, .95); g.lineTo(.42, .68); g.lineTo(.05, 1.02); g.lineTo(-.36, .68); g.lineTo(-.78, .95); g.lineTo(-1.05, .4); g.closePath(); blob(g, c.hair, ol);
  if (c.glasses) for (const s of [-1, 1]) ln(g, [[s * 1.3, .02], [s * 1.5, -.02]], .12);
  g.beginPath(); g.moveTo(-.95, -.7); g.quadraticCurveTo(-.7, -1.4, 0, -1.5); g.strokeStyle = 'rgba(255,255,255,.22)'; g.lineWidth = .14; g.lineCap = 'round'; g.stroke(); g.restore();
}
// where the sweet spot of the near-hand racket is, in the same space as figure(x, y, h)
export function sweet(x, y, h, p, flip) {
  const up = a => rot(a, p.lean), a = up([0, -2.35]), b = up([-.62, .12]), s = [p.hip[0] + a[0] + b[0], p.hip[1] + a[1] + b[1]], A = ik(s, p.hn, 1.62, 1.6, p.en), q = rot([0, -3.06], p.rk), u = h / 10;
  return [x + (A.e[0] + q[0]) * u * (flip ? -1 : 1), y + (A.e[1] + q[1]) * u];
}
