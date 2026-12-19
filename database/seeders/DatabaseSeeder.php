<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('danh_muc')->insertOrIgnore([
            ['id' => 1, 'ten' => 'Áo thun',  'slug' => 'ao-thun'],
            ['id' => 2, 'ten' => 'Quần',     'slug' => 'quan'],
            ['id' => 3, 'ten' => 'Áo khoác', 'slug' => 'ao-khoac'],
            ['id' => 4, 'ten' => 'Mũ',       'slug' => 'mu'],
        ]);

        $pw = Hash::make('matkhau123');
        $now = now();
        DB::table('nguoi_dung')->insertOrIgnore([
            ['id' => 1, 'email' => 'admin@aurastudio.vn', 'ho_ten' => 'Quản trị viên AURA', 'mat_khau' => $pw, 'vai_tro' => 'quan_tri', 'email_xac_thuc_luc' => $now],
            ['id' => 2, 'email' => 'lan@aurastudio.vn',   'ho_ten' => 'Nguyễn Thị Lan',     'mat_khau' => $pw, 'vai_tro' => 'khach_hang', 'email_xac_thuc_luc' => $now],
            ['id' => 3, 'email' => 'an@aurastudio.vn',    'ho_ten' => 'Trần Văn An',        'mat_khau' => $pw, 'vai_tro' => 'khach_hang', 'email_xac_thuc_luc' => $now],
        ]);

        DB::table('san_pham')->insertOrIgnore([
            ['id' => 1,  'danh_muc_id' => 1, 'sku' => 'AS-TSH-001', 'ten' => 'Áo Thun Boxy Studio',          'gioi_tinh' => 'Unisex', 'gia' => 490000,  'gia_goc' => 590000,  'ton_kho' => 35, 'kich_co' => 'S,M,L,XL', 'mau_sac' => '#171717,#EEEAE2', 'anh' => 'img/áo thun/áo thun 1/front_9e34be4fb1dd41f49b2c2515f72eeab6_master.webp', 'mo_ta' => 'Áo thun phom boxy rộng rãi chất liệu cotton 260gsm dày dặn, đường may tỉ mỉ và hình in sắc nét.', 'noi_bat' => 1],
            ['id' => 2,  'danh_muc_id' => 1, 'sku' => 'AS-TSH-002', 'ten' => 'Áo Thun Graphic Minimal',       'gioi_tinh' => 'Unisex', 'gia' => 520000,  'gia_goc' => null,    'ton_kho' => 28, 'kich_co' => 'S,M,L,XL', 'mau_sac' => '#EEEAE2,#171717', 'anh' => 'img/áo thun/áo thun 2/front_ac368d9bfb084c77a4f9aa679e7ef60b_master.webp', 'mo_ta' => 'Áo thun cổ tròn phong cách tối giản với họa tiết graphic hiện đại, thấm hút mồ hôi tốt.', 'noi_bat' => 1],
            ['id' => 3,  'danh_muc_id' => 1, 'sku' => 'AS-TSH-003', 'ten' => 'Áo Thun Oversized Print',       'gioi_tinh' => 'Unisex', 'gia' => 550000,  'gia_goc' => 650000,  'ton_kho' => 22, 'kich_co' => 'S,M,L,XL', 'mau_sac' => '#171717,#D7D0C6', 'anh' => 'img/áo thun/áo thun 3/front_73f31a38993c4613b4ab86e2207db9fa_master.webp', 'mo_ta' => 'Áo thun dáng suông oversized cá tính, mặt lưng in chuyển nhiệt bền màu sau nhiều lần giặt.', 'noi_bat' => 1],
            ['id' => 4,  'danh_muc_id' => 1, 'sku' => 'AS-TSH-004', 'ten' => 'Áo Thun Essential Heavyweight', 'gioi_tinh' => 'Unisex', 'gia' => 450000,  'gia_goc' => null,    'ton_kho' => 40, 'kich_co' => 'S,M,L,XL', 'mau_sac' => '#EEEAE2,#827769', 'anh' => 'img/áo thun/áo thun 4/front_da3df6e68fc24a04897a1814ffd532a1_master.webp', 'mo_ta' => 'Áo thun cơ bản vải cotton Supima mềm mịn, giữ phom vai đứng và cổ áo bo gân chắc chắn.', 'noi_bat' => 0],
            ['id' => 5,  'danh_muc_id' => 1, 'sku' => 'AS-TSH-005', 'ten' => 'Áo Thun Washed Street',         'gioi_tinh' => 'Unisex', 'gia' => 580000,  'gia_goc' => null,    'ton_kho' => 18, 'kich_co' => 'S,M,L,XL', 'mau_sac' => '#252525,#5B5048', 'anh' => 'img/áo thun/áo thun 5/front_befc7fe9700a433caf71fe125c9721a7_master.webp', 'mo_ta' => 'Áo thun xử lý wash vintage tạo hiệu ứng màu tự nhiên, dễ phối cùng quần jeans hoặc cargo.', 'noi_bat' => 1],
            ['id' => 6,  'danh_muc_id' => 2, 'sku' => 'AS-PNT-001', 'ten' => 'Quần Jeans Straight Raw',       'gioi_tinh' => 'Unisex', 'gia' => 980000,  'gia_goc' => 1150000, 'ton_kho' => 20, 'kich_co' => 'S,M,L,XL', 'mau_sac' => '#171717,#827769', 'anh' => 'img/quần/quần 1/front_060b0fbdc32e48699c85acef3c22e6a1_master.webp', 'mo_ta' => 'Quần jeans ống suông thẳng chất liệu denim 13oz đứng phom, phù hợp nhiều dáng người.', 'noi_bat' => 1],
            ['id' => 7,  'danh_muc_id' => 2, 'sku' => 'AS-PNT-002', 'ten' => 'Quần Baggy Denim Vintage',      'gioi_tinh' => 'Unisex', 'gia' => 1050000, 'gia_goc' => null,    'ton_kho' => 16, 'kich_co' => 'S,M,L,XL', 'mau_sac' => '#827769,#171717', 'anh' => 'img/quần/quần 2/front_e3f240f6c13743eeae156cb43af16456_master.webp', 'mo_ta' => 'Quần denim dáng baggy rộng thoải mái, xử lý wash bụi nhẹ mang đậm chất streetwear.', 'noi_bat' => 1],
            ['id' => 8,  'danh_muc_id' => 2, 'sku' => 'AS-PNT-003', 'ten' => 'Quần Cargo Pocket Relaxed',     'gioi_tinh' => 'Unisex', 'gia' => 1120000, 'gia_goc' => null,    'ton_kho' => 14, 'kich_co' => 'S,M,L,XL', 'mau_sac' => '#252525,#C2B7A3', 'anh' => 'img/quần/quần 3/front_eaacea99ee6d4843b1882b3cee95a7fe_master.webp', 'mo_ta' => 'Quần túi hộp nhiều ngăn tiện dụng trên nền vải kaki twill bền bỉ, dây rút gấu quần linh hoạt.', 'noi_bat' => 0],
            ['id' => 9,  'danh_muc_id' => 2, 'sku' => 'AS-PNT-004', 'ten' => 'Quần Tây Wide Pleated',        'gioi_tinh' => 'Unisex', 'gia' => 1190000, 'gia_goc' => 1390000, 'ton_kho' => 24, 'kich_co' => 'S,M,L,XL', 'mau_sac' => '#171717,#D7D0C6', 'anh' => 'img/quần/quần 4/front_0104b16cc51348e593b57917d885c4d9_master.webp', 'mo_ta' => 'Quần âu xếp ly đôi cạp cao, ống rộng rủ thanh lịch dễ kết hợp cùng áo sơ mi hoặc áo thun.', 'noi_bat' => 1],
            ['id' => 10, 'danh_muc_id' => 2, 'sku' => 'AS-PNT-005', 'ten' => 'Quần Short Nỉ Studio',          'gioi_tinh' => 'Unisex', 'gia' => 590000,  'gia_goc' => null,    'ton_kho' => 30, 'kich_co' => 'S,M,L,XL', 'mau_sac' => '#D7D0C6,#171717', 'anh' => 'img/quần/quần 5/01_39293d48b1934d37947b0caf0d38ab47_master.jpg', 'mo_ta' => 'Quần short vải nỉ French Terry thoáng mát, cạp chun co giãn êm ái cho hoạt động hằng ngày.', 'noi_bat' => 0],
            ['id' => 11, 'danh_muc_id' => 3, 'sku' => 'AS-JKT-001', 'ten' => 'Áo Khoác Varsity Wool',         'gioi_tinh' => 'Unisex', 'gia' => 1890000, 'gia_goc' => 2200000, 'ton_kho' => 12, 'kich_co' => 'S,M,L,XL', 'mau_sac' => '#171717,#EEEAE2', 'anh' => 'img/áo khoác/áo khoác 1/front_555042990a934882808b79d77a98d01d_master.webp', 'mo_ta' => 'Áo khoác varsity thân dạ dày dặn kết hợp tay phối da cao cấp, bo gân sọc cổ điển.', 'noi_bat' => 1],
            ['id' => 12, 'danh_muc_id' => 3, 'sku' => 'AS-JKT-002', 'ten' => 'Áo Khoác Zip Hoodie Boxy',      'gioi_tinh' => 'Unisex', 'gia' => 1250000, 'gia_goc' => null,    'ton_kho' => 19, 'kich_co' => 'S,M,L,XL', 'mau_sac' => '#252525,#827769', 'anh' => 'img/áo khoác/áo khoác 2/front_f102a552a7b646e281dadba34f473ad5_master.webp', 'mo_ta' => 'Áo khoác nỉ có mũ khóa kéo kim loại hai chiều, phom boxy hiện đại giữ ấm tốt.', 'noi_bat' => 0],
            ['id' => 13, 'danh_muc_id' => 3, 'sku' => 'AS-JKT-003', 'ten' => 'Áo Khoác Gió Technical',        'gioi_tinh' => 'Unisex', 'gia' => 1450000, 'gia_goc' => 1750000, 'ton_kho' => 15, 'kich_co' => 'S,M,L,XL', 'mau_sac' => '#171717,#C2B7A3', 'anh' => 'img/áo khoác/áo khoác 3/front_7303242956cf4274960b4f662e25d8d2_master.webp', 'mo_ta' => 'Áo khoác gió 2 lớp chống thấm nhẹ, cản gió hiệu quả với đường cắt kỹ thuật tối giản.', 'noi_bat' => 0],
            ['id' => 14, 'danh_muc_id' => 4, 'sku' => 'AS-CAP-001', 'ten' => 'Mũ Lưỡi Trai Signature Cap',    'gioi_tinh' => 'Unisex', 'gia' => 350000,  'gia_goc' => null,    'ton_kho' => 45, 'kich_co' => 'S,M,L,XL', 'mau_sac' => '#171717,#D7D0C6', 'anh' => 'img/mũ/front_7c4afc46bd534bf4b4b5a81354de2428_master.webp', 'mo_ta' => 'Mũ lưỡi trai cotton twill thêu logo nổi tinh tế phía trước, khóa điều chỉnh kim loại phía sau.', 'noi_bat' => 1],
        ]);

        DB::table('don_hang')->insertOrIgnore([
            ['id' => 1, 'ma_don' => 'AURA-100048', 'nguoi_dung_id' => 2, 'ho_ten' => 'Nguyễn Thị Lan', 'sdt' => '0905123456', 'dia_chi' => '123 Lê Duẩn, Hải Châu', 'tinh_thanh' => 'Đà Nẵng', 'ghi_chu' => 'Giao giờ hành chính', 'phuong_thuc' => 'COD', 'trang_thai' => 'Processing', 'ma_giam_gia' => null, 'so_tien_giam' => 0, 'tong_tien' => 1890000, 'ngay_dat' => '2026-12-01 10:24:00'],
            ['id' => 2, 'ma_don' => 'AURA-100047', 'nguoi_dung_id' => 3, 'ho_ten' => 'Trần Văn An',    'sdt' => '0914654321', 'dia_chi' => '459 Tôn Đức Thắng, Liên Chiểu', 'tinh_thanh' => 'Đà Nẵng', 'ghi_chu' => null, 'phuong_thuc' => 'BANK_TRANSFER', 'trang_thai' => 'Shipped', 'ma_giam_gia' => null, 'so_tien_giam' => 0, 'tong_tien' => 1470000, 'ngay_dat' => '2026-12-02 15:10:00'],
        ]);

        DB::table('chi_tiet_don')->insertOrIgnore([
            ['don_hang_id' => 1, 'san_pham_id' => 11, 'kich_co' => 'M', 'mau_sac' => '#171717', 'so_luong' => 1, 'don_gia' => 1890000],
            ['don_hang_id' => 2, 'san_pham_id' => 1,  'kich_co' => 'M', 'mau_sac' => '#171717', 'so_luong' => 1, 'don_gia' => 490000],
            ['don_hang_id' => 2, 'san_pham_id' => 6,  'kich_co' => 'L', 'mau_sac' => '#171717', 'so_luong' => 1, 'don_gia' => 980000],
        ]);

        DB::table('lien_he')->insertOrIgnore([
            ['ho_ten' => 'Phạm Minh Thư', 'email' => 'thu.pham@example.com', 'sdt' => '0935111222', 'noi_dung' => 'Cho mình hỏi mẫu Áo Khoác Varsity Wool size M còn hàng ở Đà Nẵng không ạ?', 'anh' => null, 'ngay_gui' => '2026-12-03 09:15:00'],
        ]);
    }
}
