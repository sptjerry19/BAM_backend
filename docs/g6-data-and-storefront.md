# G6 · Dữ liệu, trải nghiệm và hiệu năng

## Kết quả thi đấu

Màn **Quản trị → Kết quả trận** ghi trận đơn giữa hai thành viên. Bản nháp chưa sinh điểm. Khi duyệt, người thắng được 3 điểm và người thua 1 điểm. Sửa kết quả đưa trận về bản nháp và thu hồi các bút toán hiện tại. Hủy cũng thu hồi điểm. Mỗi trận có lịch sử theo phiên bản. Điểm xếp hạng trên bảng thi đấu được tính từ `competitive_points`. Các trường điểm thành viên cũ và ví mua hàng giữ dữ liệu riêng.

Scheduler lưu bảng hạng theo tuần kể từ lần chạy đầu tiên. Xu hướng vận động viên đối chiếu với bản chụp gần nhất thuộc tuần đã qua. Người chưa xuất hiện trong bản chụp không có xu hướng. Bảng giờ sân chưa có bản chụp theo kỳ, nên cũng hiển thị chưa đủ dữ liệu.

## Doanh thu và độ lấp sân

Kỳ mặc định là từ đầu tháng tới hôm nay theo giờ Việt Nam. Tính cả hai ngày đã chọn, tối đa 366 ngày.

- Thực thu trong kỳ = giao dịch đơn đã thu + lượt thu tiền sân đã ghi sổ − hoàn tiền đơn đã hoàn tất. Dùng mốc thu/hoàn, trong khi giá trị và tiền đơn còn phải thu dùng ngày tạo đơn. Tiền sân chưa thu dùng ngày sử dụng sân. Tiền lịch/đơn cũ thiếu xác nhận được loại khỏi số thu.
- Độ lấp sân = tổng phút đã xác nhận chia tổng phút mở của các sân con, trừ thời gian bị khóa bảo trì. Gộp các khoảng trùng. Dùng giờ mở, số sân con và khóa hiện có. Cần lịch mở theo phiên bản để tái dựng chính xác thời kỳ trước khi cấu hình sân thay đổi.

## Đồng bộ giỏ hàng

Yêu thích dùng khóa `product:ID` hoặc `court:ID`. Trình duyệt cũ dùng ID đơn lẻ được chuyển thành sản phẩm vì đó là luồng lưu cũ. Giỏ khách nhập một lần khi đăng nhập, giữ số lượng đã có ở tài khoản nếu trùng và hợp nhất yêu thích. Phiên bản tài khoản ngăn ghi đè âm thầm từ thiết bị khác. Mỗi tài khoản giữ bản nháp giao hàng riêng trong tab trình duyệt.

Triển khai các migration G6 trước frontend. Ảnh trang chủ chọn WebP 768 hoặc 1.440 px theo viewport. Đối chiếu build G5 và G6 bằng `scripts/g6-smoke.mjs` trong repo frontend và API fixture cục bộ. Khi đo, dùng cùng Chromium, viewport và thiết lập giảm chuyển động để chỉ tải ảnh hero đầu.
