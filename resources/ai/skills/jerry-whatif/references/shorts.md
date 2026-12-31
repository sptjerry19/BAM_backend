# Chuyển phim chính thành hai hoặc ba phim dọc

Mục tiêu là các câu chuyện xem độc lập được. Tập đầu cho thấy luật và một hậu quả. Tập hai khai thác sai lầm hoặc tình huống hài. Tập ba dùng lựa chọn khó, cái giá hoặc chi tiết quay lại. Nếu tập ba chỉ lặp nội dung cũ, chọn hai từ lúc lập kế hoạch. Không tạo ba bản cắt cùng một mở đầu. Không bịa liên kết tới phim chưa đăng.

## Chọn nguồn

Đọc out/shots.csv, lines.json, voice/dur.json và events.json. Điền mỗi mục trong shorts.json sau khi kiểm tra thời gian thật. Mẫu dưới chỉ minh họa cấu trúc. Thay cả mốc, lời, bố cục và tiêu đề theo tập.

~~~json
{
  "title":"Tên bản dọc",
  "hook":"Câu mở ngắn",
  "payoff":"Hành động giải đáp ở cuối",
  "question":["LỰA CHỌN A","HAY B?"],
  "caption":"Một câu tình huống và câu hỏi",
  "segments":[
    {"start":34.1,"end":42.3,"x":740,"to":850},
    {"start":122,"end":140,"mode":"duo"},
    {"start":224,"end":243.5,"x":1120}
  ]
}
~~~

- Ghép 41–56 giây nguồn theo thứ tự kể, thêm 4 giây kết thành 45–60 giây. Mốc là giây tuyệt đối, không cắt ngang lời. Tránh lấy nguyên thẻ chương, đoạn kết ngang, phần cần biết tập trước hoặc chỉ có số tăng. Đặt câu nghe đầu và hình mở theo cùng ý. Không để lời hứa ở hook khác kết quả. Không lấy trùng trên khoảng 70% giữa các bản. Đây là ngưỡng chống lặp của công cụ.
- Xác nhận số câu chuyện trước khi xuất phim chính. Nếu sửa shorts.json sau prepare, giữ dự án cũ riêng rồi chuẩn bị lại. Không sửa edit.json để che thay đổi nguồn.
- Chuẩn bị bằng lệnh sau. Chỉ bản chính đạt kiểm kỹ thuật và khớp phiên bản mới đi tiếp.

~~~powershell
& $py "$skill/scripts/shorts.py" $ep prepare
~~~

Mỗi shorts/short-0N chứa ảnh dựng lại từ mã nguồn 16:9, lời Nam Minh theo ID, SFX được dời đúng mốc, phụ đề và nhạc dọc mới. Công cụ dùng lại hình gốc ở thời gian nguồn qua source/index.html, tắt lớp phụ đề ngang và dựng lại trên canvas 1080×1920. Tập cũ không có dữ liệu kiểm phiên bản cần phục hồi nguồn trên bản sao rồi kiểm tra lại. Nếu chỉ có MP4, xác minh nguồn, xem từng đoạn, dựng dọc thủ công từ đoạn cắt và âm gốc, không tạo biên nhận giả hay đổi dữ liệu tập gốc để qua kiểm.

## Đạo diễn bản dọc

Trước render, xem ảnh ở từng góc nguồn. Với nguồn cinema, để trống framing cho cảnh có máy dọc. Trình dựng gọi lại chính hàm ở thời gian gốc, dùng view.vertical và khung 1080×1920. Cần portraitBox cho từng nhãn trong khung dọc. Xem [quay dọc](cinema.md) trước khi chuẩn bị nguồn. Nếu máy dọc hỏng, sửa góc ở phim gốc rồi dựng lại hoặc chọn ngoại lệ cho riêng cảnh đó.

Với tập 2D hoặc ngoại lệ cần xử lý từ ảnh ngang, trong vertical.js khai báo framing theo ID CUT nguồn. focus chọn tâm x từ 304 đến 1616 trên khung 1920, to cho máy đi theo chủ thể trong một đoạn. duo đặt hai người vào hai ô trên dưới. wide dùng toàn cảnh ở giữa và hai chi tiết đồng bộ. card vẽ lại chữ thành 1–3 dòng. Dùng mode custom và trả true từ hàm custom cho pha khó, đặt lại bộ đếm, vai và chủ thể bằng K.fig, K.sweet, K.chip, K.shuttle. Không để góc giữa mặc định khi che người hay cắt mất chữ. Khi báo Source text clipped, chỉ định lại framing theo ID trong vertical.js hoặc bỏ đoạn chứa thẻ. Tránh cắt nửa thẻ chữ. Soạn captions thủ công khi số tiếng viết và đọc khác nhau. Chỉnh mix.py cho đúng cao trào riêng và giữ tiếng chạm. Chỉnh endCard hoặc thay đạo cụ trong cảnh kết cho khớp câu hỏi. Đạo cụ mặc định là quả cầu vàng.

~~~powershell
& $py "$skill/scripts/shorts.py" $ep render
~~~

Lệnh render chạy build, qa và review tuần tự. Xem ảnh, nghe, sửa và chạy lại riêng bản lỗi nếu cần. Hoàn chỉnh POST.md, CREDITS và covers.json cho từng bản, chạy covers.py cho mỗi thư mục. Khi sửa tài liệu sau QA, chạy lại qa.py. Trước khi giao chạy lệnh sau.

~~~powershell
& $py "$skill/scripts/shorts.py" $ep verify
~~~

Gói có bundle.json liệt kê bản chính và các bản dọc theo mã băm, ở trạng thái chờ duyệt. Xác nhận bằng mắt từng bản, không suy rằng kiểm kỹ thuật đã đảm bảo câu chuyện hay hoặc bìa đẹp.
