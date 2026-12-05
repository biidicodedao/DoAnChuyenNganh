<?php
// inc/xac-thuc.php — Quản lý đăng nhập, phân quyền theo vai trò, chống đoán mật khẩu

function nguoiDung(): ?array
{
    static $daDoc = false;
    static $nd    = null;

    if ($daDoc) {
        return $nd;
    }
    $daDoc = true;

    $uid = $_SESSION['uid'] ?? null;
    if (!is_int($uid) && !ctype_digit((string) $uid)) {
        return null;
    }

    $st = db()->prepare('SELECT id, email, ho_ten, vai_tro FROM nguoi_dung WHERE id = ?');
    $st->execute([(int) $uid]);
    $row = $st->fetch();
    $nd  = $row ?: null;
    return $nd;
}

function yeuCauDangNhap(): array
{
    $nd = nguoiDung();
    if ($nd === null) {
        $goc = $GLOBALS['goc'] ?? '';
        header('Location: ' . $goc . 'dang-nhap.php');
        exit;
    }
    return $nd;
}

function yeuCauQuyen(string $vaiTro): array
{
    $nd = yeuCauDangNhap();
    if ($nd['vai_tro'] !== $vaiTro) {
        ghiLogBaoMat('cam_truy_cap', ['trang' => $_SERVER['REQUEST_URI'] ?? '']);
        http_response_code(403);
        require __DIR__ . '/../403.php';
        exit;
    }
    return $nd;
}

function dangNhap(int $uid): void
{
    session_regenerate_id(true);
    $_SESSION['uid']       = $uid;
    $_SESSION['hoat_dong'] = time();
}

function dangXuat(): void
{
    $_SESSION = [];
    setcookie(session_name(), '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_destroy();
}

// Chương 7: Chống đoán mật khẩu — đếm số lần sai trong 15 phút gần nhất
function soLanSai(string $email): int
{
    $st = db()->prepare(
        'SELECT COUNT(*) FROM dang_nhap_sai
         WHERE email = ? AND thoi_gian > NOW() - INTERVAL 15 MINUTE'
    );
    $st->execute([$email]);
    return (int) $st->fetchColumn();
}

function ghiLanSai(string $email): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '-';
    $st = db()->prepare('INSERT INTO dang_nhap_sai (email, ip) VALUES (?, ?)');
    $st->execute([$email, $ip]);
    ghiLogBaoMat('dang_nhap_sai', ['email' => $email]);
}
