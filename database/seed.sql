-- database/seed.sql — Dữ liệu mẫu cho AURA STUDIO (14 sản phẩm đồng bộ 100% với thư mục img/)
-- Mật khẩu chung của tất cả tài khoản thử: matkhau123
SET NAMES utf8mb4;
USE ltweb_nhom01;

-- 1. Danh mục (4 danh mục khớp với 4 nhóm ảnh trong img/)
INSERT INTO danh_muc (id, ten, slug) VALUES
  (1, 'Áo thun',  'ao-thun'),
  (2, 'Quần',     'quan'),
  (3, 'Áo khoác', 'ao-khoac'),
  (4, 'Mũ',       'mu');

-- 2. Tài khoản thử (1 quan_tri, 2 khach_hang; mật khẩu: matkhau123)
INSERT INTO nguoi_dung (id, email, ho_ten, mat_khau, vai_tro) VALUES
  (1, 'admin@aurastudio.vn', 'Quản trị viên AURA', '$2y$10$A8qhYXPIA95tBnzzEG4j2.RWNPsWjD0SLff10P/QmokKzzVsHI.ZS', 'quan_tri'),
  (2, 'lan@aurastudio.vn',   'Nguyễn Thị Lan',     '$2y$10$G/KqoxB00v.nKMBxfu/CMu7IrZdc4wUAozbWwaHHpU50jaaIIaiKe', 'khach_hang'),
  (3, 'an@aurastudio.vn',    'Trần Văn An',        '$2y$10$3Q9KuGFWLf8eWPl0XDPbl.FTG/HM6WF.skLyAD1uozskKpxdop16e', 'khach_hang');

