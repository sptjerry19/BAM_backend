# Dựng và duyệt hoạt hình Jerry Kể Hài

## Đọc mẫu trước khi chia cảnh

Nguồn đối chiếu trong dự án là `FDown.vn_Tai_video_Facebook_720p (HD)_95cd.mp4`, dọc 720 × 1280, 30 fps, dài khoảng 125 giây. Mốc dưới đây là giây trên phim gốc. Đọc cách hành động tạo ra tiếng cười, giữ nhân vật Jerry và viết tình huống riêng.

| Mốc | Cách mẫu dẫn mắt và tai | Quyết định khi dựng |
|---|---|---|
| 0–4 | Mở vào hệ quả giữa nhiều người | Cho thấy chuyện đã xảy ra, giữ kín nguyên nhân. Người chứng kiến phải nhìn về vật gây chuyện. |
| 14–17 | Cả nhóm chế giễu, nền chấm và tia đỏ, cắt sang tím và người run. Có khoảng im khoảng 0,81 giây. | Chỉ đổi nền biểu cảm ngay lúc đổi thế chủ động. Chuyển từ nét cười sang chột dạ trước khi kể tiếp. |
| 22–31 | Người đối đáp với cây, ngắt khoảng 0,68 giây trước chữ “cãi thua” | Dành một nhịp cho vật thể hoàn toàn tỉnh bơ. Cắt vào mắt hoặc tay người vừa thua lý. |
| 32–36 | Đoạn quát có mức RMS của cả bản phối khoảng −14,8 dB so với −16,8 dB trước đó | Đổi tốc độ, cao độ và độ bật phụ âm. Hạ nền lúc bắt đầu câu. Đây là số của bản phối, không suy ra mức riêng của giọng. |
| 58–61 | Chân hạ xuống, nước bắn nhẹ, giọng chốt tỉnh | Hình và tiếng phát sinh tại điểm chạm. Để âm nhỏ kết thúc trước chữ chốt. |
| 64–76 | Cửa, luồng đèn, khoảnh khắc va đập, tia truyện tranh, quát rồi hạ giọng và nín thở | Dẫn bằng vật chứng, đổi cỡ cảnh theo lực. Sau tiếng lớn phải nghe ra một câu nhỏ hoặc hơi thở. |
| 87–111 | Đổi phố, nhóm người và góc nhìn gần từ trên xuống điện thoại | Mở rộng không gian khi có người mới. Cắt đặc tả khi vật chứa thông tin quyết định. |

Đo lại bằng FFmpeg với hình thu về rộng 180 và `select='gt(scene,0.205)',showinfo`. Có 66 mốc biến đổi mạnh, gồm cả chớp sáng. Khoảng giữa hai mốc có trung vị 1,73 giây, nửa giữa 1,23–2,27 giây. Trên tiếng tổng, `silencedetect=noise=-38dB:d=0.32` cho 28 khoảng yên, trung vị 0,656 giây, nửa giữa 0,47–0,81 giây. Dùng để chọn nhịp ban đầu, tránh cắt cơ học hoặc coi mọi chớp sáng là một cảnh mới.

Ước lượng độ cao bằng tự tương quan cửa sổ 40 ms, trượt 10 ms. Trong tiếng tổng của mẫu, trung vị ước tính khoảng 167 Hz ở 0–14 giây và 222 Hz ở 32–36 giây. Nhạc và hiệu ứng có thể làm lệch phép đo. Dùng chênh lệch để nghe đối chiếu, không ép mọi giọng về cùng một tần số.

## Dựng tập mới

Từ gốc dự án, cần Python với NumPy, SoundFile, SciPy và edge-tts khi thu mới, FFmpeg, FFprobe, Node, playwright-core và Chromium. Cần hai thư mục skill anh em để lấy nét và font. Không sửa chúng.

