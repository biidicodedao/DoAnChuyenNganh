<?php

namespace App\Services;

use App\Models\ChiTietDon;
use App\Models\DonHang;
use App\Models\MaGiamGia;
use App\Models\SanPham;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DonHangService
{
    public function __construct(private MaGiamGiaService $maGiamGiaService)
    {
    }

    public function taoDonHang(int $uid, array $thongTin, array $gioHang): DonHang
    {
        if (empty($gioHang)) {
            throw new RuntimeException('Giỏ hàng đang trống.');
        }

        $ids = array_unique(array_map(fn($m) => (int) $m['san_pham_id'], $gioHang));
        $dsSp = SanPham::whereIn('id', $ids)->get()->keyBy('id');

        $tongTien = 0;
        foreach ($gioHang as $muc) {
            $spId = (int) $muc['san_pham_id'];
            $sp = $dsSp->get($spId);
            if ($sp === null) {
                throw new RuntimeException("Sản phẩm #$spId không tồn tại.");
            }
            $tongTien += $sp->gia * (int) $muc['so_luong'];
        }

        $maGiamRaw = trim((string) ($thongTin['ma_giam_gia'] ?? ''));

        return DB::transaction(function () use ($uid, $thongTin, $gioHang, $dsSp, $tongTien, $maGiamRaw) {
            $maDon = $this->taoMaDonDuyNhat();
            $maGiamDung = null;
            $maGiamId = null;
            $soTienGiam = 0;
            $tongThanhToan = $tongTien;

            if ($maGiamRaw !== '') {
                $kqMa = $this->maGiamGiaService->kiemTra($maGiamRaw, $tongTien, true);
                $maGiamDung = $kqMa['coupon']->ma;
                $maGiamId = (int) $kqMa['coupon']->id;
                $soTienGiam = $kqMa['so_tien_giam'];
                $tongThanhToan = $kqMa['tong_sau_giam'];
            }

            $donHang = DonHang::create([
                'ma_don'        => $maDon,
                'nguoi_dung_id' => $uid,
                'ho_ten'        => $thongTin['ho_ten'],
                'sdt'           => $thongTin['sdt'],
                'dia_chi'       => $thongTin['dia_chi'],
                'tinh_thanh'    => $thongTin['tinh_thanh'],
                'ghi_chu'       => ($thongTin['ghi_chu'] ?? '') !== '' ? $thongTin['ghi_chu'] : null,
                'phuong_thuc'   => $thongTin['phuong_thuc'],
                'trang_thai'    => 'Pending',
                'ma_giam_gia'   => $maGiamDung,
                'so_tien_giam'  => $soTienGiam,
                'tong_tien'     => $tongThanhToan,
            ]);

            if ($maGiamId !== null) {
                $updated = MaGiamGia::where('id', $maGiamId)
                    ->where('da_su_dung', false)
                    ->update([
                        'da_su_dung'   => true,
                        'don_hang_id'  => $donHang->id,
                        'ngay_su_dung' => now(),
                    ]);
                if ($updated !== 1) {
                    throw new RuntimeException('Mã giảm giá vừa được sử dụng.');
                }
            }

            foreach ($gioHang as $muc) {
                $spId = (int) $muc['san_pham_id'];
                $sl = (int) $muc['so_luong'];
                $sp = $dsSp->get($spId);

                $affected = SanPham::where('id', $spId)
                    ->where('ton_kho', '>=', $sl)
                    ->decrement('ton_kho', $sl);

                if ($affected !== 1) {
                    throw new RuntimeException("Sản phẩm \"{$sp->ten}\" không đủ tồn kho (còn {$sp->ton_kho}).");
                }

                ChiTietDon::create([
                    'don_hang_id' => $donHang->id,
                    'san_pham_id' => $spId,
                    'kich_co'     => $muc['kich_co'],
                    'mau_sac'     => $muc['mau_sac'],
                    'so_luong'    => $sl,
                    'don_gia'     => $sp->gia,
                ]);
            }

            return $donHang;
        });
    }

    public function capNhatTrangThai(int $donId, string $trangThaiMoi): void
    {
        DB::transaction(function () use ($donId, $trangThaiMoi) {
            $don = DonHang::with('chiTiets')->where('id', $donId)->lockForUpdate()->firstOrFail();
            $trangThaiCu = $don->trang_thai;

            if ($trangThaiMoi === 'Cancelled' && $trangThaiCu !== 'Cancelled') {
                foreach ($don->chiTiets as $ct) {
                    SanPham::where('id', $ct->san_pham_id)->increment('ton_kho', $ct->so_luong);
                }
            } elseif ($trangThaiCu === 'Cancelled' && $trangThaiMoi !== 'Cancelled') {
                foreach ($don->chiTiets as $ct) {
                    $affected = SanPham::where('id', $ct->san_pham_id)
                        ->where('ton_kho', '>=', $ct->so_luong)
                        ->decrement('ton_kho', $ct->so_luong);
                    if ($affected !== 1) {
                        throw new RuntimeException('Không đủ tồn kho để khôi phục đơn hàng này.');
                    }
                }
            }

            $don->trang_thai = $trangThaiMoi;
            $don->save();
        });
    }

    public function huyDonBoiKhach(int $donId, int $uid): void
    {
        DB::transaction(function () use ($donId, $uid) {
            $don = DonHang::with('chiTiets')
                ->where('id', $donId)
                ->where('nguoi_dung_id', $uid)
                ->lockForUpdate()
                ->first();

            if ($don === null) {
                throw new RuntimeException('Không tìm thấy đơn hàng.');
            }
            if ($don->trang_thai !== 'Pending') {
                throw new RuntimeException('Chỉ có thể hủy đơn hàng đang ở trạng thái chờ xử lý/thanh toán.');
            }

            foreach ($don->chiTiets as $ct) {
                SanPham::where('id', $ct->san_pham_id)->increment('ton_kho', $ct->so_luong);
            }

            if (!empty($don->ma_giam_gia)) {
                MaGiamGia::where('don_hang_id', $don->id)
                    ->where('da_su_dung', true)
                    ->update([
                        'da_su_dung'   => false,
                        'don_hang_id'  => null,
                        'ngay_su_dung' => null,
                    ]);
            }

            $don->trang_thai = 'Cancelled';
            $don->save();
        });
    }

    private function taoMaDonDuyNhat(): string
    {
        do {
            $ma = 'AURA-' . random_int(100000, 999999);
        } while (DonHang::where('ma_don', $ma)->exists());

        return $ma;
    }
}
