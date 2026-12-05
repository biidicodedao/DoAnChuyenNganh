<?php
// src/Models/SanPham.php — Lớp thực thể Sản phẩm (readonly, JsonSerializable chỉ trả trường công khai)

namespace App\Models;

use JsonSerializable;

class SanPham implements JsonSerializable
{
    public function __construct(
        public readonly int $id,
        public readonly int $danhMucId,
        public readonly string $sku,
        public readonly string $ten,
        public readonly string $gioiTinh,
        public readonly int $gia,
        public readonly ?int $giaGoc,
        public readonly int $tonKho,
        public readonly array $kichCo,
        public readonly array $mauSac,
        public readonly string $anh,
        public readonly string $moTa,
        public readonly bool $noiBat,
        public readonly ?string $tenDanhMuc = null,
    ) {
    }

    public static function tuMang(array $d): self
    {
        $kichCo = array_values(array_filter(array_map('trim', explode(',', (string) ($d['kich_co'] ?? 'S,M,L,XL')))));
        $mauSac = array_values(array_filter(array_map('trim', explode(',', (string) ($d['mau_sac'] ?? '#171717')))));

        return new self(
            id: (int) $d['id'],
            danhMucId: (int) $d['danh_muc_id'],
            sku: (string) $d['sku'],
            ten: (string) $d['ten'],
            gioiTinh: (string) ($d['gioi_tinh'] ?? 'Women'),
            gia: (int) $d['gia'],
            giaGoc: isset($d['gia_goc']) && $d['gia_goc'] !== null ? (int) $d['gia_goc'] : null,
            tonKho: (int) ($d['ton_kho'] ?? 0),
            kichCo: $kichCo,
            mauSac: $mauSac,
            anh: (string) ($d['anh'] ?? ''),
            moTa: (string) ($d['mo_ta'] ?? ''),
            noiBat: (bool) ($d['noi_bat'] ?? false),
            tenDanhMuc: isset($d['ten_danh_muc']) ? (string) $d['ten_danh_muc'] : null,
        );
    }

    public function urlAnh(string $goc = ''): string
    {
        if ($this->anh === '') {
            return '';
        }
        if (str_starts_with($this->anh, 'http://') || str_starts_with($this->anh, 'https://')) {
            return $this->anh;
        }
        $path = ltrim($this->anh, '/');
        if (!str_starts_with($path, 'img/') && !str_starts_with($path, 'uploads/')) {
            $path = 'uploads/' . $path;
        }
        $encoded = implode('/', array_map('rawurlencode', explode('/', $path)));
        return $goc . $encoded;
    }

    public function thuVienAnh(string $goc = '', int $gioiHan = 6): array
    {
        $chinh = $this->urlAnh($goc);
        $ds    = $chinh !== '' ? [$chinh] : [];

        $path = ltrim($this->anh, '/');
        if (str_starts_with($path, 'img/')) {
            $dirFs = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, dirname($path));
            if (is_dir($dirFs)) {
                $files = scandir($dirFs) ?: [];
                $uuTien = [];
                $khac   = [];
                foreach ($files as $f) {
                    if ($f === '.' || $f === '..') {
                        continue;
                    }
                    $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                        continue;
                    }
                    $rel     = dirname($path) . '/' . $f;
                    $encoded = $goc . implode('/', array_map('rawurlencode', explode('/', $rel)));
                    if ($encoded === $chinh) {
                        continue;
                    }
                    if (str_starts_with($f, 'back_') || preg_match('/^0[1-6]/', $f)) {
                        $uuTien[] = $encoded;
                    } else {
                        $khac[] = $encoded;
                    }
                }
                foreach (array_merge($uuTien, $khac) as $u) {
                    if (count($ds) >= $gioiHan) {
                        break;
                    }
                    $ds[] = $u;
                }
            }
        }
        return $ds;
    }

    public function jsonSerialize(): array
    {
        return [
            'id'         => $this->id,
            'sku'        => $this->sku,
            'ten'        => $this->ten,
            'gioi_tinh'  => $this->gioiTinh,
            'danh_muc'   => $this->tenDanhMuc,
            'gia'        => $this->gia,
            'gia_goc'    => $this->giaGoc,
            'ton_kho'    => $this->tonKho,
            'kich_co'    => $this->kichCo,
            'mau_sac'    => $this->mauSac,
            'anh'        => $this->urlAnh(),
            'mo_ta'      => $this->moTa,
        ];
    }
}
