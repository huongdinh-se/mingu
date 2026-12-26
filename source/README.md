# Mingu – Hệ thống Quản lý Dịch vụ Sinh viên VKU

Mingu là website quản lý các dịch vụ sinh viên của Trường Đại học Công nghệ Thông tin và Truyền thông Việt - Hàn (VKU).

Hệ thống được xây dựng bằng PHP và MariaDB, bao gồm các chức năng dành cho sinh viên, nhân viên quản lý và quản trị viên. Ngoài các chức năng quản lý dịch vụ, hệ thống còn tích hợp trợ lý AI sử dụng Google Gemini API.

## Công nghệ

- PHP 8.4
- MariaDB 11.4
- HTML5, CSS3, Bootstrap 5
- JavaScript ES6
- Google Gemini REST API

Không sử dụng Composer hoặc Node.js.

## Cài đặt

### 1. Cấu hình

Sao chép `.env.example` thành `.env` và điền thông tin kết nối cơ sở dữ liệu:

```env
DB_HOST=127.0.0.1
DB_PORT=3307
DB_NAME=mingu_v4_db
DB_USER=
DB_PASS=

GEMINI_API_KEY=
GEMINI_MODEL=gemini-3.5-flash-lite
```

Cổng MariaDB có thể thay đổi tùy theo cấu hình máy chủ.

### 2. Tạo cơ sở dữ liệu

Thực hiện các tệp trong thư mục `database` theo thứ tự:

- `schema.sql`
- `seed.sql`

Sau đó chạy lệnh:

```bash
php database/seed_accounts.php
```

### 3. Chạy chương trình

Mở Terminal tại thư mục dự án và chạy:

```bash
php -S localhost:8000 -t public public/router.php
```

Truy cập:

```text
http://localhost:8000
```

## Tài khoản mẫu

Mật khẩu chung: `Mingu@2026`

| Vai trò | Tài khoản |
|---|---|
| Sinh viên | sv001@vku.udn.vn |
| Sinh viên | sv002@vku.udn.vn |
| Sinh viên | sv003@vku.udn.vn |
| Quản lý Tài chính | ql_tc01@vku.udn.vn |
| Quản lý Tài chính | ql_tc02@vku.udn.vn |
| Quản lý Thủ tục | ql_hs01@vku.udn.vn |
| Quản lý Sự kiện | ql_sk01@vku.udn.vn |
| Quản lý Thư viện | ql_tv01@vku.udn.vn |
| Quản lý Ký túc xá | ql_kx01@vku.udn.vn |
| Quản lý Mua bán | ql_mb01@vku.udn.vn |
| Quản trị viên | admin01@vku.udn.vn |

## Triển khai trên InfinityFree

1. Tạo hosting và cơ sở dữ liệu trên InfinityFree.
2. Tải mã nguồn lên thư mục `htdocs/`.
3. Cấu hình thông tin môi trường production trong `.env`.
4. Import `schema.sql` và `seed.sql` bằng phpMyAdmin.
5. Kiểm tra kết nối cơ sở dữ liệu, các chức năng và Gemini API sau khi triển khai.

Các thông tin kết nối và API Key cần được cấu hình riêng trên hosting. Không đưa `.env` lên GitHub.

## Lưu ý

- Không chia sẻ hoặc commit API Key Gemini.
- Không sử dụng mật khẩu mẫu khi đưa hệ thống vào vận hành chính thức.
- Giữ nguyên các tệp `.htaccess` trong quá trình triển khai.