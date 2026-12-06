# G3 · Thanh toán đơn hàng và đối soát

G3 thêm sổ giao dịch VND cho đơn G2. Mỗi đơn trả trước có một mã tham chiếu do máy chủ phát hành. COD ghi nhận giao dịch tại bước giao thành công và xác nhận thu tiền. Migration đưa các đơn COD đã xác nhận ở G2 vào sổ. Các đơn lịch sử chưa kiểm chứng vẫn giữ nguyên.

## Vận hành

1. Sau khi hợp nhất G2, chạy migration và triển khai hai ứng dụng cùng phiên bản. Kiểm tra scheduler chung đang chạy. Các phương thức mới mặc định tắt.
2. Để mở chuyển khoản, cấu hình `BANK_TRANSFER_ENABLED`, `BANK_TRANSFER_BANK`, `BANK_TRANSFER_ACCOUNT` và `BANK_TRANSFER_BENEFICIARY`. Người vận hành phải có quyền đọc sao kê ngân hàng. Trong chi tiết đơn admin, đối chiếu mã nội dung, tài khoản nhận, số tiền chính xác và mã giao dịch trên sao kê trước khi ghi nhận. Mã giao dịch đã ghi nhận chỉ dùng cho một đơn. Sai tiền được đưa vào danh sách Cần đối soát. Xử lý thiếu/thừa tiền dựa trên sao kê trước khi xác nhận đơn.
3. MoMo chỉ kết nối host sandbox. Dùng cơ sở dữ liệu và tài khoản kiểm thử riêng khi cấu hình `MOMO_ENABLED`, `MOMO_PARTNER_CODE`, `MOMO_ACCESS_KEY`, `MOMO_SECRET_KEY`, `MOMO_IPN_URL` và `MOMO_RETURN_URL`. URL HTTPS trỏ lần lượt đến `/api/payments/momo/ipn` và `/payment/result`. Ứng dụng môi trường production luôn chặn adapter sandbox. Tài liệu [khởi tạo và IPN](https://developers.momo.vn/v3/docs/payment/api/wallet/onetime/) và [tra cứu giao dịch](https://developers.momo.vn/v3/docs/payment/api/payment-api/query/).
4. IPN thành công phải khớp chữ ký, merchant, mã tham chiếu, mã yêu cầu, tiền và mã giao dịch. Lịch `payments:reconcile` mỗi năm phút truy vấn các giao dịch MoMo chưa quyết toán và thử lại sau lỗi mạng. Trang quay về đọc trạng thái máy chủ theo phiên đơn. Đơn đã đóng hoặc quá hạn có tiền đến vẫn giữ nguyên trạng thái giao hàng và hiện trong danh sách Cần đối soát.
5. G3 hỗ trợ hoàn toàn phần thủ công. Khách hoặc admin tạo yêu cầu. Admin kiểm tra hàng, tồn, số dư điểm, giao dịch gốc và chứng từ chi trả trước khi ghi nhận, đồng thời chịu trách nhiệm thực hiện chi trả ngoài hệ thống. Với đơn chưa chuyển cho đơn vị vận chuyển, ghi nhận hoàn giải phóng tồn/voucher/điểm. Với đơn đã giao, cần xác nhận đã nhận lại toàn bộ hàng. Hệ thống nhập lại tồn, đảo số bán và hoàn/thu hồi điểm trong cùng giao dịch DB. Nếu điểm thưởng đã dùng làm ví không đủ để đảo, cần đối soát ví trước. Chứng từ hoàn chỉ dùng một lần. Chuyển khoản đến muộn hoàn từ mục đối soát và không mở lại đơn.

Màn tổng quan có số tiền đơn đã ghi nhận và số đã hoàn. Doanh thu đơn dựa trên trạng thái đã thu tiền. Chứng từ là tham chiếu tới hồ sơ bên ngân hàng/cổng thanh toán, lưu hồ sơ gốc theo quy trình của cửa hàng.

## Giới hạn kiểm chứng

Test MoMo dùng phản hồi HTTP và webhook tổng hợp. Cần tài khoản merchant và URL sandbox công khai để nghiệm thu với MoMo. Apple Pay chưa hiện. Đặt sân tiếp tục thanh toán tại sân. Thanh toán trực tuyến cho booking gắn với vòng đời giữ/hủy sân ở G4. G3 chưa có hoàn một phần hoặc hoàn tự động qua nhà cung cấp.

## Chạy thử cục bộ

Seed `php scripts/g2/fixture.php`, chạy `php -S 127.0.0.1:18080 scripts/g3/router.php`, Vite cổng 15173 với API loopback. Dùng Mailpit theo hướng dẫn G2. Router chỉ hiển thị tài khoản ngân hàng tổng hợp và tắt MoMo. Chạy `npm run smoke:g3` để kiểm chuyển khoản, đối soát và hoàn tiền ở 390/1440px. Chạy `php vendor/bin/phpunit tests/Feature/Order/PaymentLifecycleTest.php` để kiểm hợp đồng MoMo bằng dữ liệu tổng hợp.
