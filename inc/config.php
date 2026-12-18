<?php
// inc/config.php — Nạp đầu tiên ở mọi trang: Composer autoload, .env, bảo mật header, session, CSRF và log lỗi

require_once __DIR__ . '/../vendor/autoload.php';

$env = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$env->safeLoad();

$appDebug = $_ENV['APP_DEBUG'] ?? getenv('APP_DEBUG') ?: '';
define('DEBUG', $appDebug === 'true');

error_reporting(E_ALL);
ini_set('display_errors', DEBUG ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../logs/php-error.log');

require_once __DIR__ . '/ham.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/xac-thuc.php';
require_once __DIR__ . '/csrf.php';

// Header bảo mật gửi kèm mọi trang (CSP không dùng unsafe-inline)
header(
    "Content-Security-Policy: default-src 'self'; "
    . "style-src 'self' https://fonts.googleapis.com; "
    . "font-src 'self' https://fonts.gstatic.com; "
    . "img-src 'self' data: https://images.unsplash.com https://img.vietqr.io; "
    . "script-src 'self'; "
    . "connect-src 'self' https://provinces.open-api.vn; "
    . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'"
);
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header_remove('X-Powered-By');
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

if ($isHttps) {
    header('Strict-Transport-Security: max-age=31536000');
}

// Cookie phiên an toàn — đặt TRƯỚC session_start()
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'secure'   => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// Hết hạn phiên sau 30 phút không hoạt động
if (time() - ($_SESSION['hoat_dong'] ?? time()) > 30 * 60) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['hoat_dong'] = time();

// Kiểm tra mã CSRF tập trung cho mọi request POST (trừ webhook bên ngoài có xác thực riêng)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !defined('BO_QUA_CSRF') && !csrfHopLe()) {
    ghiLogBaoMat('csrf_sai', ['trang' => $_SERVER['REQUEST_URI'] ?? '']);
    $loi = 'Phiên làm việc đã hết hạn hoặc mã bảo mật không hợp lệ, hãy tải lại trang rồi gửi lại.';
    if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'json') || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        traJson(['loi' => $loi], 403);
    }
    http_response_code(403);
    $thongBaoLoi403 = $loi;
    require __DIR__ . '/../403.php';
    exit;
}

// Xử lý ngoại lệ tập trung
set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    $isApi = str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
        || str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'json');
    if ($isApi) {
        traJson(['loi' => DEBUG ? $e->getMessage() : 'Lỗi máy chủ'], 500);
    }
    http_response_code(500);
    if (DEBUG) {
        echo '<pre>' . e((string) $e) . '</pre>';
    } else {
        require __DIR__ . '/../500.php';
    }
});
