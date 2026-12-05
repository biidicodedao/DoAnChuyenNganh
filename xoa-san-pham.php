<?php
// xoa-san-pham.php — Xóa sản phẩm: chỉ nhận POST kèm CSRF, kiểm tra quyền quan_tri, bắt lỗi FK 1451 (GET trả 405)
require __DIR__ . '/inc/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

yeuCauQuyen('quan_tri');

$id = filter_var(chuoi($_POST['id'] ?? ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    $_SESSION['flash'] = 'Mã sản phẩm không hợp lệ.';
    header('Location: quan-tri.php');
    exit;
}

try {
    $st = db()->prepare('DELETE FROM san_pham WHERE id = ?');
    $st->execute([$id]);
    $_SESSION['flash'] = $st->rowCount() > 0
        ? "Đã xóa sản phẩm #$id."
        : "Không tìm thấy sản phẩm #$id.";
} catch (PDOException $e) {
    if (($e->errorInfo[1] ?? 0) === 1451) {
        $_SESSION['flash'] = "Không thể xóa sản phẩm #$id vì đã có trong đơn hàng của khách.";
    } else {
        throw $e;
    }
}

header('Location: quan-tri.php');
exit;
