<?php
// api/san-pham.php — REST API trả JSON: GET ?q= tìm kiếm hoặc GET ?id= xem chi tiết một sản phẩm
require __DIR__ . '/../inc/config.php';

set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    traJson(['loi' => 'Lỗi máy chủ'], 500);
});

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    traJson(['loi' => 'Phương thức không được hỗ trợ'], 405);
}

$kho = new App\Data\KhoSanPham(db());

if (isset($_GET['id'])) {
    if (!is_string($_GET['id'])) {
        traJson(['loi' => 'Tham số id không hợp lệ'], 400);
    }
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        traJson(['loi' => 'Tham số id phải là số nguyên dương'], 400);
    }
    $sp = $kho->timTheoId($id);
    if ($sp === null) {
        traJson(['loi' => 'Không tìm thấy sản phẩm'], 404);
    }
    traJson(['du_lieu' => $sp]);
}

$q = trim(chuoi($_GET['q'] ?? ''));
$loc = ['q' => $q];
$ds  = $kho->trang($loc, 'moi', 12, 0);
$tong = $kho->dem($loc);

traJson([
    'tong'    => $tong,
    'du_lieu' => $ds,
]);
