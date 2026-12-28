# Checklist kiểm chứng G0

Mỗi lần chạy lưu timestamp, runtime, dữ liệu/role, kết quả và bằng chứng; không ghi “pass” cho hạng mục bị chặn hoặc chưa thử.

## Tự động trên fixture

- [ ] ENV-01: `php scripts/g0/diagnose.php`, kiểm PHP extension/TCP; ghi riêng Docker daemon và phiên bản Node/Composer/FFmpeg.
- [ ] ENV-01: full PHPUnit, lưu JUnit; xác minh test không đọc `.env` hay DB thật.
- [ ] ENV-02: mở 36 route nghiệp vụ + 404 ở desktop 1440×1000 và mobile 390×844 (có route trùng component nhưng vẫn kiểm URL).
- [ ] ENV-02: guest bị chặn khỏi messages; member bị chặn khỏi admin; login thật cho member/admin.
- [ ] ENV-02: dữ liệu sản phẩm/sân/tin/hồ sơ từ API fixture; giỏ/checkout/booking draft được chuẩn bị riêng.
- [ ] ENV-02: tạo phòng game và mở phòng; tạo bài social giả và xem chi tiết; không coi là kiểm hết game/social.
- [ ] ENV-02: ghi lại mọi API 5xx, pageerror và overflow; 4xx phân loại theo route/quyền. Kiểm screenshot/profile/Content Studio và xác nhận render không trống.
- [ ] ENV-03: contract, trạng thái, phân quyền, idempotency và migration draft có cùng tên trường; decision nghiệp vụ còn mở được đánh dấu rõ.

Runner `frontend/scripts/g0-smoke.mjs` tự sinh kết quả route và ảnh trong `reports/g0`; checklist này là khuôn để tái chạy, không được tự tích thay cho báo cáo thực tế.

## Staging cần thực hiện khi có Docker/dịch vụ

- [ ] Docker daemon khỏe; xác định đúng compose stack, volume/network staging riêng; không dùng `.env` production.
- [ ] Full migrations trên MySQL 8.4; kiểm category other và truy vấn đặc thù MySQL.
- [ ] Redis PING + queue job vô hại; worker heartbeat; scheduler kiểm lịch không phát sinh đăng thật.
- [ ] Reverb: hai người dùng gửi/nhận và cập nhật thông báo, reconnect sau mất mạng; quyền private channel.
- [ ] Upload ảnh và video local/S3 staging; phát ảnh/video có quyền, ngăn người không được phép; render worker đúng cấu hình.
- [ ] Email tới inbox thử; nguồn/AI/TikTok test theo tài khoản có quyền; mọi lần đăng thử cần phạm vi được giao rõ.
- [ ] E2E đặt sân/đơn hàng và concurrency MySQL ở G2–G4 sau khi sửa nghiệp vụ; hiện còn P0/P1 đã biết.

## Ghi lỗi

Mẫu: ID · route/role/viewport · bước tái hiện · mong đợi · thực tế · HTTP/JS error đã bỏ secret · ảnh · loại (mã/cấu hình/fixture/headless) · mức ưu tiên · phase xử lý. Lỗi baseline không tự động sửa ngoài phạm vi G0; nếu cản kiểm chứng thì sửa harness và ghi rõ, không sửa assertion để giấu lỗi ứng dụng.
