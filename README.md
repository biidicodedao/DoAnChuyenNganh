# AURA STUDIO — Website Thương mại Điện tử Thời trang

Website bán quần áo thời trang **AURA STUDIO** xây dựng trên nền tảng **Laravel 12 (PHP 8.3)** và **MySQL 8.4**, tích hợp thanh toán tự động **VietQR (SePay Webhook)**, **mã giảm giá dùng 1 lần**, địa giới **63 tỉnh/thành phố Việt Nam**, bảng điều khiển quản trị có **biểu đồ thống kê & xử lý đơn hàng 1 chạm**, và đóng gói triển khai trên **Render.com + Aiven Cloud MySQL**.

- **Website trực tuyến:** https://aura-studio-dacn.onrender.com
- **Kho lưu trữ GitHub:** https://github.com/biidicodedao/DoAnChuyenNganh

---

## Tính năng chính

### Phân hệ Khách hàng (Storefront)
- **Trang chủ & Danh mục sản phẩm:** Hiển thị sản phẩm nổi bật, tìm kiếm tức thời (`/api/san-pham`), lọc theo danh mục, giới tính, khoảng giá, sắp xếp và phân trang.
- **Chi tiết sản phẩm:** Thư viện tối đa 6 góc ảnh thực tế, chọn biến thể Size/Màu sắc, kiểm tra tồn kho theo thời gian thực.
- **Giỏ hàng & Đặt hàng 2 cột:** Quản lý giỏ hàng theo Session, kiểm tra tổng tồn kho theo biến thể; chọn đầy đủ **63 tỉnh/thành phố Việt Nam** kèm tự động nạp **Quận/Huyện** và **Phường/Xã** (`provinces.open-api.vn`); áp dụng **mã giảm giá dùng 1 lần**.
- **Thanh toán tự động VietQR + SePay Webhook:** Sau khi tạo đơn chọn *Chuyển khoản ngân hàng*, hệ thống hiển thị mã VietQR gắn sẵn mã đơn `AURA-XXXXXX` và tự động cập nhật trạng thái đơn hàng ngay khi nhận webhook biến động số dư từ SePay (kèm polling mỗi 4 giây).
- **Quản lý đơn hàng & Tài khoản:** Theo dõi đơn hàng bằng tiếng Việt, tự hủy đơn đang `Chờ thanh toán / Chờ xác nhận` (tự động hoàn tồn kho & mã giảm giá), đổi mật khẩu tại `/tai-khoan`.
- **Responsive Desktop & Mobile:** Tối ưu giao diện điện thoại ($\le 767\text{px}$) với thanh header 3 cụm và lưới sản phẩm 2 cột.

### Phân hệ Quản trị (`/quan-tri`)
- **Tổng quan & Biểu đồ:** 5 thẻ KPI (Doanh thu, Đơn hàng, Khách hàng, Tiền về qua SePay, Sản phẩm), Biểu đồ cột Doanh thu 10 ngày gần nhất và Biểu đồ tròn Tỷ lệ trạng thái đơn hàng bằng SVG (có chú thích màu & tooltip tức thời), cảnh báo tồn kho thấp.
- **Xử lý đơn hàng 1 chạm:** Lọc theo trạng thái, tìm kiếm tức thời và cập nhật trạng thái (`Xác nhận` → `Giao hàng` / `Hủy`) qua AJAX không tải lại trang.
- **Quản lý Sản phẩm, Mã giảm giá, Khách hàng, Giao dịch SePay & Liên hệ.**

---

## Công nghệ sử dụng

- **Backend:** PHP 8.3, Laravel 12, Eloquent ORM, DB Transactions (`lockForUpdate`)
- **Cơ sở dữ liệu:** MySQL 8.4 (Aiven Cloud SSL/TLS) / SQLite (Local/Test)
- **Frontend:** Blade Templates, HTML5, CSS3 Responsive, Vanilla JavaScript ES6+
- **Thanh toán & Địa giới:** VietQR (`img.vietqr.io`), SePay Webhook, Vietnam Provinces Open API
- **Kiểm thử & Triển khai:** PHPUnit 12, Docker (`php:8.3-apache`), Render.com

---

## Cài đặt & Chạy trên máy cá nhân (Local)

```bash
# 1. Cài đặt thư viện phụ thuộc
composer install

# 2. Tạo file cấu hình môi trường .env
copy .env.example .env
php artisan key:generate

# 3. Khởi tạo cơ sở dữ liệu và dữ liệu mẫu
php artisan migrate --seed

# 4. Chạy bộ kiểm thử tự động PHPUnit
.\vendor\bin\phpunit --testdox

# 5. Khởi chạy server phát triển
php artisan serve --port=8000
```

---

## Triển khai trên Render (Docker + Aiven MySQL)

1. Kết nối repository GitHub với **Web Service (Docker)** trên Render (cấu hình sẵn trong `Dockerfile`, `docker-entrypoint.sh`, `render.yaml`).
2. Thiết lập các biến môi trường trong tab **Environment** trên Render:
   - `APP_NAME="AURA STUDIO"`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY=...`, `APP_URL=https://<your-service>.onrender.com`
   - `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt`
   - `SESSION_DRIVER=database`, `CACHE_STORE=database`, `LOG_CHANNEL=stderr`
   - `VIETQR_BANK`, `VIETQR_ACCOUNT`, `VIETQR_NAME`, `SEPAY_API_KEY`
3. Cấu hình Webhook trên `my.sepay.vn` trỏ về `https://<your-service>.onrender.com/api/sepay-webhook` với phương thức xác thực `API Key` khớp biến `SEPAY_API_KEY`.

---

## Tài khoản kiểm thử

| Vai trò | Email | Mật khẩu |
| :--- | :--- | :--- |
| **Quản trị viên (Admin)** | `admin@aurastudio.vn` | `matkhau123` |
| **Khách hàng mẫu 1** | `lan@aurastudio.vn` | `matkhau123` |
| **Khách hàng mẫu 2** | `an@aurastudio.vn` | `matkhau123` |
