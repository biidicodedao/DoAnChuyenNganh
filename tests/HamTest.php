<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class HamTest extends TestCase
{
    public function testEscapesHtmlAndQuotes(): void
    {
        $input = '"><script>alert(1)</script>\'&';
        $escaped = e($input);

        $this->assertSame('&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;&#039;&amp;', $escaped);
        $this->assertSame('', e(null));
    }

    public function testChuoiRejectsNonStringInput(): void
    {
        $this->assertSame('ao khoac', chuoi('ao khoac'));
        $this->assertSame('', chuoi(['ao', 'quan']));
        $this->assertSame('', chuoi(123));
        $this->assertSame('', chuoi(null));
    }

    public function testVndFormatsCurrencyProperly(): void
    {
        $this->assertSame('1.290.000₫', vnd(1290000));
        $this->assertSame('550.000₫', vnd(550000));
    }

    public function testColorHelpersMapHexToClassAndName(): void
    {
        $this->assertSame('swatch-dark', lopMau('#171717'));
        $this->assertSame('swatch-stone', lopMau('#D7D0C6'));
        $this->assertSame('swatch-ecru', lopMau('#eeeae2'));
        $this->assertSame('Black', tenMau('#171717'));
        $this->assertSame('Warm Stone', tenMau('#D7D0C6'));
        $this->assertSame('White', tenMau('#EEEAE2'));
    }

    public function testVietQrUrlContainsBankAccountAndAmount(): void
    {
        $oldBank = $_ENV['VIETQR_BANK'] ?? null;
        $oldAcc  = $_ENV['VIETQR_ACCOUNT'] ?? null;
        $oldName = $_ENV['VIETQR_NAME'] ?? null;

        $_ENV['VIETQR_BANK']    = 'TPB';
        $_ENV['VIETQR_ACCOUNT'] = '13012062204';
        $_ENV['VIETQR_NAME']    = 'AURA STUDIO';

        $url = vietQrUrl(1890000, 'AURA-100048 0905123456');

        $this->assertStringStartsWith('https://img.vietqr.io/image/TPB-13012062204-compact2.png?', $url);
        $this->assertStringContainsString('amount=1890000', $url);
        $this->assertStringContainsString('addInfo=AURA-100048+0905123456', $url);

        if ($oldBank !== null) $_ENV['VIETQR_BANK'] = $oldBank;
        if ($oldAcc !== null)  $_ENV['VIETQR_ACCOUNT'] = $oldAcc;
        if ($oldName !== null) $_ENV['VIETQR_NAME'] = $oldName;
    }
}
