# Lệnh sản xuất và kiểm tra

Chạy PowerShell từ gốc dự án. Các bước dùng đường dẫn tuyệt đối để không phụ thuộc thư mục hiện hành.

~~~powershell
$skill = (Resolve-Path skill-packages/tiktok-growth-studio-update/skills/jerry-whatif).Path
$py = Join-Path $HOME 'lemo-opuscar/.venv/Scripts/python.exe'
$env:PYTHONUTF8 = '1'
Get-Command node,ffmpeg,ffprobe
$env:LIB = Join-Path $HOME 'lemo-opuscar'
& $py -c "import edge_tts,numpy,soundfile,soxr,scipy,PIL,faster_whisper"
& $py "$skill/scripts/new_episode.py" ten-tap "Tiêu đề đã chọn"
$ep = (Resolve-Path ten-tap).Path
~~~

Mặc định dùng 2D Canvas (classic), không cần Three.js. Chỉ thêm --style cinema khi được yêu cầu 3D, khi đó kiểm tra Three.js và WebGL theo [dựng 3D](cinema.md). Gói đầy đủ có mặc định 3 bản dọc. Chọn --shorts 2 khi có hai tuyến mạnh, hoặc đổi số trong episode.json và xóa mục trống thứ ba trong shorts.json trước khi dựng chính. --wide là bí danh của mặc định. --shorts 0 chỉ phim chính. --wide-short cho phim ngang ngắn, --vertical cho một video dọc độc lập, --wide-preview hoặc --preview cho thử ngang hoặc dọc. --seconds 10 đặt thời lượng chính xác theo yêu cầu. Dùng --root để tạo dự án ở thư mục khác đã có. Không truyền cờ preview để nghiệm thu phim dài.

Tiếp tục từ preview bằng cách giữ riêng thư mục thử và mở dự án chính cùng ý khi tiêu đề chưa đăng ký. Nếu đã có tập chính, sửa tại đó. Không dùng chế độ thử để lách kiểm thời lượng.

## Soạn và dựng

Thay dữ liệu mẫu trước. Với phim dài, điền chapters.json theo ID CUT thực, giữ plan_s để dự trù. Sau khi dựng, chép các dòng out/chapters.txt vào POST.md. Kiểm mỗi lần thu xem câu, số và thời gian đã đúng chưa. Một tiến trình thu mỗi tập. Tên tệp trong voice dùng ID duy nhất. Không chạy --reverse song song. Nếu tiến trình bị ngắt, kiểm tra không còn tác vụ chạy trước khi dọn thư mục khóa rỗng .voice-lock hoặc .build-lock đúng tập.

~~~powershell
& $py "$ep/tts.py"
& $py "$ep/build.py"
& $py "$ep/qa.py"
& $py "$ep/review.py"
& $py "$ep/covers.py"
~~~

Mỗi lệnh phải thành công trước bước kế. Lệnh build.py gọi Node qua thư viện lemo-opuscar, dùng Git Bash để ghép âm và hình. Vẫn dùng được sh build.sh. Lệnh thu lặp lại dùng bộ nhớ đệm đúng lời. Với phim dài, dựng thử bằng sheet.sh hoặc shots.py từng chương trước khi render toàn bộ. Không xuất phim chỉ từ một bản có lời ước tính. Kiểm tra thời lượng trước khi render bằng node core/render/events.mjs từ gốc thư viện, kèm đường dẫn thư mục tập và --size 1920x1080 hoặc 1080x1920.

- NOTTS=1 chỉ cho bản đã có đủ giọng kèm recordings.json. AUDIO=1 chỉ để sửa nhạc hoặc mix khi chữ và hình không đổi. Gỡ biến môi trường sau khi dùng. Mốc, lời hoặc mã hình đổi phải dựng lại. POSTER đặt giây trích poster. Mặc định WORKERS là 2 cho 3D và các bản chuyển thể 3D, 5 cho 2D. Hạ xuống 1 khi GPU thiếu bộ nhớ.
- out/candidate.mp4 qua kiểm định kỹ thuật mới thay phim đích. Nếu lỗi thì giữ nguyên phim cũ, không coi tệp cũ là kết quả mới. Khi làm lại bản đã duyệt, giữ bản gốc kèm bìa, nguồn và biên nhận riêng trước.
- qa.py ghi out/qa.json theo SHA-256. Đọc cả trạng thái ASR, ghi chú và phần tài liệu còn trống. Mục tiêu câu trung bình ≤6 tiếng là gợi ý biên tập. Không dùng từ/phút tiếng Anh để kiểm tiếng Việt. Đọc transcript theo thời gian, đặc biệt tên, số, phủ định, câu đổi nghĩa. Sửa lời và thu lại nếu nghe sai thực sự. Nếu bỏ qua ASR, lỗi model hoặc chưa nghe, ghi rõ. Kiểm tra máy không đồng nghĩa người nghe đã duyệt.
- review.py xuất out/shots.csv, ảnh mỗi 2 giây và phiếu review.json theo mã phim. Xem mọi trang, cả đầu và cuối MP4. Rà out/cuts/page-*.jpg trước/sau từng mốc, mở strip quanh từng cú chạm và gag. Ví dụ chạy trong PowerShell `& 'C:/Program Files/Git/bin/bash.exe' "$ep/sheet.sh" strip 20.5 2`. Khoảng lệch tiếng chạm mục tiêu ≤1 frame. Xem trên kích thước điện thoại. Điền kết quả thực tế vào phiếu, nêu mốc và người nghe nếu có. Chưa có dữ liệu để null.
- Số cảnh là ước lượng tại mốc CUT. Khung thay đổi ít cần xem lại, không tự ép số cảnh. Chỉ khai báo CUT khi đổi cảnh, dùng T.say, T.at hoặc biến thời gian cho hành động liên tục. Đánh dấu ID tiếp diễn trong continuations của episode.json khi cần giữ mã cũ. Không đổi cảnh chỉ vì đổi câu.
- Hoàn thành FACTS.md, CREDITS, TREATMENT.md, POST.md. Tạo hai bìa bằng cách điền covers.json với copy gồm hai dòng, tổng 1–4 từ, khác tiêu đề. Chọn who, face, night 0/1, count 1–4 và pick A hoặc B. Bìa 3D có sẵn jerry và ban với biểu cảm shock, worry, focus hoặc trung tính. Chỉnh cover.js nếu thay nhân vật, biểu cảm hay vật chứng. Kiểm cả hai ảnh out/small-*.jpg, thumbnail.jpg và khung bìa trong MP4. Thumbnail là tệp riêng, poster là khung phim, không mặc định nền tảng sẽ dùng ảnh riêng. Nếu thay phim phải chạy lại QA, review và covers.
