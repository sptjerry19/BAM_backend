# Dựng một tập với kho diễn Jerry

## Chọn cảnh theo hành động

Tra [danh mục](danh-muc.md). Chọn quan hệ nào làm câu chuyện buồn cười trước, sau đó tìm nơi người xem thấy được bằng chứng. Chẳng hạn ở `stringer`, chú Sỹ `danvot` có thể nhìn từ tay quay sang khung vợt. Giữ cả hai ngàm trong khung ở nhịp kiểm tra, rồi mới cắt vào mặt Jerry. Khi đổi tập, đổi nguyên nhân, đạo cụ và phản ứng. Kiểm tra lịch sử tiêu đề từ gốc Jerry Badminton. Giữ nhân dạng và giọng đã chọn nếu nhân vật trở lại.

- Kho có 20 cảnh ban đầu và 120 nơi mới thuộc 15 nhóm, 13 vai ban đầu và 60 vai mới. Trong thư viện ngoại tuyến, thử ghép cảnh, đổi vai, nghe mẫu, tua trước và sau điểm nhấn rồi lưu ảnh. Tệp HTML chứa sẵn hình, chữ và các mẫu ghi âm khi mở bản đóng gói.
- Dùng `places` và `cast` cho toàn kho. Đọc `locations[id]` của cảnh mới để biết nhóm, đạo cụ, tiền cảnh, góc máy `shot` và điều phải kiểm `check`. Với vai mới, `players[id]` cho biết nghề, dấu nhận diện, dáng, lời nhắc diễn và giọng đề xuất. Đọc [quy tắc gốc](studio.md) cho những mã có sẵn.
- Cảnh dựng trên mặt phẳng thiết kế 720 × 1280, trục y hướng xuống. Xuất dọc 1080 × 1920 ở 30 hình/giây. Khi đổi khổ, sắp lại bố cục từng cảnh. Không kéo dãn người.

## Khởi tạo tập

Từ thư mục `backend` đã tích hợp, chạy `php artisan content:jerry-hai` để tìm thư viện. Chạy `php artisan content:jerry-hai --init=tap-hai-moi` để tạo một tập riêng. Dùng đường dẫn in ra làm `$tap`, đặt `$kh = (Resolve-Path 'resources/ai/skills/jerry-ke-hai').Path`. Trên máy Jerry, thư mục bộ giọng nằm ở dự án cha. Trên máy khác, đặt `JERRY_VIENEU_MODELS` về thư mục mô hình VieNeu đã cài nếu cần thu mới.

Hoặc từ gốc Jerry Badminton, chạy các lệnh dưới đây. Chỉ khởi tạo một lần cho mỗi tập. Giữ nguyên hai thư mục hình đã có của tập cũ. Không chạy chồng `attach.py` lên tập của `studio.py`.

```powershell
$kh = (Resolve-Path 'skill-packages/tiktok-growth-studio-update/skills/jerry-ke-hai').Path
$env:LIB = Join-Path $HOME 'lemo-opuscar'
$env:PLAYWRIGHT_CHROME = Join-Path $env:ProgramFiles 'Google/Chrome/Application/chrome.exe'
$py = Join-Path $env:LIB '.venv/Scripts/python.exe'
$local = (Resolve-Path 'thu-giong-xin-nghi/local/env/Scripts/python.exe').Path
$tap = 'tap-hai-moi'
& $py -B "$kh/scripts/studio.py" $tap
```

Tập có sẵn bộ vẽ, nhân vật, nền, đạo cụ và phông chữ. Nếu chỉ cần xem, mở thư viện đóng gói. Khi thay kho, dựng lại bảng ảnh và kiểm tra bằng các lệnh sau. Dòng tạo giọng chỉ cần khi muốn tái tạo mẫu và đã có VieNeu, FFmpeg cùng bộ giọng ngoại tuyến. Khi bỏ qua dòng đó và chưa có thư mục `giong-mau`, thư viện tự dựng chỉ có hình.

```powershell
node "$kh/scripts/gallery.cjs" $tap
& $local -B "$kh/scripts/giong_mau.py" $tap
& $local -B "$kh/scripts/thu_vien.py" $tap
node "$kh/scripts/kiem_kho.cjs" $tap
```

## Diễn và đặt máy

```js
import {createNetHai} from './assets/net-hai/index.js'
import {block, act} from './assets/studio/acting.js'
import {rally, strokeState} from './assets/studio/badminton.js'
import {scenery, foreground, locations} from './assets/studio/sets.js'

const nh = await createNetHai(g) // g là ngữ cảnh Canvas 2D
function xuong(t, talking, open) {
  return block(nh, g, 'stringer', 'danvot', t, {
    partner: 'jerry', talking, open, action: 'check', zoom: true, close: false, front: true
  })
}
function cuDap(frame, cut) {
  return rally(nh, g, 'court', 'cuoisan', frame / 30, {
    action: 'smash', fps: 30, cut, front: false, zoom: true
  })
}
```

