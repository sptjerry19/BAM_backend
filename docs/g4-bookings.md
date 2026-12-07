# G4 · Đặt sân và điều hành lịch

Mỗi lượt đặt tạo một mã nhóm chứa các khoảng giờ theo giờ Việt Nam. Đặt tại sân xác nhận lịch ngay. Trạng thái tiền là chưa thu cho đến khi admin xác nhận nhận đủ tiền và ghi lý do. Lịch cũ được nhập theo từng dòng và đánh dấu tiền chưa đối soát. Lịch chờ cũ không có hạn bị hết hạn khi chuyển đổi.

Tạo, đổi lịch, khóa và gỡ bảo trì đều khóa bản ghi cụm sân trong cùng transaction. Khoảng giờ dùng mốc 30 phút, khoảng giáp ranh được phép. Hủy và đổi cùng cụm sân miễn phí trước giờ bắt đầu đối với lịch chưa thu. Đổi dùng tổng mới đã được khách xác nhận. Nếu có xung đột, toàn bộ thao tác được rollback. Lịch đã thu tiền cần xử lý nghiệp vụ đối soát trước khi đổi/hủy.

Tác vụ `bookings:process` hết hạn hold và gửi lại thông báo đang chờ. Availability loại hold hết hạn ngay cả khi scheduler chưa chạy. Chưa mở trả trước cho booking vì MoMo G3 chỉ có fixture/sandbox adapter và chưa có nghiệm thu merchant. Không cấu hình webhook đơn hàng cho booking. Hold 15 phút được kiểm thử qua service nội bộ.

UI gồm `/my-bookings`, chi tiết mã nhóm, và `/admin/bookings` ngày hoặc tuần theo cụm sân. Danh sách quản trị tải lại mỗi 30 giây khi mở trang. Đặt hộ dựa trên mã thành viên nội bộ. Xóa cụm sân có lịch bị chặn bởi ràng buộc lưu lịch sử.

Chạy migration trước khi phát hành, giữ scheduler chung và default queue worker. Chạy `php vendor/bin/phpunit tests/Feature/Booking`. Kiểm tra MySQL: `docker compose -p jbam-g4 -f docker-compose.g0.yml run --rm check scripts/g4/race.php`.
