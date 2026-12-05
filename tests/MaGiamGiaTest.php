<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../inc/ma-giam-gia.php';

final class MaGiamGiaTest extends TestCase
{
    public function testTinhSoTienGiamPhanTramVaGioiHan(): void
    {
        $coupon = ['loai' => 'phan_tram', 'gia_tri' => 20, 'giam_toi_da' => 50000];
        $this->assertSame(50000, tinhSoTienGiam($coupon, 500000));
        $this->assertSame(20000, tinhSoTienGiam($coupon, 100000));
    }

    public function testTinhSoTienGiamCoDinhKhongVuotTongHang(): void
    {
        $coupon = ['loai' => 'so_tien', 'gia_tri' => 300000];
        $this->assertSame(200000, tinhSoTienGiam($coupon, 200000));
        $this->assertSame(300000, tinhSoTienGiam($coupon, 500000));
    }

    public function testChuanHoaMaGiamGia(): void
    {
        $this->assertSame('VIP2026', chuanHoaMaGiamGia('  vip2026  '));
    }
}
