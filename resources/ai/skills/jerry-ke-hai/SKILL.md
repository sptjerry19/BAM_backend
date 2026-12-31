---
name: jerry-ke-hai
description: "Kể chuyện sân cầu bằng tiếng Việt theo nhịp hài Jerry. Kho 140 bối cảnh, 73 nhân vật, lời nhiều vai, dựng ngoại tuyến và kiểm duyệt A/B. Dùng khi gọi /jerry-ke-hai, cần tự trào ngôi tôi, dựng tiếng Việt hoặc phối với /jerry-net-hai làm hoạt hình. Giữ What If riêng khi chỉ gọi skill đó."
---

# Jerry Kể Hài

Trước khi làm video hoặc giọng, đọc [quy tắc giọng tiếng Việt](references/giong-viet.md) và [quy tắc diễn xuất, kho cảnh và kiểm duyệt](references/studio.md). Dùng bản ghi phân tích phim Facebook để căn tương phản giữa cảnh, nhịp im và động tác. Tập `demo-xin-nghi` minh họa cách áp dụng và chưa thay thế bản được người dùng chốt. Chuẩn về ngôi kể đã chốt là `demo-cun-hai/tha-cho-bo.mp4` trong dự án Jerry Badminton. Giữ lối kể của một người vừa tan sân, kể lại chính pha mình mất mặt. Khán giả nhận ra chuyện gì sắp xảy ra sớm hơn người kể một nhịp. Dùng [bản phân tích diễn xuất](references/nhip.md) để chọn chất giọng, mốc ngắt và cách đặt máy. Nếu có bản phim, nghe đoạn 14–19 giây và 21–29,5 giây trước khi dựng lời. [Bản lời mẫu](references/demo.json) là tài liệu đối chiếu, không phải cốt truyện mặc định. Lấy từ demo lối kể, khoảng lặng và chất giọng. Điểm gây cười cần nổi bật bằng cách đổi hơi, lực phát âm, nhịp nghỉ và cách kết câu. So bản “Xin nghỉ ốm” V2 với phim mẫu theo các mốc trong quy tắc giọng. V2 là bản thử còn lỗi.

## Khi nhận đề

- Với tập mới, chọn theo [kho cảnh, phân vai và phối cảnh](references/kho-dien.md) và [danh mục tra mã](references/danh-muc.md). Chọn nhân vật theo quan hệ trong chuyện, nơi theo hành động. Giữ nguyên mã cũ nếu dựng tiếp. Đọc quy tắc riêng trên từng cảnh đã chọn. Bản minh họa ngoại tuyến của dự án ở `kho-hai-mo-rong/hoan-chinh/Thu-vien-Jerry.html`. Khi làm từ backend, mở `resources/ai/skills/jerry-ke-hai/references/Thu-vien-Jerry.html` và dùng hướng dẫn [khởi tạo tập](references/kho-dien.md).
- Mặc định cho các tập hài mới, lời kể và Jerry dùng Hải Đăng. Tuấn dùng Quốc Tuấn, chị Trâm dùng Ngọc Huyền, giám đốc dùng Thanh Bình. Vai khác lấy từ bảng và xử lý trùng bằng [phân vai](scripts/phan_vai.py). Theo nhịp bản bốn vai “Xin nghỉ ốm” 26,53 giây, giữ thời lượng mà người dùng chỉ định. Chỉ dùng một giọng nhại nhiều vai khi người dùng chọn hoặc khi tiếp nối bản cũ dựng theo cách đó.

