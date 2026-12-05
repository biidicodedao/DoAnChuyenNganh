<?php

declare(strict_types=1);

use App\Models\SanPham;
use PHPUnit\Framework\TestCase;

final class SanPhamTest extends TestCase
{
    public function testTuMangMapsFieldsAndArraysCorrectly(): void
    {
        $sp = SanPham::tuMang([
            'id'           => '7',
            'danh_muc_id'  => '4',
            'sku'          => 'AS-TRS-007',
            'ten'          => 'Wide Pleated Trousers',
            'gioi_tinh'    => 'Men',
            'gia'          => '1190000',
            'gia_goc'      => null,
            'ton_kho'      => '28',
            'kich_co'      => 'S, M, L, XL',
            'mau_sac'      => '#202020, #B5A999',
            'anh'          => 'local-photo.jpg',
            'mo_ta'        => 'Quần tây xếp ly',
            'noi_bat'      => 1,
            'ten_danh_muc' => 'Trousers',
        ]);

        $this->assertSame(7, $sp->id);
        $this->assertSame(1190000, $sp->gia);
        $this->assertNull($sp->giaGoc);
        $this->assertSame(['S', 'M', 'L', 'XL'], $sp->kichCo);
        $this->assertSame(['#202020', '#B5A999'], $sp->mauSac);
        $this->assertTrue($sp->noiBat);
        $this->assertSame('uploads/local-photo.jpg', $sp->urlAnh());
        $this->assertSame('../../uploads/local-photo.jpg', $sp->urlAnh('../../'));
    }

    public function testJsonSerializeExposesOnlyPublicFields(): void
    {
        $sp = SanPham::tuMang([
            'id'           => 1,
            'danh_muc_id'  => 1,
            'sku'          => 'AS-DRS-001',
            'ten'          => 'Draped Midi Dress',
            'gioi_tinh'    => 'Women',
            'gia'          => 1290000,
            'ton_kho'      => 10,
            'anh'          => 'https://images.unsplash.com/photo-1.jpg',
            'ten_danh_muc' => 'Dresses',
        ]);

        $json = $sp->jsonSerialize();
        $this->assertArrayHasKey('id', $json);
        $this->assertArrayHasKey('ten', $json);
        $this->assertArrayHasKey('gia', $json);
        $this->assertArrayNotHasKey('danhMucId', $json);
        $this->assertSame('https://images.unsplash.com/photo-1.jpg', $json['anh']);
    }
}
