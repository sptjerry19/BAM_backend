# G0 — nền tảng kiểm chứng

Ngày triển khai: 06/12/2026 (Asia/Ho_Chi_Minh).

G0 bổ sung môi trường thử độc lập, kiểm kê dịch vụ, baseline test/UI và hợp đồng triển khai G1–G7. G0 chưa sửa lỗi quên mật khẩu, tính tiền, thanh toán hay booking của ứng dụng.

## Chạy lại backend test

Trong `backend/`:

```powershell
php vendor/bin/phpunit
# Hoặc composer test
php scripts/g0/diagnose.php
```

PHPUnit dùng `tests/bootstrap.php`, không nạp `.env` và không dùng config/route cache thật. Database mặc định bắt buộc là SQLite `:memory:`. Các trait chuyên biệt được phép chuyển sang kết nối SQLite `:memory:` riêng. Cache/session/mail là array, queue sync, filesystem giả lập, broadcast/search/AI/TikTok tắt. HTTP Laravel chưa fake sẽ bị chặn. Những test tự thay HTTP Factory chịu trách nhiệm fake mọi URL; đây không phải firewall OS cho cURL/process bất kỳ. Bộ video dùng FFmpeg/FFprobe thật và fake transcription/voice/API theo test.

Trên máy Windows hiện tại, sandbox làm `is_readable()` trả false dù `is_file()` và PHP include vẫn đọc được file. PHPUnit kiểm `is_readable()` nên dừng trước khi chạy. Đã xác minh chạy cùng PHP ngoài sandbox thì trả true và toàn bộ test chạy được. Chạy lệnh trong terminal Windows bình thường hoặc qua cơ chế phê duyệt chạy ngoài sandbox của Codex; không sửa vendor, không đổi ACL, không tắt kiểm tra của PHPUnit.

## Render báo cáo từ evidence trong checkout

Đặt `browser-smoke.json`, `mysql-smoke.json`, `toolchain.json`, `environment.json`, `layout-regression.json` và `phpunit.xml` trong `reports/g0/` của repository backend. Chạy từ repository:

```powershell
python scripts/g0/report.py
python -m unittest discover -s tests/Python -p 'test_*.py' -v
```

Renderer đọc evidence và ghi `reports/g0/index.html` trong cùng checkout, độc lập với thư mục đang đứng khi gọi script. Không tìm evidence ở thư mục cha của repository. Regression test chạy CLI trong checkout tạm và kiểm tra cả trường hợp evidence ở thư mục cha bị trùng tên.

## Môi trường UI/API cục bộ

Đây là fixture để kiểm chứng, **không phải staging tương đương production**. Không dùng dữ liệu thật hoặc mở cổng public.

Trong `backend/`:

```powershell
php scripts/g0/fixture.php
php -S 127.0.0.1:18080 scripts/g0/router.php
```

Trong terminal khác, tại `frontend/`:

```powershell
$env:VITE_API_URL='http://127.0.0.1:18080/api'
$env:VITE_REVERB_APP_KEY=''
npm run dev -- --host 127.0.0.1 --port 15173 --strictPort
```

Mở `http://127.0.0.1:15173`. Tài khoản giả: `member@g0.example.test`, `friend@g0.example.test`, `admin@g0.example.test`; mật khẩu chung `g0-fixture-password`. Chỉ dùng với fixture này. Dữ liệu nằm ở `backend/storage/framework/g0/database.sqlite`, file media/log/view riêng trong cùng thư mục. Script không xóa database khi chạy lại; migrations còn thiếu được áp dụng và seed dùng firstOrCreate. Không dùng script này để seed máy chủ thật.

Migration `2026_10_08_000001_add_other_to_products_category_enum.php` chỉ hỗ trợ MySQL, nên fixture bỏ qua và công bố ngoại lệ. Không sửa migration cũ để che khác biệt. Fixture dùng sản phẩm `racket`, không kiểm chứng category `other` trên SQLite. Full migration trên MySQL và kiểm cạnh tranh vẫn là cổng staging riêng.

Trong `frontend/`, sau `npm ci`:

```powershell
# Mặc định dùng Chrome đã cài (channel=chrome).
npm run smoke:g0
# Kiểm thêm 320, 360, 390, 768, 1024, 1440px: menu, theme/locale, cuộn bảng/grid.
npm run smoke:layout
# Hoặc trỏ tới Chromium đã cài:
$env:PLAYWRIGHT_CHROMIUM_EXECUTABLE='C:/absolute/path/to/chrome-headless-shell.exe'
npm run smoke:g0
```

Runner kiểm marker `/__g0`, từ chối host khác `127.0.0.1`, chặn request ngoài máy. Dùng login UI thật và API thật; local/session storage chỉ được tạo dữ liệu đầu vào giả cho giỏ/checkout/booking. Có tạo phòng game và bài social giả, không đăng mạng xã hội bên ngoài. Chỉ kiểm render/route/role guard/API 5xx/JS error/overflow; không thay cho E2E đặt hàng, thu tiền hoặc hết một trận game. Realtime không được coi là pass khi broadcaster tắt. Screenshot và JSON vào `reports/g0/` của workspace. JSON không chứa JWT hay nội dung request đăng nhập.

