# Kết hợp với Jerry What If

Ví dụ yêu cầu của người dùng

~~~text
/jerry-whatif /jerry-net-hai Dựng preview ngang 10 giây cho ý tưởng tôi gửi.
~~~

Đọc [cách sản xuất](../../jerry-whatif/references/run.md), dùng [đạo diễn](../../jerry-whatif/references/directing.md) và các tài liệu theo loại đầu ra của What If. Dùng Nét Hài thay chỉ dẫn vẽ người và camera cũ ở những cảnh yêu cầu phong cách này. Nếu chỉ gọi What If thì giữ nguyên mặc định của nó.

## 1. Tạo và gắn vào tập

Chạy từ gốc kho. Thay slug, tiêu đề, cờ đầu ra theo yêu cầu thực. Ví dụ dưới đây chỉ tạo một preview ngang. Phim dài dùng mặc định của What If. Bản dọc độc lập dùng `--vertical` hoặc `--preview` để thử. Không có cờ `--style net-hai`.

~~~powershell
$env:PYTHONUTF8 = '1'
$env:LIB = Join-Path $HOME 'lemo-opuscar'
$py = Join-Path $env:LIB '.venv/Scripts/python.exe'
$skills = (Resolve-Path 'skill-packages/tiktok-growth-studio-update/skills').Path
$wi = Join-Path $skills 'jerry-whatif'
$nh = Join-Path $skills 'jerry-net-hai'
$slug = 'ten-tap'
& $py -B "$wi/scripts/new_episode.py" $slug "Tiêu đề đã chọn" --wide-preview --seconds 10
if ($LASTEXITCODE) { throw 'Không tạo được tập mới' }
$ep = (Resolve-Path $slug).Path
& $py -B "$nh/scripts/attach.py" "$ep" --starter
if ($LASTEXITCODE) { throw 'Dừng để kiểm tra tập trước khi gắn hình' }
& $py -B "$nh/scripts/attach.py" "$ep" --check
~~~

**Tập mới** dùng `--starter` ngay sau khi tạo. Lệnh gắn năm tệp vào `assets/net-hai`, đặt [cảnh mẫu](film.js) vào `film.js`, [bìa mẫu](cover.js) vào `cover.js` và chuẩn bị dữ liệu rỗng cho kit. Chỉ chạy được khi ba tệp `film.js`, `cover.js`, `lines.json` còn giống hệt mẫu What If và tập chưa dựng. Bản thử có 80 khung hình không thoại để kiểm tra máy, ánh mắt và tiếp xúc. Thời lượng này độc lập với độ dài đặt cho tập. Xem bằng `still.mjs` ở 0,875 giây và khung 69–71 tại 24 fps. Viết lại các cảnh, `lines.json`, thời lượng, nhạc và mốc trong `mix.py` theo đề bài trước khi chạy quy trình sản xuất. Không giao cảnh thử thay cho nội dung mới.

**Tập đã có** bỏ lệnh khởi tạo và cờ `--starter`. Làm trên bản riêng nếu đổi phong cách cho tập đã duyệt. Chạy `attach.py` chỉ thêm thư viện, giữ nguyên các cảnh, lời và bìa. Lệnh so từng byte, dừng khi gặp bản khác. Tích hợp vào phim và bìa của bản riêng theo các phần dưới. Các tệp trong thư mục skill là nguồn chung, chỉ viết nội dung mới trong thư mục tập.

## 2. Đạo diễn và vẽ

Trong `film.js` của tập, nối mô-đun sau lúc nhập kit và trước `K.film`. Viết cảnh mới vào `shots` của tập, thay toàn bộ cảnh ví dụ và các hàm cũ tự vẽ nhân vật. Soát cả `ch*.js`, tệp thế giới, bìa và đoạn kết. Chỉ chạy `attach.py` thì cảnh trong mẫu What If vẫn vẽ bằng bộ cũ.

~~~js
import * as K from './kit.js'
import { createNetHai, cue, moment, sample, ease } from './assets/net-hai/index.js'
import { mouth } from './net-hai-lips.js'
const nh = await createNetHai(K.g)
~~~

`net-hai-lips.js` do bước 3 tạo. Khi phác thảo chưa có lời, tạm dùng `const mouth = () => 0` thay dòng nhập. Kit luôn đọc ba tệp kể cả với cảnh câm. Trong bản thử mới, `--starter` đã dùng `[]` cho `lines.json` và `{}` cho cả `voice/words.json` lẫn `voice/dur.json`. Đừng xóa dữ liệu thoại của tập cũ. Khi đã có WAV thì bỏ hàm tạm. Trong phim nhiều chương, truyền `nh` cho hàm tạo từng chương, ví dụ `ch1(T, nh)`. Dùng lại `VO`, `CAP`, `CUT`, `DUR`, `stop`, `texts` và `ev` thật của tập.

~~~js
// Sân và người từ thư viện. CUT.phat là giây tuyệt đối của cảnh.
// Ví dụ có một câu nói thật mang ID a01 do nữ nói ngay trước cú phát.
const phat = t => {
  nh.shot('serve', moment('serve', t, CUT.phat), {
    open: mouth('a01', t - VO.a01),
    fxText: true
  })
}
const tok = { type: 'tok', t: cue('serve', CUT.phat) }
// Đặt phat vào shots.phat và tok vào mảng ev của K.film đúng một lần.
// Nếu chỉ có lời bình ngoài hình, bỏ open để người chơi không mấp máy theo lời bình.
~~~

