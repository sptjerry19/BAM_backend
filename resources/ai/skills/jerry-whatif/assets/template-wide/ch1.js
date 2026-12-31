// Chapter 1 — <điền: tên chương>. A chapter: lay out its lines and shots on T, return { shots, ev, texts, stop }.
import * as K from './kit.js';
import { court, rally, board, DAY, feathers } from './world.js';
const { g, EX, shuttle, dust, vignette, cam, many } = K;
export const contacts = (t0, period, a, b) => { const o = []; for (let t = t0; t < b; t += period / 2) if (t >= a) o.push(t); return o; }; // shuttle hits in a rally

export default function ch1(T) {
  const { VO, CUT, say, cut, wait, cap, at } = T, ev = [], texts = [], stop = [];
  cut('B1'); say('b1', .4); wait(.4);       // a shot starts, its line follows .4 s later
  cut('B2'); say('b2', .3); wait(.8);
  cap('b1', { key: ['Kèo quen.'] }); cap('b2', { sub: [['Mười sáu', '16']], key: ['16 chiếc lông.'] });
  const P = DAY, R = CUT.B1 + .3;
  const shots = {
    B1: t => { g.save(); cam(1 + (t - CUT.B1) * .012, 960, 560); court(g, t, { P, k: 0, hy: 640, z: .72, people: false, beams: 1 }); rally(g, t, P, { t0: R, period: 2.4 }); g.restore(); dust(g, t, P.beam, .55); vignette(g, P.shade, .35); },
    B2: t => { board(g, t); shuttle(g, 1000, 540, Math.PI, 125, { spin: (t - CUT.B2) * .5, glow: .2 }); feathers(t, at('b2', 0), 16, 0); },
  };
  ev.push(...contacts(R, 2.4, CUT.B1, CUT.B2).map((t, i) => ({ t, type: 'tok', i })));
  return { shots, ev, texts, stop };
}