~~~powershell
$kh = (Resolve-Path 'skill-packages/tiktok-growth-studio-update/skills/jerry-ke-hai').Path
$env:LIB = Join-Path $HOME 'lemo-opuscar'
$py = Join-Path $env:LIB '.venv/Scripts/python.exe'
$ep = 'tap-moi'
& $py -B "$kh/scripts/studio.py" $ep
node "$kh/scripts/gallery.cjs" $ep
~~~

Nếu máy dùng bản Chromium khác với Playwright, đặt `PLAYWRIGHT_CHROME` trỏ tới tệp thực thi đã cài. Lệnh thứ nhất tạo bản sao bộ vẽ, bổ sung các vai và cử chỉ. Lệnh thứ hai xuất hai bảng `boi-canh.jpg` và `nhan-vat.jpg`. Đọc [quy trình thu](dung.md) cho lời. Tham khảo `demo-xin-nghi/story.js`, `render.cjs`, `mix.py` và `cover.js` cho cách ghi dữ liệu kiểm duyệt, đổi toàn bộ mốc và câu chuyện theo tập.

### Bối cảnh và góc máy

Bảng dưới giữ hướng dẫn cho 20 cảnh đầu. Xem [danh mục 15 nhóm bổ sung](danh-muc.md) cho 120 cảnh và 60 vai mới. Dùng [hướng dẫn phối cảnh](kho-dien.md) để lấy lớp gần, mã hành động, gợi ý quay và quy tắc kiểm duyệt. Các bảng ảnh tự tính số lượng theo tài nguyên của từng tập.

Chọn cảnh từ [sets.js](../assets/studio/sets.js). Mỗi lần chuyển nơi phải có nguyên nhân trên hình hoặc trong lời. Đặt đường chân trời, cao độ sàn, hướng sáng và đường nhìn trước nhân vật. Có tiền cảnh che đúng phần bị khuất, lớp diễn chính và dấu hiệu nhận biết địa điểm. Khi máy dịch, tiền cảnh di chuyển nhanh hơn nền. Khóa trục trái phải giữa hai người. Chỉ đảo trục sau một toàn cảnh định hướng. Dùng máy tĩnh cho câu tỉnh, cắt gần khi nhận ra điều gì, bám chân khi đuổi theo, ngước từ thấp khi cần giấu mặt. Chuyển động máy dừng trước khi mắt phải đọc.

| Mã và nơi | Cách dùng gợi ý | Lỗi phải loại |
|---|---|---|
| room · phòng ngủ | Ngang gối, đặc tả nhiệt kế rồi bật dậy | Chân xuyên chăn, gối nổi |
| work · văn phòng | Qua mép bàn nhìn người nhận tin | Điện thoại xuyên màn hình, khuỷu rời bàn |
| meet · phòng họp | Trục dài bàn dẫn tới người chủ trì | Hàng sau lớn hơn hàng trước |
| court · sân cầu | Toàn vị trí, cắt bên hông theo cầu | Hai lưới, sai phía, vợt rời tay |
| lockers · phòng thay đồ | Máy ngang mắt, cắt vào đồ vừa lấy | Đồ xuyên cánh tủ |
| counter · quầy thu ngân | Qua vai rồi nhìn xuống vật giao nhận | Vật đổi tay trước tiếp xúc |
| shop · cửa hàng vợt | Từ hàng vợt sang chiếc được chọn | Vợt biến mất khỏi tay |
| stand · khán đài | Toàn nhóm rồi cận một người cười trễ | Khán giả cùng chớp, nhìn sai hướng |
| street · phố | Máy bám ngang người chạy | Chân trượt nền hoặc xe đè người vô cớ |
| gate · cổng nhà thi đấu | Toàn biển nhận diện rồi qua ngưỡng | Đổi hướng chạy tại cửa |
| lift · thang máy | Khung chính diện chật, ngừng khi cửa mở | Cửa cắt người sai lớp |
| cafe · quán cà phê | Qua cốc tới người nghe | Cốc bay khi nhấc tay |
| clinic · phòng khám | Cận vật đo rồi nghiêng về bệnh nhân | Kết quả lộ sớm |
| bus · xe buýt | Qua tay vịn, nhân vật ngả sau khi xe phanh | Cả xe và người rung đồng pha |
| park · công viên | Ngang ghế, cắt theo đồ rơi | Bóng tách khỏi đất |
| kitchen · bếp | Từ trên xuống món đồ, ngẩng lên mặt | Tay xuyên mép bếp |
| gym · phòng tập tạ | Thấp sát sàn, gối chịu tải rồi mới nâng | Vật nặng tăng tốc như cầu |
| rooftop · sân thượng | Rộng lấy đường chân trời và gió | Tóc và vật nhẹ bay ngược hướng |
| garage · bãi xe | Nhìn qua xe, lộ người khi bước ra | Bánh quay sai chiều, sai phối cảnh |
| arena · sân chung kết | Toàn khán đài, cắt vào người bị soi | Đèn hoặc bảng điểm che quỹ đạo |

