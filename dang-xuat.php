<?php
// dang-xuat.php — Chỉ nhận POST kèm mã CSRF để đăng xuất an toàn (GET trả 405)
require __DIR__ . '/inc/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

dangXuat();
header('Location: index.php');
exit;
