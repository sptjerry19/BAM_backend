# Khổ 16:9 và bản dài cho YouTube

Đọc khi người dùng xin "16:9", "video ngang", "YouTube", "bản dài". Mọi thứ khác trong skill giữ nguyên: giọng, nhân vật, hai thế giới, màu vàng, chi phí 0 đồng. Tập mẫu đã làm theo cách này: `assets/example-wide` (mẫu cũ, 8 chương, có `contact-sheet.jpg`).

Mặc định hoạt hình [2D](drawing.md). Mục 3 và 5 hướng dẫn viết trước khi dựng. Đối chiếu [cách kể](../../../../../youtube-channel-analysis/08-storytelling-guide.md), [phong cách hình](../../../../../youtube-channel-analysis/05-visual-style-guide.md) và [nhịp dựng](../../../../../youtube-channel-analysis/11-editing-pacing-guide.md). Học cách đặt câu hỏi và kiểm chứng giả định, giữ câu chuyện, thiết kế và âm thanh riêng của Jerry.

## 1. Mở tập
`python SKILL/scripts/new_episode.py <slug> "<Tiêu đề>"`. Canvas trong `index.html` thành 1920×1080; `build.sh`, `sheet.sh`, `qa.py` đọc khổ từ đó. Một bộ kit cho cả hai khổ: `W`, `H`, `WIDE` lấy từ canvas; phụ đề, `chip`, `title`, `bars`, `endCard`, `gymEnd`, `dust`, `vignette` tự đặt theo khổ. `leap` và `insertHit` là cảnh dọc, gọi ở khổ ngang sẽ báo lỗi.

Khung 2D mặc định (`assets/template-wide`) cần mở rộng trước khi xuất:
- `film.js`: chương 0 đặt tay (mở, tên phim), rồi `timeline()` nối các câu tiếp nhau theo độ dài giọng thật.
- `chN.js`: mỗi chương một file, `export default T => ({ shots, ev, texts, stop })`.
- `world.js`: đạo cụ và bối cảnh ngang dùng lại được: `court` (sân nhìn ngang, có đám đông), `rally` (hai người đánh qua lại, cầu khớp điểm chạm), `crowd`, `rail`, `liveBug`, `tvCam`, `tvWall`, `chapterCard`, `board` (nền giải thích), `label`, `dim`, `counter`, `scoreboard`, `whiteboard`, `canister` (ống cầu), `bin`, `glove` (bàn tay, có găng hoặc tay trần), `phone`, `room`, `doorway`, `town`, `bike`, `goose`, `racketBag`, `cork`, `crooked`, `fall` (lông rơi), `feathers` (ô số lông), tư thế `WALK`, `CALL`, `HOLD`.

## 2. Dòng thời gian cho phim dài
```js
const T = timeline({ VO, CUT, CAP }, giâyBắtĐầu);
T.cut('B1'); T.say('b1', .4); T.wait(.3);        // cảnh bắt đầu, lời vào sau .4 s, nghỉ .3 s
T.cut('B2', T.at('b1', 3));                       // cắt đúng tiếng thứ 4 của b1
T.cap('b2', { sub: [['mười sáu', '16']], key: ['16 chiếc lông.'] });  // phụ đề tự chia ở dấu câu
const DUR = T.done();
```
Câu chưa thu có độ dài ước tính (0,24 s mỗi tiếng), không tiếng, không phụ đề: dựng và xem hình được trong lúc giọng còn đang thu. `T.done()` báo những câu còn thiếu. Phụ đề tự chia ở dấu câu, cụm dài hơn 7 tiếng thì chia đôi; cụm nào chia xấu thì viết tay `T.CAP.id = [[sốTiếng, 'chữ'], …]`.

## 3. Bản dài (8–12 phút)
### Kể từ góc nhìn người thử luật

Hai mẫu Reaction 10x và 500 IQ đặt nhiều bằng chứng ngắn trước khi gọi tên giả định. Mẫu Muscle memory 10x nêu giả định trước rồi cho thấy tiến bộ qua từng lần thử. Chọn cách thứ nhất khi kết quả nhìn thấy ngay. Nếu hình khó hiểu khi thiếu một câu về luật, thử cách thứ hai. Các mốc dưới đây dành cho bản nháp, không phải số liệu giữ chân hay khuôn cố định của kênh mẫu.

| Khoảng gợi ý | Câu hỏi của khán giả | Cách trả lời bằng hình |
|---|---|---|
| 0–6 giây | Vừa xảy ra chuyện gì? | Một pha cầu quen thuộc có kết quả bất thường. Để khán giả tự phát hiện. |
| 6–15 giây | Nếu thay một điều thì sao? | Thử lại ở thế khó hơn hoặc đảo dự đoán. Câu đùa đến từ phản ứng hoặc kết quả. |
| 15–35 giây | Chính xác thứ gì đã đổi? | Gọi tên giả định sau bằng chứng. So sánh với một pha bình thường từ cùng góc. |
| Phút đầu | Khi nào luật có tác dụng? | Thử một trường hợp có tác dụng và một trường hợp không. Cho thấy giới hạn, giữ lại một câu hỏi khó. |
| Phần giữa | Bạn tận dụng nó ra sao? | Thử mẹo, được lợi, bị bắt bài. Đổi chiến thuật, người chơi hoặc quy mô hệ quả. Thêm một tình huống hài đời thường nếu phát sinh từ luật. |
| Bước ngoặt | Cách vừa thắng lấy mất điều gì? | Cho một lựa chọn thành công lúc trước gây ra rắc rối thật. Rút nhạc để nhìn thấy hậu quả. |
| Cao trào và kết | Biết giới hạn rồi, bạn làm gì? | Giải quyết bằng điều đã chứng minh, đưa lại hình mở đầu trong tình thế mới. Để người xem nhìn thấy kết quả trước câu kết. |

