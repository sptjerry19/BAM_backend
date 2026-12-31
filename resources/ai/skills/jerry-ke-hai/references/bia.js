// Chép vào tập thành cover.js, rồi đổi chữ, nhân vật, biểu cảm và vật chứng theo chuyện mới.
// scripts/bia.cjs mở tệp này trên canvas #c đúng khổ phim. Hệ tọa độ dọc 720 × 1280.
import { createNetHai } from './assets/net-hai/index.js';

const LINES = ['ĐỔ TẠI', 'CÂY VỢT!']; // Hai dòng, tổng 2–5 tiếng. Dòng dưới vàng, là từ gây cười.
const ink = '#1b1426';
const g = document.querySelector('#c').getContext('2d', { alpha: false });
const nh = await createNetHai(g);

nh.stage(({ actor, racket, rays, group, path }, w, h) => {
  // Phủ tối nền để chữ và mặt nổi lên.
  const shade = g.createLinearGradient(0, 0, 0, h);
  shade.addColorStop(0, '#08193866'); shade.addColorStop(0.5, '#0c2c56aa'); shade.addColorStop(1, '#11274533');
  g.fillStyle = shade; g.fillRect(0, 0, w, h);

  // Một khuôn mặt lớn đang phản ứng, mắt nhìn về vật chứng.
  const x = 465, y = 1590, z = 1.8, hand = [180, 1080];
  rays(160, 780, 0.7);
  actor('ban', x, y, z, {
    eyes: 'angry', sweat: 1, blush: 0.5, mouth: 'o', open: 1, gx: -7, gy: -2, tilt: 0.08,
    arms: [[(hand[0] - x) / z, (hand[1] - y) / z, -124, -226, null, 1, 'fist'], [57, -228, 114, -276]],
  }, 1.4);
  racket(...hand, -0.08, 1.6);
  group(...hand, 0, 1.75, () => { // Nắm tay vẽ sau cùng để ôm cán vợt.
    const fist = new Path2D(); fist.arc(0, 0, 14.5, 0, 7);
    path(fist, '#f6c299', ink, 2.8);
    path('M-12 3 Q-6 -6 2 -1 M2 13 L1 9 M7 11 L6 6', null, ink, 2);
  });

  // Chữ nằm trong y 170–520 để không mất khi lưới TikTok cắt còn 3:4.
  group(360, 0, -0.05, 1, () => LINES.forEach((text, i) => {
    let px = i ? 132 : 104;
    g.textAlign = 'center'; g.textBaseline = 'middle'; g.lineJoin = 'round';
    do g.font = `900 ${px}px BVP`; while (g.measureText(text).width > 590 && --px);
    const top = i ? 400 : 260;
    g.lineWidth = px * 0.19; g.strokeStyle = ink;
    g.strokeText(text, 0, top + 7); g.strokeText(text, 0, top);
    g.fillStyle = i ? '#ffdc38' : '#fffdf6'; g.fillText(text, 0, top);
  }));
}, { bg: [1.3, 0, 60], vignette: false });
