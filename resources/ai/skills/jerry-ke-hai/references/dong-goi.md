# Đóng gói tập phim

Một video hoàn chỉnh gồm ba tệp cùng nằm ở thư mục tập: `<tên-tập>.mp4`, `thumbnail.jpg`, `POST.md`. Làm ngay sau khi phim xuất xong, không đợi người dùng nhắc. Bản thử giọng và khung thử riêng không cần gói. Demo video có đủ ba tệp, miễn ghi tiêu đề bằng `--demo`.

## thumbnail.jpg

Chép [bia.js](bia.js) vào tập thành `cover.js`, vẽ lại theo chuyện, rồi chạy từ gốc dự án. Lệnh lấy khổ ảnh theo phim.

~~~powershell
node "$kh/scripts/bia.cjs" "tap-moi"
~~~

- **Chữ:** hai dòng, tổng 2–5 tiếng, lấy câu cửa miệng hoặc nghịch cảnh của chuyện. Dòng vàng là từ gây cười.
- **Mặt:** một khuôn mặt lớn đang phản ứng mạnh, mắt nhìn về vật chứng.
- **Vật chứng:** một món nhìn là hiểu, dùng lại đạo cụ trong `props.js` của tập. Chọn món xuất hiện ở nửa đầu phim để cú chốt còn nguyên.
- **Vùng an toàn bản dọc:** chữ, mặt và vật chứng nằm trong y 170–1110 của khung 720 × 1280, vì lưới TikTok cắt còn 3:4. Với phim ngang, đọc `w`, `h` từ `stage` và xếp chữ một bên, mặt một bên.

Mở cả `thumbnail.jpg` lẫn ảnh nhỏ mà lệnh in ra. Đạt khi đọc được chữ ở cỡ nhỏ, không có gì che mắt, miệng hay vật chứng, và bàn tay ôm đúng đồ vật.

## POST.md

Viết theo đúng khung này, thay mọi chỗ `<điền>`.

~~~markdown
# <điền: tiêu đề cuối, trùng dòng trong created-post-titles.md>

Trạng thái: awaiting_review (chưa đăng)

## Caption TikTok và Reels

<điền: 2–4 câu kể tiếp giọng “tôi”, dừng trước cú lật, kết bằng một câu hỏi dễ trả lời>

<điền: 3–5 hashtag, có #JerryBadminton #CauLong>

## YouTube Shorts

**Tiêu đề**
<điền: tối đa 100 ký tự>

**Mô tả**
<điền: 1–2 câu, có từ khóa cầu lông tự nhiên>

<điền: 3–5 hashtag, có #Shorts nếu phim dọc>

## Bình luận ghim

<điền: một câu hỏi để người xem kể chuyện sân mình>

## Tệp đăng

- [Video](<điền>.mp4)
- [Ảnh bìa](thumbnail.jpg) · chữ trên bìa: <điền>
- [Phụ đề tiếng Việt](<điền: đường dẫn .srt>)
~~~

Caption giữ khẩu ngữ như lời phim và không kể mất câu chốt. Chỉ ghi điều có trong phim. Không tự đăng hay lên lịch.

## Kiểm trước khi giao

Xác nhận đã [nghe A/B và kiểm giọng](giong-viet.md), giữ hồ sơ ở `qa/thu-giong` của tập. Ghi tiêu đề phim chính thức theo AGENTS.md. Kiểm tra hai lượt theo [quy tắc duyệt](studio.md), lần đầu lấy báo cáo để xem lại và ghi biên bản. Thêm `--demo` cho phim thử.

~~~powershell
& $py -B "$kh/scripts/goi.py" "tap-moi"
~~~

Lệnh phải in “Đủ gói”. Nếu báo thiếu, làm nốt rồi chạy lại. Khi sửa phim đã có gói, cập nhật bìa và bài đăng nếu tiêu đề, lời hoặc cảnh liên quan đổi. Lúc giao, đưa liên kết cả ba tệp.