- Trong `block`, thời gian tính theo giây kể từ lúc vào cảnh. Chọn `partner:null` khi chỉ cần một người. Vai phụ phản ứng sau 0,10 giây. Cho ánh mắt đi trước đầu, tay theo sau. Đặt `talking` đúng mã vai, `open` từ khẩu hình WAV. Khi im hoặc nghe lời kể ngoài hình, vừa đóng miệng vừa giữ hơi thở. Tránh cho cả hai cùng nói một câu.
- Có 12 động tác. `stop` chặn, `check` xem xét, `boast` khoe, `call` gọi, `rush` cuống, `aim` ngắm, `calm` trấn an, `offer` đưa, `shock` giật mình, `cheer` ăn mừng, `doubt` nghi ngờ, `plead` nài nỉ. Đặt nhịp riêng khi đổi cảm xúc. Nếu tự dàn, vẽ `scenery(g,R,id,t)`, đến `R.actor(role,x,y,scale,act(role,t,opts),t)`, sau cùng `foreground(g,R,id,t,{pan})` cho cảnh có tiền cảnh. Khóa đồ vật vào tay hoặc mặt bàn. Kiểm tra điểm chạm và hướng nhìn khi đổi góc máy.
- Dùng `rally` cho `smash` bật đập, `drive` tạt ngang, `lob` cứu cầu thấp, `tap` chụp lưới, `clear` phông cuối sân, `dropnet` bỏ nhỏ. Chọn sân có khoảng trống đủ cho quỹ đạo. `cut` là giây mở pha trong cùng đồng hồ với thời gian khung. `strokeState(action,t,{cut,fps})` tính mốc chạm `Math.round((cut+.8)*fps)/fps` và mốc tiếp đất nếu bật.
- Ghi `feetY`, `rise` và khi cầu hiện ghi `cork`, `strings` từ kết quả. Gắn mã duy nhất như `hit-1`, `land-1` vào trường `event` của đúng khung có sự kiện trong `qa/frames.json`. Dùng cùng mã và mốc giây trong `qa/audio.json`. Nghe ở tốc độ thật, rồi tua từng khung. Không cho tiếng chạm trước cầu hoặc bóng chân bay theo người.

## Thu theo vai

Ví dụ `kich-ban.json` để kiểm tra hai giọng.

```json
[
  {"id":"hoi","scene":"hoi","speaker":"jerry","tone":"hoi","text":"Chú ơi, vợt cháu căng chưa?"},
  {"id":"dap","scene":"dap","speaker":"danvot","tone":"gia","text":"Chú thấy cháu căng hơn đấy."}
]
```

Mỗi lượt nói có một người, một ý diễn. Tách `scene` khi đổi vai hoặc chuyển mạnh cảm xúc. `off` là lời kể của Jerry. Dùng lại bảng đã khóa qua `--khoa duong-dan/phan-vai.json` khi làm phần tiếp. Có 25 giọng gợi ý, có thể lặp qua các tập. Trong một tập, ưu tiên giọng đã khóa, giữ giọng bốn vai quen, đổi giọng trùng trong nhóm phù hợp. Nếu hết lựa chọn, xử lý phân vai trước khi thu.

```powershell
& $local -B "$kh/scripts/phan_vai.py" "$tap/kich-ban.json"
& $local -B "$kh/scripts/phan_vai.py" "$tap/kich-ban.json" --thu "$tap/thu"
```

- Mỗi lượt thử dùng thư mục mới. Giữ nguyên bảng giọng khi so A/B, thay cách lấy hơi và cụm nhấn. Mặc định `--temperature .86`. Bỏ `rate` và `pitch` khi thu bằng VieNeu. Số 4 ở trường `rate` của dữ liệu kết quả chỉ để tương thích với trình dựng. Nhánh Nam Minh cũ `--speak` chỉ dùng khi đã có phép gửi đúng lời thoại.
- Nếu có bản `thu-giong-xin-nghi/local/final/Xin-nghi-om-4-giong.wav`, nghe nhịp 26,53 giây. Ở 8,48 giây Tuấn dồn tới chữ cuối. Khoảng 13,96 giây chừa chỗ trước “Của TAO!”. Từ 17,27 giây để tiếng “Chị ơi” có lúc ngập ngừng rồi mới xin. Ở 20,70 giây dứt lệnh gọn. Cuối 24,68 giây để một nhịp im trước khi thú nhận. Mượn độ tương phản và nhịp thở, tự chọn thời lượng phù hợp nội dung mới.
- `thu/phan-vai.json` lưu giọng từng vai. Mỗi cảnh có WAV 48 kHz PCM 24 bit và JSON cùng tên. `words` chứa chữ, giây bắt đầu tính từ đầu WAV và độ dài tính bằng giây. Dò năng lượng chỉ cho mốc sơ bộ. Nghe lại từng từ, sửa mốc, kiểm giọng và dấu tiếng Việt. Chỉ đổi `alignment` từ `estimate` sang `reviewed` sau khi rà thật. Nếu sai chữ, vỡ tiếng hoặc nhảy tông, thu lại cảnh đó. Không sửa mã kiểm tra WAV để bỏ qua lỗi.
- Khi chọn xong, chạy `& $py -B "$kh/scripts/voice.py" "$tap/kich-ban.json" "$tap/voice" --input "$tap/thu" --lips`. So lời sạch với bản phối cùng mức nghe. Bắt lỗi theo [quy tắc giọng](giong-viet.md), [dựng lời](dung.md) và [quy trình kiểm phim](studio.md). Kiểm tra tự động của kho chỉ xác nhận tài nguyên và chuyển động. Duyệt từng phim riêng, bao gồm phụ đề, tiếng, hình, ảnh bìa và POST.md trước khi giao.