### Nhân vật và diễn xuất

Khóa mã trong [cast.js](../assets/studio/cast.js) xuyên tập. Giữ Jerry kính vuông áo xanh, Tuấn tóc nhọn áo cam và Linh theo Nét Hài. Duy trì viền mực tối, đầu lớn, tay chân mảnh, dáng giày và nét mắt nhất quán. Kiểm hình thu nhỏ để phân biệt từng người qua tóc, phụ kiện và thân hình. Tránh chỉ đổi màu áo. Dùng một vai dẫn hành động, người nghe phản ứng trễ 2–5 khung. Chọn một thay đổi chính mỗi nhịp, mắt nhìn trước, đầu quay sau, vai và tay theo sau. Miệng chỉ khớp âm người đang thoại.

| Vai mới | Nhận diện | Cách diễn và đọc khi nhại |
|---|---|---|
| sep · Chị Trâm | Búi tóc, kính, áo đỏ | Hạ vợt từ từ, mắt giữ yên, trả lời gọn |
| giamdoc · Chú Hải | Tóc mai bạc, ria, vest xanh đậm | Ngẩng cằm, ngón trỏ đi trước lệnh ngắn |
| hlv · Thầy Sơn | Băng trán, còi, áo tập đỏ | Chùng chân, chỉ vị trí rồi gọi nhịp dứt |
| le · Lệ | Tóc ngắn tím, thẻ nhân viên | Liếc thẻ, lùi vai, nói sát hơi |
| bao · Bảo | Mũ vàng, dây đeo chéo | Đổ người chạy, hãm hai bước, hụt hơi cuối câu |
| mai · Mai | Hai búi tóc, áo xanh viền vàng | Nhướn mày, ép môi trước khi cười |
| khoa · Khoa | Kính tròn, áo trắng | Cổ rụt, ngừng nửa nhịp rồi mới phản bác |
| binh · Bình | Tóc xoăn, thân rộng, áo tím | Chống hông, bật tiếng đầu, hạ nhanh tiếng cuối |
| thao · Thảo | Tàn nhang, băng trán, áo cam sọc | Vai xoay trước tay, thách ngắn và sắc |
| loc · Bác Lộc | Tóc bạc, kính, áo xanh rêu | Đầu chậm, một tay nhấc nhẹ, chốt thấp và tỉnh |

### Vật lý và hiệu ứng

~~~js
import {scenery} from './assets/studio/sets.js';
import {arm,anchor,jump,flight,stride} from './assets/studio/motion.js';
nh.stage(R=>{
  scenery(g,R,'court',t,{clearCourt:true});
  R.actor('sep',360,1050,1.3,{gx:-4,grin:-.25,arms:[arm(-88,-245,-127,-224),[72,-209,112,-248]]},t);
  // Draw the foreground net once here if the player's behind it.
},{bg:()=>{}});
~~~

