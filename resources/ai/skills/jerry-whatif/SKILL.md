---
name: jerry-whatif
description: Kể chuyện cầu lông giả tưởng bằng hoạt hình 2D theo dạng “Nếu như…” của Jerry Badminton. Mặc định dựng phim YouTube 16:9 dài 8–12 phút rồi chuyển thể thành 2–3 Shorts 9:16 từ chính phim đó. Dùng cho tập mới, bản thử, chỉnh sửa tập hoặc tách phim đã có. Không dùng cho tin tức, tư vấn mua đồ hay thao tác xuất bản.
---

# Jerry Badminton · Nếu như…

## Cách kể mặc định

Đặt người xem vào vai người chơi. Mở bằng kết quả trái dự đoán, cho họ thử lại trong điều kiện khó hơn rồi mới gọi tên giả định. Giải thích cơ chế bằng hai pha đối chiếu ngắn. Từ đó mỗi quyết định làm thay đổi tình thế và dẫn tới câu hỏi kế tiếp. Người xem phải thấy luật mới làm đảo lộn cách chơi cầu lông ra sao.

Trước khi viết lời, đọc [cấu trúc phim dài](references/wide.md) và [đạo diễn](references/directing.md). Ghi vào TREATMENT.md hai thử nghiệm đầu, câu hỏi từng chương, phản ứng của đối thủ, cái giá và cách trả lời giả định ở cao trào. Nếu bỏ luật mà diễn biến chính vẫn diễn ra, viết lại quan hệ nguyên nhân và kết quả. Chỉ dùng hồi tưởng hay tuyến gia đình khi chúng thay đổi cách người chơi xử lý pha cầu đang gặp.

## Hình ảnh mặc định

Hoạt hình vector 2D trên Canvas, theo [hướng dẫn vẽ](references/drawing.md). Dùng dáng người gọn, bóng khối đơn giản, viền sáng mảnh và nền nhiều lớp. Cho khán giả thấy đường cầu, thời điểm chạm vợt và kết quả. Chỉ dùng số, đồ họa giải thích và âm hiệu khi chúng làm sáng tỏ luật. Bản dọc bố trí lại từng cảnh 2D từ nguồn.

Tập mới và preview mặc định dùng classic. Chỉ chọn --style cinema khi người dùng yêu cầu 3D rõ ràng, khi đó đọc [hướng dẫn 3D](references/cinema.md). Khi chỉnh hoặc tách tập có sẵn, giữ nguyên bản gốc. Khi đổi phong cách theo yêu cầu, làm bản riêng.

## Chọn đầu ra

- “Làm video What If”, “tập mới”, “YouTube”, “16:9”, “video dài” và “làm hoàn chỉnh” mặc định ra **một phim 1920×1080 dài 480–720 giây trước**, sau đó **3 phim 1080×1920 dài 45–60 giây**. Chọn 2 nếu chỉ có hai câu chuyện độc lập đủ hay. Tất cả 24 fps. Không dừng ở dàn ý, đoạn mở hoặc một video một phút. Tự quyết sáng tạo, không hỏi lại thông số mặc định.
- Tôn trọng chỉ định cụ thể. Chỉ xin TikTok/Short đơn thì dựng dọc. Chỉ xin phim chính thì bỏ bản phụ. Chỉ xin preview thì dựng đúng thời lượng, mặc định 10 giây ngang, dừng để xem. Khi tiếp tục từ preview, dùng lại ý và tài sản đã duyệt, chuyển về cấu hình gói đầy đủ, giữ preview riêng. Sửa tập trong đúng dự án của tập đó, không ghi đè bản đã duyệt khi đang thử.
- Nếu chỉ tách phim có sẵn, dùng đúng nguồn và mốc của phim. Xem [chuyển thể](references/shorts.md). Không tự làm lại câu chuyện cũ.
- Giữ tên skill, Jerry kính tóc đen áo teal, Bạn sân áo cam tóc dựng, Nam Minh vi-VN-NamMinhNeural, phụ đề tiếng Việt và nhạc tự tổng hợp. Có thể dùng ánh sáng hoặc âm hiệu để phân biệt lúc luật bật. Giữ thời gian trong cảnh nhất quán. Vàng dành cho vật chịu tác động và từ khóa. Dùng code của kênh, không sao chép nhân vật, tình tiết, khung hình hay nhạc Ifverse. Không mua dịch vụ.

