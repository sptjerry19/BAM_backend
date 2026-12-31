// Vector geometry from the approved Jerry-demo. No DOM selectors, global timeline or bitmap puppets.
const { sin, cos, abs, min, max } = Math,
  PI = Math.PI,
  tau = 2 * PI,
  ink = '#291e2b',
  cream = '#fff8e8';
const clamp = (x) => min(1, max(0, x)),
  mix = (a, b, t) => a + (b - a) * t;
const roles = { jerry: 'j', ban: 'b', nu: 'a' };
const C = {
  j: {
    shirt: '#24b8a8',
    shade: '#11948a',
    short: '#22314b',
    skin: '#ffe4cc',
    sh: '#e6c5b1',
    hair: '#291d28',
    sole: '#1ba99b',
  },
  b: {
    shirt: '#ff8739',
    shade: '#e4612a',
    short: '#273557',
    skin: '#f6c299',
    sh: '#db9f75',
    hair: '#693e2e',
    sole: '#ff792e',
  },
  a: {
    shirt: '#335cae',
    shade: '#21448a',
    short: '#253353',
    skin: '#ffe0c8',
    sh: '#e1b8a2',
    hair: '#42282a',
    sole: '#3561b7',
  },
};

export function racketCenter(x, y, z, pose, arm = 0) {
  const grip = pose.arms?.[arm];
  if (!grip || grip[4] == null) return null;
  const [a, b, , , angle, size = 1] = grip;
  const [u, v] = tip(a, b, angle, size);
  return [x + u * z, y + v * z];
}
export const tip = (x, y, a, z = 1) => [x + sin(a) * 211 * z, y - cos(a) * 211 * z];
export function hair(x, y, z, o) {
  const { tilt = 0, shift = 0, drop = 0, nod = 0, sl = 0, squash = 0 } = o;
  const headX = shift + sin(tilt) * 30,
    headY = -356 + drop + nod - 109 + sl;
  return [x + z * (headX + sin(tilt) * 137), y + z * (headY - cos(tilt) * 137 * (1 - squash))];
}