- 720 × 1280 đơn vị, y hướng xuống, t tính theo giây. Lượng tử hóa mốc chạm bằng `Math.round(t*30)/30` rồi dùng chung mốc cho tay, vật, tia và âm. Dùng cùng hệ tọa độ trước khi áp máy. Đưa vật cầm theo cổ tay. Vai, khuỷu, cổ tay và đầu vợt đổi hướng lệch pha.
- `jump(t,d,h)` trả độ cao parabol, lực nén trước khi bật và độ nhún sau tiếp đất. Lấy mốc đất cố định trừ độ cao. Nén trước 3–5 khung, bật, chạm gần đỉnh, hạ xuống, chùng gối rồi hồi. Bóng thu khi bay, nằm trên sàn. `stride(t)` trả vị trí hai bàn chân và tốc độ để nền lùi khớp chân trụ.
- Tính tư thế vung ở đúng mốc chạm, lấy `anchor(x,y,z,pose,hand).strings`. Nối hai đoạn `flight(a,b,age,d,drag,gravity)` vào điểm ấy, nút bần đi trước theo tiếp tuyến, sau va chạm đổi hướng và giảm tốc. Xem ba khung trước, đúng và sau chạm. Không dùng tia sáng để che vợt trượt. Dùng vệt mờ theo tư thế trước và lực quán tính sau chạm.
- Tia va chạm lóe ngắn, rung máy tắt nhanh, bụi chỉ ở chân vừa chạm đất. Nền tia đỏ dành cho lệnh bật ra, tím cho khựng người. Tránh chớp sáng liên tục. Cắt sang khoảng yên khi đổi thế. Dùng tiếng vút dẫn, tiếng chạm gọn, tiếng dội nhỏ dần. Không chèn tiếng cười giải thích.

### Giọng và khoảng trống

