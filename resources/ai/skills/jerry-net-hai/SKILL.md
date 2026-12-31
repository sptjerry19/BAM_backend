---
name: jerry-net-hai
description: "Vẽ và dựng hoạt hình cầu lông 2D đúng mẫu Jerry Nét Hài đã duyệt. Dùng khi gọi /jerry-net-hai, yêu cầu hình hoặc phim theo Jerry-demo.mp4, hoặc kết hợp với /jerry-whatif để thay phần hình của tập, bìa và Shorts. Giữ phong cách mặc định của What If khi chỉ gọi skill cũ."
---

# Jerry Nét Hài

Ba nhân vật, động tác và góc máy lấy từ bản Jerry đã chốt, `preview-jerry-2d/Jerry-demo.mp4`. Dùng [mã vẽ gốc](assets/net-hai/rig.js) và [các tư thế theo thời gian](assets/net-hai/motion.js) cho cả ảnh tĩnh và phim. Lấy bản hoạt hình đã duyệt làm chuẩn khi ảnh phác A, B, C hoặc video tham khảo ban đầu có chi tiết khác.

## Chọn việc cần làm

- **Phối với /jerry-ke-hai hoặc dùng kho vai bổ sung.** Đọc [kho diễn](../jerry-ke-hai/references/kho-dien.md) và [tra mã cảnh, vai](../jerry-ke-hai/references/danh-muc.md). Dùng `studio.py` của Kể Hài để ghép vào tập mới. Bản dọc 9:16 này có 140 nơi và 73 vai. Gọi `scenery` trước, `actor` theo độ sâu và `foreground` sau cùng. Khóa ID từ toàn đến cận. Giữ ba vai gốc, các ảnh nền chuẩn, sáu nhịp gốc và bộ dựng What If hiện có. Không chạy `attach.py` đè lên bản đã ghép.

- **Ghép với /jerry-whatif.** Đọc [skill gốc](../jerry-whatif/SKILL.md) và [cách tích hợp](references/whatif.md). What If quản lý ý, luật giả tưởng, độ dài, lời, giọng, phụ đề, âm thanh, mốc cảnh, bản ngang, Shorts và QA. Nét Hài quản lý tạo hình, đạo cụ, nền, diễn xuất và góc máy, kể cả bìa. Chọn Canvas classic. Với tập vừa tạo, chạy `attach.py <tập> --starter` rồi soạn các cảnh thật theo [mẫu phim](references/film.js) và [mẫu bìa](references/cover.js). Với tập có sẵn, dùng `attach.py <tập>` trên bản riêng, tích hợp các cảnh theo hướng dẫn. Không đổi tên, sửa mã hay mặc định của skill cũ.
- **Chỉ xin ảnh hoặc khung thử.** Đọc [hướng dẫn hình và chuyển động](references/drawing.md). Dùng lệnh xuất PNG bên dưới nếu một tư thế có sẵn đáp ứng yêu cầu. Với cảnh riêng, dùng `stage` và vẽ lại bố cục. Chỉ tạo đầu ra người dùng yêu cầu.
- **Chỉ xin video Nét Hài.** Có thể dùng bộ dựng của What If cho đúng định dạng và thời lượng đã yêu cầu, áp dụng phần hình như trên. Không tự biến một demo thành trọn gói phim dài. Chỉ dựng lại tình huống mẫu nếu người dùng yêu cầu rõ.

Trước khi đề xuất hoặc viết bài Jerry, đọc `social-content-starter/created-post-titles.md`. Đọc tệp theo đường dẫn từ gốc dự án. Chỉ bổ sung tiêu đề chính khi lưu content hoàn chỉnh theo AGENTS.md. Mẫu thử, kiểm tra hình và bản chuyển thể của cùng bài không thêm dòng.

## Giữ nét đã chốt

1. Gọi `await createNetHai(K.g)` một lần. Dùng `shot` cho một nhịp sẵn có, `sample` để lấy riêng dáng, `stage` và `actor` cho động tác mới. Giữ khuôn mặt, tỉ lệ, nét tóc, màu áo và kính trong thư viện. Không ghép các PNG nhân vật rồi lắc hoặc kéo giãn.
2. Chọn điểm cần nhìn trước khi đặt máy. Khớp hướng mắt, tay và đường cầu. Phát lực nhanh rồi giữ phản ứng đủ lâu. Dùng [sáu mẫu máy và chuyển động](references/drawing.md) theo nội dung, không bắt mỗi tập diễn lại sáu cảnh cũ.
3. Lấy thời gian theo giây. Với tập What If ở 24 fps, dùng chung `cue` và `moment` cho các mốc tiếp xúc. Căn khẩu hình bằng WAV mới. Chỉ bật cầu trên tóc khi tình huống thực sự cần.
4. Xem khung trước, đúng lúc và sau cú chạm, kiểm tra bàn chân, tay cầm, đế cầu, độ trễ của tóc, viền kính, vị trí chữ và vùng an toàn của từng tỉ lệ. Dựng lại bản dọc từ cùng động tác. Giữ một bản riêng khi đổi hình cho tập đã có.

## Dùng nhanh

Từ gốc dự án trong PowerShell, xuất một khung giữa cú phát hoặc xem phản ứng sau khi cầu chạm tóc. Đặt tên tệp mới cho mỗi lần thử.

~~~powershell
$nh = (Resolve-Path 'skill-packages/tiktok-growth-studio-update/skills/jerry-net-hai').Path
node "$nh/scripts/still.cjs" serve 1.8 "thu-phat.png" --wide
node "$nh/scripts/still.cjs" bonk 1.52 "thu-bieu-cam.png" --head-shuttle
~~~

Khi thay đổi bộ vẽ hoặc máy, chạy `node "$nh/scripts/verify.cjs" --all` từ gốc dự án còn giữ thư mục demo gốc. Lệnh so toàn bộ 396 khung Canvas dọc trước nén, bỏ lớp phụ đề thoại để What If quản lý. Kiểm tra riêng góc ngang và từng cảnh mới theo [quy trình tích hợp](references/whatif.md).
