<?php

declare(strict_types=1);

use App\Services\GioHang;
use PHPUnit\Framework\TestCase;

final class GioHangTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testAddDifferentVariantsSeparatelyAndSumQuantities(): void
    {
        $gio = new GioHang();
        $gio->them(1, 2, 'S', '#171717');
        $gio->them(1, 1, 'M', '#171717');
        $gio->them(1, 3, 'S', '#171717'); // cộng dồn vào biến thể S

        $this->assertCount(2, $gio->tatCa());
        $this->assertSame(6, $gio->soMon());
    }

    public function testCapNhatAndXoaModifySessionCorrectly(): void
    {
        $gio = new GioHang();
        $gio->them(2, 2, 'M', '#C2B7A3');

        $khoa = '2|M|#C2B7A3';
        $gio->capNhat($khoa, 5);
        $this->assertSame(5, $gio->soMon());

        // Đặt số lượng 0 sẽ tự xóa khỏi giỏ
        $gio->capNhat($khoa, 0);
        $this->assertSame(0, $gio->soMon());
        $this->assertEmpty($gio->tatCa());
    }

    public function testClampsQuantityAtMax99AndClearsAll(): void
    {
        $gio = new GioHang();
        $gio->them(3, 120, 'L', '#171717');
        $this->assertSame(99, $gio->soMon());

        $gio->xoaHet();
        $this->assertSame(0, $gio->soMon());
    }
}