export function createRig(g, font = 'BVP') {
  function group(x, y, r, j, fn, sy = j) {
    g.save();
    g.translate(x, y);
    g.rotate(r);
    g.scale(j, sy);
    try {
      fn();
    } finally {
      g.restore();
    }
  }
  function paint(p, f, o, w = 2.55) {
    if (f) {
      g.fillStyle = f;
      g.fill(p);
    }
    if (o && w) {
      g.strokeStyle = o;
      g.lineWidth = w;
      g.stroke(p);
    }
  }
  function path(d, f, o, w) {
    const p = new Path2D(d);
    paint(p, f, o, w);
    return p;
  }
  function el(x, y, rx, ry, f, o, w = 2.55, r = 0) {
    const p = new Path2D();
    p.ellipse(x, y, rx, ry, r, 0, tau);
    paint(p, f, o, w);
    return p;
  }
  function rr(x, y, w, h, r, f, o, l) {
    const p = new Path2D();
    p.roundRect(x, y, w, h, r);
    paint(p, f, o, l);
    return p;
  }
  function line(x, y, u, v, col, l = 3) {
    let p = new Path2D();
    p.moveTo(x, y);
    p.lineTo(u, v);
    paint(p, null, col, l);
  }
  function tube(x, y, q, r, a, b, col, w) {
    const p = new Path2D();
    p.moveTo(x, y);
    p.quadraticCurveTo(q, r, a, b);
    paint(p, null, ink, w + 4.2);
    paint(p, null, col, w);
  }
  function clip(p, f) {
    g.save();
    g.clip(p);
    f();
    g.restore();
  }
  function label(str, x, y, sz, fill = '#fffdf7', rot = 0) {
    group(x, y, rot, 1, () => {
      g.font = '900 ' + sz + 'px ' + font + ', Arial';
      g.textBaseline = 'middle';
      g.textAlign = 'center';
      let w = g.measureText(str).width;
      if (w > 628) g.scale(628 / w, 1);
      g.strokeStyle = '#160f20';
      g.lineWidth = sz * 0.2;
      g.shadowColor = '#18112c8a';
      g.shadowBlur = 6;
      g.shadowOffsetY = 6;
      g.strokeText(str, 0, 0);
      g.shadowColor = 'transparent';
      g.fillStyle = fill;
      g.fillText(str, 0, 0);
    });
  }

  function sparks(x, y, amount = 1, scale = 1, n = 8) {
    if (amount <= 0) return;
    group(x, y, 0, scale, () => {
      for (let i = 0; i < n; i++) {
        let a = (tau * i) / n + 0.32,
          b = 32 + 52 * amount,
          l = 25 + 35 * (i % 2);
        line(
          cos(a) * b,
          sin(a) * b,
          cos(a) * (b + l),
          sin(a) * (b + l),
          i % 2 ? '#fff8d9' : '#ffcd43',
          9 - amount * 4,
        );
      }
    });
  }
  function rays(x, y, q) {
    if (q <= 0) return;
    g.save();
    g.globalAlpha = q * 0.83;
    for (let i = 0; i < 45; i++) {
      let a = (tau * (i + 0.16 * sin(i * 7))) / 45,
        l = (0.63 + 0.15 * sin(37 * i)) * min(360 / abs(cos(a)), 640 / abs(sin(a))),
        u = cos(a),
        v = sin(a);
      path(
        'M' +
          (x + u * l) +
          ' ' +
          (y + v * l) +
          'L' +
          (x + u * 1560 + v * 20) +
          ' ' +
          (y + v * 1560 - u * 20) +
          'L' +
          (x + u * 1560 - v * 20) +
          ' ' +
          (y + v * 1560 + u * 20) +
          'Z',
        '#fffde9',
      );
    }
    g.restore();
  }

  function shuttle(x, y, r, sc = 1) {
    group(x, y, r, sc, () => {
      const p = path(
        'M-12 -7 L-35 -54 Q-36 -66 -21 -66 Q-13 -76 0 -70 Q12 -76 22 -66 Q36 -66 35 -54 L12 -7Z',
        '#fffcf1',
        ink,
        3,
      );
      clip(p, () => {
        path('M-38 -70 L-19 -53 L-8 -10 L-20 -3Z M14 -9 L31 -63 L42 -63 L18 2Z', '#d1e1e7');
      });
      for (let i = -1; i <= 1; i++) line(i * 21, -66 - (i ? 0 : 4), i * 6, -13, ink, 1.8);
      path('M-12 -10 L12 -10 L12 0 A12 12 0 0 1 -12 0Z', '#fff7e5', ink, 3);
      path('M-11 4 Q3 9 11 -1 Q6 17 -5 10Z', '#e8d6be');
      rr(-14, -14, 28, 8, 2, ink);
    });
  }
  function racket(x, y, ang, sz = 1) {
    group(x, y, ang, sz, () => {
      line(0, 22, 0, -166, ink, 8);
      line(0, -22, 0, -155, '#becdd4', 3.2);
      rr(-8, -34, 16, 67, 5, '#243143', ink, 2);
      rr(-9, 26, 18, 8, 2, '#ff995c', ink, 2);
      for (let i = -30; i < 24; i += 7) line(-6, i, 6, i + 4, '#46506b', 2);
      const p = el(0, -211, 54, 69, '#8fbdd426');
      clip(p, () => {
        for (let i = -70; i <= 70; i += 9) {
          line(i, -285, i, -135, '#fffbe5', 1.5);
          line(-60, i - 211, 60, i - 211, '#fffbe5', 1.5);
        }
      });
      paint(p, null, ink, 10);
      paint(p, null, '#27517a', 5.7);
      for (const a of [0.15, PI + 0.15]) {
        let n = new Path2D();
        n.ellipse(0, -211, 54, 69, 0, a, a + 0.62);
        paint(n, null, '#ff9957', 5);
      }
    });
  }
  function droplet(x, y, i, col = '#73caff') {
    if (i <= 0) return;
    group(x, y, 0, i, () => {
      path('M0 -17 Q-21 7 -7 13 Q2 18 9 11 Q16 4 0 -17Z', col, ink, 2.5);
      el(-4, 6, 2.2, 4, '#d6fbff');
    });
  }

  function face(kind, o, t) {
    const p = C[kind],
      isJ = kind === 'j',
      girl = kind === 'a';
    const {
      blink = 0,
      lid = 0,
      eyes = 'bean',
      gx = 0,
      gy = 0,
      brow = 0,
      lift = 0,
      grin = 0,
      open = 0,
      mouth = 'line',
      blush = 0,
      sweat = 0,
      dx = 0,
      dy = 0,
    } = o;
    el(0, 0, 115, 114, p.skin, ink, 3);
    path('M-107 37 Q-78 100 -4 95 Q93 87 106 -41 Q129 17 89 69 Q50 116 -7 112 Q-83 106 -107 37', p.sh);
    if (girl) {
      path(
        'M-113 10 C-150 -43 -107 -135 -34 -123 Q9 -151 58 -119 Q128 -93 113 1 Q96 -45 22 -87 Q-4 -54 -43 -48 L-26 -69 Q-103 -35 -113 10Z',
        p.hair,
        ink,
        3,
      );
      path('M-108 -46 Q-91 -102 -35 -104 Q-89 -88 -108 -46', '#614041');
    } else if (isJ) {
      path(
        'M-113 10 Q-143 -29 -119 -70 L-134 -63 Q-119 -98 -80 -108 L-88 -126 Q-70 -113 -59 -120 Q-4 -150 38 -139 L20 -125 Q70 -137 94 -110 L68 -108 Q109 -98 117 -63 L102 -72 Q129 -38 113 -3 Q97 -53 58 -69 Q34 -48 3 -47 L21 -68 Q-20 -45 -56 -54 L-41 -65 Q-95 -43 -113 10Z',
        p.hair,
        ink,
        3,
      );
      path('M-82 -86 Q-46 -121 0 -117 Q-33 -112 -60 -90Z', '#402b38');
    } else {
      path(
        'M-109 15 L-132 -33 L-113 -45 L-125 -91 L-86 -83 L-84 -128 L-49 -104 L-24 -146 L0 -115 L36 -142 L48 -105 L90 -122 L88 -79 L124 -87 L109 -42 L131 -27 L111 8 Q84 -63 12 -78 Q-27 -76 -51 -64 L-42 -75 Q-95 -51 -109 15Z',
        p.hair,
        ink,
        3,
      );
      path('M-103 -76 L-67 -67 L-83 -108 L-87 -81Z M-24 -130 L-39 -105 L-31 -102Z', '#84513b');
    }
    group(dx, dy, 0, 1, () => {
      if (blush) {
        g.save();
        g.globalAlpha = clamp(blush) * 0.76;
        for (let z of [-1, 1]) {
          el(z * 64, 34, 17, 8, '#fd9586');
          for (let h = -1; h <= 1; h++)
            line(z * 64 + h * 6 - 2, 37, z * 64 + h * 6 + 2, 30, '#d86464', 1.65);
        }
        g.restore();
      }
      for (let z of [-1, 1]) {
        const b = -34 - lift + z * brow,
          ac = eyes === 'angry' ? -z * 0.35 : eyes === 'worry' ? z * 0.42 : z * 0.08;
        group(z * 33, b, ac, 1, () => {
          path('M-17 1 Q-3 -9 16 0', null, ink, 8.8);
        });
      }
      if (isJ) {
        for (let z of [-1, 1]) {
          rr(z * 35 - 34, -20, 67, 46, 10, '#fffcf22b', ink, 4.5);
        }
        path('M-3 -3 Q0 -7 3 -3', null, ink, 4);
      }
      for (let z of [-1, 1]) {
        group(z * 34, 2, 0, 1, () => {
          const h = 1 - clamp(blink);
          if (eyes === 'tight') path(z === -1 ? 'M-10 -7 L9 0 L-10 7' : 'M10 -7 L-9 0 L10 7', null, ink, 5);
          else if (eyes === 'laugh' || h < 0.07)
            path(eyes === 'laugh' ? 'M-11 2 Q0 -11 11 2' : 'M-11 0 Q0 7 11 0', null, ink, 4);
          else if (eyes === 'round') {
            el(0, 0, 13, 14 * h, cream, ink, 2.3);
            el(gx * 0.55, gy * 0.58, 4.4, 5 * h, ink);
          } else if (lid > 0.06) {
            const q = 8 * lid - 9;
            clip(rr(-13, q, 26, 18 - q, 0), () => el(gx, gy, 7.3, 10 * h, ink));
            line(-11, q, 11, q, ink, 4);
          } else el(gx, gy, 6.8, 10 * h, ink);
        });
      }
      group(0, 42, -0.16 * grin, 1, () => {
        let a = clamp(open),
          v = grin;
        if (mouth === 'o') {
          el(0, 2, 6 + 8 * a, 4 + 13 * a, '#531526', ink, 3);
          if (a > 0.3) el(0, 7 * a, 5 * a, 4 * a, '#e24d67');
        } else if (a > 0.065) {
          let w = 13 + abs(v) * 10 + 6 * a,
            bot = 7 + 35 * a;
          const p = path(
            'M' + -w + ' -4 Q0 ' + (5 * v - 3) + ' ' + w + ' -4 Q0 ' + bot + ' ' + -w + ' -4Z',
            '#501629',
            ink,
            3.7,
          );
          clip(p, () => {
            el(0, bot * 0.5 + 3, 14, 10, '#ec5267');
            if (v > 0) rr(-28, -7, 56, 10, 3, '#fffdf6');
          });
        } else if (mouth === 'wobble') path('M-16 0 Q-10 -6 -5 0 T5 0 T16 0', null, ink, 4.3);
        else path('M-17 0 Q0 ' + v * 18 + ' 17 0', null, ink, 4.9);
      });
    });
    droplet(94 + dx, -20 + 15 * sweat + 3 * sin(t * 10), sweat);
  }
  function hand(x, y, c, what = 'fist', r = 0) {
    group(x, y, r, 1, () => {
      if (what === 'point') {
        path('M-11 7 L-11 -22 Q-6 -30 -3 -22 L-2 -9 Q10 -12 12 0 Q14 13 0 13 Q-10 14 -11 7Z', c, ink, 2.3);
        line(0, -7, 0, -2, ink, 1.5);
      } else {
        el(0, 0, 12.7, 12.8, c, ink, 2.5);
        path('M-11 2 Q-6 -6 1 -1 M1 12 L0 8 M6 10 L5 6', null, ink, 1.7);
      }
    });
  }
  function actor(name, x, y, z = 1, o = {}, t = 0) {
    const kind = roles[name];
    if (!kind) throw new Error('Unknown Jerry character: ' + name);
    const P = C[kind],
      j = kind === 'j',
      a = kind === 'a',
      b = kind === 'b';
    const {
      drop = 0,
      shift = 0,
      hip = 0,
      tilt = 0,
      nod = 0,
      feet = 36,
      fl = 0,
      fr = 0,
      tail = 0,
      turn = 0,
      arms = [],
      sl = 0,
      bend = 0,
    } = o;
    const hy = -183 + drop,
      hx = hip,
      yy = -356 + drop + nod,
      xx = shift,
      headX = xx + sin(tilt) * 30,
      headY = yy - 109 + sl;
    group(x, y, 0, z, () => {
      el(20, -6, feet + 85, 12, '#17283b44');
      el(75, -17, feet + 94, 11, '#14234537', null, 0, -0.12);
      for (let i = 0; i < 2; i++) {
        const d = 2 * i - 1,
          fx = feet * d + (i ? fr : fl),
          fy = -14 + (i ? o.footR || 0 : o.footL || 0);
        const kx = (hx + d * 26 + fx) / 2 + d * (drop * 0.45 + bend);
        tube(hx + d * 26, hy - 3, kx, (hy + fy) / 2 - 7, fx, fy, P.skin, 13);
        group(fx + d * 3, fy + 2, (i ? o.footR || 0 : -(o.footL || 0)) * 0.008, 1, () => {
          const shoe = rr(-24, -10, 48, 21, 11, '#fffaf0', ink, 2.8);
          clip(shoe, () => {
            path('M-26 1 Q0 8 26 1 L26 14 L-26 14Z', P.sole);
            line(-6, -6, 9, -6, '#d9dfed', 1.5);
          });
        });
      }
      group(hx, hy, turn, 1, () => {
        if (a) path('M-54 -27 L54 -27 L66 19 Q0 29 -66 19Z', P.short, ink);
        else for (let d of [-1, 1]) rr(d * 28 - 26, -33, 52, 49, 6, P.short, ink);
      });
      if (a)
        group(headX, headY, tilt, 1, () => {
          group(82, -87, tail, 1, () => {
            path(
              'M-12 -6 C12 -99 109 -76 111 -6 Q117 90 163 50 Q146 131 77 102 C15 82 56 7 -12 -6Z',
              '#45292c',
              ink,
              3,
            );
            path('M57 38 Q90 112 147 72 Q110 127 70 94Z', '#351f26');
            el(6, -3, 16, 23, '#ff7551', ink, 2, -0.6);
          });
        });
      const w = b ? 73 : 60;
      const torso = path(
        'M' +
          (xx - 47) +
          ' ' +
          (yy - 9) +
          ' Q' +
          (xx - w - 6) +
          ' ' +
          (yy + 20) +
          ' ' +
          (hx - w) +
          ' ' +
          (hy - 26) +
          ' Q' +
          (hx - w) +
          ' ' +
          hy +
          ' ' +
          (hx - 34) +
          ' ' +
          hy +
          ' L' +
          (hx + 38) +
          ' ' +
          hy +
          ' Q' +
          (hx + w) +
          ' ' +
          hy +
          ' ' +
          (hx + w) +
          ' ' +
          (hy - 27) +
          ' Q' +
          (xx + w + 1) +
          ' ' +
          (yy + 3) +
          ' ' +
          (xx + 40) +
          ' ' +
          (yy - 9) +
          'Z',
        P.shirt,
        ink,
        3,
      );
      clip(torso, () => {
        path(
          'M' +
            (xx + 34) +
            ' ' +
            yy +
            ' Q' +
            (hx + 64) +
            ' ' +
            (hy + 6) +
            ' ' +
            (hx - 43) +
            ' ' +
            (hy - 4) +
            ' L' +
            (hx + 98) +
            ' ' +
            (hy + 8) +
            ' L' +
            (xx + 86) +
            ' ' +
            yy +
            'Z',
          P.shade,
        );
        line(xx - w + 13, yy + 40, hx - w + 10, hy - 38, '#ffffff38', 5);
        el(xx, yy, 34, 35, a ? '#fff8ef' : P.shade, ink, 2.3);
        el(xx, yy, 27, 27, P.skin, ink, 2);
      });
      function limb(i, layer) {
        const d = i * 2 - 1,
          u = xx + d * (w - 9),
          v = yy + 26,
          m = arms[i] || [u + d * 7, hy + 6],
          [ax, ay, qx = (u + ax) / 2 + 14 * d, qy = (v + ay) / 2, ang, size = 1, mode = 'fist'] = m;
        if (layer === 0) {
          tube(u, v, qx, qy, ax, ay, P.skin, 12);
          let v1 = 0.33;
          tube(
            u,
            v,
            mix(u, qx, v1),
            mix(v, qy, v1),
            mix(mix(u, qx, v1), mix(qx, ax, v1), v1),
            mix(mix(v, qy, v1), mix(qy, ay, v1), v1),
            P.shirt,
            22,
          );
          if (ang != null) racket(ax, ay, ang, size);
          if (!m[7]) hand(ax, ay, P.skin, mode);
        } else if (m[7]) {
          tube(qx, qy, (qx + ax) / 2, (qy + ay) / 2, ax, ay, P.skin, 12);
          hand(ax, ay, P.skin, mode);
        }
      }
      limb(1, 0);
      limb(0, 0);
      group(headX, headY, tilt, 1, () => face(kind, o, t), 1 - (o.squash || 0));
      limb(1, 1);
      limb(0, 1);
    });
    return {
      hair: hair(x, y, z, o),
      strings: racketCenter(x, y, z, o),
      otherStrings: racketCenter(x, y, z, o, 1),
    };
  }

  return { actor, group, shuttle, racket, line, path, paint, label, rays, sparks };
}