- Đọc `social-content-starter/created-post-titles.md` từ gốc dự án trước khi đề xuất hoặc viết bài Jerry. Tôn trọng đề tài đã chỉ định. Chỉ thêm một dòng tiêu đề cuối chưa có khi lưu nội dung hoàn chỉnh, theo AGENTS.md. Bỏ qua demo, bài kiểm tra, bản cắt và bản đăng lại.
- Đúng phạm vi yêu cầu. Với ý tưởng hoặc kịch bản, chỉ soạn phần được hỏi. Với giọng đọc, dựng và nghe lại tiếng. Với video, hoàn tất cả dựng hình, phối âm, xuất, kiểm tra phim, rồi tự làm `thumbnail.jpg` và `POST.md`. Phim chỉ xong khi đủ ba tệp.
- Khi gọi cùng `/jerry-net-hai` theo bất kỳ thứ tự nào, đọc [Jerry Nét Hài](../jerry-net-hai/SKILL.md) và [hướng dẫn vẽ](../jerry-net-hai/references/drawing.md). Kể Hài quyết định lời, giọng, mốc tiết lộ, phụ đề, hiệu ứng và lúc cắt. Nét Hài phụ trách nét vẽ, nhân vật, tạo dáng, chuyển động và cách đặt máy. Không cần gọi What If. Nếu người dùng gọi thêm What If, lấy giả định và quy cách họ yêu cầu từ đó, giữ ngôi kể và nhịp hài ở đây trừ khi họ chỉ định khác.
- Tôn trọng thời lượng, định dạng, nhân vật và giọng cụ thể người dùng chọn. Với demo tương tự chưa chọn khổ, ưu tiên dọc 1080 × 1920, 30 fps, khoảng 30 giây. Tạo tập mới trong thư mục riêng. Giữ nguyên phim đã chốt và các skill.

## Viết từ cú chốt ngược về câu mở

1. Chọn điều “tôi” muốn người khác tin, thứ làm lộ sự thật và **một hình cuối** có thể chứng minh điều đó. Tìm một chi tiết quen ở sân cầu có thể được hiểu theo hai cách. Cũng có thể để hành động phản lại lời khoe. Đổi tình huống, đạo cụ và cách lật ở mỗi tập.
2. Mở ngay bằng cái giá hoặc nỗi quê cụ thể. Câu đầu đủ ngắn để nói trong một hơi. Câu sau làm người nghe thắc mắc vì sao. Giấu cơ chế gây cười. Không đọc tựa, chào kênh, dẫn nhập “Nếu…” hoặc giải thích luật giả tưởng.
3. Trở về nguyên nhân bằng khẩu ngữ. Dùng “tôi” cho lời kể, xưng hô tự nhiên theo quan hệ trong lời nhại. Cho nhân vật khoe, làm được vài việc dễ, rồi bị thử đúng chỗ yếu. Dùng động từ cụ thể. Để hình trả lời lệnh ngắn.
4. Lúc lộ tẩy, rút ngắn câu. Cắt từ phản ứng chung vào một nét mặt. Cho nụ cười tắt **trước** lúc người kể thú thật. Nối một hành động cuống quýt với một câu chống chế nhỏ giọng.
5. Cho nhân vật tưởng mình thoát, ngắt đủ lâu, rồi dùng chính lời hoặc động tác đã gieo để lật nghĩa. Câu chốt đọc tỉnh và gọn. Hình cuối giữ thêm một nhịp. Dừng ngay, tránh giảng giải, bài học hay lời kêu gọi chen sau tiếng cười. Với đoạn rất ngắn, lược bớt phần khoe và ví dụ trước khi cắt mất khoảng lặng.

## Viết cho tai, thu theo cảnh

Ghi ý diễn cho từng cụm trọng tâm trước khi thu. Xác định nhân vật nói với ai, muốn gì, nhấn chữ nào, ngừng ở đâu và ai phản ứng.

- **Lời nói thật.** Đọc to kịch bản. Câu nào không ai nói ngoài sân thì sửa. Nối ý bằng tiếng đệm có nghĩa: “thế là”, “mà”, “có mỗi”, “tận”, “lại”, “chính nó”. Mỗi câu tối đa hai tiếng đệm, không rải “à”, “ờ”.
- **Thu cả cảnh.** Gắn cùng `scene` cho các dòng ngắn của cùng người nói và cùng hơi. Tách cảnh khi đổi vai. Thu thử lệnh mạnh riêng. Với lời van, thử gọi và xin trong một hơi trước khi tách.
- **Nhịp theo tâm trạng.** Nén từ nối khi kể gấp, giữ đà trước khi quát và khoảng chờ trước câu chốt. Bản ngoại tuyến bỏ `rate` và `pitch`. Tham số này chỉ dành cho nhánh Nam Minh cũ.

Cách điền ở [quy trình thu](references/dung.md).

## Đánh dấu điểm nhấn

Trước khi thu, đọc lại kịch bản và đánh dấu trong `text`, trừ khi được yêu cầu giọng phẳng. Mức dưới đây là tham khảo, không ép đủ số lần.

