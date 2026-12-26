# Văn thư Minh An

Ứng dụng dùng Laravel 10, PHP 8.1, MySQL 8.4, Bootstrap 4.6 và Bootstrap Icons. Docker chỉ mở các cổng web trên 127.0.0.1. Dùng cho phát triển cục bộ. Các phiên bản yêu cầu có cảnh báo bảo mật. Chạy `docker compose exec app composer audit` và nâng cấp trước khi triển khai công khai.

## Khởi động lại

```powershell
docker compose --profile demo up -d
```

- http://127.0.0.1:8000 là sổ chính. Dữ liệu MySQL nằm trong volume data. Tệp riêng nằm ở storage/app/office khi chưa kết nối Drive. Sao lưu cả hai cùng khóa APP_KEY.
- http://127.0.0.1:8001 là bản minh họa. MySQL của demo lưu tạm trong RAM và mất khi dừng demo-db. Không dùng bản này cho hồ sơ thật.
- http://127.0.0.1:8025 là hộp thư Mailpit, nhận thư thử từ cả hai bản. Không chuyển thư ra Internet.
- Dừng bằng `docker compose --profile demo down`. Không dùng -v nếu muốn giữ sổ chính. Bỏ --profile demo khi khởi động nếu chỉ cần bản chính.

## Cài mới

Sao chép .env.example thành .env khi chưa có .env. Đặt DB_PASSWORD trước khi tạo volume và đặt OFFICE_PASSWORD cho tài khoản mẫu. Dùng mật khẩu riêng đủ mạnh. Không tạo lại APP_KEY trên bản đã có dữ liệu.

```powershell
docker compose build
docker compose run --rm app composer install
docker compose run --rm app php artisan key:generate
docker compose run --rm app php artisan migrate --seed
docker compose --profile demo up -d --build
```

Tài khoản cục bộ ban đầu gồm admin (Quản trị), lanhdao (Lãnh đạo), truongphong (Trưởng phòng), vanthu (Văn thư), nhanvien (Nhân viên). Đăng nhập bằng tên ngắn hoặc email tương ứng có đuôi @example.test. Tài khoản mới dùng email đã đăng ký. Đổi email và mật khẩu trong Danh mục trước khi sử dụng. OFFICE_PASSWORD chỉ dùng lúc tạo tài khoản. Cập nhật biến này không thay mật khẩu đã lưu.

## Quy trình

1. Văn thư vào sổ, chọn người duyệt. Số sổ tăng theo năm. Kiểm tra cảnh báo trùng ký hiệu trước khi xác nhận.
2. Lãnh đạo hoặc trưởng phòng được chọn bút phê, giao chủ trì, phối hợp và hạn. Người chủ trì báo cáo hoặc chuyển xử lý. Người duyệt chấp nhận hoặc yêu cầu làm lại.
3. Dự thảo đi có thể liên kết với văn bản đến. Người soạn trình người khác duyệt. Văn thư cấp số sau khi duyệt, theo mã loại, đơn vị, phòng ban và năm. Thao tác duyệt ghi lịch sử nội bộ, không tạo chữ ký số.
4. Tạo hồ sơ, nhập vị trí và số năm lưu. Văn thư lưu văn bản đã xong vào hồ sơ, duyệt yêu cầu mượn và ghi nhận trả. Văn bản mật chỉ hiện với các bên liên quan và người cấp số ở bước chờ cấp số.
5. Dùng Việc của tôi, bộ lọc hạn và danh sách quy trình để tra cứu. Xuất Excel theo danh sách đang lọc. Báo cáo tính theo ngày tạo và trạng thái hiện tại, in A4 bằng trình duyệt.

## Dịch vụ ngoài

- Scheduler chạy office:remind lúc 07:30 theo giờ Việt Nam cho công việc đến hạn trong 3 ngày hoặc đã quá hạn. Kiểm thử riêng trong demo bằng `docker compose --profile demo exec demo php artisan office:remind`.
- Để gửi thư thật từ bản chính, đặt MAIL_MAILER=smtp, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_ENCRYPTION, MAIL_FROM_ADDRESS và cập nhật email người nhận.
- Drive tùy chọn. Cần bật Drive API và đặt DRIVE_CLIENT_ID, DRIVE_CLIENT_SECRET, DRIVE_REFRESH_TOKEN, DRIVE_FOLDER (ID thư mục mà tài khoản OAuth được phép ghi và đọc). Giới hạn quyền chia sẻ thư mục. Liên kết dán thủ công chịu quyền truy cập của dịch vụ ngoài. Không đưa khóa vào Git.
- Sau khi sửa .env chạy `docker compose restart app scheduler`. Nếu đổi DB_PASSWORD cần đồng bộ cả mật khẩu tài khoản MySQL hiện có.
- Hỗ trợ PDF, JPG, PNG, DOC, DOCX, XLS, XLSX và TXT. Mỗi lần tối đa 10 tệp, mỗi tệp 15 MB, toàn bộ yêu cầu dưới 80 MB. Xem trực tiếp PDF và ảnh, tải về để mở định dạng khác.

## Kiểm thử

### Bộ mẫu Ban Chỉ đạo xã

Bản demo mới nạp thêm 61 bản ghi cấp xã. Trên bản chính cục bộ, chỉ chạy lệnh dưới khi muốn có dữ liệu minh họa trong sổ chính. Các bản ghi có tiền tố `[Mẫu xã]` và dấu `details.sample = bcd-xa-v1`. Chúng được tính vào báo cáo, số việc và nhắc hạn. Đây là dữ liệu văn thư, chưa có chỉ tiêu theo kỳ.

```powershell
docker compose exec app php artisan db:seed --class=CommuneDemoSeeder
```

Seeder dùng 5 tài khoản mẫu theo email và bỏ qua toàn bộ lần nạp nếu vẫn còn bản ghi có dấu trên. Không chạy migrate:fresh để nạp mẫu.

`docker compose exec app php artisan test` dùng SQLite trong bộ nhớ và mô phỏng Drive. Giao diện và dữ liệu vận hành dùng MySQL. Thư viện trình duyệt được lưu tại public, không cần chạy Vite.
