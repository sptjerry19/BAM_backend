// Chapter 7 — back in the real world: a broken feather picked up, a tube of twelve looked at differently, the question.
import * as K from './kit.js';
import { court, label, chapterCard, DAY, rally, canister, bin, glove } from './world.js';
import { contacts } from './ch1.js';
const { g, W, H, INK, YEL, EX, CAST, STAND, READY, lerp, seg, ss, eo, ei, hash, TAU, shuttle, feather, dust, vignette, keys, cam, blurBg, fig, lit, head, text, many, mixEx, endCard } = K;

export default function ch7(T) {
  const { VO, CUT, say, cut, wait, cap, at } = T, ev = [], texts = [], stop = [];
  cut('H0'); wait(3.4);
  cut('H1'); say('h1', .4); wait(.6);
  cut('H2'); say('h2', .3); wait(.6);
  cut('H3'); say('h3', .3); wait(.6);
  cut('H3a'); say('h3a', .3); wait(1.2);
  cut('H4'); say('h4', .9); wait(18);
  cap('h1', { key: ['vẫn còn đủ cầu.'] }); T.CAP.h3a = [[4, '*16 chiếc lông.*'], [4, 'Hơn một con ngỗng.'], [3, '*Một quả cầu.*']]; T.CAP.h2 = [[6, 'Nhưng tối thứ Ba tuần sau,'], [5, 'bạn *nhặt một chiếc lông*'], [3, 'gãy trên sàn.']]; T.CAP.h3 = [[7, 'Và nhìn ống cầu *12 quả*'], [4, 'hơi khác một chút.']];
  T.CAP.h4 = [[2, 'Còn bạn:'], [4, 'quả cầu cuối cùng,'], [4, '*đổi lấy căn nhà,*'], [5, 'hay *giữ lại để đánh?*']];
  texts.push({ id: 'h-card', text: 'CHƯƠNG 7 CÒN BẠN?', t0: CUT.H0 + .3, t1: CUT.H1, box: [620, 400, 1800, 680] }, { id: 'end', text: 'ĐỔI LẤY CĂN NHÀ HAY GIỮ ĐỂ ĐÁNH?', t0: CUT.H4 + 1, t1: T.clock, box: [200, 220, 1300, 620] });
  stop.push(CUT.H4 + 4.5);
  const P = DAY, after = t => { dust(g, t, P.beam, .55); vignette(g, P.shade, .35); }, R1 = CUT.H1 + .3;
  const shots = {
    H0: t => chapterCard(g, t, CUT.H0, 7, 'CÒN BẠN?', 'Tối thứ Ba, thế giới thật'),
    H1: t => { g.save(); cam(1, 960, 560); court(g, t, { P, k: 0, hy: 640, z: .72, people: false, beams: 1 }); rally(g, t, P, { t0: R1, period: 2.4, exJ: EX.smile, exB: EX.smile }); g.restore(); canister(g, 1780, 1060, 30, 9, 1); after(t); },
    H2: t => { // he bends for a broken feather
      const q = t - CUT.H2, pk = at('h2', 7), b = ss(seg(t, pk - .6, pk)) - ss(seg(t, pk + .4, pk + 1.2)), u = 135; blurBg(8, b2 => court(b2, t, { P, k: 0, hy: 600, z: .85, people: false }));
      const pose = { ...STAND, hip: [0, -4.1 + 1.2 * b], lean: .9 * b, hd: .3 * b, hn: [lerp(-.4, 3.4, b), lerp(-3.7, -.3, b)], en: 1 }; fig('jerry', 640, 1500, 1350, pose, { ...EX.calm, look: [.6, .8] }, { racket: false }, { ...K.L(P), rimW: 10 });
      const hx = 640 + pose.hn[0] * u, hy = 1500 + pose.hn[1] * u; if (t < pk) feather(g, 640 + 3.4 * u + 40, 1460, .1, 70); else feather(g, hx + 30, hy - 10, -1.2 + .3 * b, 70); after(t);
    },
    H3: t => { // the tube of twelve, the feather tucked under the lid
      const q = t - CUT.H3, k = ss(seg(q, .8, 1.6)); blurBg(10, b => court(b, t, { P, k: 0, hy: 560, z: .9, people: false })); g.save(); cam(1 + q * .03, 960, 600);
      canister(g, 1180, 1060, 62, 12, 0); feather(g, lerp(700, 1130, k), lerp(420, 400, k), lerp(-.4, -1.45, k), 80); const m = g.getTransform();
      lit(g, a => { a.setTransform(m); a.translate(560, 560); a.scale(130, 130); head(a, CAST.jerry, { ...mixEx(EX.calm, EX.smile, seg(q, 1.4, 2.0)), look: [1, .5] }, .04); }, { rim: '#FFF3C4', rimW: 11, shade: P.shade, shA: .35, shW: 50, dir: [.8, -1] }); g.restore(); after(t);
    },
    H3a: t => { // a new shuttle out of the tube, held up to the light
      const q = t - CUT.H3a, u = ss(seg(q, .1, 1.2)); g.fillStyle = '#F0A95E'; g.fillRect(0, 0, W, H); K.rays(g, 960, 300, '#FFF3C4', .45, t, 10, 1500); g.save(); cam(1 + q * .03, 960, 540);
      const sx = 960, sy = lerp(900, 470, u); shuttle(g, sx, sy, -Math.PI / 2, 110, { glow: .25 }); glove(g, sx + 60, sy + 330, 150, -Math.PI / 2 - .2, .9, CAST.jerry.skin, CAST.jerry.shirt); g.restore(); dust(g, t, '#FFF3C4', .7); vignette(g, '#7A3E1E', .3);
    },
    H4: t => endCard(t, CUT.H4, 'ĐỔI LẤY CĂN NHÀ', 'HAY GIỮ ĐỂ ĐÁNH?'),
  };
  ev.push({ t: CUT.H0, type: 'boom', v: .5 }, ...contacts(R1, 2.4, CUT.H1, CUT.H2).map((t, i) => ({ t, type: 'tok', i })), { t: CUT.H3 + 1.6, type: 'pop', v: .5 }, { t: CUT.H4, type: 'boom' });
  return { shots, ev, texts, stop };
}
