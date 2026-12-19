<?php

namespace App\Services;

use App\Models\MaGiamGia;
use App\Models\SuDungMaGiam;
use App\Support\AuraHelper;
use RuntimeException;

class MaGiamGiaService
{
    public function chuanHoa(string $ma): string
    {
        return strtoupper(trim($ma));
    }

    public function taoNgauNhien(): string
    {
        return 'AURA-' . strtoupper(bin2hex(random_bytes(3)));
    }

    public function tinhSoTienGiam(MaGiamGia $coupon, int $tongTienHang): int
    {
        if ($tongTienHang <= 0) {
            return 0;
        }
        if ($coupon->loai === 'phan_tram') {
            $giam = (int) floor($tongTienHang * $coupon->gia_tri / 100);
            if (!empty($coupon->giam_toi_da)) {
                $giam = min($giam, (int) $coupon->giam_toi_da);
            }
        } else {
            $giam = (int) $coupon->gia_tri;
        }
        return max(0, min($giam, $tongTienHang));
    }

    public function kiemTra(string $maInput, int $tongTienHang, bool $khoaDong = false, ?int $nguoiDungId = null): array
    {
        $ma = $this->chuanHoa($maInput);
        if ($ma === '') {
            throw new RuntimeException('Vui lòng nhập mã giảm giá.');
        }

        $query = MaGiamGia::where('ma', $ma);
        if ($khoaDong) {
            $query->lockForUpdate();
        }
        $coupon = $query->first();

        if ($coupon === null) {
            throw new RuntimeException('Mã giảm giá không tồn tại.');
        }
        if ($coupon->da_su_dung || ($coupon->gioi_han_luot !== null && $coupon->so_luot_da_dung >= $coupon->gioi_han_luot)) {
            throw new RuntimeException('Mã giảm giá này đã hết lượt sử dụng.');
        }
        if ($nguoiDungId !== null && SuDungMaGiam::where('ma_giam_gia_id', $coupon->id)->where('nguoi_dung_id', $nguoiDungId)->exists()) {
            throw new RuntimeException('Tài khoản của bạn đã sử dụng mã giảm giá này rồi.');
        }
        if (!empty($coupon->ngay_het_han) && $coupon->ngay_het_han < date('Y-m-d')) {
            throw new RuntimeException('Mã giảm giá đã hết hạn sử dụng.');
        }
        if ($tongTienHang < (int) $coupon->don_toi_thieu) {
            throw new RuntimeException('Đơn hàng cần tối thiểu ' . AuraHelper::vnd((int) $coupon->don_toi_thieu) . ' để áp dụng mã này.');
        }

        $soTienGiam = $this->tinhSoTienGiam($coupon, $tongTienHang);
        $tongSauGiam = max(0, $tongTienHang - $soTienGiam);

        return [
            'coupon'        => $coupon,
            'so_tien_giam'  => $soTienGiam,
            'tong_sau_giam' => $tongSauGiam,
        ];
    }
}
