<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../inc/sepay.php';

final class SepayTest extends TestCase
{
    public function testTrichXuatMaDonChuanVaKhongDauGach(): void
    {
        $this->assertSame('AURA-123456', trichXuatMaDonSepay('AURA-123456 0905123456'));
        $this->assertSame('AURA-654321', trichXuatMaDonSepay('NGUYEN VAN A chuyen tien aura654321 FT2401'));
        $this->assertNull(trichXuatMaDonSepay('Chuyen tien cafe sang'));
    }

    public function testXacThucWebhookSepay(): void
    {
        $server = ['HTTP_AUTHORIZATION' => 'Apikey secret-key-123'];
        $this->assertTrue(xacThucWebhookSepay('secret-key-123', $server));
        $this->assertFalse(xacThucWebhookSepay('wrong-key', $server));
        $this->assertFalse(xacThucWebhookSepay('', $server));
        $this->assertFalse(xacThucWebhookSepay('secret-key-123', []));
    }

    public function testBoQuaGiaoDichTienRa(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $ketQua = xuLyWebhookSepay($pdo, ['transferType' => 'out', 'id' => 1, 'transferAmount' => 100000, 'content' => 'AURA-123456']);
        $this->assertTrue($ketQua['success']);
        $this->assertSame('chi_nhan_tien_vao', $ketQua['bo_qua']);
    }
}
