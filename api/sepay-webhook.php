<?php
// api/sepay-webhook.php — Endpoint nhận Webhook biến động số dư từ SePay
const BO_QUA_CSRF = true;
require __DIR__ . '/../inc/config.php';
require __DIR__ . '/../inc/sepay.php';

set_exception_handler(function (Throwable $e): void {
    error_log('[SePay Webhook] ' . $e);
    traJson(['success' => false, 'message' => 'Lỗi máy chủ'], 500);
});

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    traJson(['success' => false, 'message' => 'Method Not Allowed'], 405);
}

$expectedKey = $_ENV['SEPAY_API_KEY'] ?? (getenv('SEPAY_API_KEY') ?: '');
if (!xacThucWebhookSepay((string) $expectedKey, $_SERVER)) {
    ghiLogBaoMat('sepay_sai_api_key', ['ip' => $_SERVER['REMOTE_ADDR'] ?? '']);
    traJson(['success' => false, 'message' => 'Unauthorized'], 401);
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    traJson(['success' => false, 'message' => 'Invalid JSON'], 400);
}

$ketQua = xuLyWebhookSepay(db(), $data);
traJson($ketQua, 200);
