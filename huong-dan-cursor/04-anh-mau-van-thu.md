# Đối chiếu ảnh mẫu văn thư

Ảnh trong `documents/` mô tả sản phẩm **Văn thư Minh An** (sổ công văn, hồ sơ, mượn trả). Bộ này tách khỏi Ban Chỉ đạo cấp xã. Màn hình Ban Chỉ đạo nằm ở [05-hop-dong-ban-chi-dao.md](05-hop-dong-ban-chi-dao.md).

Tiền tố tệp: `044-W-Quan-Ly-Cong-Van-Ho-So-Noi-Bo-v1.0.1-`. Có đủ số 2 đến 12, không có số 1. Thư mục bị Git bỏ qua, phải sao chép riêng khi chuyển máy.

## Cách đọc ảnh

Ghi chú vàng, mũi tên cam, khung điện thoại và câu chữ nằm ngoài cửa sổ ứng dụng là thuyết minh. Khi sửa giao diện, lấy nhãn, thứ tự menu, trạng thái, màu hạn và hộp thoại bên trong khung ứng dụng.

Khung ứng dụng đã có trong `resources/views/office.blade.php`, `home.blade.php`, `inbox.blade.php`, `form.blade.php`, `due.blade.php`, `report.blade.php`. Vá chỗ lệch ảnh. Giữ Laravel 10, Bootstrap 4.6, Bootstrap Icons và tiếng Việt.

Thanh trái, từ trên xuống:

| Nhóm | Mục |
|---|---|
| Điều hành | Tổng quan, Việc của tôi, Báo cáo |
| Văn bản | Văn bản đến, Văn bản đi, Văn bản nội bộ |
| Lưu trữ | Hồ sơ lưu trữ, Mượn trả hồ sơ, Biểu mẫu |
| Hệ thống | Danh mục, Cài đặt, Hướng dẫn (nhãn Mới) |

Thanh trên có tiêu đề trang, ô tìm với gợi ý Ctrl K, cờ ngôn ngữ, chuông, tên và vai trò. Chân thanh trái ghi Version 1.0. Thương hiệu: Văn thư Minh An, dòng phụ “Sổ hóa công văn, xử lý đúng hạn”.

Màu hạn trong ảnh: đỏ là quá hạn hoặc còn rất ít ngày, cam là sắp đến hạn, xanh là đúng hạn hoặc còn hạn. Nhãn độ khẩn gồm Hoả tốc, Khẩn, Mật.

## Từng ảnh

| Tệp | Màn | Việc ảnh yêu cầu | View |
|---|---|---|---|
| `-2.webp` | Tổng quan | Lời chào kèm số quá hạn và sắp đến hạn. Bốn thẻ: văn bản đến tháng này (kèm chênh tháng trước), đến đang xử lý, quá hạn xử lý, đúng hạn năm nay. Hai dải bước của quy trình đến và đi. Biểu đồ tháng, vành loại văn bản đến, tỷ lệ đúng hạn theo phòng, đang xử lý theo phòng (trong hạn / quá hạn). Hai cột Cần chú ý và Vừa luân chuyển. | home, charts |
| `-3.webp` | Hộp thư văn bản đến | Danh sách trái, chi tiết phải: số ký hiệu, trích yếu, bước quy trình, hạn, tệp và xem PDF. Hộp thoại Bút phê, giao xử lý: người chủ trì, hạn xử lý, người phối hợp, ý kiến. Ba ý kiến mẫu bấm là điền: “Nghiên cứu, tham mưu trả lời”, “Xử lý và báo cáo kết quả”, “Phối hợp thực hiện”. | inbox, form |
| `-4.webp` | Chi tiết đã hoàn thành | Bảng thông tin (cơ quan, ngày, người ký, lĩnh vực, lãnh đạo, chủ trì, phối hợp, phòng, hạn, ngày hoàn thành, số trang, người vào sổ). Dòng hồ sơ lưu trữ trỏ sang mã hồ sơ. Luồng xử lý đủ người, hành động, ý kiến và thời điểm. | inbox, form |
| `-5.webp` | Văn bản đi | Danh sách còn “Chưa có số” khi chưa cấp số. Bước Chờ duyệt có Duyệt, ký và Trả lại sửa. Ý kiến trình nằm trong luồng xử lý. | inbox, form |
| `-6.webp` | Bảng văn bản đến | Cùng bộ lọc với hộp thư. Nút chuyển hộp thư và bảng. Cột: số đến, số ký hiệu, trích yếu, cơ quan gửi, trạng thái, hạn xử lý, người xử lý, ngày đến. Hạn tô màu. Có phân trang và Xuất Excel. | inbox |
| `-7.webp` | Điện thoại | Ba trạng thái: danh sách có hạn và độ khẩn, chi tiết mở PDF tại chỗ, luồng bút phê. Thanh dưới trong ảnh: Tổng quan, Việc của tôi, Văn bản đến, Văn bản đi, Thêm. | office, inbox |
| `-8.webp` | Hồ sơ lưu trữ | Mã, tên, lĩnh vực, người phụ trách, thời hạn lưu, phòng ban, ngày mở, vị trí (kệ, hộp). Bảng văn bản đã gom: số ký hiệu, sổ, ngày, trích yếu, cơ quan. Nút Đóng hồ sơ, Sửa, Cho mượn. | inbox, form |
| `-9.webp` | Mượn trả | Bốn thẻ: đang cho mượn, quá hạn trả, chờ duyệt mượn, đã trả. Bảng: hồ sơ, người mượn, trạng thái, ngày mượn, hạn trả, ngày trả, mục đích. Quá hạn trả tô đỏ. | due, inbox |
| `-10.webp` | Biểu mẫu | Hộp thoại xem trước PDF phiếu mượn, nút Đóng và Tải về. | form, preview.js |
| `-11.webp` | Báo cáo | Kỳ nhanh (tháng, quý, năm và kỳ liền trước), khoảng ngày, lọc phòng ban. Tờ A4: nhận xét viết từ số liệu, bảng kỳ này / kỳ trước / chênh lệch, biểu đồ. Nút In / Lưu PDF và Xuất Excel. | report, charts |
| `-12.webp` | Đăng nhập | Thẻ trái giới thiệu đơn vị, form tài khoản và mật khẩu. Năm vai: Lãnh đạo, Trưởng phòng, Văn thư, Nhân viên, Quản trị. Cạnh đó là tổng quan trên điện thoại. | login, home |

## Chỗ mã đang lệch ảnh

| Ảnh | Mã hiện tại |
|---|---|
| Ảnh 7, thanh dưới có Văn bản đi | `office.blade.php` đang gắn Tổng quan, Việc của tôi, Văn bản đến, Hồ sơ lưu trữ và nút Thêm. |
| Ảnh 12 có cờ VI và EN, đổi giao diện một chạm | Ngoài bản demo, thanh trên chỉ hiện cờ VI. Chưa có chuỗi tiếng Anh. Giá trị trạng thái trong MySQL giữ nguyên tiếng Việt khi nào làm phần này. |
| Ảnh 12 là trang giới thiệu kèm điện thoại | `login.blade.php` là form đăng nhập của ứng dụng. Giữ form dùng được trên điện thoại. Trang giới thiệu marketing chỉ làm khi có yêu cầu riêng. |

Đối chiếu ở 1440 × 915 và 390 × 844. Kiểm tra không tràn ngang, hộp thoại bút phê, chuyển hộp thư / bảng, phóng PDF và in A4.
