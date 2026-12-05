<?php
// inc/kiem-tra.php — Hàm kiểm tra dữ liệu sản phẩm dùng chung cho them-san-pham.php và sua-san-pham.php

function kiemTraSanPham(array $vao, array $idDanhMuc): array
{
    $gioiTinhHopLe = ['Women', 'Men', 'Unisex'];
    $gioiTinh = chuoi($vao['gioi_tinh'] ?? 'Women');
    if (!in_array($gioiTinh, $gioiTinhHopLe, true)) {
        $gioiTinh = '';
    }

    $du = [
        'ten'         => trim(chuoi($vao['ten'] ?? '')),
        'sku'         => strtoupper(trim(chuoi($vao['sku'] ?? ''))),
        'gioi_tinh'   => $gioiTinh,
        'gia'         => filter_var($vao['gia'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1000]]),
        'ton_kho'     => filter_var($vao['ton_kho'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 9999]]),
        'danh_muc_id' => filter_var($vao['danh_muc_id'] ?? '', FILTER_VALIDATE_INT),
        'kich_co'     => trim(chuoi($vao['kich_co'] ?? 'S,M,L,XL')),
        'mau_sac'     => trim(chuoi($vao['mau_sac'] ?? '#171717,#D7D0C6')),
        'mo_ta'       => trim(chuoi($vao['mo_ta'] ?? '')),
    ];

    $loi = [];
    $lenTen = mb_strlen($du['ten']);
    if ($lenTen < 2 || $lenTen > 200) {
        $loi['ten'] = 'Tên sản phẩm phải dài từ 2 – 200 ký tự';
    }
    if ($du['sku'] === '' || mb_strlen($du['sku']) > 40) {
        $loi['sku'] = 'Mã SKU bắt buộc (tối đa 40 ký tự)';
    }
    if ($du['gioi_tinh'] === '') {
        $loi['gioi_tinh'] = 'Giới tính không hợp lệ';
    }
    if ($du['gia'] === false) {
        $loi['gia'] = 'Giá phải là số nguyên từ 1.000₫ trở lên';
    }
    if ($du['ton_kho'] === false) {
        $loi['ton_kho'] = 'Tồn kho phải từ 0 – 9999';
    }
    if (!in_array($du['danh_muc_id'], $idDanhMuc, true)) {
        $loi['danh_muc_id'] = 'Vui lòng chọn một danh mục hợp lệ';
    }
    if (mb_strlen($du['mo_ta']) > 2000) {
        $loi['mo_ta'] = 'Mô tả tối đa 2000 ký tự';
    }

    return [$du, $loi];
}
