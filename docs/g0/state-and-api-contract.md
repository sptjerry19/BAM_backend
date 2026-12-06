# Hợp đồng kỹ thuật G0 v0.1

Trạng thái: khóa làm chuẩn thiết kế cho G1–G7; **chưa phải endpoint/schema đã triển khai**. Những chính sách tiền/phí/hạn hủy ở cuối tài liệu vẫn chờ quyết định nghiệp vụ. Không thay enum/status runtime trong G0 và không ghi ngược giả định vào dữ liệu cũ.

## Quy ước chung

- Luồng API: FormRequest dùng HasApiValidationMessages → Service nghiệp vụ → controller mỏng → ApiResponse. Chuỗi vi/en trong lang. Không validation inline trong controller.
- Giữ envelope hiện tại: `{success, message, data, meta, errors}`; `meta` và `errors` có thể null. Danh sách dùng `meta.pagination` với current_page/per_page/total/last_page/from/to/has_more_pages. Mặc định 20, tối đa 100; sort ổn định `created_at DESC, id DESC`.
- API mới dùng snake_case. Tiền là integer VND không âm; backend là nguồn tính giá, không nhận tổng/discount/status do client quyết định. Timestamp UTC ISO-8601, ngày/giờ đặt sân được diễn giải tại Asia/Ho_Chi_Minh. UI chuyển múi giờ rõ ràng.
- ID là chuỗi opaque trên client. Numeric ID nội bộ hiện có không tự đổi trong G0. Guest token ngẫu nhiên riêng, lưu băm, không dùng ID/email/điện thoại làm quyền truy cập.
- `401` chưa đăng nhập, `403` có tài khoản nhưng thiếu quyền, `404` không tồn tại/không được tiết lộ tài nguyên của người khác; `422` validation; `409` xung đột version/tồn/slot/idempotency; `429` giới hạn; `503` phụ thuộc không sẵn sàng. Không gửi SQL/stacktrace/credential ra client.
- Lỗi mới đặt mã máy ổn định tại `meta.code`, trường lỗi `errors.<field>` là mảng chuỗi; giữ nguyên format endpoint cũ trong chuyển tiếp. FE không phân nhánh theo message tiếng Việt. Khi mở rộng ApiResponse phải thêm test hợp đồng.
- Mọi mutation có audit (actor, entity, from/to, reason, UTC, request_id) và policy. Thay đổi nhiều tài nguyên trong transaction; thông báo/queue chạy sau commit. Không ghi token/webhook secret/full payment payload vào audit.

## Idempotency và xung đột

- Header `Idempotency-Key` bắt buộc cho create order/booking/payment/refund. Key giới hạn độ dài 128, không chứa PII; scope theo actor + operation; lưu hash payload chuẩn hóa và kết quả.
- Cùng key + cùng payload trả lại cùng resource/kết quả; đổi payload trả 409 `idempotency_conflict`. Unique index ở DB, không chỉ check rồi insert. Thời hạn giữ key đề xuất 24h, cần dài hơn retry của provider theo cấu hình.
- Edit/reschedule/admin transition nhận `expected_version`; update có điều kiện version. Stale trả 409 `stale_version`, UI tải lại trước xác nhận. Provider event unique theo provider + event_id/reference; giữ bằng chứng để đối soát lâu hơn key client.
- Redirect từ provider không phải bằng chứng tiền; callback timeout là pending/unknown để đối soát, không tự tạo lại một giao dịch có thể đã thành công.

## Ba trục trạng thái độc lập

### Order

Order business: `pending → confirmed → completed`; `pending/confirmed → cancelled`. Fulfillment: `unfulfilled → packing → shipped → delivered`; nhánh `returned` qua quản trị có lý do. Hủy không được trực tiếp áp lên đã giao; xử lý return/refund riêng. COD có thể confirmed trong khi payment vẫn unpaid; hoàn tiền không tự biến delivered thành cancelled.

