# Đạo diễn và duyệt giọng kể hài tiếng Việt

Dùng cho mọi lần làm lời hoặc dựng phim. Mục tiêu là nghe ra một người đang kể lại chuyện mình vừa gặp. Giữ đúng dấu tiếng Việt, nhận ra ai đang nói với ai, nghe được lúc nhân vật đổi ý ngay cả khi tắt hình. Ưu tiên những yêu cầu riêng về giọng và phương ngữ của người dùng.

## 1. Nghe trước khi viết cách đọc

Mở tệp gốc `FDown.vn_Tai_video_Facebook_720p (HD)_95cd.mp4` trong dự án. Nghe bằng tai đoạn gần tình huống đang làm. Xem lại cùng hình để xác định ai gây phản ứng. Nếu thiếu tệp, dùng các ghi chú sau và nói rõ phần không trực tiếp đối chiếu được.

| Giây trong mẫu | Chi tiết đáng học | Áp dụng vào Xin nghỉ ốm |
|---|---|---|
| 12–20 | Giọng kể nhường chỗ cho hai tiếng trêu, nhịp sau kéo mạnh hơn. Im rồi hít hơi, thú nhận nỗi sợ nhỏ và vội. | Tuấn đang giục người quen. “Ê!” gọi chú ý, “sân thiếu một chân” chuyển thông tin, “ra NGAY!” mới thúc. Sau đó trở lại nhịp chạy. |
| 22–31 | Lúc cãi nói căng và nhanh. Sắp thừa nhận mình thua thì dừng một nhịp, kết bằng giọng tỉnh. | “Mỗi mình tôi…” có chút ngượng. Cho khán giả tự đoán, nói “đến muộn” gọn như một việc hiển nhiên. |
| 32–37 | Câu báo động phóng ra xa, âm cuối ngân rồi cả nhóm đổi phản ứng. | “Tôi gào” hãm lại, lấy đà. “Của TAO!” vang xa qua lưới, giữ nguyên dấu hỏi ở “của”, buông hơi trước tiếng vợt. |
| 64–72 | Cách nói khi sắp khóc chuyển rất nhanh sang lệnh ngắn có uy. | Jerry chùng vai, hạ tiếng. Sếp lớn nói chắc “Đủ bốn người rồi”, ngắt rồi lệnh “Giao ĐI!”. Lực nằm ở đầu tiếng, dứt sớm. |
| 73–78 | Người bị dồn vào thế bí vừa lấy hơi vừa nói ngắn, gấp. | “Chị ơi…” nhỏ, có khoảng chờ phản ứng. “Chị đừng mách giám đốc” trượt nhanh hơn trong cùng hơi, hạ ở cuối. |

Mẫu thay đổi **cách phát lời**. Lệnh cứng, tiếng gọi xa và câu van có thể đều lên cao nhưng khác sức bật, độ dài nguyên âm và cách dừng. Giữ nét của người kể xuyên vai. Không lấy tiếng gốc làm giọng nhân vật.

### Bài học từ bản V2

Nghe `xin-nghi-voice-v2/xin-nghi.mp4` và bản trước ở `demo-xin-nghi/xin-nghi.mp4`. Đây là ví dụ luyện tai. Các con số dưới đây mô tả hai bản, không phải đích phải sao chép.

| Mốc V2 | Quan sát khi so với bản trước | Phép thử cho tập mới |
|---|---|---|
| 11,43–13,48 | Lệnh sau câu gọi cách 0,22 giây. Từ “ngay” bật hơn. | Nghe nhỏ, còn phân biệt lời rủ và lời thúc giục không? |
| 16,06–19,54 | Nghỉ trước quát tăng từ 0,12 lên 0,33 giây. Trung vị cao độ ước tính của “Của tao!” tăng từ 186 lên 250 Hz. | So ở cùng mức âm. Nếu chỉ thấy giọng mỏng hơn thì thu lại. Thử lùi nhịp câu trước rồi mới tăng lực. |
| 21,96–25,15 | Sau “Sếp tôi” có 0,63 giây. Hai lượt “Chị ơi…” và “Chị đừng…” ghép lại còn cảm giác vào giọng lần hai. | Thử đọc liền cùng một cảnh, giữ khoảng ngập ngừng. So thêm cách gọi dài hơn và rút hơi câu sau. Bỏ hơi giả nếu nghe như tiếng xì. |
| 27,19–29,46 | Khoảng cách từ lời báo đủ người đến lệnh tăng từ 0,08 lên 0,24 giây. Lệnh ngắn hơn tiếng giành cầu. | Cho nhận ra vai có uy qua cách dứt chữ. Tránh gào cả câu báo. |
| 32,37–35,37 | Đo trên lời sạch, khoảng yên dài nhất bên trong câu tăng từ khoảng 20 lên 440 ms. | Thử tắt hình, người nghe có đủ thì giờ đoán trước hai chữ lật nghĩa không? Phụ đề và dấu đỏ phải đến sau mốc được phép lộ. |

