# Đối chiếu nghiệp vụ Ban Chỉ đạo cấp xã

Ngày 26/12/2026, đối chiếu ứng dụng tại commit 44e9647 với hai tệp người dùng cung cấp trong documents/.

- **Thuyet minh phan mem Ban Chi dao cap xa.docx** mô tả mục tiêu, phạm vi giai đoạn đầu và điều kiện nghiệm thu. Các yêu cầu về Công văn 37 dưới đây lấy từ bản thuyết minh. Chưa có bộ mẫu gốc để kiểm tra từng ô.
- **Demo dieu hanh Ban Chi dao.html** minh họa cách xã hình dung luồng công việc. Demo dùng localStorage, lưu tên tệp minh chứng, có phần báo cáo giả lập và xuất danh sách nhiệm vụ dạng CSV. Không dùng dữ liệu mẫu hoặc mã của xã làm dữ liệu hay mã vận hành.

**Kết luận:** Dự án đáp ứng một phần nghiệp vụ tiếp nhận, giao xử lý và theo dõi văn bản. Chưa đủ cho một kỳ báo cáo Ban Chỉ đạo. Giữ Laravel, MySQL, Bootstrap 4 và giao diện hộp thư hiện có. Phát triển thêm nghiệp vụ trên nền này.

Quy tắc đang chạy trong bản HTML (vai trò, trạng thái nhiệm vụ, chặn tự duyệt, kỳ báo cáo và tám mục tờ trình) được ghi lại ở [05-hop-dong-ban-chi-dao.md](05-hop-dong-ban-chi-dao.md). Lập trình bám hợp đồng đó. Các ô còn thiếu mẫu gốc vẫn nằm ở mục xác nhận bên dưới.

## Năm phân hệ theo mục 3 của DOCX

| Phân hệ | Dùng lại được | Khoảng trống |
|---|---|---|
| Điều hành | Tổng quan, Việc của tôi, cảnh báo trong 3 ngày, lọc quá hạn, ghi ý kiến | Tách rõ việc cần làm ngay, việc chậm và việc chờ tôi theo nhiệm vụ. Có đơn vị chịu trách nhiệm, lý do, ngày bắt đầu chậm, kiến nghị và mục tiêu chỉ tiêu. |
| Nhiệm vụ và chỉ tiêu | Chủ trì, phối hợp, hạn, báo cáo kết quả, trả làm lại, tệp và nhật ký gắn với văn bản | Thiếu mã nhiệm vụ, đơn vị chuẩn, cấp giao, lĩnh vực, sản phẩm đầu ra, tiến độ riêng, kiểm tra trùng việc, danh mục chỉ tiêu và số liệu theo kỳ. |
| Báo cáo | In A4, PDF qua trình duyệt, Excel và nhận xét thống kê văn thư | Thiếu báo cáo tháng 8 mục, 7 phụ lục gồm 19 bảng, kiểm tra thiếu, trình duyệt, khóa kỳ, lưu phiên bản, Word và Excel theo mẫu. |
| Văn bản chỉ đạo | Vào sổ, số ký hiệu, ngày, cơ quan, tra cứu, tệp | Thiếu danh sách nhiệm vụ phát sinh từ từng văn bản và truy ngược căn cứ. Cảnh báo trùng số văn bản chưa phát hiện cùng một việc giao qua nhiều văn bản. |
| Quản trị | Tài khoản, 5 vai trò, phòng ban dạng chữ, lịch sử xử lý | Cần mã đơn vị, phạm vi quyền theo đơn vị, vai trò Thường trực, cấu hình kỳ, hạn, biểu mẫu và nhật ký thay đổi số liệu. |

## Những chỗ dễ hiểu nhầm khi đọc mã

- Record::TYPES hiện có in, out, internal, folder, loan và form. Workflow::change giao owner và due cho cả bản ghi. Một văn bản giao ba việc cho ba đơn vị cần ba tiến độ, ba hạn và ba lần nghiệm thu độc lập.
- Workflow::change yêu cầu ghi chú khi submit. Tệp vẫn tùy chọn. Quy tắc cấm tác giả tự duyệt dự thảo đi chưa ngăn người nộp kết quả văn bản đến tự duyệt nếu họ đồng thời là reviewer. Phải kiểm tra người nộp từng lần tại máy chủ.
- OfficeController::index lọc theo ngày tạo và trạng thái hiện tại. In lại kỳ cũ có thể thay đổi khi cập nhật văn bản. Cần lưu phiên bản đã chốt dùng chung cho bảng điều hành theo kỳ, Word và Excel.
- DOCX mục 9 yêu cầu không đưa văn bản mật lên hệ thống xã. Chức năng gắn nhãn mật và giới hạn quyền xem hiện tại vẫn cho lưu. Đề xuất chế độ triển khai riêng cho xã, chặn khai báo và tiếp nhận văn bản mật trước khi lưu tệp, kèm hướng dẫn người dùng. Không tự xóa dữ liệu cũ. Bản demo và bản chính hiện tại chưa phải bằng chứng về cách ly giữa các xã.

