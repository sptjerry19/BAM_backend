# Jerry Kể Hài và Jerry Nét Hài trong backend

## Bắt đầu

Khi mở riêng thư mục backend trong Codex, dùng `/jerry-ke-hai /jerry-net-hai` với đề bài của tập. Hai mục trong `.agents/skills` trỏ về [Kể Hài](../../resources/ai/skills/jerry-ke-hai/SKILL.md) và [Nét Hài](../../resources/ai/skills/jerry-net-hai/SKILL.md) trong kho tài nguyên của Content Studio.

[Mở thư viện ngoại tuyến](../../resources/ai/skills/jerry-ke-hai/references/Thu-vien-Jerry.html) trong trình duyệt trên máy. Có thể tìm tên không dấu, ghép hai vai, thử cử chỉ và cú đánh, nghe mẫu rồi lưu khung hình. Xem [mã cảnh, mã vai](../../resources/ai/skills/jerry-ke-hai/references/danh-muc.md) và [hướng dẫn dựng](../../resources/ai/skills/jerry-ke-hai/references/kho-dien.md).

Từ thư mục backend, chạy lệnh đầu để xem vị trí thư viện. Lệnh thứ hai chỉ xem trước phân giọng. Lệnh cuối tạo tập mới.

```sh
php artisan content:jerry-hai
php artisan content:jerry-hai --cast=jerry,ban,sep,giamdoc,danvot
php artisan content:jerry-hai --init=tap-01 --cast=jerry,ban,sep,danvot
```

Tập nằm ở `storage/app/private/jerry-hai/tap-01` trên ổ cục bộ mặc định. Đặt tên mới cho mỗi tập. Tên chỉ chứa chữ thường không dấu, số, gạch nối hoặc gạch dưới, bắt đầu bằng chữ hoặc số. Nếu bỏ `--cast`, có thể phân vai sau khi viết lời.

- `assets/net-hai` là bộ vẽ đã ghép thêm các vai. `assets/studio` chứa cảnh, nhân vật, nét diễn và các cú đánh. `fonts` chứa phông chữ cùng giấy phép.
- `phan-vai.json` lưu lựa chọn giọng khi truyền `--cast`. Dùng `--khoa` với tệp này khi thu. Lời ngoài hình `off` và `jerry` cùng một người. Hai vai khác nhau phải có hai giọng khác nhau khi đối thoại. Các tập riêng có thể dùng lại giọng.
- Xem thư viện có sẵn bằng một trình duyệt hiện đại. Lệnh phân vai và khởi tạo cần Python 3.10 trở lên, dùng cấu hình `CONTENT_MEDIA_PYTHON`. Dùng `python` trên Windows khi cấu hình có giá trị mặc định `python3`. Hai lệnh này chạy ngoại tuyến bằng thư viện chuẩn. Chỉ cần cài VieNeu và mô hình có quyền sử dụng khi muốn thu lời mới.
- Khi ở máy Jerry, tìm lịch sử tiêu đề, bản đối chiếu và môi trường thu âm từ thư mục cha của backend. Khi chuyển máy, đặt biến `JERRY_VIENEU_MODELS` tới bộ nhớ đệm VieNeu và dùng Python đã cài gói âm thanh. Mô hình, phim tham chiếu và thông tin đăng nhập không nằm trong bản cài này.

## Phạm vi

Lệnh tạo thư mục làm việc cho hoạt hình. Việc viết kịch bản, diễn, thu và dựng tiếp theo hướng dẫn hai skill. Kiểm tra từng tập trước khi giao. Lệnh không gọi AI bên ngoài, tạo bài lên lịch, đăng video hay thay đổi lời bình của `content:make-video`. Bản sao `jerry-whatif` cung cấp phông chữ, mã và các tài liệu tích hợp mà Nét Hài tham chiếu. Chỉ dùng lối kể What If khi được yêu cầu.

## Cập nhật

Chỉnh trong `skill-packages/tiktok-growth-studio-update/skills` ở dự án cha. Khi thay giao diện, tài nguyên hoặc mẫu giọng, dựng lại thư viện và chạy kiểm tra kho trước khi đồng bộ. Từ gốc Jerry Badminton, chạy hai lệnh sau. Lệnh có `--check` chỉ so bản cài với nguồn.

```sh
python -B skill-packages/tiktok-growth-studio-update/scripts/sync_jerry_hai.py
python -B skill-packages/tiktok-growth-studio-update/scripts/sync_jerry_hai.py --check
```

Kiểm tra tích hợp từ backend bằng `php vendor/bin/phpunit tests/Feature/ContentStudio/JerryHaiTest.php`. Bộ thử dùng ổ tạm, kiểm tra thư viện, phân vai, mã sai và chống ghi đè tập có sẵn.