Bản thử giấu tên nằm ở `doi-chieu-giong/qa/thu-giong`. Bài thử bổ sung `doi-chieu-giong/thu-lien-hoi/qa/thu-giong/nghe-AB.wav` so “Chị ơi” cắt hai lượt với cách thu một hơi. Không dùng lại phiếu chấm của tập này.

## 2. Viết chỉ dẫn cho từng nhịp

Trước khi thu, ghi cho mỗi cụm trọng tâm một dòng gồm **người nói → người nghe → điều muốn đạt → từ chịu lực → vị trí dừng → phản ứng kế tiếp**. Để chỉ dẫn bên ngoài văn bản phát âm. Đọc thành tiếng cả câu dẫn và câu đáp. Tránh lặp đều nhịp ba tiếng hay kết mọi câu bằng cùng một cái hất giọng.

- **Kể.** Chọn một vị trí như đang ngồi cạnh bạn ở ghế nghỉ. Đọc liền một ý 2–5 dòng. Chủ ngữ nhẹ, động từ rõ. Chỉ ngừng khi người nghe cần hình dung.
- **Tăng tốc.** Nén từ nối, giữ rõ vần cuối của các động từ. Tạo nhịp ngắn, ngắn, dài. Khi thiếu thời lượng, bớt chữ thừa trước khi đẩy tốc độ cả đoạn.
- **Quát giành phần.** Hãm câu dẫn, bắt đầu thử 0,18–0,35 giây trống. Vào chắc, dồn hơi trên một nguyên âm, để đuôi tự rơi. Thử bản dứt nhanh và bản phóng xa. Nghe cả lúc bỏ tiếng vợt.
- **Ra lệnh.** Giữ âm sắc ngực, mở phụ âm đầu, đi thẳng vào từ lệnh và cắt đuôi gọn. Giảm cao độ nếu giọng hóa trẻ con. Người có uy có thể quát ở tông thấp.
- **Hoảng hoặc van.** Tiếng gọi hơi chậm, một lần chờ, phần xin nhanh và hụt dần. Đầu tiên thử thu cùng hơi. Chỉ tách cảnh nếu bản liền mất diễn, rồi kiểm màu giọng và tiếng nền hai bên điểm ghép.
- **Chốt tỉnh.** Chỗ trống nằm trước từ lật nghĩa. Thử 0,35–0,70 giây rồi nghe với hình. Nói đúng dấu, nhỏ và rõ, giữ hình thêm 0,6–1,2 giây khi phù hợp. Tránh lên giọng báo trước câu đùa.
- **Hơi thở.** Chỉ thêm khi có lý do như vừa chạy, định hét hoặc bị bắt quả tang. So có và không có hơi. Bỏ nếu nghe như xịt khí, lặp mẫu, che phụ âm hoặc nghe thấy hai lần lấy hơi sát nhau. Không tạo độ khàn bằng cách ép vỡ tiếng.

### Bảo toàn tiếng Việt

