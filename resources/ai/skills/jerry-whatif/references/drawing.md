# Vẽ 2D và các lớp đồ họa

Đây là phong cách mặc định cho phim ngang, bản thử và video dọc. Mỗi cảnh dùng một chủ thể rõ, hai hoặc ba tông trên mỗi vật, bóng chân và một nguồn sáng có lý do. Tách tiền cảnh, người chơi và hậu cảnh bằng độ sáng. Giữ nét riêng của Jerry qua kính, tóc, áo và tư thế. Bỏ chi tiết nền nếu khó nhìn thấy quả cầu trên điện thoại.

Dùng dáng lấy đà, chạm và hồi vị riêng. Giữ khung trên phản ứng khi cần một nhịp hài. Với cảnh so sánh, giữ nguyên góc, điểm xuất phát và tốc độ phát lại, thay đúng một biến. Dùng nét vẽ quỹ đạo, cận điểm chạm, mốc vàng hoặc chia đôi màn hình nếu mắt thường khó phân biệt. Trở về hành động ngay sau khi thấy khác biệt.

Đọc directing.md để chọn cách diễn và kiểm cảnh. Mặc định phim ngang dùng wide.md, các tọa độ 1080×1920 bên dưới dành cho bản dọc.

Mọi thứ import từ `./kit.js` (nó gồm cả `engine.js` và `/core/lib.js`). Mỗi cảnh là một hàm `t => …` vẽ khung ở giây `t`, không nhớ khung trước, không `Math.random` (dùng `hash(i)`, `vnoise(t)`, `mulberry(seed)`).

**Mục lục:** 1 Dòng thời gian · 2 Nhân vật · 3 Tư thế và cú đánh · 4 Bối cảnh, ánh sáng · 5 Quả cầu · 6 Chữ · 7 Cảnh có sẵn · 8 Công thức khung hình · 9 Lỗi đã gặp · 10 Tiếng động và nhạc

## 1. Dòng thời gian
```js
const VO = { a1: .15, … };        // giây bắt đầu mỗi dòng lời
const CUT = { s1: 0, s2: 1.55 };  // giây bắt đầu mỗi cảnh
const CAP = { a1: [[4, 'Đối thủ bật nhảy.'], [1, '*Đập!*']] }; // [số tiếng được đọc, chữ hiện]
film({ VO, CAP, CUT, DUR, shots: S, ev, texts, stop });
```
`film` dừng với lời báo rõ khi hai dòng lời chồng nhau, thiếu cảnh, hoặc số tiếng trong `CAP` không khớp giọng. Giây của từng từ: `VO.b1 + words.b1[i][0]`. Cho hình xảy ra đúng từ mang nghĩa: số 300 rời vợt khi giọng nói "ba trăm", không sớm hơn. `stop` là giây phụ đề phải biến mất (lúc va chạm). Dòng không có trong `CAP` (câu tên phim) chỉ vào file phụ đề rời.

Riêng bản dọc, thử 20–26 cảnh, 7–9 cảnh trong 15 giây đầu, cảnh trả giá dài 4 giây.

## 2. Nhân vật
`fig(ai, x, y, cao, tưThế, nétMặt, tùyChọn, ánhSáng)`: `x, y` là điểm giữa hai chân, `cao` là px cả người. Quay mặt sang phải; `{flip: true}` quay trái.
- `ai`: `'jerry'`, `'ban'`, `'khach'` (ông khách hói tóc bạc), `'ba'` (bà bán trà đá), `'be'` (đứa nhỏ đội mũ), `'bv'` (chú giữ xe), `'tt'` (trọng tài, áo trắng). Bốn vai sau đã xuất hiện ở hai tập: dùng lại cho người quen ngoài sân. Vai mới: thêm một mục `CAST` trong `engine.js` của tập, và kiểu tóc trong `head` nếu cần.
- `nétMặt`: `EX.calm cocky focus shock dead worry yell smile joy sad`; trộn bằng `mixEx(a, b, k)`; sửa lẻ bằng `{...EX.sad, look: [.8, .5], lid: .4}`. Chớp mắt: `lid: Math.max(e.lid, blink(q, .7, 2.1))`.
- tùy chọn: `glove: '#FFFFFF'` (găng tay), `racket: false`, `hole: 1` (vợt thủng), `blow: 0..1` (tóc bạt), `askew` (kính lệch), `ol` (độ dày viền, khoảng .042 cho cận cảnh), `glint` trong nét mặt (ánh kính).
- `ánhSáng`: `{...L(P), rimW: 8, shA: .45}`; `dir` chỉ về nguồn sáng; `flat: màu` biến thành bóng đặc cho khung va chạm.
- `backView(g, x, y, u, {arm, rk, tilt})`: Jerry từ sau lưng, gọi bên trong `lit`.

## 3. Tư thế và cú đánh
Tư thế theo đơn vị (người cao 10, gốc ở sàn): `hip, lean, hd` (đầu), `hn/hf` (tay gần/xa), `fn/ff` (chân), `en/ef` (hướng khuỷu, 1 xuống, −1 lên), `rk` (góc vợt từ thẳng đứng). Có sẵn `STAND READY WIND DROP OVER FOLL BLOCK SIT`, `air(p)` khi nhảy. Nội suy: `keys(q, [[0, READY], [.4, WIND], [.6, OVER, ei]])`. Cả cú đánh trên đầu: `stroke(t − giâyChạm)`.

**Điểm chạm lấy từ khớp tay, không ước bằng mắt**: `const C = sweet(x, y, cao, OVER, flip)` là tâm mặt vợt; cho cầu tới đúng `C` ở đúng giây chạm. Người xem kênh này chơi cầu, cầu lệch vợt là thấy ngay.

