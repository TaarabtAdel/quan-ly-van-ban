# Tiếp tục phát triển và kiểm thử

## Những điểm cần biết khi nhận việc

Các mục dưới đây là gợi ý để chọn theo yêu cầu tiếp theo của chủ dự án.

- **Dữ liệu lớn.** OfficeController hiện tải bản ghi rồi lọc trong bộ nhớ. Nếu tối ưu, đưa điều kiện quyền xem và bộ lọc vào truy vấn trước khi phân trang. Đối chiếu số liệu tổng quan và Excel giữa các vai trò.
- **Đã đọc.** Hiện việc ghi nhận dựa vào id khi mở chi tiết văn bản nội bộ. Kiểm tra trường hợp tự chọn dòng đầu tiên, mở từ Việc của tôi và xem trên điện thoại. Dạng bảng không được tự đánh dấu đã đọc.
- **Tích hợp thật.** Drive mới được mô phỏng trong kiểm thử. Khi chưa đặt DRIVE_FOLDER, tệp nằm trong storage/app/office. Kiểm tra quyền thư mục, tải nhiều tệp, tải lại và lỗi OAuth bằng tài khoản thử được phép. Email hiện gửi vào Mailpit. Chỉ chuyển sang SMTP ngoài khi có cấu hình và người nhận thử được phép.
- **Giao diện.** So sánh ảnh mẫu theo từng màn hình. Khi bổ sung Việt–Anh, tách chuỗi hiển thị khỏi giá trị trạng thái đang lưu trong MySQL để giữ đúng quy trình và báo cáo.
- **Trước khi đưa lên Internet.** Dự án dùng các phiên bản cũ theo yêu cầu. Lần kiểm tra ban đầu có cảnh báo Composer. Chạy lại composer audit, rà soát nâng cấp và đổi tài khoản mẫu trước khi triển khai. Không tự đổi phiên bản nền tảng trong lúc làm tính năng khác.

## Kiểm tra trước khi commit

```powershell
docker compose exec -T app php artisan test
docker compose exec -T app php artisan schedule:list
git diff --check
git status -sb
```

Mốc bàn giao đã chạy 5 bài kiểm thử với 99 kiểm tra. phpunit.xml dùng SQLite trong bộ nhớ. Giữ cấu hình cách ly này vì bộ test dùng RefreshDatabase. Kiểm tra riêng trên MySQL demo khi sửa cấp số, khóa bản ghi, ngày tháng hoặc truy vấn. Không dùng migrate:fresh hay down -v trên bản chính.

## Kịch bản kiểm tra thủ công trên cổng 8001

1. **Văn bản đến.** Vào sổ kèm hai PDF, nhập trùng số ký hiệu để kiểm tra cảnh báo. Giao chủ trì, chọn phối hợp và hạn. Đổi tài khoản để báo cáo, trả làm lại rồi duyệt. Kiểm tra lịch sử và hộp thư Mailpit.
2. **Văn bản đi.** Soạn trả lời từ văn bản đến, trình duyệt, thu hồi, trình lại và trả sửa. Duyệt rồi cấp số. Kiểm tra liên kết ngược và số cấp theo loại, đơn vị, phòng ban, năm.
3. **Quyền truy cập.** Dùng tài khoản ngoài danh sách được phép để thử tìm kiếm, mở trực tiếp chi tiết, tải tệp, xuất Excel và xem báo cáo. Không để lộ tiêu đề, nội dung hoặc tệp mật.
4. **Nội bộ.** Gửi cho hai người, chỉ mở bằng một tài khoản. Kiểm tra người gửi nhìn thấy một người đã đọc và một người chưa đọc.
5. **Hồ sơ.** Lưu văn bản vào hồ sơ, kiểm tra vị trí và hạn lưu. Thử hai yêu cầu mượn cùng hồ sơ, xác nhận không thể cho mượn đồng thời. Nhận lại rồi thử duyệt lượt tiếp theo.
6. **Giao diện.** Kiểm tra ở 1440 × 915 và 390 × 844. Thử lọc, chuyển bảng và hộp thư, phóng lớn PDF, mở Excel và in báo cáo A4. Kiểm tra không tràn ngang toàn trang.

## Quy ước bàn giao

Tự commit cục bộ theo nhóm tính năng như chủ dự án yêu cầu. Chọn rõ tệp bằng git add, xem git diff --cached trước khi commit. Giữ nguyên thay đổi không liên quan. Không đưa .env, mật khẩu, token, dữ liệu thật hoặc tệp người dùng vào Git. Khi hoàn tất, ghi lại commit, lệnh kiểm thử, kết quả và phần cần cấu hình thêm.
