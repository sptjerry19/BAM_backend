// <điền: tên tập>. Khung chạy được ngay: thay lời, mốc và cảnh bằng truyện của tập này.
import * as K from './kit.js';
const { g, W, H, INK, YEL, EX, STAND, READY, WIND, OVER, BLOCK, SIT, stroke, clamp, lerp, seg, ss, eo, ei, eio, back, hash, vnoise, TAU, pal, shuttle, wind, hole, beam, gymSide, gymEnd, rays, dust, vignette, shadow, trail, keys, mixEx, sweet, rr, ln, words, dur, text, title, chip, bars, cam, shake, blurBg, L, fig, blink, leap, insertHit, endCard, film, many } = K;

// ---------- one timeline: seconds. Line lengths and word times are printed by tts.py ----------
const VO = { a1: .15, a2: 2.5, b1: 5.6, h1: 9.4 };
const CUT = { s1: 0, s2: 1.5, s3: 2.2, s4: 5.2, s5: 9.0, s6: 12.0 };
const DUR = 15.4;
// [words spoken, caption]; *key* words are yellow;   keeps two words on one line. No CAP for the line spoken under the title.
const CAP = { a1: [[4, 'Đối thủ *bật nhảy.*']], a2: [[4, 'Bạn đã *sẵn sàng.*']], h1: [[4, 'Còn bạn, *chọn gì?*']] };

const S = {
  s1: t => leap(t, seg(t, -.28, 1.9), 0),
  s2: t => { insertHit(t, 1.5, 1.9); chip('TỐC ĐỘ CẦU', '300', 'km/h', seg(t, 1.92, 2.1)); },
  s3: t => { // medium shot: figure about 1650–2150 px tall, feet below the frame
    const P = pal(0), q = t - CUT.s3; blurBg(9, b => gymSide(b, P, -500 + q * 14, 1500, 1.35, { t })); g.save(); cam(1 + q * .02, 540, 900);
    fig('jerry', 400, 2560, 2150, keys(q, [[0, READY], [.6, BLOCK, x => back(x, 1.4)]]), { ...mixEx(EX.focus, EX.cocky, seg(q, 1, 1.3)), lid: Math.max(.2, blink(q, .75)) }, { ol: .042 }, { ...L(P), rimW: 11, shW: 60 }); g.restore(); dust(g, t, '#FFF3C4', .6); vignette(g, P.shade, .35);
  },
  s4: t => { const P = pal(0); gymSide(g, P, 230, 1420, 1.5, { t, beams: .5 }); dust(g, t, '#FFF6C8', .9, 70); vignette(g, P.shade, .35); title(t, VO.b1, words.b1, [['NẾU LUẬT CHƠI', 0, 92, 340, INK, '#FFF8E4'], ['ĐỔI', 3, 150, 520, YEL, INK], ['THÌ SAO?', 4, 130, 676, INK, '#FFF8E4']]); },
  s5: t => { // full shot at night: the rule is on
    const P = pal(1), q = t - CUT.s5, h = 1.5, C = sweet(460, 1640, 900, OVER, false); g.save(); cam(1 + .03 * q, 480, 1300, ...shake(t, CUT.s5 + h, 26)); gymSide(g, P, -700, 1430, 1.15, { t, k: 1 }); shadow(g, 460, 1640, 230, P.shade, .6);
    fig('jerry', 460, 1640, 900, stroke(q - h), q < 1.2 ? EX.focus : EX.yell, {}, { ...L(P), rimW: 9, shA: .45 });
    if (q < h) { const u = seg(q, .1, h); shuttle(g, lerp(900, C[0], u), lerp(-120, C[1], u * u), 2.1, 36, { glow: 1 }); } else { const u = seg(q, h, h + .14); trail(g, ...C, lerp(C[0], 1250, u), lerp(C[1], -700, u), 34, 1 - seg(q, h + .14, h + .45)); }
    g.restore(); dust(g, t, P.beam, .5); vignette(g, P.shade, .5);
  },
  s6: t => endCard(t, CUT.s6, 'BẠN', 'CHỌN GÌ?'),
};

film({
  VO, CAP, CUT, DUR, shots: S, stop: [CUT.s6],
  ev: [{ t: .06, type: 'jump' }, { t: 1.65, type: 'swing' }, { t: 1.9, type: 'smash' }, { t: 10.3, type: 'swing' }, { t: 10.5, type: 'smash' }, { t: CUT.s6, type: 'boom' }], // sounds: see SOUNDS in audio.py
  texts: [{ id: 'title', text: 'NẾU LUẬT CHƠI', t0: VO.b1 + .3, t1: CUT.s5, box: [180, 250, 900, 360] }, { id: 'end', text: 'BẠN CHỌN GÌ?', t0: CUT.s6 + 1, t1: DUR, box: [140, 240, 940, 590] }], // big type the viewer must have time to read
});
