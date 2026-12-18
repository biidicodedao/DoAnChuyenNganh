<?php

namespace App\Services;

use App\Models\SanPham;

class GioHangService
{
    private const SESSION_KEY = 'gio';

    public function tatCa(): array
    {
        $gio = session(self::SESSION_KEY, []);
        return is_array($gio) ? $gio : [];
    }

    public function taoKhoa(int $id, string $kichCo, string $mauSac): string
    {
        return $id . '|' . $kichCo . '|' . $mauSac;
    }

    public function them(int $id, int $sl, string $kichCo = 'M', string $mauSac = '#171717'): void
    {
        $gio = $this->tatCa();
        $khoa = $this->taoKhoa($id, $kichCo, $mauSac);
        $hienTai = (int) ($gio[$khoa]['so_luong'] ?? 0);
        $gio[$khoa] = [
            'san_pham_id' => $id,
            'kich_co'     => $kichCo,
            'mau_sac'     => $mauSac,
            'so_luong'    => min(99, $hienTai + $sl),
        ];
        session([self::SESSION_KEY => $gio]);
    }

    public function capNhat(string $khoa, int $sl): void
    {
        $gio = $this->tatCa();
        if (!isset($gio[$khoa])) {
            return;
        }
        if ($sl <= 0) {
            unset($gio[$khoa]);
        } else {
            $gio[$khoa]['so_luong'] = min(99, $sl);
        }
        session([self::SESSION_KEY => $gio]);
    }

    public function xoa(string $khoa): void
    {
        $gio = $this->tatCa();
        unset($gio[$khoa]);
        session([self::SESSION_KEY => $gio]);
    }

    public function xoaHet(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    public function soMon(): int
    {
        $tong = 0;
        foreach ($this->tatCa() as $muc) {
            $tong += (int) ($muc['so_luong'] ?? 0);
        }
        return $tong;
    }

    public function soLuongSanPham(int $sanPhamId, ?string $truKhoa = null): int
    {
        $tong = 0;
        foreach ($this->tatCa() as $khoa => $muc) {
            if ($truKhoa !== null && $khoa === $truKhoa) {
                continue;
            }
            if ((int) ($muc['san_pham_id'] ?? 0) === $sanPhamId) {
                $tong += (int) ($muc['so_luong'] ?? 0);
            }
        }
        return $tong;
    }

    public function donSachKhongTonTai(): array
    {
        $gio = $this->tatCa();
        if (empty($gio)) {
            return [[], collect()];
        }
        $ids = array_unique(array_map(fn($m) => (int) $m['san_pham_id'], $gio));
        $dsSp = SanPham::with('danhMuc')->whereIn('id', $ids)->get()->keyBy('id');

        $daThayDoi = false;
        foreach ($gio as $khoa => $muc) {
            if (!$dsSp->has((int) $muc['san_pham_id'])) {
                unset($gio[$khoa]);
                $daThayDoi = true;
            }
        }
        if ($daThayDoi) {
            session([self::SESSION_KEY => $gio]);
        }
        return [$gio, $dsSp];
    }

    public function tongTien(): int
    {
        [$gio, $dsSp] = $this->donSachKhongTonTai();
        $tong = 0;
        foreach ($gio as $muc) {
            $sp = $dsSp->get((int) $muc['san_pham_id']);
            if ($sp !== null) {
                $tong += $sp->gia * (int) $muc['so_luong'];
            }
        }
        return $tong;
    }
}
