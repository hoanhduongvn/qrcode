# Hệ thống Tạo và Quản lý QR Code / Shortlink

Ứng dụng web tạo, quản lý mã QR và rút gọn liên kết (Shortlink) phục vụ **Trung tâm Dữ liệu - Bộ GD&ĐT**, xây dựng trên nền tảng **CodeIgniter 4**.

## Công nghệ sử dụng

- **Backend:** PHP 8.2+, CodeIgniter 4.7.4
- **Database:** MySQL 8.0+ (MySQLi)
- **QR Code:** `chillerlan/php-qrcode`
- **Xác thực:** Google OAuth 2.0 (`league/oauth2-google`), Google reCAPTCHA v3
- **Frontend:** Tailwind CSS v4, Alpine.js

## Tính năng chính

- **Tạo & quản lý QR Code / Shortlink:**
  - Tạo mã QR gắn với link rút gọn (hỗ trợ 1 link chuyển hướng trực tiếp hoặc nhiều link qua trang trung gian).
  - Tùy chỉnh mã rút gọn (`short_code`), xem trước QR trực tiếp (AJAX), quản lý danh sách và thống kê lượt truy cập.
- **Xác thực & Bảo mật:**
  - Đăng nhập/đăng ký bằng email & mật khẩu (có xác thực Google reCAPTCHA v3, giới hạn tốc độ chống brute-force).
  - Đăng nhập qua Google OAuth2 (tự động kích hoạt cho email thuộc tên miền `@moet.edu.vn`, `@moet.gov.vn`).
  - Chống Session Fixation, Pre-Account Takeover và kiểm duyệt URL đầu vào.
- **Quản trị hệ thống (`super_user`):**
  - Quản lý người dùng: tạo mới, chỉnh sửa, xóa, duyệt/kích hoạt tài khoản.
  - Quản lý toàn bộ QR Code và Shortlink trên hệ thống.

## Hướng dẫn cài đặt

### 1. Yêu cầu hệ thống

- PHP >= 8.2 với các extension: `curl`, `intl`, `json`, `mbstring`, `mysqli`, `openssl`
- Composer
- MySQL 8.0+
- Node.js & npm (chỉ cần khi biên dịch lại CSS Tailwind)

### 2. Cài đặt thư viện

```bash
composer install --no-dev --optimize-autoloader
```

Nếu cần phát triển giao diện Tailwind CSS:

```bash
npm install
npm run build:css
```

### 3. Cấu hình môi trường

Sao chép file cấu hình mẫu và điền thông tin thực tế:

```bash
cp .env.example .env
```

Cập nhật các thông số trong `.env`:
- Thông tin kết nối CSDL (`database.default.*`)
- `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`
- `RECAPTCHA_SITE_KEY`, `RECAPTCHA_SECRET_KEY`
- `app.baseURL`
- `encryption.key` (có thể tạo khóa ngẫu nhiên bằng lệnh: `php -r "echo 'hex2bin:' . bin2hex(random_bytes(32)) . PHP_EOL;"`)

### 4. Cấu hình Web Server

- Trỏ Document Root về thư mục `public/`.
- Đảm bảo thư mục `writable/` có quyền ghi cho web server.

## Lưu ý bảo mật

Các tệp nhạy cảm và dữ liệu sinh tự động đã được loại trừ khỏi Git trong `.gitignore`:
- `.env`, thư mục `key/` và các chứng chỉ/khóa (`*.pem`, `*.key`, `*.crt`, `*.csr`)
- Các bản sao lưu CSDL (`*.sql`, `*.sql.gz`)
- Thư mục thư viện (`vendor/`, `node_modules/`) và dữ liệu runtime trong `writable/`
