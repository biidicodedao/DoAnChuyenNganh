<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class KiemTraSanPhamTest extends TestCase
{
    private array $danhMucHopLe = [1, 2, 3, 4, 5];

    public function testValidProductPassesWithoutErrors(): void
    {
        [$du, $loi] = kiemTraSanPham([
            'ten'         => 'Áo Blazer Tối Giản',
            'sku'         => 'as-blz-999',
            'gioi_tinh'   => 'Women',
            'gia'         => '1500000',
            'ton_kho'     => '15',
            'danh_muc_id' => '2',
            'kich_co'     => 'S,M,L',
            'mau_sac'     => '#171717',
            'mo_ta'       => 'Mô tả hợp lệ.',
        ], $this->danhMucHopLe);

        $this->assertEmpty($loi);
        $this->assertSame('AS-BLZ-999', $du['sku']);
        $this->assertSame(1500000, $du['gia']);
        $this->assertSame(15, $du['ton_kho']);
        $this->assertSame(2, $du['danh_muc_id']);
    }

    public function testInvalidInputsReturnExpectedFieldErrors(): void
    {
        [$du, $loi] = kiemTraSanPham([
            'ten'         => 'A',          // quá ngắn (< 2)
            'sku'         => '',           // rỗng
            'gioi_tinh'   => 'Invalid',    // sai enum
            'gia'         => '500',        // < 1000
            'ton_kho'     => '-1',         // âm
            'danh_muc_id' => '999',        // không tồn tại
        ], $this->danhMucHopLe);

        $this->assertArrayHasKey('ten', $loi);
        $this->assertArrayHasKey('sku', $loi);
        $this->assertArrayHasKey('gioi_tinh', $loi);
        $this->assertArrayHasKey('gia', $loi);
        $this->assertArrayHasKey('ton_kho', $loi);
        $this->assertArrayHasKey('danh_muc_id', $loi);
    }
}
