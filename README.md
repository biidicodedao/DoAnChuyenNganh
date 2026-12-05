# AURA STUDIO — Website Bán Quần Áo (PHP 8 + MySQL PDO + Bảo mật Web)

Dự án website bán quần áo thời trang tối giản **AURA STUDIO**, xây dựng theo đúng chuẩn kiến trúc **PHP 8 thuần + MySQL (PDO) + JavaScript ES6 thuần** của học phần *Thiết kế và Lập trình Web* (Khoa Toán – Tin, ĐH Sư phạm – ĐH Đà Nẵng).

## Yêu cầu môi trường
- **PHP ≥ 8.1** (bật extension `pdo_mysql`, `fileinfo`, `mbstring`)
- **MySQL 8 / MariaDB 10.4+** (Laragon hoặc XAMPP)
- **Composer**

## Cài đặt và chạy
1. Cài đặt thư viện phụ thuộc (`vlucas/phpdotenv` và autoload PSR-4):
   ```bash
   composer install
   ```
2. Khởi tạo cơ sở dữ liệu `ltweb_nhom01` từ đầu (trong phpMyAdmin → Import hoặc dùng CLI của MySQL trong Laragon/XAMPP):
   ```bash
   mysql -u root < database/schema.sql
   mysql -u root ltweb_nhom01 < database/seed.sql
   ```
   *(Tùy chọn bảo mật quyền tối thiểu)*: Chạy `database/tai-khoan.sql` bằng `root` để tạo user `nhom01_app` chỉ có quyền `SELECT, INSERT, UPDATE, DELETE`.
3. Tạo tệp cấu hình môi trường `.env`:
   ```bash
   copy .env.example .env
   ```
4. Khởi chạy máy chủ PHP tích hợp:
   ```bash
   php -S localhost:8000
   ```
   Sau đó mở trình duyệt truy cập **`http://localhost:8000`**.
   *(Nếu thử `.htaccess` trên Apache của Laragon/XAMPP, đặt thư mục vào `htdocs/` hoặc `www/`).*

## Tài khoản thử (Mật khẩu chung: `matkhau123`)
| Vai trò | Email | Quyền hạn |
| :--- | :--- | :--- |
| `quan_tri` | `admin@aurastudio.vn` | Vào `quan-tri.php`, thêm/sửa/xóa sản phẩm, đổi trạng thái đơn hàng, xem liên hệ |
| `khach_hang` | `lan@aurastudio.vn` | Đặt hàng, xem `don-hang.php` của mình |
| `khach_hang` | `an@aurastudio.vn` | Đặt hàng, xem `don-hang.php` của mình |

## Bảng Chức năng – URL – Tệp PHP
| Chức năng | URL | Tệp PHP chính |
| :--- | :--- | :--- |
| Trang chủ (nổi bật & đã xem gần đây) | `/index.php` | `index.php` |
| Danh sách, tìm kiếm, lọc, sắp xếp, phân trang | `/danh-sach.php` | `danh-sach.php`, `src/Data/KhoSanPham.php` |
| Chi tiết sản phẩm & chọn Size/Màu | `/chi-tiet.php?id=1` | `chi-tiet.php` |
| Giỏ hàng (Session + `WHERE id IN`) | `/gio-hang.php` | `gio-hang.php`, `src/Services/GioHang.php` |
| Đặt hàng (Transaction + trừ tồn kho) | `/dat-hang.php` | `dat-hang.php`, `inc/don-hang.php` |
| Đơn hàng của tôi (kiểm tra chủ sở hữu) | `/don-hang.php` | `don-hang.php` |
| Liên hệ + Upload ảnh an toàn | `/lien-he.php` | `lien-he.php` |
| Đăng ký / Đăng nhập / Đăng xuất | `/dang-ky.php`, `/dang-nhap.php` | `dang-ky.php`, `dang-nhap.php`, `dang-xuat.php` |
| Quản trị (Sản phẩm, Đơn hàng, Liên hệ) | `/quan-tri.php` | `quan-tri.php`, `them-san-pham.php`, `sua-san-pham.php`, `xoa-san-pham.php` |
| Về chúng tôi (Câu chuyện thương hiệu) | `/gioi-thieu.php` | `gioi-thieu.php` |

## REST API Endpoints
| Method | Endpoint | Mô tả |
| :--- | :--- | :--- |
| `GET` | `/api/san-pham.php?q=...` | Tìm kiếm sản phẩm tức thời (JSON) |
| `GET` | `/api/san-pham.php?id=...` | Lấy chi tiết 1 sản phẩm (`400` / `404` nếu lỗi) |
| `GET` | `/api/gio-hang.php` | Xem số món, tổng tiền, danh sách trong giỏ |
| `POST` | `/api/gio-hang.php` | Thêm vào giỏ bằng JSON (yêu cầu header `X-CSRF-Token`) |
