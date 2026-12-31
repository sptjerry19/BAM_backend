# Đạo diễn hoạt hình 3D của Jerry

## Trước khi viết

Đọc [quy trình](run.md). Khung cinema dùng Three.js r170 trong lemo-opuscar và Chromium hỗ trợ WebGL2. new_episode.py chép mô-đun cùng giấy phép sang dự án để khi dựng không cần gọi CDN. Kiểm tra cảnh sáng, cảnh tối, chữ có dấu và ảnh hai thời điểm khác nhau trên GPU. Khi lỗi ngữ cảnh, xem out/still.log, giảm WORKERS xuống 1, kiểm tra tăng tốc WebGL. Không đổi sang 2D để lấp cảnh lỗi.

Trong TREATMENT.md, mỗi chương ghi điều nhân vật muốn, lực cản, quyết định, hành động thấy được và hệ quả. Chọn 2–3 đoạn có câu hỏi và kết riêng để thiết kế máy dọc ngay từ lúc lên hình. Với preview, tập trung một sự kiện cùng phản ứng. Thay câu chuyện mẫu khi làm ý mới. Giữ Jerry kính đen, áo xanh ngọc, Bạn sân tóc dựng áo cam. Tự tạo đạo cụ, nhân vật phụ và không gian theo tập. Không kéo dài bằng phát lặp một cú đập.

## Tổ chức phim

- film.js ghép các chương trên một timeline. stage(true) là sân đêm, stage(false) là sân ngày. Dùng chung đối tượng qua các chương. Không tạo renderer, texture, bóng hay mô hình trong hàm chạy mỗi khung. Tách mô hình của cảnh phụ thành nhóm, đặt lại visible cho tất cả nhóm theo thời gian hiện tại.
- ch1.js là ví dụ mở 10 giây đã có hai cú đập, hai lần đổi luật, tám góc máy. Dùng làm mẫu kỹ thuật. Khi làm phim dài, thay phần mở, import từng chN.js và gọi theo thứ tự trong chapters. Mỗi hàm nhận (T, sân), tiến đồng hồ, trả shots và các mảng ev, texts, stop nếu có. Chỉ dùng một T.done() trong film.js. Mỗi mã cảnh, lời, nhãn là duy nhất. Sửa lines.json, chapters.json, mix.py và covers.json cùng lúc. Phân bổ thời lượng theo [phim ngang](wide.md).
- Với chương theo lời, dùng T.say và T.cap. T.at tính theo tiếng đã thu, T.clock là thời gian tuyệt đối. Nếu đặt tay như đoạn mở thì cộng thời gian đầu chương vào VO, CUT, sự kiện, nhãn và trừ nó khi vẽ. Đảm bảo chương tiếp theo bắt đầu sau câu cuối. Mẫu dưới minh họa một góc, thay c1 và b01 theo tập.

~~~js
import {g} from './kit.js';
import {v,step} from './cinema.js';
export default function chapter(T,s) {
  const start=T.cut('c1');
  T.say('b01',.25);
  T.cap('b01');
  T.wait(.4);
  const end=T.clock;
  return {shots:{c1(t){
    s.reset();
    const u=step(start,end,t);
    s.arena.update(t,1.5,0,0);
    s.J.move(2,t,{lookY:.28,turn:-.22,surprise:u});
    s.B.move(2,t,{focus:.7});
    const eyes=s.J.eyes();
    s.render(g,{eye:eyes.clone().add(v(-.55,-.08,1.3-.25*u)),
      aim:eyes,focus:eyes,fov:42,aperture:8,vertical:{fov:76}});
  }}};
}
~~~

## Diễn xuất và vật lý

