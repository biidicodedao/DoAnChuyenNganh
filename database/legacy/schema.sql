-- database/schema.sql — Xóa và tạo lại toàn bộ CSDL từ đầu (chạy lại được nhiều lần)
-- Dự án: AURA STUDIO (Website Bán Quần Áo Thời Trang)
-- Quy ước: tên bảng số ít không dấu, khóa chính id, khóa ngoại <bang>_id, utf8mb4_unicode_ci

SET NAMES utf8mb4;

DROP DATABASE IF EXISTS ltweb_nhom01;
CREATE DATABASE ltweb_nhom01
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE ltweb_nhom01;

-- 1. Bảng người dùng (tài khoản khách hàng & quản trị viên)
CREATE TABLE nguoi_dung (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email     VARCHAR(255) NOT NULL UNIQUE,
  ho_ten    VARCHAR(100) NOT NULL,
  mat_khau  VARCHAR(255) NOT NULL,
  vai_tro   ENUM('khach_hang', 'quan_tri') NOT NULL DEFAULT 'khach_hang',
  ngay_tao  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Bảng danh mục quần áo
CREATE TABLE danh_muc (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ten  VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 3. Bảng sản phẩm quần áo (thực thể chính)
CREATE TABLE san_pham (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  danh_muc_id INT UNSIGNED NOT NULL,
  sku         VARCHAR(40) NOT NULL UNIQUE,
  ten         VARCHAR(200) NOT NULL,
  gioi_tinh   ENUM('Women', 'Men', 'Unisex') NOT NULL DEFAULT 'Women',
  gia         INT UNSIGNED NOT NULL CHECK (gia >= 1000),
  gia_goc     INT UNSIGNED NULL,
  ton_kho     INT UNSIGNED NOT NULL DEFAULT 0,
  kich_co     VARCHAR(50) NOT NULL DEFAULT 'S,M,L,XL',
  mau_sac     VARCHAR(100) NOT NULL DEFAULT '#171717,#D7D0C6',
  anh         VARCHAR(255) NULL,
  mo_ta       TEXT NULL,
  noi_bat     TINYINT(1) NOT NULL DEFAULT 0,
  ngay_tao    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_danh_muc_gia (danh_muc_id, gia),
  INDEX idx_ten (ten),
  -- Không ghi ON DELETE: MySQL cấm xóa danh mục còn sản phẩm (lỗi 1451)
  FOREIGN KEY (danh_muc_id) REFERENCES danh_muc(id)
) ENGINE=InnoDB;

-- 4. Bảng đơn hàng
CREATE TABLE don_hang (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ma_don         VARCHAR(30) NOT NULL UNIQUE,
  nguoi_dung_id  INT UNSIGNED NOT NULL,
  ho_ten         VARCHAR(100) NOT NULL,
  sdt            VARCHAR(20) NOT NULL,
  dia_chi        VARCHAR(255) NOT NULL,
  tinh_thanh     VARCHAR(80) NOT NULL DEFAULT 'Đà Nẵng',
  ghi_chu        VARCHAR(500) NULL,
  phuong_thuc    ENUM('COD', 'BANK_TRANSFER') NOT NULL DEFAULT 'COD',
  trang_thai     ENUM('Pending', 'Processing', 'Shipped', 'Cancelled') NOT NULL DEFAULT 'Pending',
  ma_giam_gia    VARCHAR(32) NULL,
  so_tien_giam   INT UNSIGNED NOT NULL DEFAULT 0,
  tong_tien      INT UNSIGNED NOT NULL DEFAULT 0,
  ngay_dat       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_nguoi_dung_ngay (nguoi_dung_id, ngay_dat),
  FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id)
) ENGINE=InnoDB;

-- 5. Bảng chi tiết đơn hàng (quan hệ n - n giữa don_hang và san_pham, khóa chính ghép)
-- don_gia lưu lặp có chủ đích để giữ nguyên giá sản phẩm tại thời điểm khách đặt hàng
CREATE TABLE chi_tiet_don (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  don_hang_id  INT UNSIGNED NOT NULL,
  san_pham_id  INT UNSIGNED NOT NULL,
  kich_co      VARCHAR(10) NOT NULL DEFAULT 'M',
  mau_sac      VARCHAR(30) NOT NULL DEFAULT '#171717',
  so_luong     SMALLINT UNSIGNED NOT NULL CHECK (so_luong >= 1),
  don_gia      INT UNSIGNED NOT NULL CHECK (don_gia >= 1000),
  UNIQUE KEY uq_don_sp_bien_the (don_hang_id, san_pham_id, kich_co, mau_sac),
  FOREIGN KEY (don_hang_id) REFERENCES don_hang(id) ON DELETE CASCADE,
  -- Không ghi ON DELETE: cấm xóa sản phẩm đã có trong đơn hàng (lỗi 1451)
  FOREIGN KEY (san_pham_id) REFERENCES san_pham(id)
) ENGINE=InnoDB;

-- 6. Bảng liên hệ từ khách hàng
CREATE TABLE lien_he (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ho_ten    VARCHAR(100) NOT NULL,
  email     VARCHAR(255) NOT NULL,
  sdt       VARCHAR(20) NOT NULL,
  noi_dung  TEXT NOT NULL,
  anh       VARCHAR(255) NULL,
  ngay_gui  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 7. Bảng chống đoán mật khẩu (Chương 7): mỗi lần đăng nhập sai ghi một dòng
CREATE TABLE dang_nhap_sai (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email     VARCHAR(255) NOT NULL,
  ip        VARCHAR(45) NOT NULL,
  thoi_gian DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_email_thoi_gian (email, thoi_gian)
) ENGINE=InnoDB;

-- 8. Bảng log giao dịch Webhook SePay (chống xử lý trùng bằng sepay_id UNIQUE)
CREATE TABLE giao_dich_sepay (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sepay_id        BIGINT UNSIGNED NOT NULL UNIQUE,
  don_hang_id     INT UNSIGNED NULL,
  ma_don          VARCHAR(20) NULL,
  cong_thanh_toan VARCHAR(50) NULL,
  so_tien         INT UNSIGNED NOT NULL DEFAULT 0,
  noi_dung        TEXT NULL,
  ma_tham_chieu   VARCHAR(100) NULL,
  ngay_giao_dich  DATETIME NULL,
  ngay_nhan       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_don_hang_id (don_hang_id),
  FOREIGN KEY (don_hang_id) REFERENCES don_hang(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 9. Bảng mã giảm giá do Admin tạo (mỗi mã chỉ dùng 1 lần)
CREATE TABLE ma_giam_gia (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ma            VARCHAR(32) NOT NULL UNIQUE,
  loai          ENUM('phan_tram', 'so_tien') NOT NULL DEFAULT 'phan_tram',
  gia_tri       INT UNSIGNED NOT NULL,
  giam_toi_da   INT UNSIGNED NULL,
  don_toi_thieu INT UNSIGNED NOT NULL DEFAULT 0,
  da_su_dung    TINYINT(1) NOT NULL DEFAULT 0,
  don_hang_id   INT UNSIGNED NULL,
  ngay_het_han  DATE NULL,
  ngay_tao      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ngay_su_dung  DATETIME NULL,
  FOREIGN KEY (don_hang_id) REFERENCES don_hang(id) ON DELETE SET NULL
) ENGINE=InnoDB;