| Chuyển | Actor/điều kiện | Tác dụng trong cùng transaction |
|---|---|---|
| create → pending | guest/member, quote còn hợp lệ | giữ tồn, đặt trước điểm/lượt voucher; snapshot giá; chưa ghi đã thu |
| pending → confirmed | admin hoặc payment success theo quy tắc | giữ reservation/commit theo chính sách tồn; ghi audit |
| pending/confirmed → cancelled | owner theo chính sách hoặc admin; chưa shipped | giải phóng phần tồn/điểm/voucher chưa dùng đúng một lần; tiền đã thu tạo refund request |
| confirmed → completed | admin, delivered và điều kiện tiền đã chốt | cập nhật metric theo tiền thực; không cộng sold_count hai lần |
| unfulfilled → packing → shipped → delivered | admin/fulfillment integration được xác thực | audit, snapshot shipping; không tự sửa payment |

### Payment attempt và refund

Attempt: `created → pending → succeeded/failed/expired`; `pending → unknown → reconciliation → succeeded/failed`. `succeeded` là bất biến; hoàn qua refund riêng, không đổi payment success thành failed. Receipt tổng hợp `unpaid/partially_paid/paid/partially_refunded/refunded` được suy ra từ sổ giao dịch, không cho client PATCH.

Refund: `requested → approved → processing → succeeded/failed/unknown`; requested có thể rejected/cancelled theo policy. Actor yêu cầu là khách/admin; chỉ admin được duyệt; callback/service xác nhận kết quả. Tổng hoàn và reservation hoàn không vượt số tiền đã thu trừ các hoàn đã thành công/đang xử lý. Retry cùng refund_id; timeout chuyển đối soát.

### Booking và hold

Booking: `pending → confirmed/cancelled/expired`; `confirmed → completed/cancelled`. Hold hết hạn chỉ áp pending; đã trả tại sân không đồng nghĩa paid. Hạn giữ đề xuất 15 phút là cấu hình, chưa chốt. Reschedule tạo version mới và giữ audit, không có trạng thái mơ hồ `rescheduling` tồn tại ngoài transaction.

| Chuyển | Actor/điều kiện | Tác dụng |
|---|---|---|
| create → pending | member; slot hợp lệ, chưa hết giờ, không chồng nhau | khóa tài nguyên sân/ngày hoặc court row; kiểm và ghi cùng transaction |
| pending → confirmed | admin/verified payment hoặc venue theo chính sách | giữ slot; payment tách biệt |
| pending → expired | expiry job/availability logic thống nhất UTC | nhả slot đúng một lần; thanh toán đến muộn vào đối soát |
| pending/confirmed → cancelled | owner trong cửa sổ hoặc admin | nhả slot và lập refund nếu có; không tự nhận đã hoàn |
| confirmed → completed | admin/system sau giờ chơi theo quy tắc | audit; không tự nhận tiền đã thu |
| đổi lịch | owner/admin; khóa cả lịch mới và cũ theo thứ tự ổn định | kiểm mới, tính chênh lệch, ghi mới rồi nhả cũ nguyên tử; thất bại rollback giữ lịch cũ |

Kiểm slot trùng trong chính payload trước transaction. Chống concurrent booking cần khóa tài nguyên tồn tại ngay cả khi bảng booking chưa có dòng (ví dụ court row); row lock trên kết quả truy vấn rỗng không đủ. Chọn granularity court/day khi cần tối ưu. Trên MySQL kiểm thêm deadlock/retry và thứ tự khóa; SQLite test không chứng minh khóa production.

### Content Studio

Giữ enum `ContentStatus`, state machine và version render/approval đang có; không tạo bản enum khác trong G0. Chuỗi hiện tại: idea → researching → source_verified → scripted → producing → quality_check → ready → scheduling → scheduled → published → measured. Nhánh needs_review/blocked/failed/cancelled và publish_unknown/reconciliation theo `ContentStatus::allowedNext()`. Sửa nội dung ảnh hưởng output phải vô hiệu approval, tăng version và render/duyệt lại. Không retry đăng mù sau timeout.

## API mục tiêu và quyền

Tất cả nằm dưới `/api`. Giữ endpoint cũ cho đến khi frontend chuyển trong cùng giai đoạn; route admin mới nằm `/admin/...` với auth:api + admin. Các path chưa tồn tại không được UI gọi trước khi module bật.