- Đơn vị là mét, giây và radian, riêng fov tính bằng độ. Trục Y hướng lên. Lưới ở Z=0, Jerry ở Z âm, Bạn sân ở Z dương. Đổi bên phải có cảnh xác lập hướng. Bám trục nhìn, kiểm tra xem máy có đi xuyên lưới, tường hay người hay không.
- shapes3d.js cung cấp khối, đường ống, bề mặt tròn xoay, decal và bộ giải khớp hai đoạn. players3d.js điều khiển vai, khuỷu, cổ tay, chân, cổ, kính và biểu cảm. move(q,t,expression,custom) nhận q là giây vật lý tính từ chạm vợt, âm khi lấy đà. q lớn hơn 1,25 là tư thế hồi phục. Dùng pose(q,t) làm cơ sở cho giao, đỡ, chạy, hụt, trượt hoặc diễn xuất mới. Khi tự chỉnh hand, free và racket, giữ độ dài chi và trục vợt chuẩn hóa. Theo dõi chân trụ, độ co gối lúc tiếp đất và hướng nhìn trước khi cử động đầu.
- Diễn bằng ánh mắt, nhịp chớp, lông mày, miệng rồi chuyển trọng tâm. Chọn lookX, lookY, focus, surprise, blink, turn, nod, roll, talk theo khoảnh khắc cần thấy. Không để mọi nhân vật cùng phản ứng một lúc. Giữ một khoảng im cho phản ứng hài.
- Tính điểm chạm bằng sweet() sau khi đặt nhân vật đúng tư thế, vị trí và thời gian chạm. left, right là mốc của hai cú đập mẫu. Tính lại khi đổi tư thế hoặc chỗ đứng. Đặt gốc flight tại điểm đó. Hàm flight mô phỏng gần đúng trọng lực và lực cản bậc hai với bước 1/480 giây. Đặt duration đủ dài, kiểm độ cao qua lưới, điểm rơi và kết thúc đường bay khi chạm sàn. Với pha đánh liên tục, khớp đường bay với lần nhận cầu kế, không dịch chuyển tức thời.
- shuttleAt nhận hàm trả về {p,dir}, giây, tỷ lệ và cường độ vệt. Đầu bần dẫn hướng, đuôi quay sau điểm chạm. Khi quay chậm, giữ cùng một quỹ đạo giữa các góc. Khóa impact, tiếng vợt và cao trào chuyển động cùng khung. Ghi rõ chi tiết phóng đại trong FACTS.md. Không biến tham số hình ảnh thành số liệu thi đấu.

## Chuyển động tự nhiên

- motion3d.js tách thời gian trình chiếu t khỏi thời gian động tác q. Dùng q = playback(t - mốcChạm) để giảm tốc quanh điểm chạm. Giữ playback(0) bằng 0. Tính lại sweet() khi đổi tư thế. Khi cần, lấy thời gian phơi sáng ngắn qua stage.expose(frame,t,{samples:5,angle:115}) cho các khung vung vợt nhanh. Chỉ dùng khi mọi mẫu nằm trong cùng một góc máy. Vẽ một lần ở điểm chạm và chồng phụ đề sau khi đã trộn mẫu.
- Dùng spline với các mốc tăng dần, thời gian tính bằng giây. Để hông dẫn vai, vai kéo khuỷu tay và cổ tay đưa vợt đi qua điểm chạm. Cho tay vung tiếp, tóc hồi sau khi thân dừng. Dùng các đường riêng cho chuyển trọng tâm, cổ tay, tay giữ thăng bằng. Tư thế chờ có nhịp thở nhẹ. Giảm nhịp thở khi vào đà.
- Hàm lift cho quỹ đạo trọng tâm trong pha bay. stride bù dịch chuyển hông theo hai trục mặt sân để bàn chân bám đất. Cú nhảy mẫu đổi chân trên không, chùng gối khi đáp rồi bước hồi lần lượt. Với động tác khác, tạo lịch chân tương ứng. Trong cảnh có bước chạy, cộng dịch chuyển của root vào vị trí neo. Kiểm từ lúc nén gối tới khi đã lấy lại thăng bằng.
- Phối hợp nhìn, quay đầu, chớp mắt và nói. Cho mắt nhìn mục tiêu trước khi xoay mặt. lid(t,mốc) khép nhanh và mở chậm. articulation nhận [độRộng,độMở] theo các tiếng trong voice/words.json, trả về null khi hết câu. Dùng chuyển động riêng cho từng người. Giữ mắt trong lòng trắng và vành kính, tránh khựng đầu khi đổi câu.

