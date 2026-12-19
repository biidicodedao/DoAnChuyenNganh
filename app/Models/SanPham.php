<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use JsonSerializable;

class SanPham extends Model implements JsonSerializable
{
    protected $table = 'san_pham';

    public $timestamps = false;

    protected $fillable = [
        'danh_muc_id',
        'sku',
        'ten',
        'gioi_tinh',
        'gia',
        'gia_goc',
        'ton_kho',
        'kich_co',
        'mau_sac',
        'anh',
        'mo_ta',
        'noi_bat',
    ];

    protected $casts = [
        'gia'     => 'integer',
        'gia_goc' => 'integer',
        'ton_kho' => 'integer',
        'noi_bat' => 'boolean',
    ];

    public function danhMuc()
    {
        return $this->belongsTo(DanhMuc::class, 'danh_muc_id');
    }

    public function anhs()
    {
        return $this->hasMany(AnhSanPham::class, 'san_pham_id')->orderBy('thu_tu')->orderBy('id');
    }

    public function danhSachKichCo(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) ($this->kich_co ?? '')))));
    }

    public function danhSachMauSac(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) ($this->mau_sac ?? '#171717')))));
    }

    public function urlAnh(): string
    {
        $anh = (string) ($this->anh ?? '');
        if ($anh === '') {
            return '';
        }
        if (str_starts_with($anh, 'http://') || str_starts_with($anh, 'https://')) {
            return $anh;
        }
        $path = ltrim($anh, '/');
        if (!str_starts_with($path, 'img/') && !str_starts_with($path, 'uploads/')) {
            $path = 'uploads/' . $path;
        }
        $encoded = implode('/', array_map('rawurlencode', explode('/', $path)));
        return '/' . $encoded;
    }

    public function thuVienAnh(int $gioiHan = 20): array
    {
        $chinh = $this->urlAnh();
        $ds = $chinh !== '' ? [$chinh] : [];

        // Ưu tiên ảnh phụ đã lưu trong bảng anh_san_pham (Cloudinary / uploads)
        foreach ($this->anhs as $anhPhu) {
            if (count($ds) >= $gioiHan) {
                return $ds;
            }
            $u = $anhPhu->urlAnh();
            if ($u !== '' && !in_array($u, $ds, true)) {
                $ds[] = $u;
            }
        }

        $path = ltrim((string) ($this->anh ?? ''), '/');
        if (str_starts_with($path, 'img/')) {
            $dirFs = public_path(str_replace('/', DIRECTORY_SEPARATOR, dirname($path)));
            if (is_dir($dirFs)) {
                $files = scandir($dirFs) ?: [];
                $uuTien = [];
                $khac = [];
                foreach ($files as $f) {
                    if ($f === '.' || $f === '..') {
                        continue;
                    }
                    $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                        continue;
                    }
                    $rel = dirname($path) . '/' . $f;
                    $encoded = '/' . implode('/', array_map('rawurlencode', explode('/', $rel)));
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
            'id'        => (int) $this->id,
            'sku'       => $this->sku,
            'ten'       => $this->ten,
            'gioi_tinh' => $this->gioi_tinh,
            'danh_muc'  => $this->relationLoaded('danhMuc') ? $this->danhMuc?->ten : null,
            'gia'       => (int) $this->gia,
            'gia_goc'   => $this->gia_goc !== null ? (int) $this->gia_goc : null,
            'ton_kho'   => (int) $this->ton_kho,
            'kich_co'   => $this->danhSachKichCo(),
            'mau_sac'   => $this->danhSachMauSac(),
            'anh'       => $this->urlAnh(),
            'mo_ta'     => (string) ($this->mo_ta ?? ''),
        ];
    }
}
