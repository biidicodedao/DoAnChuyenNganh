<?php
// inc/sepay.php — Xử lý xác thực và đối soát giao dịch Webhook từ SePay

/**
 * Lấy API Key từ header Authorization: Apikey <KEY> (hỗ trợ cả Apache và PHP built-in server).
 */
function layApiKeyTuHeader(array $server = []): string
{
    $src = $server ?: $_SERVER;
    $header = $src['HTTP_AUTHORIZATION']
        ?? $src['REDIRECT_HTTP_AUTHORIZATION']
        ?? '';

    if ($header === '' && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        foreach ($headers as $ten => $giaTri) {
            if (strcasecmp((string) $ten, 'Authorization') === 0) {
                $header = (string) $giaTri;
                break;
            }
        }
    }

    $header = trim((string) $header);
    if (stripos($header, 'Apikey ') === 0) {
        return trim(substr($header, 7));
    }
    return '';
}

/**
 * Kiểm tra chữ ký API Key của SePay theo so sánh hằng thời gian.
 */
function xacThucWebhookSepay(string $expectedKey, array $server = []): bool
{
    if ($expectedKey === '') {
        return false;
    }
    $nhanDuoc = layApiKeyTuHeader($server);
    if ($nhanDuoc === '') {
        return false;
    }
    return hash_equals($expectedKey, $nhanDuoc);
}

/**
 * Tách mã đơn dạng AURA-123456 từ nội dung chuyển khoản (chấp nhận cả AURA123456).
 */
function trichXuatMaDonSepay(string $noiDung): ?string
{
    if (preg_match('/AURA-?(\d{6})/i', $noiDung, $m)) {
        return 'AURA-' . $m[1];
    }
    return null;
}

/**
 * Xử lý dữ liệu JSON từ Webhook SePay: ghi log giao dịch và tự động chuyển đơn sang Processing nếu hợp lệ.
 */
function xuLyWebhookSepay(PDO $pdo, array $payload): array
{
    if (($payload['transferType'] ?? '') !== 'in') {
        return ['success' => true, 'bo_qua' => 'chi_nhan_tien_vao'];
    }

    $sepayId = (int) ($payload['id'] ?? 0);
    $soTien  = (int) ($payload['transferAmount'] ?? 0);
    $noiDung = (string) ($payload['content'] ?? '');

    if ($sepayId <= 0 || $soTien <= 0) {
        return ['success' => true, 'bo_qua' => 'du_lieu_khong_hop_le'];
    }

    $maDon = trichXuatMaDonSepay($noiDung);
    if ($maDon === null) {
        return ['success' => true, 'bo_qua' => 'khong_tim_thay_ma_don'];
    }

    $pdo->beginTransaction();
    try {
        // Chống xử lý trùng nếu SePay gửi lại cùng một giao dịch
        $stCheck = $pdo->prepare('SELECT id FROM giao_dich_sepay WHERE sepay_id = ? LIMIT 1');
        $stCheck->execute([$sepayId]);
        if ($stCheck->fetch() !== false) {
            $pdo->commit();
            return ['success' => true, 'da_xu_ly' => true, 'ma_don' => $maDon];
        }

        $stDon = $pdo->prepare(
            'SELECT id, ma_don, phuong_thuc, trang_thai, tong_tien
             FROM don_hang
             WHERE ma_don = ?
             FOR UPDATE'
        );
        $stDon->execute([$maDon]);
        $don = $stDon->fetch();

        $donHangId = $don !== false ? (int) $don['id'] : null;

        $stLog = $pdo->prepare(
            'INSERT INTO giao_dich_sepay
                (sepay_id, don_hang_id, ma_don, cong_thanh_toan, so_tien, noi_dung, ma_tham_chieu, ngay_giao_dich)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stLog->execute([
            $sepayId,
            $donHangId,
            $maDon,
            substr((string) ($payload['gateway'] ?? ''), 0, 50) ?: null,
            $soTien,
            $noiDung,
            substr((string) ($payload['referenceCode'] ?? ''), 0, 100) ?: null,
            !empty($payload['transactionDate']) ? (string) $payload['transactionDate'] : null,
        ]);

        $capNhat = false;
        if (
            $don !== false
            && $don['phuong_thuc'] === 'BANK_TRANSFER'
            && $don['trang_thai'] === 'Pending'
            && $soTien >= (int) $don['tong_tien']
        ) {
            $stUp = $pdo->prepare(
                "UPDATE don_hang SET trang_thai = 'Processing' WHERE id = ? AND trang_thai = 'Pending'"
            );
            $stUp->execute([$donHangId]);
            $capNhat = $stUp->rowCount() === 1;
        }

        $pdo->commit();
        return [
            'success'  => true,
            'ma_don'   => $maDon,
            'cap_nhat' => $capNhat,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