## Quy trình mặc định

1. Đọc social-content-starter/created-post-titles.md trước khi đề xuất hoặc viết. Đọc TREATMENT.md các tập đã có và kết quả cùng định dạng nếu có. Theo [chọn ý và kiểm số](references/story.md) và [đạo diễn](references/directing.md). Lập bảng canon liên tập trong FACTS.md theo mục 2b của story.md trước khi viết lời. Kiểm tra Node, FFmpeg, FFprobe, Python của lemo-opuscar và thư viện giọng trước khi dựng.
2. Chạy [lệnh tạo dự án](references/run.md). Mặc định không truyền cờ. Điền TREATMENT.md, FACTS.md và dự kiến 2–3 câu chuyện có thể đứng riêng. So sánh ít nhất hai mở đầu cùng một luật. Lập chương theo chuỗi thử nghiệm. Ghi mốc phát hiện, giới hạn, cái giá và lúc trả lời câu hỏi đầu tiên. Ghi rõ giả thuyết giữ chân.
3. Dùng [phim ngang](references/wide.md) và [vẽ 2D](references/drawing.md). assets/template-wide chỉ minh họa kỹ thuật. Thay lời, cảnh, nhạc, nhãn và mốc chương mẫu. Xem 30 giây đầu khi tắt tiếng, kiểm tra hai kết quả khác nhau và lý do khán giả muốn xem tiếp. Thu lời, căn theo mốc thật, kiểm tra hướng cầu và vai trên sân. Khi thiếu thời lượng, tìm hệ quả mới do luật gây ra.
4. Xuất phim chính. Chạy kiểm tra, xem hình, rà âm thanh và tạo hai bìa theo [quy trình kỹ thuật](references/run.md). Bản chính qua kiểm tra kỹ thuật mới được dùng làm nguồn. Không cần chờ duyệt để làm tiếp các bản dọc, trừ khi người dùng yêu cầu.
5. Chọn mốc từ bản chính đã chốt. Theo [chuyển thể](references/shorts.md), điền shorts.json, tạo dự án con, soạn lại bố cục từng cảnh, dựng, kiểm tra và làm bìa riêng. Bản ngắn nào mất chủ thể, chữ bị cắt, kết thiếu ý hoặc lặp cùng cao trào phải sửa. Xác minh đủ gói bằng lệnh verify.
6. Giao liên kết MP4 chính, từng MP4 ngắn, bìa đã chọn, SRT, POST.md và bundle.json. Nêu thời lượng, mốc nguồn, phần giả định, nguồn số thật, điểm chưa nghe/xem nếu có. Bản duyệt ở trạng thái awaiting_review. Không đăng, tải lên, đặt lịch hoặc tạo tự động hóa trừ nhiệm vụ xuất bản được giao riêng.
7. Sau khi lưu nội dung hoàn chỉnh, thêm đúng một dòng tiêu đề chính chưa có vào created-post-titles.md cho câu chuyện. Bản chuyển thể cùng nội dung và đăng chéo không thêm dòng. Không ghi tiêu đề phương án, preview, bản test hay tài liệu mẫu. Nếu đổi tiêu đề thì sửa mục cũ. Ghi biến thử vào analytics-log.csv của từng đầu ra. Theo [hậu kiểm](references/directing.md) khi có dữ liệu.

Khi sửa skill, làm việc trong đúng bản dự án mang tên jerry-whatif dưới skill-packages/tiktok-growth-studio-update/skills. Không sửa bản cài toàn cục hay plugin cache.
