# Vẽ và đạo diễn theo Jerry Nét Hài

## Chuẩn hình

So với `preview-jerry-2d/Jerry-demo.mp4` trong kho. Đây là mẫu được duyệt. `assets/net-hai/rig.js` chứa hình vẽ thật và `motion.js` chứa các tư thế cùng nhịp camera gốc. Hình A, B, C và bản phim tham khảo ban đầu chỉ dùng để hiểu quá trình thiết kế.

| Vai | Giữ cố định | Điểm diễn |
| --- | --- | --- |
| `jerry` | Mái đen quét lệch, kính chữ nhật bo tròn viền tối, áo xanh ngọc #24B8A8 | Liếc trong gọng kính, nhướn lệch mày, khựng rồi ngượng |
| `ban` | Tóc nâu dựng, thân rộng hơn, áo cam #FF8739 | Nghiêng về người chính, nén cười rồi mới đưa tay lên |
| `nu` | Áo lam #335CAE, tóc nâu buộc cao, dây cam, váy quần xanh sẫm | Hạ mí, hất cằm, đuôi tóc quật trễ theo thân |

Lấy chân làm gốc. Dáng đứng cao khoảng 605 đơn vị khi `z=1`. Phần từ tóc tới cằm khoảng 42% chiều cao, bán kính khuôn mặt 115×114, viền 3, thân Jerry rộng khoảng 120. Không vẽ mũi. Một mảng tối ở má dưới, một mảng tối ở cạnh áo, tay chân nhỏ có hai đường viền, giày hình viên nang. Tuyệt đối giữ tóc, gọng kính, màu áo và hình mặt qua các cỡ cảnh. Muốn thêm nhân vật, viết vai riêng trong mã tập, không sửa ba vai chuẩn.

Nền dọc dùng chính `san.png` trong demo. Nền `san-ngang.png` do ImageGen dựng theo cùng sân cho 16:9. Ánh sáng từ cửa sổ cao, xà đỏ, rèm xanh đậm, sàn ngọc và lưới trắng. Dùng chiều sâu của nền, bóng dưới chân và cỡ người để phân lớp. Cảnh mới ngoài sân có thể thay nền bằng `createNetHai(g,{court:new URL('./nen.png',import.meta.url).href})` đúng tỉ lệ hoặc truyền hàm vẽ nền. Nếu tạo bối cảnh mới bằng công cụ sinh ảnh, yêu cầu nền trống và vẽ người cùng vật di chuyển bằng mã.

## Sáu đoạn dùng lại độc lập

`nh.shot(beat, giây_cục_bộ, tùy_chọn)`. Giây 0 của mỗi đoạn là đầu đoạn đó. Thời gian ngoài khoảng sẽ dừng ở tư thế biên. Không lặp một đoạn để kéo dài cảnh.

| beat | Gốc 30 fps, từ F0 | Độ dài | Điểm diễn và máy |
| --- | --- | --- | --- |
| `boast` | F0–62 | 2,10 s | Toàn thân chính diện, nâng ngón trỏ, thu khung ở 0,56–0,80 s, sau đó nhắm mắt |
| `serve` | F63–129 | 2,23 s | Cận người cầm cầu rồi mở ra. Nhún, buông cầu ở 1,47 s, chạm dây ở 1,80 s. Đuôi tóc tiếp tục văng |
| `flight` | F130–158 | 0,97 s | Cận theo quả cầu, nền cửa sổ dịch chéo và nghiêng nhẹ, đế đổi hướng ở đỉnh quỹ đạo |
| `miss` | F159–237 | 2,63 s | Kéo tay, dồn chân, cung vợt vút qua ở 0,78 s. Khi nghe hụt mới mở mắt, máy siết gần thêm 25% |
| `bonk` | F238–302 | 2,17 s | Cận phản ứng. Chạm ở 0,40 s, co đầu tối đa sau 0,095 s, rung ngắn rồi ngước mắt, giọt mồ hôi đến muộn |
| `duo` | F303–395 | 3,10 s | Jerry trước trái, Bạn sân sau phải. Bạn sân khựng rồi cười từ 0,47 s, Jerry chậm hơn mới đưa tay, máy tiến nhẹ |

Mốc đầu đoạn liên tục là 0, 2,10, 4,33, 5,30, 7,93 và 10,10 giây. Với `serve`, `miss` và `bonk`, dùng `moment(beat,t,CUT[id],24)` và `cue(beat,CUT[id],24)` cho tập 24 fps để hình và tiếng chia sẻ mốc. Ví dụ cú phát ở giây 3,90 của demo thành 94/24 giây. Ở 30 fps muốn so đúng mẫu, lấy thời gian gốc theo `f/30 - beats[beat].start`.

- `open` là mức mở miệng 0–1 của vai nói. Truyền `faces: {ban: {open: ..., mouth:'line'}}` khi Bạn sân nói thay vì cười.
- `cast: {nu:'ban'}` đổi người phát sang Bạn sân. Các khóa `faces`, `cast` và điểm bám trả về dùng tên vai gốc trước đổi. Nếu đổi vai, xem lại cỡ tóc và khoảng trống. Chỉ sửa biểu cảm qua `faces`, dùng `stage` khi đổi tay, chân hay vị trí chạm.
- `headShuttle` mặc định tắt. Bật cho `bonk` hoặc `duo` nếu đúng tình huống. `fxText:false` bỏ chữ tượng thanh. Gọi `overlay(rig,anchors,state)` để vẽ đạo cụ trong cùng hệ tọa độ sau người, trước khi camera được trả lại.
- Bản dọc giữ đúng nhịp và góc demo. Với bản ngang, bộ vẽ nới khoảng cách giữa hai người, mở đường cầu, thay khung nền, giữ đồng tỉ lệ người và vợt.

