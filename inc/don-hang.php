<?php
// inc/don-hang.php — Lưu đơn hàng trong một giao dịch (Transaction) với kiểm tra tồn kho nguyên tử

use App\Data\KhoSanPham;

require_once __DIR__ . '/ma-giam-gia.php';

function luuDonHang(int $uid, array $thongTin, array $gioHang): array
{
    if (empty($gioHang)) {
        throw new RuntimeException('Giỏ hàng đang trống.');
    }

    $pdo  = db();
    $kho  = new KhoSanPham($pdo);
    $ids  = array_map(fn($m) => (int) $m['san_pham_id'], $gioHang);
    $dsSp = $kho->timTheoDanhSachId($ids);

    // Tính tổng tiền từ giá thật trong CSDL, không tin giá từ client
    $tongTien = 0;
    foreach ($gioHang as $muc) {
        $spId = (int) $muc['san_pham_id'];
        if (!isset($dsSp[$spId])) {
            throw new RuntimeException("Sản phẩm #$spId không tồn tại.");
        }
        $tongTien += $dsSp[$spId]->gia * (int) $muc['so_luong'];
    }

    $maDon     = 'AURA-' . random_int(100000, 999999);
    $maGiamRaw = trim((string) ($thongTin['ma_giam_gia'] ?? ''));

    $pdo->beginTransaction();
    try {
        $maGiamDung  = null;
        $maGiamId    = null;
        $soTienGiam  = 0;
        $tongThanhToan = $tongTien;

        if ($maGiamRaw !== '') {
            $kqMa          = kiemTraMaGiamGia($pdo, $maGiamRaw, $tongTien, true);
            $maGiamDung    = $kqMa['coupon']['ma'];
            $maGiamId      = (int) $kqMa['coupon']['id'];
            $soTienGiam    = $kqMa['so_tien_giam'];
            $tongThanhToan = $kqMa['tong_sau_giam'];
        }

        $stDon = $pdo->prepare(
            'INSERT INTO don_hang (ma_don, nguoi_dung_id, ho_ten, sdt, dia_chi, tinh_thanh, ghi_chu, phuong_thuc, ma_giam_gia, so_tien_giam, tong_tien)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stDon->execute([
            $maDon,
            $uid,
            $thongTin['ho_ten'],
            $thongTin['sdt'],
            $thongTin['dia_chi'],
            $thongTin['tinh_thanh'],
            $thongTin['ghi_chu'] !== '' ? $thongTin['ghi_chu'] : null,
            $thongTin['phuong_thuc'],
            $maGiamDung,
            $soTienGiam,
            $tongThanhToan,
        ]);
        $donHangId = (int) $pdo->lastInsertId();

        if ($maGiamId !== null) {
            $stDungMa = $pdo->prepare(
                'UPDATE ma_giam_gia
                 SET da_su_dung = 1, don_hang_id = ?, ngay_su_dung = NOW()
                 WHERE id = ? AND da_su_dung = 0'
            );
            $stDungMa->execute([$donHangId, $maGiamId]);
            if ($stDungMa->rowCount() !== 1) {
                throw new RuntimeException('Mã giảm giá vừa được sử dụng.');
            }
        }

        $stTruKho = $pdo->prepare(
            'UPDATE san_pham SET ton_kho = ton_kho - ? WHERE id = ? AND ton_kho >= ?'
        );
        $stCt = $pdo->prepare(
            'INSERT INTO chi_tiet_don (don_hang_id, san_pham_id, kich_co, mau_sac, so_luong, don_gia)
             VALUES (?, ?, ?, ?, ?, ?)'
        );

        foreach ($gioHang as $muc) {
            $spId = (int) $muc['san_pham_id'];
            $sl   = (int) $muc['so_luong'];
            $sp   = $dsSp[$spId];

            $stTruKho->execute([$sl, $spId, $sl]);
            if ($stTruKho->rowCount() !== 1) {
                throw new RuntimeException("Sản phẩm \"{$sp->ten}\" không đủ tồn kho (còn {$sp->tonKho}).");
            }

            $stCt->execute([
                $donHangId,
                $spId,
                $muc['kich_co'],
                $muc['mau_sac'],
                $sl,
                $sp->gia, // Lưu lặp đơn giá lúc đặt
            ]);
        }

        $pdo->commit();
        return ['id' => $donHangId, 'ma_don' => $maDon];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
