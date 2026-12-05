<?php
// src/Data/KhoSanPham.php — Lớp truy cập dữ liệu Sản phẩm bằng PDO (mọi câu SQL của san_pham nằm tại đây)

namespace App\Data;

use App\Models\SanPham;
use PDO;

class KhoSanPham
{
    public function __construct(private PDO $db)
    {
    }

    public function tatCa(int $gioiHan = 50): array
    {
        $st = $this->db->prepare(
            'SELECT sp.*, dm.ten AS ten_danh_muc
             FROM san_pham sp
             JOIN danh_muc dm ON dm.id = sp.danh_muc_id
             ORDER BY sp.id DESC
             LIMIT ?'
        );
        $st->execute([$gioiHan]);
        return array_map(fn($d) => SanPham::tuMang($d), $st->fetchAll());
    }

    public function noiBat(int $gioiHan = 8): array
    {
        $st = $this->db->prepare(
            'SELECT sp.*, dm.ten AS ten_danh_muc
             FROM san_pham sp
             JOIN danh_muc dm ON dm.id = sp.danh_muc_id
             ORDER BY sp.noi_bat DESC, sp.id ASC
             LIMIT ?'
        );
        $st->execute([$gioiHan]);
        return array_map(fn($d) => SanPham::tuMang($d), $st->fetchAll());
    }

    public function timTheoId(int $id): ?SanPham
    {
        $st = $this->db->prepare(
            'SELECT sp.*, dm.ten AS ten_danh_muc
             FROM san_pham sp
             JOIN danh_muc dm ON dm.id = sp.danh_muc_id
             WHERE sp.id = ?'
        );
        $st->execute([$id]);
        $dong = $st->fetch();
        return $dong ? SanPham::tuMang($dong) : null;
    }

    // Lấy nhiều sản phẩm trong 1 câu SQL WHERE id IN (?, ...) — tránh lỗi N+1
    public function timTheoDanhSachId(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($x) => $x > 0)));
        if (empty($ids)) {
            return [];
        }
        $dau = implode(',', array_fill(0, count($ids), '?'));
        $st  = $this->db->prepare(
            "SELECT sp.*, dm.ten AS ten_danh_muc
             FROM san_pham sp
             JOIN danh_muc dm ON dm.id = sp.danh_muc_id
             WHERE sp.id IN ($dau)"
        );
        $st->execute($ids);

        $ketQua = [];
        foreach ($st->fetchAll() as $dong) {
            $sp = SanPham::tuMang($dong);
            $ketQua[$sp->id] = $sp;
        }
        return $ketQua;
    }

    public function cungDanhMuc(int $danhMucId, int $truId, int $gioiHan = 4): array
    {
        $st = $this->db->prepare(
            'SELECT sp.*, dm.ten AS ten_danh_muc
             FROM san_pham sp
             JOIN danh_muc dm ON dm.id = sp.danh_muc_id
             WHERE sp.danh_muc_id = ? AND sp.id <> ?
             ORDER BY sp.id DESC
             LIMIT ?'
        );
        $st->execute([$danhMucId, $truId, $gioiHan]);
        return array_map(fn($d) => SanPham::tuMang($d), $st->fetchAll());
    }

    // Bộ lọc dùng chung cho dem() và trang()
    private function dieuKien(array $loc): array
    {
        $dk = [];
        $ts = [];

        if (($loc['q'] ?? '') !== '') {
            $dk[] = 'sp.ten LIKE ?';
            $ts[] = '%' . addcslashes($loc['q'], '%_\\') . '%';
        }
        if (!empty($loc['dm'])) {
            $dk[] = 'sp.danh_muc_id = ?';
            $ts[] = (int) $loc['dm'];
        }
        if (!empty($loc['gt']) && in_array($loc['gt'], ['Women', 'Men', 'Unisex'], true)) {
            $dk[] = 'sp.gioi_tinh = ?';
            $ts[] = $loc['gt'];
        }
        if (!empty($loc['giaToiDa'])) {
            $dk[] = 'sp.gia <= ?';
            $ts[] = (int) $loc['giaToiDa'];
        }
        if (!empty($loc['sale'])) {
            $dk[] = 'sp.gia_goc IS NOT NULL AND sp.gia_goc > sp.gia';
        }

        $where = $dk ? 'WHERE ' . implode(' AND ', $dk) : '';
        return [$where, $ts];
    }

    public function dem(array $loc): int
    {
        [$where, $ts] = $this->dieuKien($loc);
        $st = $this->db->prepare("SELECT COUNT(*) FROM san_pham sp $where");
        $st->execute($ts);
        return (int) $st->fetchColumn();
    }

    public function trang(array $loc, string $sx, int $soDong, int $boQua): array
    {
        [$where, $ts] = $this->dieuKien($loc);
        $orderBy = match ($sx) {
            'gia-tang' => 'sp.gia ASC, sp.id',
            'gia-giam' => 'sp.gia DESC, sp.id',
            'ten'      => 'sp.ten ASC, sp.id',
            default    => 'sp.id DESC',
        };
        $st = $this->db->prepare(
            "SELECT sp.*, dm.ten AS ten_danh_muc
             FROM san_pham sp
             JOIN danh_muc dm ON dm.id = sp.danh_muc_id
             $where
             ORDER BY $orderBy
             LIMIT ? OFFSET ?"
        );
        $st->execute([...$ts, $soDong, $boQua]);
        return array_map(fn($d) => SanPham::tuMang($d), $st->fetchAll());
    }
}