Đọc [quy tắc đạo diễn và kiểm giọng](giong-viet.md) trước khi thu. Chạy `nghe.py --kiem` trước khi khóa hình. Với bản nhiều vai, dùng bảng khóa giọng và kiểm mốc theo [hướng dẫn ngoại tuyến](kho-dien.md#thu-theo-vai). Bảng thông số dưới đây dành riêng cho nhánh Nam Minh. Nghe lại âm tiết tiếng Việt rồi sửa tại nguồn.

| Ý diễn | pitch (Hz) | rate (%) | db từng câu | Nghỉ sau (giây) |
|---|---|---|---|---|
| Kể như tâm sự | −3 đến 0 | +4 đến +6 | 0 | 0,12–0,25 |
| Cuống, chạy | 0 đến +5 | +10 đến +14 | 0 | 0,08–0,18 |
| Gọi, giành cầu | +12 đến +20 | +3 đến +12 | +1 đến +3 | 0,35–0,60 |
| Bị bắt gặp | −4 đến 0 | 0 đến +4 | −3 đến −2 | 0,47–0,81 |
| Van nhỏ, giọng nhấc ở đầu | +3 đến +7 | 0 đến +5 | −5 đến −3 | 0,20–0,38 |
| Kết tỉnh | −7 đến −3 | −4 đến 0 | −2 đến 0 | 0,60–1,25 |

Trong bản `demo-xin-nghi` đầu tiên, so sánh đoạn 11,58–13,38 với 22,89–24,52 và nghe lại 26,48–29,03. Nếu mệnh lệnh nghe như đọc tin, thu riêng câu ngắn, tách dấu câu đúng ý và giảm câu trước. Nếu mất dấu hoặc rè, hạ pitch rồi thu lại. Lấy mốc chữ từ bản cuối. Giữ phụ đề 2–4 từ theo nghĩa, tránh mắt, tay và đường cầu.

## Duyệt hai lượt, mọi lỗi đều chặn

1. Trước dựng ghi mục đích, cỡ máy, vị trí chân, đường nhìn, vật chứng, câu thoại và mốc lộ bí mật cho mỗi cảnh. Vẽ thử toàn, cận và khung va chạm. Không cho qua nếu chỉ dịch cả hình như tấm bìa.
2. Ghi `qa/frames.json` từ hàm vẽ theo đúng thứ tự khung, mỗi phần tử có `shot,set,id,roles[]`, thêm `caption:[chữ,y]` khi có chữ và `talking` khi diễn thoại. Ghi `strings:[x,y],cork:[x,y]` khi đánh cầu, `feetY,rise` khi nhảy. Ghi `event` duy nhất theo tên hit1, land1, preview1… Ở `qa/audio.json` xuất đối tượng tên sự kiện và giây từ chính hàm đặt tiếng, dùng {} nếu không có va chạm. Thiếu dữ liệu phải sửa tại bước dựng.
3. Làm [gói giao](dong-goi.md) và chạy `goi.py`. Kiểm cả MP4 đã giải mã, H.264 yuv420p 1080 × 1920 ở 30 fps, AAC 48 kHz, hình tiếng trong một khung, −16 đến −13 LUFS, đỉnh ≤ −1 dBTP, khung đen ≥ 0,07 giây hoặc đứng ≥ 1,4 giây. Kiểm tương quan lời gốc và bản phối từng câu ≥ 0,65, mức ≥ −32 dB RMS. Từ 10 giây yêu cầu chênh P90–P10 giữa các câu ≥ 3 dB trên cả bản phối và phần có giọng trong lời sạch. Giữ một khoảng nghỉ 0,32–1,10 giây giữa hai câu hoặc 0,32–1,00 giây trong câu. Đánh giá cao độ thực phát ra để tránh ép một mức pitch đầu vào cho mọi tình huống. Kiểm tệp thu trong `thu/` và chênh lệch trung vị cao độ ước tính cao nhất và thấp nhất giữa các câu ≥ 15 Hz trên lời sạch. Nếu ước lượng không đủ tin cậy, nghe lại và kiểm bản thu trước khi kết luận. Chỉ dùng `--giong-phang` theo yêu cầu rõ ràng. Nếu người dùng đặt khổ khác, điều chỉnh cấu hình kiểm theo đúng yêu cầu trước khi dựng.
4. Kiểm từng cụm SRT, tối đa 26 ký tự, tối thiểu 0,28 giây. Đích là đầu cầu chạm tâm dây. Sai số tối đa 18 đơn vị, SFX trong một khung. Tệp tự ghi tọa độ chưa chứng minh hình đúng. Mở MP4 tắt tiếng, xem chuyển động ở tốc độ thường và từng khung chạm. Nghe tiếng riêng và nghe cả bản phối. Đối chiếu nhịp hạ giọng với mẫu. Xem bìa cỡ nhỏ. Không chấm đạt nếu còn tay xuyên, mắt lạc, phát âm sai, hụt phụ âm, nhạc lấn, chữ che, lộ đáp án hoặc phải đọc giải thích mới hiểu.
5. Thiếu phiếu nghe A/B hoặc biên bản sẽ trả FAIL. Xem `audition`, `dry_voice` và `listen_again` trong báo cáo. Ghi nhận xét nghe lại cho từng cảnh báo trong `voice.rechecks` theo ID, chẳng hạn `{"go":"Lệnh kết thúc ngay sau phụ âm, nghe rõ khi hạ nhỏ bản mono."}` nếu thực sự quan sát như vậy. Sửa lỗi rồi chạy lại. Ghi `qa/review.json` với trường `bundle` lấy từ `qa/report.json` của lần vừa xem và sáu mục `identity, staging, physics, voice, timing, cover`. Mỗi mục dạng `{"ok":false,"evidence":"ghi mốc đã xem, điều quan sát và lỗi còn lại"}`. Chỉ chọn true khi đã kiểm thật. Từng mục cần nhận xét riêng. Tuyệt đối không tự sinh chữ ký đạt, không hạ ngưỡng theo kết quả. Các bản đã dựng trước khi thêm so giọng chưa có phiếu mới. Khi dựng lại, tạo phiếu trên bản làm việc mới trước khi duyệt.
6. Chạy lại `& $py -B "$kh/scripts/goi.py" $ep` (thêm `--demo` cho bản thử). Đọc `qa/report.json`. Chỉ PASS khi hết lỗi và biên bản khớp đúng tệp. Thay phim, lời, bìa, nội dung đăng hoặc nhật ký phải duyệt lại. Báo cáo kỹ thuật không thay cho cảm nhận của khán giả.

