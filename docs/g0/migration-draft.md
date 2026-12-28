# Nháp dữ liệu và chuyển đổi — chưa thực thi

Đầu vào cho ENV-03, version 0.1 ngày 06/12/2026. Đây là thiết kế cho các migration G2–G6, không thay database đang dùng. Tên/cột có thể chốt lại cùng API contract trước viết migration thật.

## Schema mục tiêu

| Bảng/nhóm | Dữ liệu chính | Ràng buộc quan trọng |
|---|---|---|
| orders mở rộng | business_status, fulfillment_status, version, quote_id, currency, subtotal, shipping_fee, voucher_discount, points_discount, grand_total | tiền nguyên không âm; bảo toàn total/items cũ khi chuyển tiếp |
| order_items | order_id, product_id nullable, sku/name snapshot, qty, unit_price, line_total | FK + index order_id; snapshot tồn tại khi product xóa |
| order_quotes | actor/guest scope, normalized items, pricing/promotion version, expires_at | opaque id, ràng buộc đúng actor; không có quyền đọc public theo ID |
| inventory_reservations | order_id, product_id, qty, state, expires_at | unique order+product; lock product/reservation trong transaction |
| promotions / promotion_usages | code, điều kiện/giới hạn, order_id, member_id/guest scope, state | code chuẩn hóa unique; khóa counter khi đặt lượt; unique usage theo order |
| point_ledger | member_id, order_id/event_id, delta, kind, reference, created_at | unique source event; điểm thương mại tách điểm thi đấu; không sửa lịch sử âm thầm |
| payment_attempts / payment_events | subject_type/id, provider, amount/currency, state, external ref, event digest, timestamps | unique provider reference/event, index pending/unknown; không full secret payload |
| refund_requests / refunds | payment_id, request/refund amount, state, actor/evidence, provider ref | unique refund operation; khóa số tiền khả dụng khi duyệt/chi |
| booking_groups + bookings mở rộng | group/owner, version, hold_expires_at, booking state, payment subject; từng court/date/range | index court_id,court_number,booking_date,status; khóa court/day theo contract |
| court_closures | court/date/range/reason/actor | cùng bộ kiểm tra xung đột với booking |
| idempotency_records | actor_scope, operation, key_hash, payload_hash, resource/status, expires_at | unique scope+operation+key_hash; không lưu token guest thô |
| business_events | actor, resource, from/to, reason, request_id, timestamp | append-only, không PII không cần thiết |
| carts / favorite_entries | owner, resource_type/id, qty/version | unique owner+type+resource; không dùng chung ID sân/sản phẩm |
| match_results / rating_ledger / ranking_snapshots | participants, result/version/approval, delta, period/rank | unique result event/version; sửa bằng bút toán đảo, snapshot theo kỳ |

## Trình tự backfill an toàn

1. Thống kê số lượng order/booking theo status, tổng tiền, member không tồn tại, dòng hàng thiếu sản phẩm, pending quá cũ. Chỉ đọc trước, xuất báo cáo không PII.
2. Backup có kiểm khôi phục. Thêm bảng/cột nullable, index phù hợp, không đổi enum cũ ngay.
3. Backfill theo batch, lưu checkpoint; snapshot items dùng giá đã ghi trong đơn cũ, không dùng catalog hiện tại để viết lại lịch sử.
4. `paid/shipped` cũ không đủ chứng minh tiền thực vì API hiện cho client gửi status. Đưa vào `legacy_unverified` metadata và hàng chờ đối soát, không tạo payment succeeded từ status này.
5. Booking `confirmed` với payment_method=venue là lịch đã nhận, không phải receipt đã thu. Giữ nguyên lịch để không làm mất chỗ, đánh dấu tiền chưa xác minh. Pending cũ không tự xóa; người vận hành xác nhận trước quy tắc hết hạn hồi tố.
6. Không tạo reservation mới trừ stock lần nữa cho toàn bộ đơn cũ khi chưa biết stock cũ đã trừ chưa. Đối soát tồn riêng, ghi số opening_balance rõ nguồn.
7. Validate count và tổng snapshot trước/sau, orphan keys, duplicates; dual-read ngắn hạn nếu cần, ghi lỗi từng batch; chạy lại phải không nhân đôi.
8. Deploy code đọc schema mới, bật module theo giai đoạn; chỉ đặt NOT NULL hoặc bỏ cột cũ ở release sau khi hết traffic phiên bản cũ và dữ liệu đã được duyệt.

## Rollback

Tắt UI/module mới và rollback code tương thích cả hai schema, không drop bảng giao dịch hoặc restore đè lên giao dịch mới. Các chuyển tiền đã thành công không đảo bằng update status; dùng quy trình hoàn/đối soát. Quy trình migrate và rollback phải được chạy trên MySQL staging trước production; fixture SQLite của G0 không thay thế điều này.
