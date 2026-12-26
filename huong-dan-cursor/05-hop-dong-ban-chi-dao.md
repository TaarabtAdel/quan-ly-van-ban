# Hợp đồng màn hình bản demo Ban Chỉ đạo

Nguồn là `documents/Demo dieu hanh Ban Chi dao.html` và `documents/Thuyet minh phan mem Ban Chi dao cap xa.docx`. Khoảng trống nghiệp vụ và câu hỏi còn mở nằm ở [03-doi-chieu-ban-chi-dao.md](03-doi-chieu-ban-chi-dao.md). Tài liệu này ghi đúng quy tắc đang chạy trong bản HTML, để lần lập trình sau bám cùng một hợp đồng.

HTML là bản minh họa một xã giả lập tên Xã A. Dữ liệu nằm trong `localStorage`, minh chứng chỉ lưu tên tệp, Word và CSV được tạo trên trình duyệt. Khi đưa vào Laravel thì lưu MySQL, tệp thật và quyền trên máy chủ. Giữ năm phân hệ. Giữ các màn văn thư hiện có để dùng riêng, vì DOCX xếp kết nối phần mềm văn bản sang giai đoạn sau.

Mật khẩu bản thử chỉ nằm trên form của HTML. Không chép mật khẩu vào Git, chat hoặc seeder của bản chính.

## Vai trò

| Tài khoản | Vai | Việc được làm |
|---|---|---|
| lanhdao | Lãnh đạo Ban Chỉ đạo | Xem toàn bộ, ghi ý kiến chỉ đạo, duyệt kết quả và duyệt báo cáo. |
| thuongtruc | Cơ quan Thường trực | Giao việc, soạn tin nhắc, xác nhận số sơ bộ, trình báo cáo, chốt và mở khóa kỳ. |
| kinhte | Đơn vị, Phòng Kinh tế | Cập nhật việc và chỉ tiêu của đúng đơn vị. |
| vanhoa | Đơn vị, Phòng Văn hóa - Xã hội | Cùng quyền như Phòng Kinh tế, trong phạm vi đơn vị mình. |
| quantri | Quản trị | Sửa kỳ báo cáo (từ ngày, đến ngày, hạn gửi, mỗi ô từ 1 đến 28). |
| khach | Người xem | Mở các phân hệ, không có nút ghi. |

Đơn vị mẫu: Công an xã, Phòng Văn hóa - Xã hội, Phòng Kinh tế, Văn phòng Đảng ủy, Văn phòng HĐND và UBND, Trung tâm Hành chính công, Trạm Y tế, Đoàn Thanh niên. Mã đơn vị trong HTML là `ca`, `vh`, `kt`, `dv`, `vp`, `hc`, `yt`, `tn`. Khi làm thật, mã này phải ổn định vì DOCX yêu cầu mã đơn vị từ đầu.

Lãnh đạo và Thường trực được duyệt. Đơn vị chỉ sửa việc và chỉ tiêu có mã đơn vị trùng tài khoản. Thường trực cũng sửa được mọi đơn vị. Người vừa nộp kết quả hoặc vừa nhập số thì bị từ chối khi tự duyệt. Thông báo đúng câu: người nộp không được tự duyệt.

## Nhiệm vụ

Mã dạng `NV-01`. Trường: tên, cấp giao (trung ương, tỉnh, xã), số văn bản căn cứ, đơn vị chủ trì, lĩnh vực, hạn, tiến độ, ngày nộp, ngày duyệt, sản phẩm đầu ra, minh chứng, lý do chậm, hạn mới đề xuất, nhật ký.

Trạng thái tính theo thứ tự này:

1. Đã có ngày duyệt: hoàn thành. Nếu ngày nộp sau hạn thì ghi chậm bao nhiêu ngày, còn lại ghi đúng hạn.
2. Đã nộp, chưa duyệt: chờ duyệt. Việc chờ duyệt chưa tính hoàn thành.
3. Hạn trước hôm nay: quá hạn.
4. Hạn trong 7 ngày, kể cả hôm nay: đến hạn.
5. Đã có tiến độ: đang làm.
6. Còn lại: chưa bắt đầu.

Nộp kết quả chỉ khi tiến độ là 100 và đã có ít nhất một minh chứng. Dưới 100 thì chỉ lưu tiến độ. Việc quá hạn bắt buộc có lý do; hạn mới là đề xuất, chưa thay hạn đang chạy. Trả lại xóa ngày nộp, đưa tiến độ về 90 và bắt buộc có lý do.

Giao việc mới cần tên, đơn vị, hạn từ hôm nay trở đi và sản phẩm đầu ra. Tên trùng, không phân biệt hoa thường, thì bị chặn. Việc gắn văn bản lấy cấp của văn bản đó. Việc xã tự giao lấy cấp xã. Bản HTML chưa phát hiện cùng một việc giao qua nhiều văn bản khác số. Phần đó vẫn là khoảng trống ở tài liệu 03.

