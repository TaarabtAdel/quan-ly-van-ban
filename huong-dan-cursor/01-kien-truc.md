# Bản đồ mã nguồn và nghiệp vụ

Ứng dụng Laravel dùng Blade, Bootstrap 4.6, Bootstrap Icons và JavaScript thuần. Các tài nguyên giao diện nằm trong public. Khi chỉnh các màn hình hiện có, không cần chạy Vite.

## Tìm nơi sửa

| Tệp tính từ gốc dự án | Trách nhiệm |
|---|---|
| routes/web.php | Đăng nhập, đăng xuất, tệp, tài khoản và các thao tác nghiệp vụ. Khai báo route GET cụ thể trước route tổng quát cuối tệp. |
| app/Http/Controllers/OfficeController.php | Danh sách, tìm kiếm, lọc, số liệu, xuất Excel, ghi nhận đã đọc và quản lý tài khoản. |
| app/Models/Record.php | Loại hồ sơ, vai trò, quyền xem, việc chờ, cảnh báo hạn và bộ đếm số. |
| app/Models/Workflow.php | actions xác định nút và quyền thao tác, create tạo bản ghi, change chuyển trạng thái. |
| app/Models/Attachments.php | Tải tệp lên, lưu cục bộ hoặc Drive, kiểm tra quyền khi mở tệp. |
| app/Models/Notices.php, routes/console.php, app/Console/Kernel.php | Thông báo sau khi giao dịch hoàn thành và lệnh office:remind lúc 07:30 giờ Việt Nam. |
| database/migrations/2026_01_01_000000_office.php | Cấu trúc dữ liệu ban đầu. Tạo migration mới khi đổi cấu trúc đã triển khai. |
| database/seeders/DatabaseSeeder.php, DemoSeeder.php | Tạo tài khoản cục bộ và dữ liệu minh họa tách riêng. |
| public/office.css, public/preview.js | Bố cục responsive, in A4, xem PDF và ảnh. |
| public/forms.js, public/forms.css, public/widgets/ | Select2 4.0.13, Bootstrap Datepicker 1.10.0 và jQuery 3.7.1 lưu cục bộ. Thanh chọn nhiều người, lịch và vùng thả tệp dùng chung cho các biểu mẫu. |
| tests/Feature/ExampleTest.php | Kiểm thử các luồng nghiệp vụ, quyền và mô phỏng Drive. |

## Luồng dữ liệu

Khi thêm trường mới, dùng select, input type="date" và input type="file" multiple trong Blade. forms.js tự nâng cấp các trường khi tải trang. Với danh sách người, đặt data-dept trên option để tìm theo phòng ban. Ngày hiển thị dd/mm/yyyy và gửi bằng trường ẩn yyyy-mm-dd. Kiểm tra cả hai định dạng khi sửa bộ lọc.

- GET /{page} chọn màn hình. Tham số id mở chi tiết, table=1 chuyển sang bảng, excel=1 xuất danh sách đang lọc.
- POST /create/{kind} và POST /step/{id}/{action} chạy trong giao dịch. Khi thêm thao tác, cập nhật cả quyền trên máy chủ, biểu mẫu, lịch sử và kiểm thử.
- Bảng records dùng chung cho sáu loại. parent_id nối bản trả lời với văn bản đến hoặc phiếu mượn với hồ sơ. folder_id nối văn bản đã lưu với hồ sơ.
- details chứa metadata, people chứa ID người phối hợp hoặc người nhận, reads chứa thời điểm đọc theo ID, files chứa thông tin tệp. steps lưu người thao tác, ý kiến và ảnh chụp dữ liệu từng bước. serials giữ bộ đếm theo tiền tố và năm.

| Loại | Luồng hiện tại |
|---|---|
| in | Vào sổ → chờ bút phê → đang xử lý → chờ duyệt kết quả → hoàn thành → lưu hồ sơ. Có thể chuyển người hoặc yêu cầu làm lại. |
| out | Dự thảo → trình duyệt → chờ cấp số → phát hành → lưu hồ sơ. Thu hồi hoặc trả sửa đưa về dự thảo. Duyệt nội bộ chưa có chữ ký số. |
| internal | Gửi đến người được chọn, ghi nhận thời gian đọc từng người. |
| folder | Nhập vị trí, ngày bắt đầu và số năm lưu. Xem văn bản đã gom và các lượt mượn. |
| loan | Xin mượn → duyệt hoặc từ chối → đang mượn → nhận lại. |
| form | Biểu mẫu dùng chung có tệp hoặc liên kết. |

Quản trị và Văn thư có quyền văn thư. Quản trị, Lãnh đạo và Trưởng phòng có thể được chọn duyệt. Người được giao cụ thể quyết định ai xử lý bước hiện tại. Văn bản mật giới hạn theo người tạo, chủ trì, người duyệt, người phối hợp và quyền cấp số tại bước chờ cấp số. Kiểm tra Record::visible trước khi trả thông tin qua danh sách, chi tiết, báo cáo, Excel và tệp.

## Đối chiếu giao diện

Từng ảnh, nhãn cần lấy và chỗ mã đang lệch ảnh nằm ở [04-anh-mau-van-thu.md](04-anh-mau-van-thu.md). Ghi chú vàng, mũi tên và khung điện thoại là thuyết minh. Tên view dưới đây nằm trong resources/views/ và có đuôi .blade.php.

| Ảnh | Màn hình | View |
|---|---|---|
| 2 | Tổng quan, thẻ quy trình, biểu đồ | home, charts |
| 3–6 | Bút phê, chi tiết, duyệt, bảng và hộp thư | inbox, form, due |
| 7 | Điều hướng trên điện thoại | office, inbox |
| 8–10 | Hồ sơ, mượn trả, xem biểu mẫu | inbox, form |
| 11 | Báo cáo A4 | report, charts |
| 12 | Đăng nhập và tổng quan di động | login, office, home |

View office là khung chung. View admin chứa danh mục tài khoản, cài đặt và hướng dẫn. Bản hiện tại dùng tiếng Việt. Chuyển ngôn ngữ Việt–Anh như ảnh 12 chưa được triển khai.
