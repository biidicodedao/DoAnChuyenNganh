<?php
// api/gio-hang.php — REST API giỏ hàng: GET xem giỏ, POST thêm vào giỏ bằng thân JSON (yêu cầu X-CSRF-Token)
require __DIR__ . '/../inc/config.php';

set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    traJson(['loi' => 'Lỗi máy chủ'], 500);
});

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    traJson(['loi' => 'Phương thức không được hỗ trợ'], 405);
}

$kho = new App\Data\KhoSanPham(db());
$gio = new App\Services\GioHang();

if ($method === 'GET') {
    $mucGio = $gio->tatCa();
    $dsSp   = $kho->timTheoDanhSachId(array_map(fn($m) => (int) $m['san_pham_id'], $mucGio));
    $items  = [];
    foreach ($mucGio as $khoa => $muc) {
        $sp = $dsSp[(int) $muc['san_pham_id']] ?? null;
        if ($sp === null) {
            continue;
        }
        $items[] = [
            'khoa'     => $khoa,
            'san_pham' => $sp,
            'kich_co'  => $muc['kich_co'],
            'mau_sac'  => $muc['mau_sac'],
            'so_luong' => (int) $muc['so_luong'],
        ];
    }
    traJson([
        'so_mon'    => $gio->soMon(),
        'tong_tien' => $gio->tongTien($kho),
        'du_lieu'   => $items,
    ]);
}

// POST: đọc thân JSON từ php://input
$raw  = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    traJson(['loi' => 'Thân yêu cầu phải là JSON hợp lệ'], 400);
}

$id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$sl = filter_var($data['sl'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);

if ($id === false) {
    traJson(['loi' => 'Mã sản phẩm không hợp lệ'], 422);
}
if ($sl === false) {
    traJson(['loi' => 'Số lượng phải là số nguyên từ 1 đến 99'], 422);
}

$sp = $kho->timTheoId($id);
if ($sp === null) {
    traJson(['loi' => 'Không tìm thấy sản phẩm'], 404);
}

$daCoTrongGio = $gio->soLuongSanPham($sp->id);
if ($daCoTrongGio + $sl > $sp->tonKho) {
    $conLai = max(0, $sp->tonKho - $daCoTrongGio);
    traJson(['loi' => "Sản phẩm chỉ còn {$sp->tonKho} món trong kho (đã có {$daCoTrongGio} trong giỏ, thêm tối đa {$conLai})"], 422);
}

$kichCoReq = is_string($data['kich_co'] ?? null) ? $data['kich_co'] : '';
$mauSacReq = is_string($data['mau_sac'] ?? null) ? $data['mau_sac'] : '';
$kichCo = in_array($kichCoReq, $sp->kichCo, true) ? $kichCoReq : ($sp->kichCo[0] ?? 'M');
$mauSac = in_array($mauSacReq, $sp->mauSac, true) ? $mauSacReq : ($sp->mauSac[0] ?? '#171717');

$gio->them($sp->id, $sl, $kichCo, $mauSac);

traJson([
    'thong_bao' => "Đã thêm {$sp->ten} vào giỏ hàng",
    'so_mon'    => $gio->soMon(),
]);
