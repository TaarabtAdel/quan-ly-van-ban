# Bàn giao dự án quản lý văn bản cho Cursor

Mở **thư mục gốc quan-ly-van-ban** trong Cursor. Dán đoạn dưới vào Agent và thay dòng cuối bằng yêu cầu cụ thể.

```text
Đọc @huong-dan-cursor/README.md và các tài liệu trong cùng thư mục.
Xác định yêu cầu thuộc Văn thư Minh An (ảnh WebP, tài liệu 04) hay Ban Chỉ đạo cấp xã (DOCX, HTML, tài liệu 03 và 05). Giữ riêng nhãn, menu và dữ liệu của từng sản phẩm.
Kiểm tra git status, lịch sử commit và mã nguồn hiện tại trước khi sửa.
Giữ Laravel 10, PHP 8.1, MySQL, Bootstrap 4 và giao diện tiếng Việt.
Khi sửa giao diện văn thư, đối chiếu đúng ảnh trong documents/ ở 1440 × 915 và 390 × 844. Bỏ qua ghi chú vàng và mũi tên.
Khi làm Ban Chỉ đạo, bám hợp đồng trong tài liệu 05 và các câu hỏi còn mở trong tài liệu 03.
Thực hiện yêu cầu, kiểm thử và tự commit cục bộ theo từng tính năng đã hoàn thành.
Chỉ đưa thay đổi của mình vào commit. Giữ nguyên dữ liệu chính và thay đổi của người dùng.
Cuối lượt, báo kết quả kiểm thử, mã commit và phần chưa xác minh được bằng tiếng Việt.
Nhiệm vụ tiếp theo của tôi là …
```

## Đọc trước khi sửa

1. [Kiến trúc, nghiệp vụ và ảnh mẫu](01-kien-truc.md) chỉ ra tệp cần sửa theo từng chức năng.
2. [Việc còn lại và kiểm thử](02-tiep-tuc.md) ghi các giới hạn và kịch bản kiểm tra.
3. [Hướng dẫn Docker](../DOCKER.md) dành cho cài mới, cấu hình email, Drive và sao lưu.
4. [Đối chiếu yêu cầu Ban Chỉ đạo xã](03-doi-chieu-ban-chi-dao.md) phân biệt phần đã có, phần cần bổ sung và câu hỏi cần xác nhận.
5. [Ảnh mẫu văn thư](04-anh-mau-van-thu.md) gắn từng tệp WebP với màn hình và chỗ mã đang lệch ảnh.
6. [Hợp đồng màn hình Ban Chỉ đạo](05-hop-dong-ban-chi-dao.md) ghi vai trò, trạng thái và quy tắc đang chạy trong bản HTML.

`documents/` có hai bộ: 11 ảnh WebP của Văn thư Minh An, cùng HTML và DOCX của Ban Chỉ đạo. Git bỏ qua cả thư mục. Khi chuyển máy, sao chép đủ hai bộ nếu được phép.

## Chạy trên máy đã cài

Mốc bàn giao là commit `0636220` trên nhánh `master`. Từ thư mục gốc, chạy trong PowerShell khi Docker Desktop đang hoạt động.

```powershell
git status -sb
git log -5 --oneline
docker compose --profile demo up -d
docker compose --profile demo ps
```

| Địa chỉ | Dùng để làm gì |
|---|---|
| [Bản demo](http://127.0.0.1:8001) | Thử nghiệp vụ với dữ liệu minh họa. MySQL tạm mất dữ liệu khi dừng demo-db. |
| [Bản chính](http://127.0.0.1:8000) | Dữ liệu lưu trong volume MySQL riêng. Tránh nhập dữ liệu thử ở đây. |
| [Mailpit](http://127.0.0.1:8025) | Xem thư cục bộ của cả hai bản. |

Tài khoản mẫu gồm `admin`, `lanhdao`, `truongphong`, `vanthu`, `nhanvien`. Mật khẩu ban đầu lấy từ `OFFICE_PASSWORD` trong `.env` khi tạo tài khoản. Không đưa bí mật vào chat, tài liệu hoặc Git.

Cài mới theo DOCKER.md. Thư mục .preview là công cụ thử cục bộ, không cần để chạy ứng dụng.
