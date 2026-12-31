# Thu và dựng theo giọng đã chốt

## Chuẩn bị

Đọc [quy tắc giọng và so sánh A/B](giong-viet.md) trước khi thu. Đặt `kich-ban.json` ở gốc tập, ngoài thư mục `voice/`. Mỗi dòng là một nhịp diễn, có thể chỉ là nửa câu. Ví dụ trích từ bản duyệt, chỉ dùng để hiểu định dạng.

~~~json
[
  {"id":"cuoi","text":"Cả sân cười **ầm** lên.","tone":"damdong","speaker":"off","breaks":[2]},
  {"id":"toi","text":"Tôi cũng cười.","tone":"cuoiguong","speaker":"off"},
  {"id":"chay","text":"Xong tôi chạy.","tone":"khung","speaker":"off","hold":0.49}
]
~~~

- Đặt `id` duy nhất, chữ Latin không dấu, số, gạch dưới hoặc gạch nối. Đặt `tone` theo [mục tiêu diễn xuất](nhip.md). Một kiểu có thể dùng cho nhiều câu. Giữ `id` độc lập với `tone`.
- `speaker` là miệng khớp lời. Dùng `off` khi Jerry kể ngoài hình. Cho thoại trực tiếp, lấy mã trong [danh mục](danh-muc.md). Đổi vai phải tách dòng và `scene`. Theo [quy trình ngoại tuyến nhiều vai](kho-dien.md#thu-theo-vai) cho phim mới. Các lệnh `--speak`, tham số `rate` và `pitch` bên dưới chỉ áp dụng cho cách thu Nam Minh trước đây.
- Dấu `*nhấn*` và `**gắt**` nằm trong `text`, bọc trọn từ, có thể gồm cả dấu câu. Chương trình bỏ dấu trước khi thu và trước khi làm phụ đề, nên thêm hay đổi điểm nhấn chỉ cần dựng lại từ bản thu cũ bằng `--input`. Đánh dấu chỉ đổi độ to. Mốc từ, phụ đề, cao độ và chất giọng giữ nguyên, nên không phải căn lại hình. Muốn khựng trước từ gây cười thì tách thành hai dòng và đặt `hold`.
- `text` là lời nói, viết số thành chữ, gắn dấu câu liền từ. Không đưa chỉ đạo sân khấu vào tiếng đọc. `breaks` là các số từ đã đọc trước mỗi lần đổi phụ đề, tính từ đầu câu. Ví dụ `[2,5]` tạo ba cụm. `[]` giữ cả câu. Nếu bỏ trường này, chương trình tạm ngắt sau mỗi ba từ. Sửa theo cụm nghĩa, thường 2–4 từ, giữ nguyên tên riêng.
- `hold` tùy chọn tính bằng giây kể từ khi hết câu. Mặc định lấy khoảng lặng đã duyệt của kiểu giọng. Dành khoảng 0,4–0,65 giây cho nét mặt khựng hoặc kết giả. Đặt câu cuối khoảng 1,2 giây để giữ hình. Đo thời lượng sau khi thu, điều chỉnh lời và dựng lại trước khi khớp cảnh.
- `pause_ms` dành cho bản thu theo `scene`. Giới hạn khoảng yên bên trong một dòng từ 60 đến 1000 ms, mặc định 150 ms. Ví dụ `{"id":"xin","scene":"van","tone":"xin","speaker":"jerry","text":"Chị ơi… chị đừng mách giám đốc.","say":"Chị ơi, chị đừng mách giám đốc!","pause_ms":330,"breaks":[2,5],"hold":0.24}`. Tùy chọn giữ khoảng yên có sẵn tối đa tới mức đã chọn. Nếu thiếu khoảng yên, sửa ngữ cảnh khi thu, hoặc tách dòng rồi đặt `hold`. Đừng cắt vào nguyên âm. Khi chỉ đổi `pause_ms`, dựng lại từ `--input` và tính lại toàn bộ mốc sau đó.
- Chỉ khi nghe thấy cắt hụt âm mới dùng `cut` là giây tuyệt đối kết thúc câu trong bản thu thô, đồng thời là đầu câu kế. `fade_ms` chỉ làm mềm đuôi lời trong bản ghép. Mốc 3,15 và 50 ms trong [demo.json](demo.json) xử lý riêng chữ “tôi” bị dính vào “đúng”. Không mang chúng sang kịch bản mới.

## Thu theo cảnh cho tập mới

~~~json
[
  {"id":"mua","text":"Thế là tôi *mua*.","tone":"lo","scene":"3","rate":4,"hold":0.16},
  {"id":"gia","text":"Hai trăm.","tone":"gia","scene":"3","hold":0.3},
  {"id":"ban","text":"rồi bán lại cho chính nó, **năm trăm**.","tone":"cuoiguong","scene":"3","breaks":[3,6]},
  {"id":"tai","text":"Tại, tại cái vợt này!","say":"Tại... tại cái vợt này!","tone":"xin","scene":"4","rate":0}
]
~~~

- `scene` đặt cho mọi dòng, các dòng cùng cảnh đứng liền nhau. Cả cảnh được thu trong một lượt. `rate` lấy ở dòng đầu cảnh, tính bằng phần trăm.
- `say` là cách viết riêng cho người đọc khi cần dấu câu khác phụ đề. Các từ phải giống `text`. Thử dấu phẩy cho khựng ngắn, `...` cho ngập ngừng, `!` cho lệnh. Phải nghe kết quả vì dấu câu có thể bị bỏ qua. Khi đổi dấu đọc, thu lại.
- Ở chế độ này `tone` chỉ quyết định khoảng nghỉ khi không có `hold`. Đặt `pitch` nguyên từ −15 đến +24 Hz và `rate` từ −20 đến +30% ở đầu cảnh. Muốn đổi, tách cảnh và thu lại. `db` từng câu từ −12 đến +6 dB, có giới hạn đỉnh. Chỉnh mức và dấu sao được phép dùng lại bản thu. Tham khảo [bảng diễn](studio.md).
- Bản thu từng cảnh nằm ở `<đầu ra>-thu`, đổi bằng `--takes`. Dịch vụ hay ngắt giữa chừng: chạy lại đúng lệnh cũ, chương trình chỉ thu cảnh còn thiếu hoặc đã đổi lời. Dựng lại từ bản có sẵn bằng `--input "<đầu ra>-thu"`.
- Kiểm từng tiếng dấu ngã, hỏi, nặng ở chỗ gây cười. Khi một tiếng bị đọc lệch dấu, đặt dấu phẩy ngay sau nó trong `say` rồi thu lại cảnh đó. Ví dụ “tôi lãi ba trăm” nghe thành “lại”, còn “tôi lãi, ba trăm!” đủ dấu ngã. Mặc định khoảng yên trong câu bị rút còn tối đa 0,15 giây. Điều chỉnh `pause_ms` theo ý diễn.

## Chạy từ gốc dự án

Dùng Python có numpy, soundfile, FFmpeg trong PATH và edge-tts khi thu mới. Đường dẫn PowerShell trong dự án này như sau.

~~~powershell
$kh = (Resolve-Path 'skill-packages/tiktok-growth-studio-update/skills/jerry-ke-hai').Path
$py = Join-Path $HOME 'lemo-opuscar/.venv/Scripts/python.exe'
& $py -B "$kh/scripts/voice.py" "tap-moi/kich-ban.json" "tap-moi/voice" --speak --takes "tap-moi/thu" --lips
~~~

Dùng thư mục đầu ra chưa tồn tại. Chọn `--speak` khi được phép gửi lời tới dịch vụ đọc của Microsoft. Khi các dòng không có `scene`, chương trình thu một lượt với `vi-VN-NamMinhNeural`, tốc độ +10%, cao độ −1 Hz và mốc từng từ. Khi chỉ có tiếng mà thiếu mốc, kiểm tra bản thu. Khi dịch vụ không trả tiếng hoặc quá hạn, công cụ thử tối đa bốn lượt cho kiểu cũ và chín lượt khi thu theo cảnh. Nếu chưa có giọng, giữ lại phần việc đã làm, báo đúng tình trạng, không âm thầm thay người đọc.

Để dùng bản đã thu, thay `--speak` bằng `--input "thu-muc-co-ban-thu"`. Khi thu theo cảnh, trỏ đến thư mục `thu` chứa cặp MP3 và JSON của từng cảnh. Với kiểu thu một lượt cũ, thư mục phải chứa `take.mp3` và `take.json` dạng danh sách `[từ, giây bắt đầu, độ dài giây]` cho từng từ theo đúng thứ tự. Dùng lại khi chỉ chỉnh mức, cắt câu hoặc khoảng nghỉ. Giữ nguyên cách viết và dấu câu của bản đã thu. Đổi lời phải thu lại. Bỏ `--lips` khi chỉ cần tiếng.

Sau khi dựng, chương trình in giây của từng tiếng được nhấn. Dùng các mốc này để đặt nét mặt, giật máy và tiếng động. Nếu nó cảnh báo thiếu hoặc thừa điểm nhấn, sửa dấu rồi dựng lại. Muốn đổi cao độ, thu lại cảnh đó. Tránh kéo tông hay làm méo tệp đã thu.

Để đối chiếu ngoại tuyến với bản gốc khi kho còn giữ demo, chọn một thư mục thử mới.

~~~powershell
& $py -B "$kh/scripts/voice.py" "$kh/references/demo.json" ".tmp/ke-hai-doi-chieu" --input "demo-cun-hai" --lips
~~~

Bản mẫu cố ý không có dấu nhấn để so với tập đã duyệt, nên cảnh báo thiếu điểm nhấn ở đây là bình thường. Mốc chuẩn là 23 WAV, 40 cụm chữ, 885 khung ở 30 fps. Đối chiếu từng WAV, `net-hai-lips.js`, mốc câu và phụ đề với tập duyệt. Kết quả trùng tuyệt đối chỉ kỳ vọng khi dùng đúng bản thu và bộ xử lý ban đầu.

## Ghép với Nét Hài

- `voice/*.wav` là từng câu mono 48 kHz đã xử lý. `narration.wav` đã ghép khoảng nghỉ và mức tiếng theo vai. Chọn bản ghép làm nền lời hoặc phối từ từng câu, tránh phát cả hai. `--lips` gọi trực tiếp `../jerry-net-hai/scripts/lips.py` sau khi xử lý tiếng.
- `lines.json` và `timing.json` chứa mốc bắt đầu `t`, độ dài lời `d`, khoảng chờ `hold`, các cặp từ và giây tương đối `words`. Mốc thô từ đầu có thể âm sau khi bỏ tiếng lặng, chặn ở 0 khi làm dấu động tác. `timing.json` còn có `N` là số khung ở 30 fps và `caps` cho chữ. Có cả `phu-de.srt`. Nếu đổi fps giữ nguyên mốc giây, đổi số khung theo thời gian thực.
- Dùng `scripts/studio.py` trước khi thu để chuẩn bị bộ vẽ và font Be Vietnam Pro Black trong thư mục tập. Dựng cảnh riêng bằng `createNetHai`, `stage` và `actor`. Tập `demo-xin-nghi` trong dự án có ví dụ `index.html`, `story.js`, `render.cjs`, `mix.py`. Chỉ tái dùng bộ khung phù hợp trong bản riêng. Thay tình huống, mốc theo ID, đạo cụ và hiệu ứng. Với tay đưa ra trước mặt, giữ cẳng tay bám đường cong ở khuỷu như bản demo.
- Đọc dữ liệu tại thời điểm `t = frame / 30`. Mẫu điều khiển dưới đây để giữ miệng người nghe yên khi người kể đang nhại vai khác.

~~~js
import {mouth} from './voice/net-hai-lips.js';
const {lines, caps, N} = await (await fetch('./voice/timing.json')).json();
const cue = Object.fromEntries(lines.map(x => [x.id, x.t]));
function at(t) {
  const line = lines.find(x => x.t <= t && t < x.t + x.d);
  return {
    open: role => line && line.speaker === role ? mouth(line.id, t - line.t) : 0,
    caption: caps.find(x => x.t <= t && t < x.end)?.text
  };
}
~~~

- Chọn mốc động tác theo `cue[id]` cộng thời gian từ hoặc khoảng chờ. Toàn cảnh cho biết ai đang chứng kiến, cận người khoe cho thấy lúc đổi sắc mặt, đặc tả vật khi nó trả lời câu nói. Điều chỉnh vị trí chữ tránh miệng, tay và vật đang chạm. Xem trước, đúng và sau khung chạm. Tránh đưa hình kết vào cảnh sớm.
- Phối âm 48 kHz. Lời có điểm nhấn được dựng nhỏ hơn khoảng 5 dB ở câu trơn để chừa chỗ cho tiếng gắt. Hạ tiếng động theo tương ứng, rồi nâng cả bản phối bằng một mức cố định khi xuất. Đo `I` bằng `ffmpeg -i mix.wav -af ebur128 -f null -`, lấy `G = −15 − I`, rồi dùng `-af "volume=<G>dB,aresample=192000,alimiter=limit=0.8:attack=5:release=120:level=false,aresample=48000"`. Bộ lọc `loudnorm` chạy một lượt tự chỉnh âm lượng theo từng đoạn nên san bớt điểm nhấn. Đo lại tệp AAC đã xuất. Giữ −16 đến −13 LUFS, đỉnh thực tối đa −1 dBTP và kiểm độ tương phản sau phối. Chọn tiếng vút cho đổi hướng, tiếng nảy cho điểm chạm và một cụm nốt ngắn ở cuối nếu hợp. Giữ nền thoáng dưới lời. Nghe ở loa nhỏ, chú ý các phụ âm đầu, đuôi chữ trước chỗ ngắt và khoảng im trước khi lật. Bản duyệt đo khoảng −14,6 LUFS, đỉnh thực −2 dBTP. Khi xuất MP4 ưu tiên H.264, yuv420p, AAC. Kiểm tra thời lượng hình tiếng, khung đen, phụ đề và câu chốt trong file xuất.
