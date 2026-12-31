// <điền: tên tập>. 16:9 (1920×1080). Timing scaffold only, expand to the target length: replace the lines, the chapters and the shots with this episode's story.
// Layout: film.js holds the cold open, the title and the timeline; each chapter lives in chN.js and is laid out line after line by T.
// A full film built this way: assets/example-wide (8 chapters, legacy duration).
import * as K from './kit.js';
import { court, crowd, rail, liveBug, flood, chapterCard, fall, feathers, NIGHT, DAY } from './world.js';
import ch1 from './ch1.js';
const { g, W, H, INK, YEL, EX, READY, seg, ss, dust, vignette, shadow, cam, fig, L, title, words, endCard, film, many, timeline } = K;

// ---------- chapter 0, by hand: cold open and title ----------
const VO = { a1: .3, t1: 3.2 }, CUT = { s1: 0, s2: 2.8, c1: 6.6 };
const CAP = { a1: [[5, 'Cả sân đang *nín thở.*']] }; // t1 is said under the title: no caption
// ---------- from here on, every line follows the one before ----------
const T = timeline({ VO, CUT, CAP }, CUT.c1 + 3.3);   // chapter cards need about 3.3 s to read
const chapters = [ch1(T)];
T.cut('H0'); T.say('h1', .4); T.wait(12);            // end card: 10–20 s, for YouTube's end screen
T.CAP.h1 = [[4, 'Còn bạn, *chọn gì?*']];
const DUR = T.done();

const P = NIGHT, S = Object.assign({}, ...chapters.map(c => c.shots), {
  s1: t => { const q = t - CUT.s1; g.save(); cam(1 + q * .015, 960, 600); court(g, t, { P, hy: 600, z: .6, up: .4 }); for (const [who, x, flip] of [['jerry', 640, false], ['ban', 1290, true]]) { shadow(g, x, 820, 70, P.shade, .5); fig(who, x, 820, 290, READY, EX.focus, { flip }, { ...L(P), rimW: 5, shA: .45 }); } g.restore(); flood(g, 380, -20, '#FFF3C4', .2); flood(g, 1540, -20, '#FFF3C4', .2); dust(g, t, P.beam, .5); vignette(g, P.shade, .45); liveBug(g, t); },
  s2: t => { court(g, t, { P, hy: 600, z: .6 }); g.fillStyle = 'rgba(4,21,28,.45)'; g.fillRect(0, 0, W, H); title(t, VO.t1, words.t1, [['NẾU LUẬT CHƠI', 0, 96, 330, '#FFF8E4', INK], ['ĐỔI', 3, 160, 520, YEL, INK], ['THÌ SAO?', 4, 130, 680, '#FFF8E4', INK]]); },
  c1: t => chapterCard(g, t, CUT.c1, 1, 'BÌNH THƯỜNG THÌ SAO', 'Một dòng phụ'),
  H0: t => endCard(t, T.CUT.H0, 'BẠN', 'CHỌN GÌ?'),
});

film({
  VO, CAP, CUT, DUR, shots: S, stop: [CUT.s2, CUT.c1, T.CUT.H0 + 2, ...chapters.flatMap(c => c.stop || [])],
  ev: [...chapters.flatMap(c => c.ev || []), { t: CUT.s1, type: 'crowd', d: 2.6 }, { t: CUT.c1, type: 'boom', v: .6 }, { t: T.CUT.H0, type: 'boom' }],
  texts: [...chapters.flatMap(c => c.texts || []), { id: 'title', text: 'NẾU LUẬT CHƠI ĐỔI THÌ SAO?', t0: VO.t1 + .3, t1: CUT.c1, box: [400, 220, 1520, 700] }, { id: 'c1', text: 'CHƯƠNG 1 BÌNH THƯỜNG THÌ SAO', t0: CUT.c1 + .3, t1: CUT.c1 + 3.3, box: [620, 400, 1800, 680] }, { id: 'end', text: 'BẠN CHỌN GÌ?', t0: T.CUT.H0 + 1, t1: DUR, box: [200, 220, 1300, 620] }],
});
