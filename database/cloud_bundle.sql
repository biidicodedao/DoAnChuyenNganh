-- database/cloud_bundle.sql — Dùng để nạp trực tiếp vào CSDL Cloud (Aiven / Filess.io / cPanel)
-- Đã bỏ DROP DATABASE / CREATE DATABASE để chạy được trên DB có sẵn (như defaultdb)

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS nguoi_dung (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email     VARCHAR(255) NOT NULL UNIQUE,
  ho_ten    VARCHAR(100) NOT NULL,
  mat_khau  VARCHAR(255) NOT NULL,
  vai_tro   ENUM('khach_hang', 'quan_tri') NOT NULL DEFAULT 'khach_hang',
  ngay_tao  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS danh_muc (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ten  VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS san_pham (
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
  FOREIGN KEY (danh_muc_id) REFERENCES danh_muc(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS don_hang (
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

CREATE TABLE IF NOT EXISTS chi_tiet_don (
  don_hang_id  INT UNSIGNED NOT NULL,
  san_pham_id  INT UNSIGNED NOT NULL,
  kich_co      VARCHAR(10) NOT NULL DEFAULT 'M',
  mau_sac      VARCHAR(30) NOT NULL DEFAULT '#171717',
  so_luong     SMALLINT UNSIGNED NOT NULL CHECK (so_luong >= 1),
  don_gia      INT UNSIGNED NOT NULL CHECK (don_gia >= 1000),
  PRIMARY KEY (don_hang_id, san_pham_id),
  FOREIGN KEY (don_hang_id) REFERENCES don_hang(id) ON DELETE CASCADE,
  FOREIGN KEY (san_pham_id) REFERENCES san_pham(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lien_he (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ho_ten    VARCHAR(100) NOT NULL,
  email     VARCHAR(255) NOT NULL,
  sdt       VARCHAR(20) NOT NULL,
  noi_dung  TEXT NOT NULL,
  anh       VARCHAR(255) NULL,
  ngay_gui  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS dang_nhap_sai (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email     VARCHAR(255) NOT NULL,
  ip        VARCHAR(45) NOT NULL,
  thoi_gian DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_email_thoi_gian (email, thoi_gian)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS giao_dich_sepay (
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

CREATE TABLE IF NOT EXISTS ma_giam_gia (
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

INSERT IGNORE INTO danh_muc (id, ten, slug) VALUES
  (1, 'Áo thun',  'ao-thun'),
  (2, 'Quần',     'quan'),
  (3, 'Áo khoác', 'ao-khoac'),
  (4, 'Mũ',       'mu');

INSERT IGNORE INTO nguoi_dung (id, email, ho_ten, mat_khau, vai_tro) VALUES
  (1, 'admin@aurastudio.vn', 'Quản trị viên AURA', '$2y$10$A8qhYXPIA95tBnzzEG4j2.RWNPsWjD0SLff10P/QmokKzzVsHI.ZS', 'quan_tri'),
  (2, 'lan@aurastudio.vn',   'Nguyễn Thị Lan',     '$2y$10$G/KqoxB00v.nKMBxfu/CMu7IrZdc4wUAozbWwaHHpU50jaaIIaiKe', 'khach_hang'),
  (3, 'an@aurastudio.vn',    'Trần Văn An',        '$2y$10$3Q9KuGFWLf8eWPl0XDPbl.FTG/HM6WF.skLyAD1uozskKpxdop16e', 'khach_hang');

INSERT IGNORE INTO san_pham (id, danh_muc_id, sku, ten, gioi_tinh, gia, gia_goc, ton_kho, kich_co, mau_sac, anh, mo_ta, noi_bat) VALUES
  (1,  1, 'AS-TSH-001', 'Áo Thun Boxy Studio',          'Unisex', 490000,  590000, 35, 'S,M,L,XL', '#171717,#EEEAE2', 'img/áo thun/áo thun 1/front_9e34be4fb1dd41f49b2c2515f72eeab6_master.webp', 'Áo thun phom boxy rộng rãi chất liệu cotton 260gsm dày dặn, đường may tỉ mỉ và hình in sắc nét.', 1),
  (2,  1, 'AS-TSH-002', 'Áo Thun Graphic Minimal',       'Unisex', 520000,  NULL,   28, 'S,M,L,XL', '#EEEAE2,#171717', 'img/áo thun/áo thun 2/front_ac368d9bfb084c77a4f9aa679e7ef60b_master.webp', 'Áo thun cổ tròn phong cách tối giản với họa tiết graphic hiện đại, thấm hút mồ hôi tốt.', 1),
  (3,  1, 'AS-TSH-003', 'Áo Thun Oversized Print',       'Unisex', 550000,  650000, 22, 'S,M,L,XL', '#171717,#D7D0C6', 'img/áo thun/áo thun 3/front_73f31a38993c4613b4ab86e2207db9fa_master.webp', 'Áo thun dáng suông oversized cá tính, mặt lưng in chuyển nhiệt bền màu sau nhiều lần giặt.', 1),
  (4,  1, 'AS-TSH-004', 'Áo Thun Essential Heavyweight', 'Unisex', 450000,  NULL,   40, 'S,M,L,XL', '#EEEAE2,#827769', 'img/áo thun/áo thun 4/front_da3df6e68fc24a04897a1814ffd532a1_master.webp', 'Áo thun cơ bản vải cotton Supima mềm mịn, giữ phom vai đứng và cổ áo bo gân chắc chắn.', 0),
  (5,  1, 'AS-TSH-005', 'Áo Thun Washed Street',         'Unisex', 580000,  NULL,   18, 'S,M,L,XL', '#252525,#5B5048', 'img/áo thun/áo thun 5/front_befc7fe9700a433caf71fe125c9721a7_master.webp', 'Áo thun xử lý wash vintage tạo hiệu ứng màu tự nhiên, dễ phối cùng quần jeans hoặc cargo.', 1),
  (6,  2, 'AS-PNT-001', 'Quần Jeans Straight Raw',       'Unisex', 980000,  1150000, 20, 'S,M,L,XL', '#171717,#827769', 'img/quần/quần 1/front_060b0fbdc32e48699c85acef3c22e6a1_master.webp', 'Quần jeans ống suông thẳng chất liệu denim 13oz đứng phom, phù hợp nhiều dáng người.', 1),
  (7,  2, 'AS-PNT-002', 'Quần Baggy Denim Vintage',      'Unisex', 1050000, NULL,    16, 'S,M,L,XL', '#827769,#171717', 'img/quần/quần 2/front_e3f240f6c13743eeae156cb43af16456_master.webp', 'Quần denim dáng baggy rộng thoải mái, xử lý wash bụi nhẹ mang đậm chất streetwear.', 1),
  (8,  2, 'AS-PNT-003', 'Quần Cargo Pocket Relaxed',     'Unisex', 1120000, NULL,    14, 'S,M,L,XL', '#252525,#C2B7A3', 'img/quần/quần 3/front_eaacea99ee6d4843b1882b3cee95a7fe_master.webp', 'Quần túi hộp nhiều ngăn tiện dụng trên nền vải kaki twill bền bỉ, dây rút gấu quần linh hoạt.', 0),
  (9,  2, 'AS-PNT-004', 'Quần Tây Wide Pleated',        'Unisex', 1190000, 1390000, 24, 'S,M,L,XL', '#171717,#D7D0C6', 'img/quần/quần 4/front_0104b16cc51348e593b57917d885c4d9_master.webp', 'Quần âu xếp ly đôi cạp cao, ống rộng rủ thanh lịch dễ kết hợp cùng áo sơ mi hoặc áo thun.', 1),
  (10, 2, 'AS-PNT-005', 'Quần Short Nỉ Studio',          'Unisex', 590000,  NULL,    30, 'S,M,L,XL', '#D7D0C6,#171717', 'img/quần/quần 5/01_39293d48b1934d37947b0caf0d38ab47_master.jpg', 'Quần short vải nỉ French Terry thoáng mát, cạp chun co giãn êm ái cho hoạt động hằng ngày.', 0),
  (11, 3, 'AS-JKT-001', 'Áo Khoác Varsity Wool',         'Unisex', 1890000, 2200000, 12, 'S,M,L,XL', '#171717,#EEEAE2', 'img/áo khoác/áo khoác 1/front_555042990a934882808b79d77a98d01d_master.webp', 'Áo khoác varsity thân dạ dày dặn kết hợp tay phối da cao cấp, bo gân sọc cổ điển.', 1),
  (12, 3, 'AS-JKT-002', 'Áo Khoác Zip Hoodie Boxy',      'Unisex', 1250000, NULL,    19, 'S,M,L,XL', '#252525,#827769', 'img/áo khoác/áo khoác 2/front_f102a552a7b646e281dadba34f473ad5_master.webp', 'Áo khoác nỉ có mũ khóa kéo kim loại hai chiều, phom boxy hiện đại giữ ấm tốt.', 0),
  (13, 3, 'AS-JKT-003', 'Áo Khoác Gió Technical',        'Unisex', 1450000, 1750000, 15, 'S,M,L,XL', '#171717,#C2B7A3', 'img/áo khoác/áo khoác 3/front_7303242956cf4274960b4f662e25d8d2_master.webp', 'Áo khoác gió 2 lớp chống thấm nhẹ, cản gió hiệu quả với đường cắt kỹ thuật tối giản.', 0),
  (14, 4, 'AS-CAP-001', 'Mũ Lưỡi Trai Signature Cap',    'Unisex', 350000,  NULL,    45, 'S,M,L,XL', '#171717,#D7D0C6', 'img/mũ/front_7c4afc46bd534bf4b4b5a81354de2428_master.webp', 'Mũ lưỡi trai cotton twill thêu logo nổi tinh tế phía trước, khóa điều chỉnh kim loại phía sau.', 1);

INSERT IGNORE INTO don_hang (id, ma_don, nguoi_dung_id, ho_ten, sdt, dia_chi, tinh_thanh, ghi_chu, phuong_thuc, trang_thai, tong_tien, ngay_dat) VALUES
  (1, 'AURA-100048', 2, 'Nguyễn Thị Lan', '0905123456', '123 Lê Duẩn, Hải Châu', 'Đà Nẵng', 'Giao giờ hành chính', 'COD', 'Processing', 1890000, '2026-12-01 10:24:00'),
  (2, 'AURA-100047', 3, 'Trần Văn An',    '0914654321', '459 Tôn Đức Thắng, Liên Chiểu', 'Đà Nẵng', NULL, 'BANK_TRANSFER', 'Shipped', 1470000, '2026-12-02 15:10:00');

INSERT IGNORE INTO chi_tiet_don (don_hang_id, san_pham_id, kich_co, mau_sac, so_luong, don_gia) VALUES
  (1, 11, 'M', '#171717', 1, 1890000),
  (2, 1,  'M', '#171717', 1, 490000),
  (2, 6,  'L', '#171717', 1, 980000);

INSERT IGNORE INTO lien_he (ho_ten, email, sdt, noi_dung, anh, ngay_gui) VALUES
  ('Phạm Minh Thư', 'thu.pham@example.com', '0935111222', 'Cho mình hỏi mẫu Áo Khoác Varsity Wool size M còn hàng ở Đà Nẵng không ạ?', NULL, '2026-12-03 09:15:00');
