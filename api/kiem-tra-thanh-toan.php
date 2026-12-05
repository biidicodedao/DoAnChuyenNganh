<?php
// api/kiem-tra-thanh-toan.php — Trả về trạng thái thanh toán hiện tại của đơn hàng thuộc người dùng đang đăng nhập
require __DIR__ . '/../inc/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    traJson(['loi' => 'Phương thức không được hỗ trợ'], 405);
}

$nd = nguoiDungHienTai();
if ($nd === null) {
    traJson(['loi' => 'Chưa đăng nhập'], 401);
}

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    traJson(['loi' => 'Mã đơn hàng không hợp lệ'], 422);
}

$st = db()->prepare('SELECT id, ma_don, phuong_thuc, trang_thai FROM don_hang WHERE id = ? AND nguoi_dung_id = ?');
$st->execute([$id, (int) $nd['id']]);
$don = $st->fetch();

if ($don === false) {
    traJson(['loi' => 'Không tìm thấy đơn hàng'], 404);
}

$daThanhToan = $don['phuong_thuc'] === 'BANK_TRANSFER'
    && in_array($don['trang_thai'], ['Processing', 'Shipped'], true);

traJson([
    'id'            => (int) $don['id'],
    'ma_don'        => $don['ma_don'],
    'trang_thai'    => $don['trang_thai'],
    'da_thanh_toan' => $daThanhToan,
]);