-- 3. 14 Sản phẩm đồng bộ với thư mục img/ (5 áo thun, 5 quần, 3 áo khoác, 1 mũ)
INSERT INTO san_pham (id, danh_muc_id, sku, ten, gioi_tinh, gia, gia_goc, ton_kho, kich_co, mau_sac, anh, mo_ta, noi_bat) VALUES
  -- 5 Áo thun
  (1,  1, 'AS-TSH-001', 'Áo Thun Boxy Studio',          'Unisex', 490000,  590000, 35, 'S,M,L,XL', '#171717,#EEEAE2', 'img/áo thun/áo thun 1/front_9e34be4fb1dd41f49b2c2515f72eeab6_master.webp', 'Áo thun phom boxy rộng rãi chất liệu cotton 260gsm dày dặn, đường may tỉ mỉ và hình in sắc nét.', 1),
  (2,  1, 'AS-TSH-002', 'Áo Thun Graphic Minimal',       'Unisex', 520000,  NULL,   28, 'S,M,L,XL', '#EEEAE2,#171717', 'img/áo thun/áo thun 2/front_ac368d9bfb084c77a4f9aa679e7ef60b_master.webp', 'Áo thun cổ tròn phong cách tối giản với họa tiết graphic hiện đại, thấm hút mồ hôi tốt.', 1),
  (3,  1, 'AS-TSH-003', 'Áo Thun Oversized Print',       'Unisex', 550000,  650000, 22, 'S,M,L,XL', '#171717,#D7D0C6', 'img/áo thun/áo thun 3/front_73f31a38993c4613b4ab86e2207db9fa_master.webp', 'Áo thun dáng suông oversized cá tính, mặt lưng in chuyển nhiệt bền màu sau nhiều lần giặt.', 1),
  (4,  1, 'AS-TSH-004', 'Áo Thun Essential Heavyweight', 'Unisex', 450000,  NULL,   40, 'S,M,L,XL', '#EEEAE2,#827769', 'img/áo thun/áo thun 4/front_da3df6e68fc24a04897a1814ffd532a1_master.webp', 'Áo thun cơ bản vải cotton Supima mềm mịn, giữ phom vai đứng và cổ áo bo gân chắc chắn.', 0),
  (5,  1, 'AS-TSH-005', 'Áo Thun Washed Street',         'Unisex', 580000,  NULL,   18, 'S,M,L,XL', '#252525,#5B5048', 'img/áo thun/áo thun 5/front_befc7fe9700a433caf71fe125c9721a7_master.webp', 'Áo thun xử lý wash vintage tạo hiệu ứng màu tự nhiên, dễ phối cùng quần jeans hoặc cargo.', 1),

  -- 5 Quần
  (6,  2, 'AS-PNT-001', 'Quần Jeans Straight Raw',       'Unisex', 980000,  1150000, 20, 'S,M,L,XL', '#171717,#827769', 'img/quần/quần 1/front_060b0fbdc32e48699c85acef3c22e6a1_master.webp', 'Quần jeans ống suông thẳng chất liệu denim 13oz đứng phom, phù hợp nhiều dáng người.', 1),
  (7,  2, 'AS-PNT-002', 'Quần Baggy Denim Vintage',      'Unisex', 1050000, NULL,    16, 'S,M,L,XL', '#827769,#171717', 'img/quần/quần 2/front_e3f240f6c13743eeae156cb43af16456_master.webp', 'Quần denim dáng baggy rộng thoải mái, xử lý wash bụi nhẹ mang đậm chất streetwear.', 1),
  (8,  2, 'AS-PNT-003', 'Quần Cargo Pocket Relaxed',     'Unisex', 1120000, NULL,    14, 'S,M,L,XL', '#252525,#C2B7A3', 'img/quần/quần 3/front_eaacea99ee6d4843b1882b3cee95a7fe_master.webp', 'Quần túi hộp nhiều ngăn tiện dụng trên nền vải kaki twill bền bỉ, dây rút gấu quần linh hoạt.', 0),
  (9,  2, 'AS-PNT-004', 'Quần Tây Wide Pleated',        'Unisex', 1190000, 1390000, 24, 'S,M,L,XL', '#171717,#D7D0C6', 'img/quần/quần 4/front_0104b16cc51348e593b57917d885c4d9_master.webp', 'Quần âu xếp ly đôi cạp cao, ống rộng rủ thanh lịch dễ kết hợp cùng áo sơ mi hoặc áo thun.', 1),
  (10, 2, 'AS-PNT-005', 'Quần Short Nỉ Studio',          'Unisex', 590000,  NULL,    30, 'S,M,L,XL', '#D7D0C6,#171717', 'img/quần/quần 5/01_39293d48b1934d37947b0caf0d38ab47_master.jpg', 'Quần short vải nỉ French Terry thoáng mát, cạp chun co giãn êm ái cho hoạt động hằng ngày.', 0),

  -- 3 Áo khoác
  (11, 3, 'AS-JKT-001', 'Áo Khoác Varsity Wool',         'Unisex', 1890000, 2200000, 12, 'S,M,L,XL', '#171717,#EEEAE2', 'img/áo khoác/áo khoác 1/front_555042990a934882808b79d77a98d01d_master.webp', 'Áo khoác varsity thân dạ dày dặn kết hợp tay phối da cao cấp, bo gân sọc cổ điển.', 1),
  (12, 3, 'AS-JKT-002', 'Áo Khoác Zip Hoodie Boxy',      'Unisex', 1250000, NULL,    19, 'S,M,L,XL', '#252525,#827769', 'img/áo khoác/áo khoác 2/front_f102a552a7b646e281dadba34f473ad5_master.webp', 'Áo khoác nỉ có mũ khóa kéo kim loại hai chiều, phom boxy hiện đại giữ ấm tốt.', 0),
  (13, 3, 'AS-JKT-003', 'Áo Khoác Gió Technical',        'Unisex', 1450000, 1750000, 15, 'S,M,L,XL', '#171717,#C2B7A3', 'img/áo khoác/áo khoác 3/front_7303242956cf4274960b4f662e25d8d2_master.webp', 'Áo khoác gió 2 lớp chống thấm nhẹ, cản gió hiệu quả với đường cắt kỹ thuật tối giản.', 0),

  -- 1 Mũ
  (14, 4, 'AS-CAP-001', 'Mũ Lưỡi Trai Signature Cap',    'Unisex', 350000,  NULL,    45, 'S,M,L,XL', '#171717,#D7D0C6', 'img/mũ/front_7c4afc46bd534bf4b4b5a81354de2428_master.webp', 'Mũ lưỡi trai cotton twill thêu logo nổi tinh tế phía trước, khóa điều chỉnh kim loại phía sau.', 1);

-- 4. Đơn hàng mẫu (tham chiếu đúng sản phẩm mới)
INSERT INTO don_hang (id, ma_don, nguoi_dung_id, ho_ten, sdt, dia_chi, tinh_thanh, ghi_chu, phuong_thuc, trang_thai, tong_tien, ngay_dat) VALUES
  (1, 'AURA-100048', 2, 'Nguyễn Thị Lan', '0905123456', '123 Lê Duẩn, Hải Châu', 'Đà Nẵng', 'Giao giờ hành chính', 'COD', 'Processing', 1890000, '2026-12-01 10:24:00'),
  (2, 'AURA-100047', 3, 'Trần Văn An',    '0914654321', '459 Tôn Đức Thắng, Liên Chiểu', 'Đà Nẵng', NULL, 'BANK_TRANSFER', 'Shipped', 1470000, '2026-12-02 15:10:00');

INSERT INTO chi_tiet_don (don_hang_id, san_pham_id, kich_co, mau_sac, so_luong, don_gia) VALUES
  (1, 11, 'M', '#171717', 1, 1890000),
  (2, 1,  'M', '#171717', 1, 490000),
  (2, 6,  'L', '#171717', 1, 980000);

-- 5. Liên hệ mẫu
INSERT INTO lien_he (ho_ten, email, sdt, noi_dung, anh, ngay_gui) VALUES
  ('Phạm Minh Thư', 'thu.pham@example.com', '0935111222', 'Cho mình hỏi mẫu Áo Khoác Varsity Wool size M còn hàng ở Đà Nẵng không ạ?', NULL, '2026-12-03 09:15:00');