### Viết lời và kiểm tra

- Kể ngôi hai, hiện tại. Giọng như người bạn cùng sân đang thử một ý tưởng. Xen câu hỏi, dự đoán, câu đáp ngắn và câu dài vừa đủ giải thích quan hệ nhân quả. Cho hình và tiếng động có lượt kể riêng. Đọc thành tiếng bằng tiếng Việt, không áp số từ tiếng Anh hay số dòng như định mức.
- Ví dụ với luật lưới tăng sau cú đập, cho một pha qua sân rồi một pha đập vào lưới. “Trượt rồi. Chắc không tính đâu?” Cột vẫn nhích. Dừng một nhịp. “Thế bỏ nhỏ thì sao?” Giữ nguyên góc để thấy vạch đứng yên. Bây giờ đối thủ có lý do ép bạn đập. Đây là ví dụ biên tập cho tập cũ, không dùng lại làm ý mới.
- Câu hỏi ngắn có thể trả ngay sau vài giây. Chương dài hơn theo một mục tiêu, thử nghiệm, kết quả và hệ quả. Khi hai đoạn liền nhau chỉ tăng số, gộp thành một nhịp hoặc cho người chơi đổi chiến thuật. Cứ sau một đoạn, thử hỏi khán giả đã có thể dự đoán khác đi điều gì.
- Chỉ đưa ký ức vào khi cần giải thích một lựa chọn ngay lúc đó. Nếu sau đoạn mở, người xem phải đợi nhiều phút mới thấy luật có tác dụng tiếp, đưa phép thử lên trước. Nếu đổi tên môn thể thao mà mọi tình tiết vẫn đúng, thêm một cơ chế đặc thù cầu lông.
- Không nhất thiết có màn hình tên chương. Đặt mốc YouTube tại cảnh đổi mục tiêu. Chỉ giữ thẻ chữ khi giúp định vị, căn độ dài theo readcheck. Bộ đếm chỉ xuất hiện khi người xem cần đối chiếu. Nếu có màn hình kết, để dư chỗ cho liên kết và giữ diễn biến trong hình.

## 4. Khung hình ngang
| Khung | Cách đặt (1920×1080) |
|---|---|
| Toàn sân nhìn ngang | `court(g, t, { P, hy: 640, z: .72 })`; người cao 330, chân y 880, Jerry x 560, Bạn sân x 1400 |
| Trung | người cao 1300–1400, chân y 1450–1550, ở một phần ba trái hoặc phải; nền `blurBg` 8–10 px |
| Cận mặt | `head` trong `lit`, 140–160 px mỗi đơn vị, tâm khoảng (900, 600) |
| Gọi điện | `CALL` cầm máy bằng tay xa (sau đầu) + `callPhone`: tay gần che mặt |
| Ngồi | `SIT` với tay `hn: [2.7, -2.4]`: tay cao hơn thì che mặt |
- Phụ đề quanh y 950–1030: đừng để mặt, tay hay điểm chạm ở đó. Ô số ở trên giữa, y 50–190.
- Vùng an toàn: x 90–1830, y 60–930.
- `python shots.py <tên> [từGiây] [tớiGiây]`: một khung mỗi cảnh, đọc mốc cảnh từ `events.json`. Xem từng chương ngay khi viết xong, đừng đợi cả phim.

## 5. Triển khai chương

Dùng chapters.json làm bản nháp, thay mốc và tên theo câu chuyện. Với tập khoảng 600 giây có thể chuyển từ thử luật sang tìm lợi thế, đối thủ phản ứng, hậu quả ngoài dự kiến và phép thử quyết định. Dùng 8–12 phút để đào sâu một giả định. Thêm tình huống có hệ quả khi thiếu thời lượng. Cắt giải thích trùng khi thừa. Xem đoạn đầu không tiếng và nghe riêng lời trước khi dựng cả tập.

Với 2D, film.js nối các chương bằng ch1(T), ch2(T)… Thay toàn bộ câu và hình minh họa trong template-wide, kể cả tên mẫu ở giây 3.2. Dùng ID cảnh trong CUT làm mốc cho chapters.json, chỉnh mix.py cùng lúc khi đổi ID. Đặt lệnh T.say theo ý và T.cut theo chuyển động, không buộc mỗi câu đổi cảnh.

Với 3D, mỗi chương nhận T và sân đã tạo. Tạo ch2.js, ch3.js… từ hợp đồng của ch1.js, import và gọi theo đúng thứ tự trong chapters của film.js. Mỗi chương mới có ID riêng cho cảnh, lời, thẻ chữ. Dùng T.say nhiều lần trên cùng một T.cut khi giữ nguyên góc. T.at dùng chỉ số tiếng bắt đầu từ 0. T.done cho phép xem bản phác có câu thiếu, còn build.py bắt buộc đủ lời gốc. Sửa chapters.json khớp danh sách ID CUT thực tế và thay tên chương minh họa bằng tên của tập. plan_s để dự trù. build.py yêu cầu các ID có thật, theo thứ tự, bắt đầu từ 00:00. Chép nguyên các dòng từ out/chapters.txt sang POST.md trước khi verify.

## 6. Thu và giao

Chạy một tts.py mỗi tập. Có thể soạn hình trong lúc chờ. Chỉ chạy --sync khi tiến trình thu đã dừng. Xem [lệnh dựng và kiểm](run.md). Sau phim chính, làm [các bản dọc](shorts.md). Dùng covers.py cho thumbnail.jpg. Mẫu example-wide là nguồn tham khảo nghệ thuật cũ, không dùng thay bộ kit hiện hành.