| Endpoint | Quyền | Input chính / output | Giai đoạn |
|---|---|---|---|
| POST /forgot-password | public + rate limit | email → thông báo trung tính, không token | G1 |
| POST /reset-password | public + rate limit | email/token/password/confirmation → success | G1 |
| POST /orders/quote | guest/member | items(product_id,qty), shipping, voucher_code, points_requested → quote_id/version, expires_at, pricing breakdown | G2 |
| POST /orders | guest/member + key | quote_id/version, customer, payment_method → id/status/payment_status/pricing; không price/status/member_id | G2 |
| GET /orders; GET /orders/{id} | owner | pagination; chi tiết + allowed_actions + version | G2 |
| GET /guest-orders/{token} | scoped guest token + rate limit | chi tiết tối thiểu; token không log/cache/referrer | G2 |
| POST /orders/{id}/cancel | owner/admin + version/key | reason → trạng thái + refund_required | G2 |
| GET /admin/orders; GET /admin/orders/{id} | admin | lọc ngày/status/payment/keyword + pagination | G2 |
| POST /admin/orders/{id}/transitions | admin + version | transition/reason → trạng thái mới + audit | G2 |
| GET/POST/PATCH /admin/promotions[/{id}] | admin | điều kiện voucher, version, thời hạn; không xóa lịch sử đã dùng | G2 |
| POST /payments | owner/scoped guest + key | subject_type/id, payment_method → attempt_id/redirect_url/status/expires_at | G3 |
| POST /payments/webhooks/{provider} | verified signature/provider event | raw body xác thực trước parse → ACK theo provider; giao thức ngoại lệ envelope được ghi rõ | G3 |
| POST /admin/payments/{id}/confirm | admin + version/key | amount/evidence/reason → receipt + audit | G3 |
| POST /orders/{id}/refund-requests | owner/admin + key | amount/reason → request_id, không auto approve | G3 |
| POST /admin/refunds/{id}/approve | admin + version/key | reason → refund state | G3 |
| GET /courts/{id}/availability | public, hiện có | date → grid + hold/closure hiệu lực; không PII booking | G4 |
| POST /bookings | member + key | court_id/date/slots/contact/payment_method; không member_id/price/status → group id, expiry, pricing | G4 |
| GET /bookings; GET /bookings/{id} | owner/admin | danh sách/nhóm slot/version/allowed_actions | G4 |
| POST /bookings/{id}/cancel; /reschedule | owner/admin + key/version | reason hoặc new_slots → nguyên tử + chênh lệch tiền | G4 |
| GET /admin/bookings | admin | court/date/status, pagination/lịch range giới hạn | G4 |
| POST /admin/court-closures | admin + key | court/date/ranges/reason; conflict policy → closure | G4 |
| POST/PATCH /admin/content-studio/contents[/{id}] | admin + version | brief/draft/source refs → item + version, không tự duyệt | G5 |
| POST/PATCH /admin/content-studio/sources... | admin | dùng lại API nguồn/quyền hiện có, evidence và audit | G5 |
| PATCH /admin/content-studio/settings | admin + version | whitelist, không secret/env tùy ý | G5 |

## Feature flags và rollout

Chưa thêm nhánh tính năng vào runtime G0. Khi bắt đầu phase, bổ sung config server + endpoint capabilities thay vì hardcode env phía FE: `orders_management`, `server_pricing`, `online_payments`, `booking_management`, `content_editor`, `account_library_sync`. Mặc định false cho UI mới; provider chỉ xuất trong capabilities khi đủ cấu hình. Security fix G1 và quyền/tính giá an toàn G2 **không đặt sau flag có thể quay lại luồng thiếu an toàn**. Luồng giá mới triển khai backend + FE cùng release để không nhận payload cũ sai hợp đồng.

## Quyết định còn mở

Các quyết định sau không được coi là đã duyệt chỉ vì có trong kế hoạch: thời hạn quote/giữ tồn/giữ sân; tính phí giao hàng; cộng dồn voucher; thời điểm tiêu/hoàn điểm; hủy/no-show/đặt cọc; hoàn một phần; công thức điểm thi đấu; quyền merchant và provider Apple Pay. Dùng ticket decision riêng, ghi người chốt/ngày và cập nhật contract version trước phase liên quan. Giữ guest checkout là định hướng tương thích hiện tại; cơ chế link riêng là chuẩn kỹ thuật cho quyền tra cứu.