1. Chốt vùng giọng, cách xưng hô và khoảng cách nói. Cùng vai phải giữ một màu giọng từ câu dẫn đến câu chốt. Phân biệt phương ngữ tự nhiên với lỗi làm đổi từ.
2. Viết số, tỉ số, đơn vị, chữ viết tắt và tên nước ngoài thành cách đọc đã nghe đúng. Ví dụ `hai mươi mốt đều` hoặc `ba mươi chín độ`. Dùng cách nói tắt như “ba chín độ” khi hợp khẩu ngữ nhân vật. Tên thương hiệu khó đọc phải thử riêng rồi nghe trong câu. Dòng chữ đồ họa có thể giữ dạng số.
3. So từng từ có dấu trên bản sạch. Chú ý “của”, “nghỉ”, “lưới”, “giữ”, “vợt”, “muộn”, “đốc”. Cuối vần tắc phải nghe được sự dứt tiếng. Không kéo phụ âm cuối để tăng độ dài. Bỏ hết nhạc rồi nghe lại cụm khó hai lượt, một lượt không nhìn chữ.
4. Nếu sai, đổi cách ngắt, ngữ cảnh hoặc viết lại cụm rồi thu lại. Đừng sửa dấu chính tả để ép máy. Với tiếng Việt miền Bắc, thay đổi đường cao độ và cách phát thanh đều có thể tác động đến thanh điệu, xem [nghiên cứu ngữ âm](https://pubmed.ncbi.nlm.nih.gov/20926914/).
5. Đừng trộn tiếng cười, tiếng hít hay nhạc vào lời sạch. Giữ chúng ở lớp riêng nếu phải thêm. Không kéo tông đồng loạt. Tránh biến mốc cao độ của mẫu thành chỉ tiêu đánh giá giọng người khác.

## 3. Chọn công cụ theo khả năng thực tế

Tập mới dùng [cách thu nhiều vai tại máy](kho-dien.md#thu-theo-vai). Giữ nguyên giọng của tập cũ khi đang chỉnh tập đó. Bảng dưới ghi nguồn tham khảo cho các nhánh khác. Không gửi video mẫu, tiếng của người khác hoặc lời mới tới dịch vụ ngoài khi chưa được phép.

| Nguồn chính thức | Điều có thể vận dụng |
|---|---|
| [Microsoft Nam Minh](https://learn.microsoft.com/en-us/azure/ai-services/speech-service/language-support) và [edge-tts](https://github.com/rany2/edge-tts#custom-ssml) | Nam Minh là giọng nam vi-VN. Đường thu hiện tại dùng văn bản, dấu câu, tốc độ và độ cao theo cảnh. Không chuyển lệnh diễn dạng ngoặc hoặc SSML tùy ý vào văn bản. |
| [Mẫu giọng Google Cloud tiếng Việt](https://docs.cloud.google.com/text-to-speech/docs/list-voices-and-types) | Đã nghe cùng một đoạn giới thiệu ở Achird, Algenib, Fenrir và Charon. Achird có nhịp ngắt lấy hơi rõ, Algenib trầm và chậm, Fenrir sáng hơn, Charon dứt cụm rõ. Đây là nhận xét nghe mẫu thông tin. Muốn chọn cho hài phải thử đúng thoại, nhất là quát rồi van. |
| [Gemini TTS tiếng Việt](https://docs.cloud.google.com/text-to-speech/docs/gemini-tts) và [hướng dẫn diễn](https://docs.cloud.google.com/gemini/platform/models/text-to-speech/prompting-guide) | Giữ đặc điểm người kể ổn định, chỉ đổi chỉ dẫn ngắn tại lượt cần đổi thái độ. Tách chỉ dẫn và lời. Kiểm tra đúng phiên bản trước khi chọn cú pháp. |
| [ElevenLabs tiếng Việt](https://elevenlabs.io/text-to-speech/vietnamese) và [chỉ dẫn giọng](https://elevenlabs.io/docs/help-center/product/core-capabilities/text-to-speech/how-do-audio-tags-work-with-eleven-v3-and-v4) | Với model hỗ trợ có thể thử một chỉ dẫn như `[shouts]` hoặc `[whispers]` ngay chỗ đổi diễn. Loại bản đọc cả chỉ dẫn, mất dấu hoặc đổi giọng. |
| [FPT.AI tiếng Việt](https://docs.fpt.ai/docs/vi/speech/api/text-to-speech.html) | Lê Minh miền Bắc và Gia Huy miền Trung là ví dụ so vùng giọng. Tốc độ có bảy nấc −3 đến +3. Không chép hệ số tốc độ của Microsoft sang hệ này. |

Với máy cho phép chỉ dẫn tự do, thử yêu cầu ngắn như “Cậu vừa nhận ra sếp đứng bên kia lưới. Gọi chị thật khẽ, chờ một nhịp rồi nói nhanh để người bên cạnh khỏi nghe.” Để phần lời ở kênh văn bản riêng. Với Nam Minh, chỉ nhập câu cần đọc.

### Thử giọng ngoại tuyến

Đã thử tại máy này với [VieNeu-TTS v3 Turbo](https://huggingface.co/pnnbao-ump/VieNeu-TTS-v3-Turbo), gói vieneu 3.9.2, CPU ONNX int8. Dùng một giọng có sẵn cho từng nhân vật. Hải Đăng kể, Quốc Tuấn giục, Ngọc Huyền trả lời, Thanh Bình ra lệnh là tổ hợp trong bản bốn vai. Thử ở nhiệt độ 0,82–0,86, đổi ngữ cảnh và nhịp theo cụm. Nghe kỹ câu ngắn, phụ âm đầu và dấu hỏi. Không hứa mô hình hỗ trợ thẻ quát hay van.

~~~powershell
$kh = (Resolve-Path 'skill-packages/tiktok-growth-studio-update/skills/jerry-ke-hai').Path
$localPy = (Resolve-Path 'thu-giong-xin-nghi/local/env/Scripts/python.exe').Path
& $localPy -B "$kh/scripts/doc_local.py" "Chị ơi… chị đừng mách giám đốc!" "tap-moi/qa/van-01.wav" --voice "Hải Đăng"
~~~

Công cụ dùng bộ trọng số đã tải ở `thu-giong-xin-nghi/local/models`, chặn truy cập Hub và không nhận âm thanh tham chiếu. WAV mono 48 kHz. Tệp này chưa có mốc từng từ hoặc khẩu hình. Không đưa thẳng vào quy trình Nam Minh. Khi dùng giọng địa phương cho phim, phải căn lời theo chính bản đã chọn, kiểm lại phụ đề, môi và âm lượng. Không ghép hai chất giọng vào cùng vai.

Với nghi ngờ vỡ tiếng, so cùng lời ở mức nghe tương đương trên ba bản. Nếu lệch màu từ bản thô thì kiểm giọng, mức pitch và tốc độ khác nhau giữa lượt. Nếu chỉ xuất hiện sau dựng, tắt lần lượt kéo cao độ, bão hòa, rung và hơi giả. Giữ giọng nguyên bản, chỉ co giãn khoảng lặng giữa cụm theo ý diễn. Không ép nhanh cả câu hoặc đổi tần số lấy mẫu để đổi cao độ. Khi hạ stereo về mono để nghe, lấy trung bình hai kênh. Đo true peak trên bản xuất đúng số kênh, tối đa −1 dBTP. Câu không clip vẫn có thể nghe gằn do xử lý.

## 4. Thu và chọn bằng tai

Chạy lệnh từ gốc dự án với `$kh`, `$py`, `$ep` theo [hướng dẫn dựng](studio.md). Làm theo thứ tự dưới đây.

1. Thu bản chính vào `$ep/voice` với kịch bản `$ep/kich-ban.json` và bản thu ở `$ep/thu`. Có thể dựng từ dữ liệu sẵn có bằng `--input`. Xem [chi tiết](dung.md).
2. Tạo bản thử khác cho cụm quát, ra lệnh, van, chốt và bất kỳ câu nào gây nghi ngờ. Đổi ý diễn một cách cụ thể, ưu tiên thay vị trí ngắt, cách nói với người nghe và đà trước câu. Dùng cùng nội dung để so. Ban đầu chỉ thay một yếu tố khi cần biết nguyên nhân. Lệnh dưới đây soạn phương án tốc độ và cao độ tại các cảnh quan trọng, chưa gửi lời đi. Sửa tiếp dấu câu, nhịp và cách nhóm trước khi thu.

~~~powershell
& $py -B "$kh/scripts/nghe.py" $ep --bien-the "$ep/qa/thu-b.json"
~~~

3. Nếu có sẵn phương án khác, trỏ `--so` tới thư mục lời đó. Nếu cần thu mới và đã được phép, dùng thư mục riêng để giữ các cảnh gốc. Khi đã có `thu-b` từ lượt trước, bỏ qua thao tác sao chép và để công cụ thu cập nhật đúng cảnh đã đổi.

~~~powershell
if (!(Test-Path "$ep/qa/thu-b")) { Copy-Item "$ep/thu" "$ep/qa/thu-b" -Recurse }
& $py -B "$kh/scripts/voice.py" "$ep/qa/thu-b.json" "$ep/qa/phuong-an-b" --speak --takes "$ep/qa/thu-b"
& $py -B "$kh/scripts/nghe.py" $ep --so "$ep/qa/phuong-an-b"
~~~

4. Mặc định so từng dòng có `tone` là `vo`, `lenh1`, `lenh2`, `xin`, `chot` và dòng cuối. Gắn đúng vai diễn. Thêm `--cum` để so cả câu dẫn và câu đáp hoặc điểm nhấn khác. Các ID trong một cụm phải liền nhau, không cách sau dấu phẩy, tối đa 8 giây. Cả hai bản bắt đầu cùng ID, cho phép tách hoặc nhập dòng nếu lời vẫn khớp. Ví dụ với bản V2, chạy trên bản làm việc riêng trước khi có phiếu.

~~~powershell
& $py -B "$kh/scripts/nghe.py" $ep --so "demo-xin-nghi" --cum yell,come miss,mine boss,beg,plead four,go late
~~~

5. Thư mục `qa/thu-giong` chứa `phieu.json`, `nghe-AB.wav`, `muc-giong.json` và `doi-chieu.json`. Đọc trường `text`, ghi mục tiêu vào `intent`. Nghe từng cặp A rồi B, ẩn tên nguồn và không mở đáp án trước khi chấm. Thứ tự được xáo riêng cho mỗi cặp. Máy cân RMS trên phần có tiếng nói của cả cụm, giữ chênh lệch giữa các câu. Đây là phép xấp xỉ mức nghe. Luôn nghe thêm nguyên đoạn ở mức gốc.
6. Chấm mẫu nghe hay hơn của từng cặp theo bảng dưới. Chỉ sau đó mới mở đáp án. Nếu phương án kia thắng, dùng đúng cách đọc ấy cho cảnh liên quan trong bản dựng, căn lại mốc lời, môi, phụ đề và tiếng động. Nếu chưa bản nào đạt, sửa đúng lỗi và thử lượt thứ ba. Lưu lượt trước trong thư mục riêng, xuất so sánh mới bằng bản cuối và đối thủ phù hợp. Bắt buộc nghe lại khi nối các cảnh. Không đổi nhãn thắng cho khớp bản đang dựng.
7. Chạy `& $py -B "$kh/scripts/nghe.py" $ep --kiem`. Chỉ khóa hình khi lời sạch đạt. Bản thu nào cũng cần tệp thời gian và lời sạch mono 48 kHz. Thiếu dữ liệu, báo rõ phần chưa kiểm và giữ nhãn bản thử.

### Chấm từng cặp

Điểm biên tập nội bộ từ 1 đến 5 cho từng tiêu chí. 5 là thuyết phục khi nghe trong câu chuyện, 4 là tốt và không còn lỗi ảnh hưởng, 3 là còn nghe rõ máy hoặc ghép, 2 là cản trở hiểu, 1 là sai hẳn. Không coi đây là điểm khảo sát khán giả.

| Trường trong scores | Nghe gì trước khi cho 4–5 |
|---|---|
| tieng_viet | Đủ lời, đúng thanh, rõ tên, số và tiếng cuối |
| tu_nhien | Cùng hơi, không khấc giữa cụm, không ngắt theo từng ô phụ đề |
| dien_xuat | Tắt hình vẫn phân biệt được giành phần, ra lệnh, van hoặc tự trào |
| nhip | Câu dẫn tạo đà, khoảng trống có dụng ý, chốt trúng thời điểm |
| dong_nhat | Không thay người kể ngoài ý muốn, không rè, ghép lộ, rít hoặc nhảy xa gần bất thường |

Mỗi cặp cần **ít nhất 22/25, từng mục từ 4, không còn lỗi**. Một từ sai nghĩa, bị nuốt, tiếng thở giả rõ hoặc đổi giọng giữa câu đều phải sửa. Không lấy trung bình cả phim để bù cho câu hỏng. Điền `choice` là A hoặc B, `scores` theo từng mục, `why` nêu khác biệt nghe được trên chữ cụ thể, `errors` là danh sách lỗi hoặc `[]` khi đã kiểm và hết lỗi. Nếu cả hai không dùng được, ghi nhận xét, giữ trạng thái chưa đạt và thu lại. Công cụ không tự chấm cảm xúc.

### Kiểm sau khi dựng

Nghe ba lượt, lần lượt là tiếng khô, bản phối mono nhỏ và MP4 thực. Ở mỗi lần nghe, thử nhắc lại chữ quan trọng mà không nhìn phụ đề. Nếu rõ ở bản khô nhưng mất ở phim, hạ nền đúng chỗ, dời đuôi hiệu ứng hoặc giảm phần vang. Giữ tiếng va chạm đúng hình. Không ép to cả giọng để thắng nhạc. Nếu sai ở bản khô, quay lại thu.

Kiểm mức và thời lượng theo [quy tắc duyệt](studio.md). Đọc `dry_voice` và `listen_again` trong báo cáo. `inner_gap_ms` là khoảng gần im dài nhất bên trong câu ở cửa sổ 10 ms. `gap_before_ms` là khoảng giữa hai mốc câu. Nghe kiểm từng cảnh báo rồi ghi lý do cụ thể vào `qa/review.json` tại `voice.rechecks` theo ID, hoặc sửa và kiểm lại. Cao độ chỉ là tín hiệu phụ, không chứng minh được câu quát thuyết phục. Khi một phần đã đổi phải so lại đúng bản mới.

