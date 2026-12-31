// Bản thử hình 80 khung, 24 fps. Thay cảnh, lời, thời lượng và mix.py cho từng tập.
import * as K from './kit.js';
import { createNetHai, cue, moment, sample, ease } from './assets/net-hai/index.js';

const nh = await createNetHai(K.g);
const CUT = { liec: 0, phat: 27 / 24 };

function listen(t, cut) {
  const q = t - cut;
  const turn = ease(q, 0.15, 0.34),
    push = ease(q, 0.38, 0.64);
  const { pose } = sample('bonk', 1.35).actors.jerry;
  pose.gx = 6 * turn;
  pose.gy = 0;
  pose.tilt = -0.04 + 0.17 * turn;
  pose.sweat = ease(q, 0.61, 0.85);
  pose.blink = 1 - Math.min(1, Math.abs(q - 0.26) / 0.06);
  if (!nh.wide) pose.arms[0][4] = -2.94;
  // Giữ nguyên tay cầm vợt và điểm bám của đế cầu qua cú cắt.
  const serve = sample('serve', 0);
  const partner = serve.actors.nu.pose;
  const lift = 17 * (1 - ease(q, 0.21, 0.91));
  partner.arms[1][1] += lift;
  partner.blink = 1 - Math.min(1, Math.abs(q - 0.73) / 0.07);
  partner.tilt -= 0.17 * (1 - turn);
  const wide = nh.wide;
  nh.stage(
    ({ actor, shuttle }, w, h) => {
      const x = w * (wide ? 0.71 : 0.74),
        y = h * 0.765,
        z = wide ? 0.75 : 0.92;
      actor('ban', x, y, z, partner, q);
      const [handX, handY] = partner.arms[1];
      shuttle(
        x + (handX - 13) * z,
        y + (handY - 10) * z,
        serve.ball[2],
        (serve.ball[3] * z) / serve.actors.nu.z,
      );
      actor('jerry', w * (wide ? 0.33 : 0.28), h * 0.85, wide ? 0.87 : 1.1, pose, q);
    },
    { bg: [1.15 + 0.04 * push, 0, 18, 0.016 * turn], view: [nh.W * 0.35, nh.H * 0.53, 1 + 0.09 * push] },
  );
}

const shots = {
  liec: (t) => listen(t, CUT.liec),
  phat: (t) => nh.shot('serve', moment('serve', t, CUT.phat), { cast: { nu: 'ban' } }),
};

K.film({
  VO: {},
  CAP: {},
  CUT,
  DUR: 80 / 24,
  shots,
  ev: [{ type: 'tok', t: cue('serve', CUT.phat) }],
});
