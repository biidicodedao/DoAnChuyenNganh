<?php

declare(strict_types=1);

use App\Data\KhoSanPham;
use PHPUnit\Framework\TestCase;

final class KhoSanPhamIntegrationTest extends TestCase
{
    private ?KhoSanPham $kho = null;

    protected function setUp(): void
    {
        try {
            $this->kho = new KhoSanPham(db());
        } catch (Throwable $e) {
            $this->markTestSkipped('MySQL chưa sẵn sàng cho integration test: ' . $e->getMessage());
        }
    }

    public function testSearchHandlesSingleQuoteAndPercentSafely(): void
    {
        // Tìm với dấu nháy đơn — kiểm tra không lỗi SQL
        $countQuote = $this->kho->dem(['q' => "Levi's"]);
        $this->assertGreaterThanOrEqual(0, $countQuote);

        // Tìm "Áo Thun" — khớp đúng 5 sản phẩm áo thun
        $countAoThun = $this->kho->dem(['q' => 'Áo Thun']);
        $this->assertSame(5, $countAoThun);

        // Tìm "50%" — addcslashes đảm bảo dấu % không biến thành wildcard khớp mọi dòng
        $count50 = $this->kho->dem(['q' => '50%']);
        $total   = $this->kho->dem([]);
        $this->assertSame(14, $total);
        $this->assertLessThan($total, $count50);
    }

    public function testPaginationAndBatchLookupAvoidNPlusOne(): void
    {
        $page1 = $this->kho->trang([], 'gia-tang', 4, 0);
        $this->assertCount(4, $page1);
        $this->assertLessThanOrEqual($page1[1]->gia, $page1[0]->gia);

        $map = $this->kho->timTheoDanhSachId([1, 2, 999999]);
        $this->assertArrayHasKey(1, $map);
        $this->assertArrayHasKey(2, $map);
        $this->assertArrayNotHasKey(999999, $map);
    }
}
