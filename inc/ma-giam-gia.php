<?php
// inc/ma-giam-gia.php — Kiểm tra, tính toán và tiêu thụ mã giảm giá dùng 1 lần

function chuanHoaMaGiamGia(string $ma): string
{
    return strtoupper(trim($ma));
}

function taoMaGiamGiaNgauNhien(): string
{
    return 'AURA-' . strtoupper(bin2hex(random_bytes(3)));
}

function tinhSoTienGiam(array $coupon, int $tongTienHang): int
{
    if ($tongTienHang <= 0) {
        return 0;
    }
    if (($coupon['loai'] ?? '') === 'phan_tram') {
        $giam = (int) floor($tongTienHang * ((int) $coupon['gia_tri']) / 100);
        if (!empty($coupon['giam_toi_da'])) {
            $giam = min($giam, (int) $coupon['giam_toi_da']);
        }
    } else {
        $giam = (int) ($coupon['gia_tri'] ?? 0);
    }
    return max(0, min($giam, $tongTienHang));
}

/**
 * Kiểm tra tính hợp lệ của mã giảm giá (dùng 1 lần, hạn dùng, đơn tối thiểu).
 * Trả về ['coupon' => array, 'so_tien_giam' => int, 'tong_sau_giam' => int].
 */
function kiemTraMaGiamGia(PDO $pdo, string $maInput, int $tongTienHang, bool $khoaDong = false): array
{
    $ma = chuanHoaMaGiamGia($maInput);
    if ($ma === '') {
        throw new RuntimeException('Vui lòng nhập mã giảm giá.');
    }

    $sql = 'SELECT * FROM ma_giam_gia WHERE ma = ? LIMIT 1' . ($khoaDong ? ' FOR UPDATE' : '');
    $st  = $pdo->prepare($sql);
    $st->execute([$ma]);
    $coupon = $st->fetch();

    if ($coupon === false) {
        throw new RuntimeException('Mã giảm giá không tồn tại.');
    }
    if ((int) $coupon['da_su_dung'] === 1) {
        throw new RuntimeException('Mã giảm giá này đã được sử dụng.');
    }
    if (!empty($coupon['ngay_het_han']) && $coupon['ngay_het_han'] < date('Y-m-d')) {
        throw new RuntimeException('Mã giảm giá đã hết hạn sử dụng.');
    }
    $donToiThieu = (int) ($coupon['don_toi_thieu'] ?? 0);
    if ($tongTienHang < $donToiThieu) {
        throw new RuntimeException('Đơn hàng cần tối thiểu ' . vnd($donToiThieu) . ' để áp dụng mã này.');
    }

    $soTienGiam  = tinhSoTienGiam($coupon, $tongTienHang);
    $tongSauGiam = max(0, $tongTienHang - $soTienGiam);

    return [
        'coupon'        => $coupon,
        'so_tien_giam'  => $soTienGiam,
        'tong_sau_giam' => $tongSauGiam,
    ];
}
