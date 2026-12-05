<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
        $_POST    = [];
        unset($_SERVER['HTTP_X_CSRF_TOKEN']);
    }

    public function testCsrfTokenGenerationAndFieldRendering(): void
    {
        $token = csrfToken();
        $this->assertSame(64, strlen($token));
        $this->assertSame($token, csrfToken()); // ổn định trong cùng phiên

        $field = csrfField();
        $this->assertStringContainsString('name="csrf"', $field);
        $this->assertStringContainsString($token, $field);
    }

    public function testCsrfValidationForFormPostAndJsonHeader(): void
    {
        $token = csrfToken();

        $this->assertFalse(csrfHopLe());

        $_POST['csrf'] = $token;
        $this->assertTrue(csrfHopLe());

        $_POST['csrf'] = ['tampered']; // mảng phải bị từ chối
        $this->assertFalse(csrfHopLe());

        $_POST = [];
        $_SERVER['HTTP_X_CSRF_TOKEN'] = $token;
        $this->assertTrue(csrfHopLe());
    }
}
