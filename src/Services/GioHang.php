<?php
// src/Services/GioHang.php — Lớp quản lý Giỏ hàng bọc $_SESSION['gio'] theo biến thể (id, size, màu)

namespace App\Services;

use App\Data\KhoSanPham;

class GioHang
{
    public function __construct()
    {
        if (!isset($_SESSION['gio']) || !is_array($_SESSION['gio'])) {
            $_SESSION['gio'] = [];
        }
    }

    private function taoKhoa(int $id, string $kichCo, string $mauSac): string
    {
        return $id . '|' . $kichCo . '|' . $mauSac;
    }

    public function them(int $id, int $sl, string $kichCo = 'M', string $mauSac = '#171717'): void
    {
        $khoa = $this->taoKhoa($id, $kichCo, $mauSac);
        $hienTai = (int) ($_SESSION['gio'][$khoa]['so_luong'] ?? 0);
        $_SESSION['gio'][$khoa] = [
            'san_pham_id' => $id,
            'kich_co'     => $kichCo,
            'mau_sac'     => $mauSac,
            'so_luong'    => min(99, $hienTai + $sl),
        ];
    }

    public function capNhat(string $khoa, int $sl): void
    {
        if (!isset($_SESSION['gio'][$khoa])) {
            return;
        }
        if ($sl <= 0) {
            unset($_SESSION['gio'][$khoa]);
            return;
        }
        $_SESSION['gio'][$khoa]['so_luong'] = min(99, $sl);
    }

    public function xoa(string $khoa): void
    {
        unset($_SESSION['gio'][$khoa]);
    }

    public function xoaHet(): void
    {
        $_SESSION['gio'] = [];
    }

    public function tatCa(): array
    {
        return $_SESSION['gio'];
    }

    public function soMon(): int
    {
        $tong = 0;
        foreach ($_SESSION['gio'] as $muc) {
            $tong += (int) ($muc['so_luong'] ?? 0);
        }
        return $tong;
    }

    public function soLuongSanPham(int $sanPhamId, ?string $truKhoa = null): int
    {
        $tong = 0;
        foreach ($_SESSION['gio'] as $khoa => $muc) {
            if ($truKhoa !== null && $khoa === $truKhoa) {
                continue;
            }
            if ((int) ($muc['san_pham_id'] ?? 0) === $sanPhamId) {
                $tong += (int) ($muc['so_luong'] ?? 0);
            }
        }
        return $tong;
    }

    public function tongTien(KhoSanPham $kho): int
    {
        $dsSp = $kho->timTheoDanhSachId(array_map(fn($m) => (int) $m['san_pham_id'], $_SESSION['gio']));
        $tong = 0;
        foreach ($_SESSION['gio'] as $muc) {
            $spId = (int) $muc['san_pham_id'];
            if (isset($dsSp[$spId])) {
                $tong += $dsSp[$spId]->gia * (int) $muc['so_luong'];
            }
        }
        return $tong;
    }
}