## Dựng động tác mới

Dùng `nh.stage((rig,W,H)=>{...}, {bg,view})` mỗi khung. `W×H` là 720×1280 hoặc 1280×720, bằng 2/3 kích thước xuất Full HD. Nền `bg=[zoom,dx,dy,góc,lật]` hoặc hàm `(g,W,H)=>{}`. Máy tiền cảnh `view=[tâmX,tâmY,zoom,dx,dy,góc]`. Đơn vị góc là radian. Vẽ trong `stage`, không tự đặt lại kích thước canvas, không giữ trạng thái giữa hai khung.

- `rig.actor(vai,x,y,z,pose,t)` trả `{hair,strings,otherStrings}` trong hệ tọa độ hiện tại. `hair` là đỉnh tóc, `strings` và `otherStrings` là tâm mặt vợt của tay bên trái và phải trên hình hoặc null. Dùng `racketCenter(x,y,z,pose,arm)` nếu cần tọa độ trước khi vẽ.
- `pose.arms` có hai phần tử theo thứ tự bên trái rồi phải màn hình. Mỗi phần tử là `[tayX,tayY,điềuKhiểnX,điềuKhiểnY,gócVợt,cỡVợt,kiểuTay,đưaLênTrướcMặt]` tính từ gốc chân trước phóng. Dùng `null` cho góc nếu tay không cầm vợt. 0 là vợt hướng thẳng lên, góc dương quay theo chiều kim đồng hồ. Kiểu tay là `fist` hoặc `point`. Khi đưa tay ra trước mặt, đặt rõ điểm điều khiển cẳng tay.
- Thân và chân dùng `drop` hạ hông, `shift` dời vai, `hip` dời hông ngang, `feet` nửa độ rộng chân, `bend` cong gối, `fl/fr` dời chân, `footL/footR` âm để nhấc chân. Giữ chân trụ đứng yên khi chuyển lực. `tilt` nghiêng đầu, `nod` gật theo trục dọc, `tail` đổi góc tóc, `squash` nén đầu trong cú giật.
- Mắt `bean, round, tight, worry, angry, laugh` qua `eyes`. Các mức `blink, lid, blush, sweat` trong 0–1. `gx,gy` dời con ngươi khoảng ±6, `dx,dy` dời cả cụm mặt. `brow` lệch hai mày, `lift` nâng mày, `grin` từ −1 đến 1, `mouth` chọn `line, o, wobble`.
- `rig.shuttle(x,y,góc,cỡ)` lấy tâm đế làm gốc. Phần lông hướng lên khi góc 0. Với vận tốc `vx,vy`, góc đế đi trước là `Math.atan2(-vx,vy)`. Đặt cầu trên `strings` ở đúng khung chạm, cho nó bay tự do sau đó. Khi chỉ vung hụt, không thêm tiếng chạm.
- Nhập `sample,keys,ease,pulse,blink` từ `index.js`. Lấy dáng mới bằng `sample('serve',q).actors.nu.pose`, sửa theo cảnh. `keys(q,t0,v0,t1,v1,...)` nội suy các khóa số. `ease(q,a,b)` tăng 0→1, `pulse(q,a,b,c,d)` lên rồi hạ, `blink(q,...mốc)` chớp tại những giây đã định. Dùng chuyển động có nguyên nhân, tránh lắc máy trong mọi cảnh.

## Xuất hình

`still.cjs <beat> <giây> <out.png>` mặc định xuất dọc Full HD. Thêm `--wide` để xuất ngang, `--actor jerry|ban|nu` để đổi vai chính trừ `flight`, `--no-fx` để bỏ chữ hiệu ứng, `--head-shuttle` để thêm cầu trên tóc. Dùng tên tệp mới. Từ tập có cảnh tùy biến, dùng `still.mjs` của What If để lấy đúng khung. Khi cần ảnh chân dung sạch, dùng `stage` với nền trơn, giữ đủ đỉnh tóc, chân và vợt.

## Nguồn nền ngang

Dùng lại nền đã lưu ở `assets/net-hai/san-ngang.png`. Khi cần dựng lại, ảnh đích là `preview-jerry-2d/demo/san.png`, ảnh tham khảo kiến trúc là `preview-jerry-2d/03-do-cau-ngang-v2.png`. Lệnh ImageGen gốc cho nền ngang dưới đây chỉ áp dụng khi cần vẽ lại sân.

~~~text
Outpaint the empty background plate of image 1 for landscape animation, create one horizontal 16:9 widescreen image. Image 1 is the edit target. Image 2 only a guide to surrounding architecture and colors, DO NOT include any people, rackets or balls. Render the same indoor Vietnamese badminton hall as image 1, same head-on camera angle across the net, same bright cel animation color and very crisp flat graphic vector outlines, warm light coming down the windows, coral I-beams, cool navy curtain covering back wall completely, high windows with low blue city silhouettes and a few bright treetops, large pendant lights in the roof, single horizontal white-taped badminton net across the middle at 49% image height, blue posts, one yellow wood bench with water bottle on right behind the net as on image 1. Bright emerald green badminton court with clean white line markings in perspective fills bottom 37 percent. Leave clear floor across entire foreground, accurate badminton court not tennis. Empty central space for the cast to be drawn later. NO characters, no rackets, no shuttlecock, no silhouettes of people, no letters or branding, no motion graphics, no captions or borders. This is a clean animation environment only, stay as close as possible to image 1 while extending into the wider format of image 2.
~~~