## 4. Bối cảnh, ánh sáng
- `gymSide(g, P, cam, hy, z, {t, k, net: 0, holes, beams})`: sân nhìn ngang; `cam` là tọa độ thế giới ở giữa khung, `hy` là chân tường.
- `gymEnd(g, P, {k})`: nhìn dọc sân qua lưới, cửa sổ tròn ngược sáng; thêm `netFront`.
- `blurBg(px, b => gymSide(b, …))` cho nền mờ sau cận cảnh (nhớ vẽ vào `b`).
- `beam` tia sáng, `rays` tia tỏa, `dust` bụi nắng, `shadow` bóng chân, `vignette` luôn vẽ cuối.
- Bối cảnh ngoài sân thì tự vẽ: trời chuyển màu, 2–3 lớp khối, một nguồn sáng, một đạo cụ nhận ra ngay. Xem `city` và `pho` trong phim mẫu để lấy cách làm, rồi dựng nơi khác.

## 5. Quả cầu
`shuttle(g, x, y, hướngBay, cỡ, {glow, spin, n})`, đế đi trước; `n` là số lông còn lại (16 → 0). `feather(g, x, y, góc, cỡ, {glow})` là một chiếc lông rời. `wind(…)` là gió bám quanh cầu. `trail(g, x0, y0, x1, y1, dày, mờ)` là vệt vàng. `hole(…)` là lỗ thủng hình quả cầu, `shuttlePath` để dùng hình quả cầu làm cửa chuyển cảnh.

## 6. Chữ
- `chip(nhãn, số, đơnVị, k, nóng)`: ô số ở trên, `nóng = 1` khi luật bật. Giữ một biến số xuyên phim.
- Khổ ngang: xem [wide.md](wide.md) cho khung hình, `timeline()` và `shots.py`.
- `bars([[nhãn, giáTrị, màu], …], hiệnTại, tối đa, k)`: so sánh trên cùng một thang. Kéo nhân vật lên để bảng không che mặt.
- `title(t, VO.b1, words.b1, [[chữ, chỉSốTừ, px, y, màu, viền], …])`: hai dòng liền nhau cách ít nhất 1,15 × cỡ chữ của dòng dưới, vì dấu tiếng Việt chồng cao.
- `endCard(t, t0, dòng1, dòng2)`: cần ≥ 3,2 s.
- Vùng an toàn: x 90–960, y 230–1480. Phụ đề chiếm khoảng y 1290–1470: đừng để mặt, tay hay điểm chạm ở đó.
- ` ` giữ hai tiếng trên một dòng ("phông cầu"). Chỉ dùng font `BVP` có sẵn, nhiều font khác đặt sai dấu.
- Khai chữ lớn trong `texts` để máy kiểm thời gian đọc.

## 7. Cảnh có sẵn
`leap(t, u, k)` (đối thủ bật nhảy ngược sáng, chạm ở u = .97), `insertHit(t, t0, giâyChạm, k)` (siêu cận cú chạm), `endCard`. Dùng `leap` để mở hoặc đóng khung phim, nhưng không mở mọi tập bằng nó.

## 8. Công thức khung hình
| Khung | Cách đặt |
|---|---|
| Toàn | cao 620–900, chân y 1590–1640, `hy` 1330–1430 |
| Trung | cao 1650–2150, chân y 2060–2560, nền mờ 7–10 px |
| Cận mặt | gọi `head` trong `lit`, 290 px mỗi đơn vị |
| Phản ứng | sau mỗi hình vô lý phải có một khung mặt, giữ 1–2 s |
| Va chạm | 2 khung vàng + 2 khung mực bóng đặc, rồi `shake` |
| Máy quay | đứng yên hoặc `cam(1 + q * .02)`; năng lượng đến từ cắt cảnh và nhân vật |

## 9. Lỗi đã gặp
- Tay gần che mặt khi lấy đà: đưa `hn` ra sau đầu (x ≤ −2,3).
- Vệt cầu đi xuyên mặt: vẽ `trail` trước nhân vật, hoặc cho qua trên đầu.
- Áo teal trên nền teal, vật sáng giống quả cầu đứng gần quả cầu thật: đổi nền hoặc bỏ vật thừa.
- Số trên ô chạy trước hoặc sau lời.
- Nhiều nhân vật `lit` trong một khung là bình thường; đặt `g.setTransform` bên trong `lit` phải là `a.setTransform(m)` với `m = g.getTransform()` (hàm `fig` đã lo).
- Giữa cảnh quên `g.restore()` làm cảnh sau lệch.

## 10. Tiếng động và nhạc
`ev: [{t, type, v?, d?}]`, loạt giống nhau dùng `many([giây…], 'tok')`. Loại: `smash tok swing boom jump step cloth glint twang ping debris brake wind rip zip gasp pop fly splash drip flip tick count heart crowd rewind whistle laugh`; `brake wind zip fly crowd rewind laugh` cần `d` (giây). `gasp` là cả đám đông hít vào. Cần tiếng khác thì thêm vào `SOUNDS` trong `audio.py` của tập.

`mix.py`: `tension(t0, t1)`, `groove(t0, t1, bpm, [hợp âm], [nốt])`, `toms`, `chord`, `pad`, `bed` (tiếng phòng), `quiet=[(t0, t1)]` tắt hẳn nhạc. Tăng `bpm` khi leo thang. `finish()` tự hạ nền dưới từng câu để giọng rõ.
