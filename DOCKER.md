# Văn thư Minh An

Dùng Docker Desktop, PHP 8.1, Laravel 10 và MySQL 8.4. Sao chép .env.example thành .env khi cài mới và đặt DB_PASSWORD trước khi tạo volume.

```powershell
docker compose build
docker compose run --rm app composer install
docker compose run --rm app php artisan key:generate
docker compose up -d
docker compose exec app php artisan migrate --seed
```

Mở http://127.0.0.1:8000. Dừng bằng `docker compose down`, chạy lại bằng `docker compose up -d`. Không thêm -v nếu muốn giữ dữ liệu. Chỉ dùng cục bộ do các cảnh báo của composer audit.