## Thứ tự phát triển đề xuất

1. **Nhiệm vụ từ văn bản.** Thêm nút Tách nhiệm vụ trong chi tiết văn bản, cho phép xã tự giao việc. Dùng mã đơn vị, mã nhiệm vụ ổn định. Có thể liên kết thêm căn cứ khi việc đã tồn tại. Đề án 06, khoa học công nghệ và chuyển đổi số là bộ lọc. Giữ nguyên các màn hình văn thư để dùng khi cần.
2. **Tiến độ và nghiệm thu.** Lưu cập nhật theo lần, lý do chậm và hạn mới đề xuất. Khi nộp hoàn thành, bắt buộc có sản phẩm và minh chứng truy cập được. Người duyệt khác người nộp. Trả lại phải có lý do. Việc chờ duyệt chưa được tính hoàn thành.
3. **Chỉ tiêu theo kỳ.** Mỗi mã có nguồn, đơn vị xác nhận, tần suất, ngày trích xuất và cách tính. Nhập số lượng để máy tính tỷ lệ. Phân biệt sơ bộ, đã xác nhận và chưa có số kèm lý do. Không thay số thiếu bằng 0. Yêu cầu giải trình khi giảm hoặc tăng bất thường. Chỉ tổng hợp số đã xác nhận.
4. **Báo cáo tháng.** Cấu hình kỳ và hạn. Tự lập bảng 1.1, 1.2 từ nhiệm vụ. Chuyển kiến nghị chưa xong sang kỳ sau ở phụ lục 07. Kiểm tra bảng đến hạn theo tháng, quý, năm. Liệt kê thiếu trước khi trình và xuất chính thức. Hỗ trợ trả, duyệt, chốt và sửa có lý do, giữ số cũ và người sửa.
5. **Thử với dữ liệu giả lập.** Đối chiếu từng số giữa điều hành, báo cáo và phụ lục. Sau đó mới thử song song tại một xã ít nhất hai kỳ, đo thời gian làm báo cáo so với cách cũ. Mục tiêu giảm ít nhất 50% thời gian chưa được đo.

## Cần xác nhận trước khi chốt công thức

- Theo DOCX, hạn gửi ngày 26, đơn vị phối hợp xác nhận trước hai ngày. Kỳ từ 24 tháng trước đến hết 25 tháng này. Hai kỳ liên tiếp trùng ngày 24 và 25. Xác nhận quy tắc lũy kế và thử dữ liệu đúng hai ngày này.
- Xin bộ mẫu Word và Excel gốc. Xác nhận các dòng xã nhập ở bảng 2.1, 2.2, 3.3, 4.1, 4.2, 4.3, cách tính số tháng và lũy kế, ngưỡng biến động cần giải trình.
- Xác nhận ai được duyệt giao việc, xác nhận số, chốt và mở lại kỳ. Chốt cách tính đúng hạn theo ngày nộp hay ngày duyệt.

## Kịch bản nghiệm thu đầu tiên

Một văn bản giao ba nhiệm vụ. Nhiệm vụ A được duyệt, B nộp thiếu minh chứng, C quá hạn. Hệ thống phải đếm một văn bản, ba nhiệm vụ, một hoàn thành và một quá hạn nếu B còn hạn. Bị chặn nộp B cho đến khi đủ hồ sơ. Thử tự duyệt qua yêu cầu trực tiếp cũng phải bị từ chối. Một chỉ tiêu có 80 trên 100 thì hiển thị 80% sau xác nhận. Chỉ tiêu chưa có số phải giữ lý do riêng. Sau khi chốt, sửa dữ liệu kỳ sau không làm đổi bản đã lưu.

Giai đoạn đầu chưa cần AI tách việc, tích hợp hệ thống tỉnh, SMS, ứng dụng di động riêng hoặc tổng hợp nhiều xã. Giữ giao diện web di động. Không tự triển khai hạ tầng hoặc gửi dữ liệu thật khi đang đánh giá.
