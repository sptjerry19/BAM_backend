# Đạo diễn và hậu kiểm

Đối chiếu [báo cáo nội bộ](../../../../../youtube-channel-analysis/audit-jerry-whatif-2026-12-16/README.md) khi cần bằng chứng. Nguồn gồm 45 tiêu đề, 12 video có phép đo, 4 phim được chia cảnh kỹ và chỉ 2 Shorts đo sâu. Không có CTR hay giữ chân thực của Ifverse. Đừng áp con số mẫu làm chuẩn thành công của Jerry.

Trong 2D, ghi cho mỗi cảnh chủ thể, hướng cầu, dáng chính, cỡ cảnh, âm thanh và điều thay đổi. Rà lại vị trí người và điểm chạm khi chuyển sang khung dọc.

## Mở và kể

Giữ ý người dùng đưa. Nếu tự tìm, chấm tám ý theo story.md. Với ý được chọn, thử hai đến bốn cách vào chuyện như thấy hậu quả, bộ đếm sắp cạn, lỗi của Jerry, phản ứng nhân chứng hoặc một hành động im tiếng. Ghi khung đầu, câu đầu, mốc nhìn thấy luật, câu hỏi đang chờ và số ở giây 15. Chấm 0–2 cho độ rõ trong 3 giây, tò mò, sức mạnh hình và khác tập trước. Giữ phương án tiết kiệm lời mà người xem tắt tiếng vẫn thấy điều lạ trong 6 giây. Không bắt buộc chèn chữ hay con số khi chưa giúp hiểu.

Với phim dài, đặt câu hỏi có thể trả lời bằng hành động. Dùng một câu hỏi lớn xuyên phim và các câu hỏi nhỏ được giải đáp trong cảnh hoặc chương. Sau mỗi lần thử, người chơi phải học được điều gì để chọn nước đi tiếp theo? Đổi điều kiện, đổi người chịu ảnh hưởng hoặc đảo lợi thế. Khi đối thủ đã biết luật, cho họ chủ động phản đòn. Cái giá phải phát sinh từ hành động trước đó. Có thể kết bằng một quyết định, một cảnh hài gợi lại mở đầu hoặc một câu hỏi mới sau khi đã trả lời câu hỏi lớn. Đạo cụ kỷ niệm, người thân, đếm ngược và câu hỏi hai lựa chọn đều tùy truyện.

Khi đọc lời, gạch các câu tả lại điều mắt đã thấy. Thay bằng dự đoán, ý nghĩ, con số có nghĩa hoặc khoảng lặng. Chẳng hạn với hai người đang nhìn cột lưới, chỉ cần hỏi “Nếu đập hỏng thì sao?” rồi để hình trả lời. Ghi rõ điều thật, phép tính có điều kiện và tình tiết hư cấu trong FACTS.md.

## Diễn xuất và máy quay

- Lập bảng nhân vật đầu tập với vai, mục tiêu, bên sân, tay cầm vợt và cảm xúc trước/sau. Kiểm ở cỡ nhỏ và ba góc. Khi đối thủ thành đồng đội, cho thấy họ chuyển sang cùng nửa sân. Khi tua lại, có dấu hiệu bằng hình lẫn tiếng.
- Một cảnh có một thứ quan trọng để nhìn. Toàn cảnh định vị sân, trung cảnh hành động, cận mặt phản ứng, đặc tả vợt hoặc vật gieo, góc thấp sát sàn hoặc sau vai cho pha quyết định. Giữ trục sân và hướng cầu. Chỉ di máy có lý do. Tận dụng backView, head, gymEnd, cam, sweet. Chuyển động phải có lấy đà, tiếp xúc và hồi vị, trọng tâm ở chân trụ.
- direction.js được xuất từ kit.js. emotion.doubt/lost/stunned/awkward/panic/spent/relief/helpless/idea để trộn bằng mixEx. Dùng splitStep(q), rescue(q), giveWay(q), recover(q) với q tính bằng giây quanh mốc động tác, runStep(phase) với phase theo chu kỳ. Dùng stroke(q) và air cho đập nhảy, vẽ đường tung người riêng. Khớp điểm chạm bằng contact(x,y,h,rescue,flip), đặt tiếng tok ở cùng shotTime(t), kiểm khung trước, đúng và sau va chạm. Cần viết thêm tư thế khi góc nhìn khác. Kiểm chân trượt và vợt che mặt.
- Thử 7–10 cảnh trong 15 giây đầu, 8–11 với dọc nếu câu chuyện cần. Không ép số lượng. Thử cho hình đi trước lời hoặc lời nối hai góc khoảng 0,2–0,5 giây. Phân biệt mốc số đổi với cắt máy. Cảnh dài hợp lý khi hành động hoặc ý nghĩa đang thay đổi.
- Lập bảng tiếng theo mốc, ghi nhạc vào/ra, khoảng không lời, tiếng môi trường, va chạm. Dùng một âm hiệu riêng cho lúc bật luật. Thử cho giọng nghỉ để người xem kịp hiểu phản ứng. Giữ tiếng hành động nếu cần, rút nhạc ở cái giá rồi quay lại theo lựa chọn của nhân vật. Không nhồi tiếng ở mọi lần cắt.

## Trước và sau khi đăng

Trước dựng ghi các mốc có thể mất người xem ở 3 giây đầu, lúc lộ luật, đoạn giải thích, đoạn lặp, cái giá và câu kết. Mỗi mốc có lý do ở lại, rủi ro và một cách sửa cụ thể. Kiểm tính nguyên bản của silhouette, màu, câu mở, thứ tự tình tiết, gag, âm hiệu và bìa. Tách nguồn tham khảo khỏi câu chuyện tự viết. So hai tên và hai bìa ở kích thước nhỏ. Chỉ chọn một tiêu đề chính để ghi danh sách.

Ghi một biến thử trong analytics-log.csv. Sau khi có bài thực tế, ghi mỗi nền tảng và định dạng thành dòng riêng. Sau 48 giờ xem hiệu quả mở đầu hoặc CTR nếu có. Ngày 7 xem thời gian xem, điểm rơi và bình luận trả lời đúng câu hỏi. Ngày 28 so với trung vị 10 bài cùng nền tảng, khổ và tuổi nếu đủ mẫu. Để trống số thiếu. Chọn một thay đổi để thử tiếp, không khẳng định nhân quả. Không tự đăng hay tạo lịch theo dõi.
