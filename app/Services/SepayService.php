<?php

namespace App\Services;

use App\Models\DonHang;
use App\Models\GiaoDichSepay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SepayService
{
    public function layApiKeyTuHeader(Request $request): string
    {
        $header = (string) ($request->header('Authorization') ?? '');
        $header = trim($header);
        if (stripos($header, 'Apikey ') === 0) {
            return trim(substr($header, 7));
        }
        return '';
    }

    public function xacThucWebhook(Request $request): bool
    {
        $expectedKey = (string) config('services.sepay.api_key', '');
        if ($expectedKey === '') {
            return false;
        }
        $nhanDuoc = $this->layApiKeyTuHeader($request);
        if ($nhanDuoc === '') {
            return false;
        }
        return hash_equals($expectedKey, $nhanDuoc);
    }

    public function trichXuatMaDon(string $noiDung): ?string
    {
        if (preg_match('/AURA-?(\d{6})/i', $noiDung, $m)) {
            return 'AURA-' . $m[1];
        }
        return null;
    }

    public function xuLyWebhook(array $payload): array
    {
        if (($payload['transferType'] ?? '') !== 'in') {
            return ['success' => true, 'bo_qua' => 'chi_nhan_tien_vao'];
        }

        $sepayId = (int) ($payload['id'] ?? 0);
        $soTien = (int) ($payload['transferAmount'] ?? 0);
        $noiDung = (string) ($payload['content'] ?? '');

        if ($sepayId <= 0 || $soTien <= 0) {
            return ['success' => true, 'bo_qua' => 'du_lieu_khong_hop_le'];
        }

        $maDon = $this->trichXuatMaDon($noiDung);
        if ($maDon === null) {
            return ['success' => true, 'bo_qua' => 'khong_tim_thay_ma_don'];
        }

        return DB::transaction(function () use ($sepayId, $soTien, $noiDung, $maDon, $payload) {
            if (GiaoDichSepay::where('sepay_id', $sepayId)->exists()) {
                return ['success' => true, 'da_xu_ly' => true, 'ma_don' => $maDon];
            }

            $don = DonHang::where('ma_don', $maDon)->lockForUpdate()->first();
            $donHangId = $don?->id;

            GiaoDichSepay::create([
                'sepay_id'        => $sepayId,
                'don_hang_id'     => $donHangId,
                'ma_don'          => $maDon,
                'cong_thanh_toan' => substr((string) ($payload['gateway'] ?? ''), 0, 50) ?: null,
                'so_tien'         => $soTien,
                'noi_dung'        => $noiDung,
                'ma_tham_chieu'   => substr((string) ($payload['referenceCode'] ?? ''), 0, 100) ?: null,
                'ngay_giao_dich'  => !empty($payload['transactionDate']) ? (string) $payload['transactionDate'] : null,
            ]);

            $capNhat = false;
            if (
                $don !== null
                && $don->phuong_thuc === 'BANK_TRANSFER'
                && $don->trang_thai === 'Pending'
                && $soTien >= (int) $don->tong_tien
            ) {
                $updated = DonHang::where('id', $don->id)
                    ->where('trang_thai', 'Pending')
                    ->update(['trang_thai' => 'Processing']);
                $capNhat = $updated === 1;
            }

            return [
                'success'  => true,
                'ma_don'   => $maDon,
                'cap_nhat' => $capNhat,
            ];
        });
    }
}