Xem hàm `listen` trong [mẫu dựng chạy được](film.js). Hàm lấy riêng nét mặt Jerry từ `sample('bonk', 1.35)`, cho mắt chuyển trước khi máy tiến, thêm mồ hôi sau khi liếc sang Bạn sân đang cầm cầu. Sau đó `cast` đổi người phát. Dùng cấu trúc này để tạo tình huống mới với cùng nét vẽ ở cả hai tỉ lệ.

Dùng câu chuyện của tập để chọn góc và nhịp, không sao chép thoại hay danh sách CUT mẫu. Tất cả hàm nhận giây tuyệt đối từ `K.film`. Khi cần thời gian cục bộ, trừ `CUT[id]`. Không chồng thêm phụ đề thoại lên lớp `CAP`. Nếu lớp chữ hiệu ứng che cầu, tắt `fxText` và đặt lại chữ bằng `label`. Tắt chữ cả ở cảnh nguồn sạch khi dựng Shorts nếu cần.

## 3. Căn tiếng, kiểm và dựng

Soạn xong `lines.json` và đối chiếu ID nhân vật rồi chạy

~~~powershell
& $py -B "$ep/tts.py"
& $py -B "$nh/scripts/lips.py" "$ep"
~~~

Mỗi lần thay lời, tốc độ đọc hoặc WAV, chạy lại hai lệnh và kiểm số dòng nhận được. `mouth(id, t - VO[id])` đọc đường bao âm lượng của giọng rời, 30 mẫu mỗi giây, giữ bằng 0 ngoài câu. Đây là ước lượng độ mở miệng, không suy ra hình khẩu âm từng âm vị. Không dùng nhạc trộn hay `levels.js` của demo cho tập mới.

Chạy `events.mjs` và `still.mjs` của What If bằng đường dẫn tuyệt đối rồi kiểm mắt. Chọn mốc thực, ví dụ ba khung quanh cú chạm ở 24 fps.

~~~powershell
$size = ((Get-Content "$ep/episode.json" -Raw -Encoding UTF8 | ConvertFrom-Json).size -join 'x')
node "$env:LIB/core/render/events.mjs" "$ep" --size $size
# Ví dụ với cảnh --starter. Thay bằng cue của cảnh thật sau khi biên tập.
$at = 70/24
node "$env:LIB/core/render/still.mjs" "$ep" 0.875 ($at-1/24) $at ($at+1/24) --size $size
~~~

Nếu phụ đề, chữ hay tay che mất điểm chạm, đổi bố cục hoặc nhịp. Sau đó theo trọn các bước build, QA, review, bìa và bàn giao của What If. Cờ `--check` chỉ so tệp tài sản. Xác nhận cảnh thật đã gọi bộ vẽ mới bằng cách xem hình.

## 4. Shorts và bìa

Khi `shorts.py prepare` sao chép phim mẹ, `source/assets/net-hai/` và `source/net-hai-lips.js` đi cùng. Nên tách hàm dựng từng cảnh vào một mô-đun thuần ở gốc phim mẹ nhận bộ vẽ và giây nguồn. Dùng chung mô-đun đó cho phim ngang và dọc. Giữ đường dẫn tương đối theo tệp nhập.

Trong `vertical.js` của Short, dùng `custom` cho cảnh cần bố cục mới. Ví dụ cho một phân đoạn có CUT.phat ở giây 2,1 và VO.a01 ở giây 2,1 của phim mẹ, thay bằng dữ liệu thật hoặc nhập bảng mốc của tập.

~~~js
import * as Kit from './kit.js'
import { createNetHai, moment } from './source/assets/net-hai/index.js'
import { mouth } from './source/net-hai-lips.js'
const nh = await createNetHai(Kit.g)
export const framing = { phat: { mode: 'custom' } }
export const captions = {}
export function custom(id, t, u, canvas, K) {
  if (id !== 'phat') return false
  // t là thời gian Short, u là thời gian nguồn. Chiếu CUT lên lưới khung của Short.
  const cutInShort = t + (2.1 - u)
  nh.shot('serve', moment('serve', t, cutInShort), {
    open: mouth('a01', u - 2.1)
  })
  return true
}
~~~

Không nhập cả `film.js` mẹ từ `vertical.js` vì nó đăng ký timeline riêng. Giữ phần `portrait` đang gọi `custom`. Chừa vùng móc câu y≈325 trong 3,2 giây đầu và phụ đề y≈1440 ở khung dọc 1080×1920. Bản ngang 1920×1080 có phụ đề y≈988. Không kéo giãn hoặc chỉ xén giữa khung ngang.

[Mẫu cover.js](cover.js) tự chọn đường dẫn cho phim mẹ hoặc Short. `--starter` đã đặt bìa ở phim mẹ. Với Short mới, chép mẫu vào gốc thư mục Short thay bìa mặc định khi tệp đó còn nguyên. Nếu bìa đã sửa, ghép phần vẽ vào bản riêng. Giữ `covers.json`, `window.render` và `window.READY`. Bìa có hai phương án A/B, mỗi phương án có hai dòng `copy` với tổng 1–4 từ, chọn `who` là `jerry` hoặc `ban`, `face` theo mẫu, `count` từ 1 đến 4, `night` bằng 0 hoặc 1. Bộ kiểm tra `covers.py` gốc chưa nhận mã `nu`. Nếu cần cô gái trong cảnh, vẽ cô ấy cùng vai chính trong `stage`. Bố trí lại tư thế, vật và chữ để bìa khớp nội dung thật. Kiểm cả hai bìa khi thu nhỏ. Không tự đăng hay lên lịch.