- `**gắt**` cho từ làm người xem bật cười: con số vô lý, lời đổ thừa, tiếng quát, chữ lật nghĩa. To hơn phần còn lại khoảng 5,5 dB. Khoảng 4–7 chỗ trong phim 30 giây.
- `*nhấn*` cho từ gieo ý hoặc từ đối lập. To hơn khoảng 3 dB. Khoảng 3–6 chỗ.

Mỗi câu cần nhấn chỉ chọn một trọng tâm dài 1–3 tiếng. Câu dẫn để trơn. Giữ cùng một giọng cho mỗi vai. Thử điểm ngắt, cách lấy đà rồi mới chỉnh `db` từng câu. Dấu sao chỉ điều khiển độ to từng từ. Không kéo cao độ bản đã thu. [Cách chọn từ](references/nhip.md) có ví dụ.

## Duyệt giọng trước khi khóa hình

Khi thử một câu dùng [doc_local.py](scripts/doc_local.py). Với các vai trong tập mới dùng [quy trình thu theo vai](references/kho-dien.md#thu-theo-vai). Khi điều tra rè hoặc nhảy tông, nghe cùng câu ở bản thu gốc, lời đã xử lý và bản phối.

- Dùng [nghe.py](scripts/nghe.py) theo [hướng dẫn nghe A/B](references/giong-viet.md). Chuẩn bị ít nhất hai cách đọc khác nhau cho quát, van, lệnh, chốt cùng bất kỳ điểm nhấn còn nghi ngờ. Nghe cả câu dẫn ở cùng mức âm, chấm trước khi xem đáp án. Tự làm việc này trong quá trình dựng.
- Chặn từng cụm dưới 22/25, có tiêu chí dưới 4/5, có lỗi nghe được hoặc thua bản đối chiếu. Thu lại đúng cảnh rồi căn lại hình. Không tự điền điểm đạt. Khi chỉ yêu cầu bản nháp, ghi rõ điểm chưa đạt.
- Dùng `pause_ms` để giữ khoảng yên có sẵn trong một câu và `hold` sau câu. Kiểm tra giọng sạch, bản mono nhỏ và âm thanh MP4. Duyệt lại khi đổi lời, thời gian hoặc bản thu.

## Dựng giọng và hình

Chạy [studio.py](scripts/studio.py) cho thư mục mới để ghép bản sao Nét Hài với kho cảnh, các vai và chuyển động. Lưu `kich-ban.json`, bản thu ở `thu/`, lời đã dựng ở `voice/` và nhật ký `qa/` theo [quy cách kiểm duyệt](references/studio.md). Dùng [voice.py](scripts/voice.py) theo [quy trình dựng](references/dung.md) để căn thời gian. Chỉ chuyển khẩu hình cho vai nói trực tiếp. Khi lời kể ngoài hình chạy, các vai trên sân nhìn, khựng hoặc cười theo tình huống.

Lấy mốc từ giọng đã xử lý. Chia chữ trắng viền tối thành cụm ngắn theo nghĩa. Đừng để phụ đề, biển hiệu hay đạo cụ tiết lộ đáp án trước câu chốt. Giữ khoảng trống cho tiếng động và biểu cảm. Xem phim tắt tiếng để thử cú lật, nghe riêng lời để thử nhịp, sau đó xem và nghe bản xuất. Nêu rõ nếu thay giọng, thiếu dữ liệu chuẩn, hoặc có phần chưa kiểm tra.

## Giao video

Theo [đóng gói tập phim](references/dong-goi.md) ngay khi có MP4 cuối, không đợi nhắc. Vẽ `thumbnail.jpg`, viết `POST.md`, ghi tiêu đề phim chính thức một lần, rồi chạy [goi.py](scripts/goi.py). Bản demo dùng `--demo` và vẫn kiểm đủ chất lượng. Lần đầu đọc lỗi trong `qa/report.json`, sửa và xem nghe lại chính bản xuất, viết nhận xét theo mốc vào `qa/review.json` rồi chạy lại. Thiếu bằng chứng, có lỗi hoặc sửa tệp sau duyệt đều phải kiểm lại. Chỉ giao khi lệnh in “Đủ gói” và báo cáo đạt PASS, kèm liên kết cả ba tệp.