Tắt hai server sau kiểm thử bằng Ctrl+C. Giữ fixture để tái hiện; không tự động xóa dữ liệu. Để bắt đầu bộ dữ liệu mới, sao lưu và di chuyển riêng thư mục G0 sau khi đã dừng server, không dùng `migrate:fresh` với cấu hình ứng dụng.

## Bản đồ dịch vụ

| Thành phần | Cấu hình/đầu vào | Kiểm chứng ở G0 | Cổng staging đầy đủ |
|---|---|---|---|
| API Laravel | PHP, PDO, APP_KEY/JWT | HTTP loopback + SQLite | PHP container + MySQL migration |
| Website Vue | Node/npm, VITE_API_URL | Browser desktop/mobile | Build static qua nginx/proxy |
| MySQL 8.4 | base compose, volume riêng | 28 migration đầy đủ đạt trên MySQL 8.4.11 của stack G0 riêng | Concurrency booking/tồn kho và dữ liệu staging |
| Redis 7 | base compose; phpredis | PING/ghi/đọc/xóa khóa G0 đạt trong container; PHP host thiếu redis extension | Queue/cache của ứng dụng dùng namespace staging |
| Elasticsearch | base compose, Scout | Fixture dùng fallback DB | Index thử và query qua API |
| Reverb | social overlay, frontend key/host | Tắt trong fixture | Hai trình duyệt nhận sự kiện và reconnect |
| Queue/scheduler | social + content overlays | Test chạy sync, không chứng minh worker sống | Job staging vô hại + heartbeat, không bật lịch đăng thật |
| Storage | local/private/S3 | Filesystem test + fixture riêng | Upload/read/delete file thử trên bucket staging |
| Email | mail config | Array mailer | Gửi hộp thư test, không gửi khách thật |
| Media | FFmpeg, FFprobe, GD, Python/Chromium | PHPUnit kiểm media theo từng test | Worker media cùng image production, tải/voice/render thử |
| AI/TikTok | feature flags + credential | Fake/tắt | Sandbox/tài khoản thử có quyền, readback, không tự đăng công khai |

`diagnose.php` không nạp `.env`, chỉ báo extension và TCP loopback. TCP mở không chứng minh đúng dịch vụ hoặc đăng nhập được; TCP đóng cũng không suy ra dịch vụ remote không chạy. Ban đầu Docker daemon chưa chạy; đã mở Docker Desktop bằng cửa sổ ẩn. Docker tự khôi phục các container cũ theo restart policy của máy. Không chạy migration/seed/kiểm tra ghi dữ liệu lên stack cũ. Các phép ghi MySQL/Redis chỉ thực hiện trong stack `jbam-g0` độc lập và hai container G0 đã được dừng sau kiểm chứng.

## Kiểm migration MySQL và Redis tách biệt

Trong `backend/`, cần Docker Desktop và image PHP đã build từ dự án (mặc định `backend-backend:latest`, có thể đặt `G0_PHP_IMAGE` trỏ image phù hợp):

```powershell
docker compose --env-file tests/.env.testing -p jbam-g0 -f docker-compose.g0.yml up -d --wait mysql redis
docker compose --env-file tests/.env.testing -p jbam-g0 -f docker-compose.g0.yml run --rm check
docker compose --env-file tests/.env.testing -p jbam-g0 -f docker-compose.g0.yml stop mysql redis
```

File compose độc lập không dùng volume/network hiện hữu, không publish cổng, DB tạm trên tmpfs, thông tin đăng nhập chỉ dành cho fixture. Container check mount mã nguồn read-only và storage tạm; override entrypoint nên không chạy startup migration của image lên cấu hình thật. Kiểm tra 28 migration, category `other`, phiên bản MySQL và một khóa Redis riêng. Sau khi stop, MySQL tmpfs không giữ dữ liệu; muốn chạy lại phải chờ DB khởi tạo khỏe. Đây không phải kiểm concurrent booking, queue worker hay E2E Reverb.

## Phạm vi nhánh PR

Nhánh này dựa trên `origin/feature/content-studio-foundation` và chỉ đưa vào G0; các thay đổi Content Studio chưa commit và commit video đang ở workspace chính không nằm trong PR. Vì vậy bộ test của nhánh PR có 344 ca, khác baseline 417 ca của toàn workspace đã kiểm trước đó. Kết quả độc lập của nhánh PR được lưu trong `docs/g0/validation.json`; frontend đi cùng đã đạt 86/86 smoke và 24/24 responsive. MySQL nhánh PR có 28 migration; baseline workspace có thêm migration publishing nên có 29.

## Tài liệu bàn giao

- `state-and-api-contract.md`: quy ước kỹ thuật, trạng thái, phân quyền và API tương lai.
- `migration-draft.md`: bản nháp schema/backfill, chưa phải migration thực thi.
- `smoke-checklist.md`: checklist và phần cần staging.
- `reports/g0/`: kết quả baseline, ảnh và báo cáo HTML.

CI backend đã mở rộng từ Capital Rivals/Content Studio sang toàn bộ PHPUnit, gồm Social/Auth/environment isolation. MySQL migration vẫn là bước riêng trong CI. Workflow mới chỉ được cấu hình trong workspace, chưa có kết quả chạy CI từ GitHub trong phiên này.