Điều hành trả lời ba câu: việc quá hạn, việc sắp đến hạn, việc chờ đúng vai đang đăng nhập. Thêm ý kiến chỉ đạo (đơn vị xác nhận đã nhận) và thanh chỉ tiêu so với mức giao. Mỗi ô trên trục thời gian là một nhiệm vụ, bấm để mở. Soạn tin nhắc chỉ dành cho Thường trực và chỉ gom việc quá hạn hoặc sắp đến hạn theo từng đơn vị. Bản HTML chép nội dung tin, chưa gửi SMS.

## Chỉ tiêu

Nhập số phải thực hiện và số đã đạt. Máy tính tỷ lệ, làm tròn một chữ số thập phân, hiển thị dấu phẩy. Người dùng không gõ phần trăm.

| Tình trạng | Điều kiện |
|---|---|
| Chưa có số liệu | Để trống số đã đạt và ghi lý do. Giữ trống, không thay bằng 0. |
| Sơ bộ | Đã nhập số, chờ người khác xác nhận. |
| Đã xác nhận | Người duyệt khác người nhập. |

Số phải thực hiện là số nguyên lớn hơn 0. Số đã đạt là số nguyên không âm. Bắt buộc giải trình khi số đã đạt lớn hơn số phải thực hiện, hoặc thấp hơn số tháng trước. Chỉ tiêu gắn một đơn vị và một bảng trong Công văn 37. Sau khi chốt kỳ, form nhập bị khóa.

## Báo cáo tháng

Kỳ mặc định: từ ngày 24 tháng trước đến hết ngày 25 tháng báo cáo, hạn gửi ngày 26. Nếu hôm nay đã qua ngày hạn gửi thì kỳ đang mở là tháng sau. Hạn gửi phải từ ngày chốt số liệu trở đi. Khi ngày bắt đầu nhỏ hơn hoặc bằng ngày kết thúc, hai kỳ liền nhau chồng ngày. Ghi cảnh báo trên màn quản trị. Quy tắc lũy kế cho các ngày chồng vẫn chờ xác nhận ở tài liệu 03.

Bốn bước: lập và bổ sung, trình lãnh đạo, lãnh đạo duyệt, chốt kỳ rồi khóa số. Trình bị chặn khi còn chỉ tiêu trống chưa có lý do, hoặc việc quá hạn chưa có lý do. Chỉ tiêu sơ bộ vẫn cho trình và phải hiện cảnh báo đếm riêng. Lãnh đạo trả lại thì kỳ về bước lập, kèm lý do. Mở khóa tăng số phiên bản, bắt buộc có lý do, rồi cho sửa tiếp. Số đã chốt phải giữ bản riêng. Bản HTML mới tăng `ver` và mở lại số đang sống, chưa lưu ảnh chụp kỳ cũ. Phần đó làm đủ khi lập trình.

Nội dung tờ báo cáo bám hàm `report()` trong HTML:

| Mục | Nguồn ở giai đoạn đầu |
|---|---|
| I. Kết quả nổi bật | Đoạn Thường trực viết tay, cộng việc hoàn thành trong kỳ. |
| II. Nhiệm vụ | Bảng 1.1 đếm theo cấp giao. Bảng 1.2 liệt kê việc hoàn thành trong kỳ và việc quá hạn chưa xong. |
| III. Thể chế | Dòng “không phát sinh” khi xã không có số. |
| IV. Chuyển đổi số, dữ liệu, dịch vụ công | Chỉ tiêu đã nhập. Ô trống ghi lý do. |
| V. Khoa học, công nghệ | Dòng “không phát sinh” khi không có số. |
| VI. Tài chính | Bảng dự toán, giải ngân. Máy cộng dòng tổng. |
| VII. Điểm nghẽn | Việc chưa xong chuyển từ kỳ trước. |
| VIII. Cam kết tháng sau | Việc chưa duyệt, sắp theo hạn. |

Bộ mẫu DOCX còn 7 phụ lục, 19 bảng. HTML mới dựng các bảng trên. Xin mẫu Word và Excel gốc trước khi khóa từng ô còn lại.

## Văn bản và việc cần đi qua khi nghiệm thu

Mảng `DOCS` có 49 văn bản trung ương và tỉnh. Cột lần lượt: số hiệu, ngày, trích yếu, cơ quan, cấp, địa chỉ công bố nếu có. Bản HTML không tải tệp. Đọc mảng này khi cần danh mục, vì đó là văn bản công bố thật. Dữ liệu nhiệm vụ và chỉ tiêu phía trên là giả lập.

Sáu bước trong thanh hướng dẫn của bản demo, đúng thứ tự:

1. Lãnh đạo ghi ý kiến cho một việc quá hạn.
2. Phòng Kinh tế nhập số thửa đất hoặc ghi lý do chưa có số.
3. Thường trực xác nhận số sơ bộ và duyệt một kết quả đang chờ.
4. Thường trực bổ sung mục còn thiếu rồi trình báo cáo.
5. Lãnh đạo duyệt báo cáo.
6. Thường trực chốt kỳ và khóa số.

Thử thêm các chặn đã có trong HTML: nộp khi tiến độ dưới 100, nộp không minh chứng, tự duyệt, để trống số mà không có lý do, hạ số so với tháng trước mà không giải trình, trình khi còn mục thiếu, sửa số sau khi chốt.