## Vật liệu nhân vật

surface3d.js tạo bề mặt cục bộ bằng hình học và texture theo UV cố định. complexion tạo một bề mặt da với sắc má, bóng quanh hốc mắt và cằm. iris dùng vân hướng tâm với điểm bắt sáng riêng. locks cho vân dọc theo lọn tóc. fabric tạo mặt dệt và jersey thêm nếp căng, mảng vai, viền áo. Chia sẻ texture, giữ sắc áo giữa các góc, không sinh nhiễu ngẫu nhiên theo khung.

Kiểm cận cảnh mắt và kính dưới cả ánh sáng lạnh và ấm. Rà lọn tóc có xuyên kính, số áo có chìm vào thân, nếp vải có nhấp nháy khi thu nhỏ hoặc lớp bóng che đồng tử. Chỉnh tiêu cự và độ nhám trước khi tăng độ sáng. Dùng thử ảnh cùng một mốc trước và sau khi sửa.

Chạy scripts/test_workflow.py với Python của lemo-opuscar khi sửa rig hoặc vật liệu. Bộ kiểm thử gọi scripts/test_motion.mjs trong dự án mẫu để đo độ trơn, chân trụ, gia tốc, mốc chạm và kết quả khi tua ngược. Kiểm tra thị giác vẫn cần thiết để phát hiện che khuất và xuyên hình.

## Ánh sáng, máy quay và bố cục

arena3d.js dựng sân, đèn, bóng, cột, lưới và quả cầu. Gọi arena.update(t, chiềuCao, độSáng, vịTríVệt) mỗi khung. Đặt ánh sáng viền tách tóc đen khỏi nền, giữ màu da và chi tiết trên áo trắng. Màu vàng báo thay đổi luật. Đổi ngày sang đêm đúng mốc câu chuyện. Với bối cảnh ngoài sân, dựng tiền cảnh, chủ thể, hậu cảnh riêng và bố trí nguồn sáng có lý do.

cinema.js dùng phối cảnh, bộ đệm độ sâu, lấy nét, ánh sáng lan và xử lý màu. Điều khiển eye, aim, focus, fov, aperture và roll. Lấy nét vào mắt khi quyết định, đầu cầu khi bám vật và cột khi luật đổi. Mở toàn cảnh để đọc được hai bên, dùng góc thấp khi bật nhảy, cận để thấy nguyên nhân rồi giữ đủ lâu cho hệ quả. Không cho máy trôi trong mọi cảnh. Tránh rung làm mất tiếp xúc, quầng sáng che vật, phông mờ lấn viền kính và phụ đề đè lên mặt.

## Quay dọc và nghiệm thu

Đặt vertical trong mỗi góc có thể làm Short. Đổi eye hoặc aim khi mở rộng fov vẫn mất người. s.render(g,view) trả về context đang dùng. Vẽ nhãn trong cảnh lên context đó theo kích thước thực và khai báo box ngang, portraitBox dọc theo [trái,trên,phải,dưới]. Giữ chỗ cho câu mở phía trên, phụ đề và giao diện phía dưới. Thử cảnh có cả hai người ở khổ dọc. Xem [tách đoạn](shorts.md) cho các trường hợp cần bố cục khác.

Trước khi dựng dài, dùng sheet.sh thử đầu, cuối, trước và sau mỗi lần đổi luật, chạm cầu và đổi góc. Dựng thử cả chương khó nhất. Kiểm tra cùng giây khi tua ngược để phát hiện trạng thái sót. Chạy QA theo run.md, xem lại MP4, nghe hết bản cuối, rà từng cú đập ở tốc độ chậm và hai bìa thu nhỏ. Dùng bìa cùng nhân vật, cùng ánh sáng với câu chuyện. Bản preview dừng tại tệp xem thử, không ghi tiêu đề và không tự đăng.
