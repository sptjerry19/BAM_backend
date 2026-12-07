# G5 Content Studio

Mở **Quản trị → Content Studio**. Bản nháp tạo từ web có mã lần dựng. Nếu gửi lại cùng yêu cầu, API trả ID cũ. Carousel nhận nội dung từng slide. Video nhận một nguồn đã lưu và được cấp quyền TikTok, với đoạn cắt và brief để dựng lời bình tiếng Việt. Giờ dự kiến chỉ xuất hiện trên lịch biên tập. Người vận hành vẫn xác nhận riêng giờ đăng, lựa chọn hiển thị và đồng ý đăng.

- Mở bài để xem ảnh/video và lỗi QA. Lưu chỉnh sửa sinh phiên bản dựng mới và cần duyệt lại. Giao diện không cho sửa khi có lịch đăng còn hiệu lực. Bài giả lập luôn bị chặn ở duyệt và đăng.
- Mục **Nguồn và quyền sử dụng** ghi URL HTTPS, bằng chứng, người cấp, quyền chỉnh sửa/thương mại/âm thanh và hạn dùng. Video có thể tải tệp nhận trực tiếp từ bên cấp quyền. Hệ thống kiểm định kiểu tệp, kích thước, thời lượng và provenance bằng SourceLibrary. Giới hạn upload thực tế là mức nhỏ nhất của proxy, PHP và `CONTENT_REUP_MAX_BYTES`. Các link trang nền tảng không tự tạo tệp nguồn.
- Mục **Cấu hình và tình trạng vận hành** cho đổi ngôn ngữ và chuyên mục mặc định. Nếu scheduler chưa ghi thời điểm chạy, kiểm tra `CONTENT_STUDIO_ENABLED`, `CONTENT_SCHEDULE_SCOPE` và scheduler dùng cache chung. Nếu một lần dựng đứng chờ, kiểm tra queue tương ứng với bước, quyền lưu media và log theo mã lần chạy. `content:recover` đọc descriptor để thử lại khi mất thông điệp queue.
- Tài khoản TikTok cần cấu hình OAuth, scope đăng và miền media đã xác minh theo cấu hình của dự án. Mục đăng bài diễn giải điều kiện thiếu. Timeout sau khi gửi cần đối soát trạng thái nhà cung cấp trước khi làm tiếp. Thiết lập tạm dừng chặn bước mới/gửi mới, còn readback được phép chạy.
- Nếu triển khai trên database có dữ liệu, chạy migrations trước khi đưa UI mới vào sử dụng. Giữ cờ đăng TikTok ở trạng thái tắt cho tới khi nghiệm thu tài khoản được cấp quyền.

## Kiểm thử trên fixture

Backend: `php vendor/bin/phpunit tests/Feature/ContentStudio`. Dùng FFmpeg có libass cho nhóm có video. Test TikTok sử dụng phản hồi giả lập.

Để chạy smoke trình duyệt cục bộ, vào backend chạy `php scripts/g0/fixture.php` rồi `php -S 127.0.0.1:18085 scripts/g5/router.php`. Trong frontend đặt `VITE_API_URL=http://127.0.0.1:18085/api` và chạy `npm run dev -- --host 127.0.0.1 --port 15175`. Đặt `PLAYWRIGHT_CHROMIUM_EXECUTABLE` đến Chromium và chạy `node scripts/g4-g5-smoke.mjs`. Dùng `G45_REPORTS` để chỉ thư mục bằng chứng đầu ra.
