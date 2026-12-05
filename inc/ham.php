<?php
// inc/ham.php — Các hàm tiện ích dùng chung: thoát HTML (e), lọc chuỗi, định dạng tiền, JSON, log bảo mật, upload ảnh

function e(?string $giaTri): string
{
    return htmlspecialchars((string) $giaTri, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Chống tham số dạng mảng (?q[]=ao → '')
function chuoi(mixed $v): string
{
    return is_string($v) ? $v : '';
}

function vnd(int|float $tien): string
{
    return number_format((float) $tien, 0, ',', '.') . '₫';
}

function lopMau(string $hex): string
{
    return match (strtoupper(trim($hex))) {
        '#D7D0C6', '#DAD4CA' => 'swatch-stone',
        '#C2B7A3', '#B5A999' => 'swatch-oat',
        '#EEEAE2', '#E9E7E1', '#E6E1D8' => 'swatch-ecru',
        '#827769', '#8C8175', '#867A6E' => 'swatch-taupe',
        '#5B5048' => 'swatch-brown',
        default => 'swatch-dark',
    };
}

function tenMau(string $hex): string
{
    return match (strtoupper(trim($hex))) {
        '#D7D0C6', '#DAD4CA' => 'Warm Stone',
        '#C2B7A3', '#B5A999' => 'Oatmeal',
        '#EEEAE2', '#E9E7E1', '#E6E1D8' => 'White',
        '#827769', '#8C8175', '#867A6E' => 'Taupe',
        '#5B5048' => 'Earthy Brown',
        default => 'Black',
    };
}

function vietQrInfo(): array
{
    return [
        'bank'    => $_ENV['VIETQR_BANK'] ?? getenv('VIETQR_BANK') ?: 'TPB',
        'account' => $_ENV['VIETQR_ACCOUNT'] ?? getenv('VIETQR_ACCOUNT') ?: '13012062204',
        'name'    => $_ENV['VIETQR_NAME'] ?? getenv('VIETQR_NAME') ?: 'DINH TRINH NGOC HUNG',
    ];
}

function vietQrUrl(int $soTien, string $noiDung): string
{
    $info = vietQrInfo();
    $bank = rawurlencode($info['bank']);
    $acc  = rawurlencode($info['account']);
    $query = http_build_query([
        'amount'      => max(1000, $soTien),
        'addInfo'     => $noiDung,
        'accountName' => $info['name'],
    ]);
    return "https://img.vietqr.io/image/{$bank}-{$acc}-compact2.png?{$query}";
}

function traJson(mixed $duLieu, int $ma = 200): never
{
    http_response_code($ma);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($duLieu, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Ghi 1 sự kiện bảo mật vào logs/bao-mat.log (không ghi mật khẩu, mã phiên, mã CSRF)
function ghiLogBaoMat(string $suKien, array $chiTiet = []): void
{
    $chiTiet += [
        'ip'  => $_SERVER['REMOTE_ADDR'] ?? '-',
        'uid' => $_SESSION['uid'] ?? null,
    ];
    $json = json_encode($chiTiet, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $dong = date('Y-m-d H:i:s') . " $suKien $json";
    error_log($dong . PHP_EOL, 3, __DIR__ . '/../logs/bao-mat.log');
}

// Kiểm tra và lưu ảnh tải lên an toàn bằng finfo (chỉ nhận JPG, PNG, WebP <= 2MB)
function taiAnhAnToan(array $file, string $thuMucDich): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, 'Tải tệp lên thất bại, vui lòng thử lại'];
    }
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        return [null, 'Ảnh không được vượt quá 2 MB'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $choPhep = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($choPhep[$mime])) {
        return [null, 'Chỉ chấp nhận ảnh định dạng JPG, PNG hoặc WebP'];
    }

    if (!is_dir($thuMucDich)) {
        mkdir($thuMucDich, 0755, true);
    }
    $tenTep = bin2hex(random_bytes(16)) . '.' . $choPhep[$mime];
    $dich   = rtrim($thuMucDich, '/\\') . DIRECTORY_SEPARATOR . $tenTep;
    if (!move_uploaded_file($file['tmp_name'], $dich)) {
        return [null, 'Không thể lưu ảnh vào máy chủ'];
    }
    return [$tenTep, null];
}

function nhanTrangThaiDon(string $trangThai, string $phuongThuc = ''): string
{
    return match ($trangThai) {
        'Pending'    => $phuongThuc === 'BANK_TRANSFER' ? 'Chờ thanh toán' : 'Chờ xác nhận',
        'Processing' => $phuongThuc === 'BANK_TRANSFER' ? 'Đã thanh toán · Đang xử lý' : 'Đang xử lý',
        'Shipped'    => 'Đã giao hàng',
        'Cancelled'  => 'Đã hủy',
        default      => $trangThai,
    };
}

function nhanPhuongThucThanhToan(string $phuongThuc): string
{
    return match ($phuongThuc) {
        'COD'           => 'Thanh toán khi nhận hàng (COD)',
        'BANK_TRANSFER' => 'Chuyển khoản ngân hàng (VietQR)',
        default         => $phuongThuc,
    };
}
