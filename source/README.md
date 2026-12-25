# Mingu – Hệ thống Quản lý Dịch vụ Sinh viên VKU

Ứng dụng web quản lý dịch vụ sinh viên Trường Đại học Công nghệ Thông tin và Truyền thông Việt - Hàn (VKU), xây dựng bằng PHP 8.4 và MariaDB.

## Công nghệ sử dụng
- **Backend:** PHP 8.4 (tương thích PHP 8.3/8.4, không yêu cầu Composer/Node.js)
- **Cơ sở dữ liệu:** MariaDB 11.4 (`mingu_v4_db`, 61 bảng, InnoDB, `utf8mb4`, 4 trigger toàn vẹn)
- **Frontend:** HTML5, CSS3, Bootstrap 5, Bootstrap Icons, Vanilla ES6 JS
- **Trợ lý AI:** Google Gemini REST API (`GEMINI_MODEL` cấu hình qua `.env`, xác thực qua header `x-goog-api-key`, chỉ hỗ trợ công cụ đọc dữ liệu theo vai trò, giới hạn tần suất bằng `flock`)

## Cài đặt và chạy cục bộ

1. Sao chép `.env.example` thành `.env` và điền thông tin:
   - `DB_HOST=127.0.0.1`
   - `DB_PORT=3307` (đổi theo cổng MariaDB thực tế)
   - `DB_NAME=mingu_v4_db`
   - `DB_USER=` và `DB_PASS=` (không commit `.env`)
   - `GEMINI_API_KEY=` (cấu hình cục bộ, không đưa lên frontend hay kho mã nguồn)
   - `GEMINI_MODEL=gemini-3.5-flash-lite`
2. Khởi tạo cơ sở dữ liệu:
   - Chạy `database/schema.sql`
   - Chạy `database/seed.sql`
   - Chạy `php database/seed_accounts.php` để tạo tài khoản và dữ liệu mẫu
3. Khởi động máy chủ phát triển:
   ```powershell
   php -S localhost:8000 -t public public/router.php
   ```
4. Truy cập `http://localhost:8000`.

### Tài khoản mẫu (Mật khẩu: `Mingu@2026`)
- **Sinh viên:** `sv001@vku.udn.vn`, `sv002@vku.udn.vn`, `sv003@vku.udn.vn`
- **Quản lý Tài chính:** `ql_tc01@vku.udn.vn`, `ql_tc02@vku.udn.vn`
- **Quản lý Thủ tục:** `ql_hs01@vku.udn.vn`
- **Quản lý Sự kiện:** `ql_sk01@vku.udn.vn`
- **Quản lý Thư viện:** `ql_tv01@vku.udn.vn`
- **Quản lý Ký túc xá:** `ql_kx01@vku.udn.vn`
- **Quản lý Mua bán:** `ql_mb01@vku.udn.vn`
- **Quản trị viên:** `admin01@vku.udn.vn`

## Hướng dẫn triển khai InfinityFree

1. Tạo cơ sở dữ liệu MariaDB trên InfinityFree Control Panel.
2. Tải toàn bộ nội dung thư mục nguồn lên `htdocs/`, giữ nguyên các tệp bảo vệ `.htaccess` tại `htdocs/`, `app/`, `database/`, `storage/` và `public/uploads/`.
3. Tạo tệp `htdocs/.env` (hoặc `htdocs/app/config/env.local.php`) với cấu hình production:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://<ten-mien>`
   - Thông tin kết nối MariaDB của InfinityFree
   - `GEMINI_API_KEY` và `GEMINI_MODEL=gemini-3.5-flash-lite`
4. Import `database/schema.sql` và `database/seed.sql` qua phpMyAdmin (chỉnh dòng `CREATE DATABASE`/`USE` cho khớp tên DB trên host).
5. Kiểm tra bảo mật sau khi triển khai:
   - `GET /.env`, `GET /app/config/config.php`, `GET /storage/logs/`, `GET /public/uploads/test.php` đều trả về `403 Forbidden`.
   - Kiểm tra phiên bản PHP 8.4 và kết nối HTTPS cURL ra ngoài tới `generativelanguage.googleapis.com`.
   - Đổi toàn bộ mật khẩu tài khoản mẫu trước khi vận hành chính thức.
