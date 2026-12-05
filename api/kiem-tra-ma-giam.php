<?php
// api/kiem-tra-ma-giam.php — Kiểm tra mã giảm giá theo tổng tiền giỏ hàng hiện tại (POST JSON + CSRF)
require __DIR__ . '/../inc/config.php';
require __DIR__ . '/../inc/ma-giam-gia.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    traJson(['loi' => 'Phương thức không được hỗ trợ'], 405);
}

$nd = nguoiDung();
if ($nd === null) {
    traJson(['loi' => 'Vui lòng đăng nhập để áp dụng mã giảm giá'], 401);
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
$ma   = is_array($data) ? chuoi($data['ma'] ?? '') : '';

$kho  = new App\Data\KhoSanPham(db());
$gio  = new App\Services\GioHang();
$tong = $gio->tongTien($kho);

if ($tong <= 0) {
    traJson(['loi' => 'Giỏ hàng đang trống'], 422);
}

try {
    $kq = kiemTraMaGiamGia(db(), $ma, $tong, false);
    traJson([
        'ok'            => true,
        'ma'            => $kq['coupon']['ma'],
        'so_tien_giam'  => $kq['so_tien_giam'],
        'tong_sau_giam' => $kq['tong_sau_giam'],
    ]);
} catch (RuntimeException $e) {
    traJson(['loi' => $e->getMessage()], 422);
}
