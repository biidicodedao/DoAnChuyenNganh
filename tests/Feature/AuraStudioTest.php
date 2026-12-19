<?php

namespace Tests\Feature;

use App\Models\MaGiamGia;
use App\Models\MaOtp;
use App\Models\NguoiDung;
use App\Models\SanPham;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuraStudioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_storefront_pages_render_successfully(): void
    {
        $this->get('/')->assertOk()->assertSee('AURA STUDIO')->assertSee('Áo Thun Boxy Studio');
        $this->get('/san-pham')->assertOk()->assertSee('Danh sách sản phẩm');
        $this->get('/san-pham/1')->assertOk()->assertSee('Áo Thun Boxy Studio');
        $this->get('/gioi-thieu')->assertOk()->assertSee('Vì sao lại là cái tên AURA');
        $this->get('/lien-he')->assertOk()->assertSee('Liên hệ AURA STUDIO');
    }

    public function test_error_pages_render_custom_ui(): void
    {
        $this->get('/duong-dan-khong-ton-tai')->assertStatus(404)->assertSee('HTTP 404');
        $this->get('/san-pham/99999')->assertStatus(404)->assertSee('HTTP 404');

        $customer = NguoiDung::where('email', 'lan@aurastudio.vn')->firstOrFail();
        $this->actingAs($customer)
            ->get('/quan-tri')
            ->assertStatus(403)
            ->assertSee('HTTP 403');
    }

    public function test_login_and_brute_force_protection(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/dang-nhap', [
                'email'    => 'lan@aurastudio.vn',
                'mat_khau' => 'sai-mat-khau',
            ])->assertRedirect();
        }

        $this->post('/dang-nhap', [
            'email'    => 'lan@aurastudio.vn',
            'mat_khau' => 'matkhau123',
        ])->assertStatus(429);
    }

    public function test_cart_validates_total_stock_across_variants(): void
    {
        $sp = SanPham::findOrFail(1); // ton_kho = 35

        $this->postJson('/api/gio-hang', [
            'id'      => $sp->id,
            'sl'      => 20,
            'kich_co' => 'M',
            'mau_sac' => '#171717',
        ])->assertOk()->assertJson(['so_mon' => 20]);

        $this->postJson('/api/gio-hang', [
            'id'      => $sp->id,
            'sl'      => 20,
            'kich_co' => 'L',
            'mau_sac' => '#171717',
        ])->assertStatus(422);
    }

    public function test_checkout_with_multiple_variants_coupon_and_admin_cancel_restores_stock(): void
    {
        $customer = NguoiDung::where('email', 'lan@aurastudio.vn')->firstOrFail();
        $admin = NguoiDung::where('email', 'admin@aurastudio.vn')->firstOrFail();
        $sp = SanPham::findOrFail(1);
        $stockBefore = $sp->ton_kho;

        MaGiamGia::create([
            'ma'            => 'TEST10',
            'loai'          => 'phan_tram',
            'gia_tri'       => 10,
            'don_toi_thieu' => 100000,
        ]);

        // Add same product in two different sizes
        $this->actingAs($customer)->postJson('/api/gio-hang', [
            'id' => $sp->id, 'sl' => 1, 'kich_co' => 'M', 'mau_sac' => '#171717',
        ])->assertOk();
        $this->actingAs($customer)->postJson('/api/gio-hang', [
            'id' => $sp->id, 'sl' => 2, 'kich_co' => 'L', 'mau_sac' => '#171717',
        ])->assertOk();

        $this->actingAs($customer)->get('/dat-hang')->assertOk();

        $res = $this->actingAs($customer)->post('/dat-hang', [
            'ho_ten'      => 'Nguyễn Thị Lan',
            'sdt'         => '0905123456',
            'tinh_thanh'  => 'Thành phố Đà Nẵng',
            'dia_chi'     => '123 Lê Duẩn',
            'phuong_thuc' => 'COD',
            'ma_giam_gia' => 'TEST10',
        ]);
        $res->assertRedirect();

        $sp->refresh();
        $this->assertSame($stockBefore - 3, $sp->ton_kho);
        $this->assertSame(1, MaGiamGia::where('ma', 'TEST10')->firstOrFail()->so_luot_da_dung);

        // Same user cannot reuse TEST10
        $this->actingAs($customer)->postJson('/api/kiem-tra-ma-giam', ['ma' => 'TEST10'])
            ->assertStatus(422);

        // Another user CAN use TEST10 once
        $otherUser = NguoiDung::where('email', 'an@aurastudio.vn')->firstOrFail();
        $this->actingAs($otherUser)->postJson('/api/gio-hang', [
            'id' => $sp->id, 'sl' => 1, 'kich_co' => 'M', 'mau_sac' => '#171717',
        ])->assertOk();
        $this->actingAs($otherUser)->postJson('/api/kiem-tra-ma-giam', ['ma' => 'TEST10'])
            ->assertOk();

        $donId = \App\Models\DonHang::orderByDesc('id')->firstOrFail()->id;

        // Admin cancels order -> stock restored
        $this->actingAs($admin)->post('/quan-tri/don-hang/trang-thai', [
            'don_id'     => $donId,
            'trang_thai' => 'Cancelled',
        ])->assertRedirect();

        $sp->refresh();
        $this->assertSame($stockBefore, $sp->ton_kho);
    }

    public function test_sepay_webhook_and_api_san_pham(): void
    {
        $this->getJson('/api/san-pham?id=1')->assertOk()->assertJsonPath('du_lieu.sku', 'AS-TSH-001');
        $this->getJson('/api/san-pham?id=abc')->assertStatus(400);
        $this->getJson('/api/san-pham?id=99999')->assertStatus(404);

        config(['services.sepay.api_key' => 'test-secret-key']);
        $this->postJson('/api/sepay-webhook', ['transferType' => 'in'])
            ->assertStatus(401);

        $this->withHeaders(['Authorization' => 'Apikey test-secret-key'])
            ->postJson('/api/sepay-webhook', [
                'id'             => 123456,
                'transferType'   => 'in',
                'transferAmount' => 500000,
                'content'        => 'Thanh toan AURA-100048',
            ])->assertOk()->assertJson(['success' => true, 'ma_don' => 'AURA-100048']);
    }

    public function test_register_email_verification_and_forgot_password_otp(): void
    {
        config([
            'services.gas_mail.url'    => 'https://script.google.com/macros/s/fake-deploy/exec',
            'services.gas_mail.secret' => 'gas-secret',
        ]);
        Http::fake([
            'https://script.google.com/*' => Http::response(['ok' => true], 200),
        ]);

        // Register -> sends OTP via Google Apps Script and redirects to verify page
        $this->post('/dang-ky', [
            'ho_ten'   => 'Khách Mới',
            'email'    => 'moi@aurastudio.vn',
            'mat_khau' => 'matkhau123',
            'xac_nhan' => 'matkhau123',
        ])->assertRedirect(route('xac-thuc-email.show'));

        Http::assertSentCount(1);
        $user = NguoiDung::where('email', 'moi@aurastudio.vn')->firstOrFail();
        $this->assertNull($user->email_xac_thuc_luc);

        // Unverified login redirects to verify page and sends new OTP
        $this->post('/dang-nhap', [
            'email'    => 'moi@aurastudio.vn',
            'mat_khau' => 'matkhau123',
        ])->assertRedirect(route('xac-thuc-email.show'));

        // Immediate resend within 30s is blocked by cooldown
        $this->post('/xac-thuc-email/gui-lai')->assertSessionHasErrors('otp');

        // Replace OTP hash with known 6-digit code and verify
        $otpRow = MaOtp::where('email', 'moi@aurastudio.vn')->orderByDesc('id')->firstOrFail();
        $otpRow->ma_hash = Hash::make('654321');
        $otpRow->save();

        $this->post('/xac-thuc-email', ['otp' => '654321'])
            ->assertRedirect(route('dang-nhap'));

        $user->refresh();
        $this->assertNotNull($user->email_xac_thuc_luc);

        // Forgot password -> sends OTP -> verify OTP -> reset password
        $this->post('/quen-mat-khau', ['email' => 'moi@aurastudio.vn'])
            ->assertRedirect(route('quen-mat-khau.verify.show'));

        // Cannot open /dat-lai-mat-khau before verifying OTP
        $this->get('/dat-lai-mat-khau')->assertRedirect(route('quen-mat-khau.show'));

        $resetRow = MaOtp::where('email', 'moi@aurastudio.vn')->where('loai', 'quen_mat_khau')->orderByDesc('id')->firstOrFail();
        $resetRow->ma_hash = Hash::make('112233');
        $resetRow->save();

        $this->post('/xac-thuc-otp-mat-khau', ['otp' => '112233'])
            ->assertRedirect(route('dat-lai-mat-khau.show'));

        $this->post('/dat-lai-mat-khau', [
            'mat_khau_moi' => 'matkhaumoi99',
            'xac_nhan_moi' => 'matkhaumoi99',
        ])->assertRedirect(route('dang-nhap'));

        $this->post('/dang-nhap', [
            'email'    => 'moi@aurastudio.vn',
            'mat_khau' => 'matkhaumoi99',
        ])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_can_create_product_with_cloudinary_multi_images(): void
    {
        config([
            'services.cloudinary.cloud_name' => 'demo-cloud',
            'services.cloudinary.api_key'    => 'demo-key',
            'services.cloudinary.api_secret' => 'demo-secret',
        ]);
        Http::fake([
            'https://api.cloudinary.com/*' => Http::sequence()
                ->push(['secure_url' => 'https://res.cloudinary.com/demo-cloud/image/upload/v1/main.webp'], 200)
                ->push(['secure_url' => 'https://res.cloudinary.com/demo-cloud/image/upload/v1/sub1.webp'], 200),
        ]);

        $admin = NguoiDung::where('email', 'admin@aurastudio.vn')->firstOrFail();

        $this->actingAs($admin)->post('/quan-tri/san-pham/them', [
            'ten'         => 'Áo Khoác Cloud Test',
            'danh_muc_id' => 3,
            'gia'         => 890000,
            'ton_kho'     => 15,
            'kich_co'     => 'M,L',
            'mau_sac'     => '#171717',
            'anh'         => UploadedFile::fake()->image('main.jpg'),
            'anh_phu'     => [UploadedFile::fake()->image('sub1.jpg')],
        ])->assertRedirect(route('admin.index', ['tab' => 'san-pham']));

        $sp = SanPham::with('anhs')->where('ten', 'Áo Khoác Cloud Test')->firstOrFail();
        $this->assertSame('https://res.cloudinary.com/demo-cloud/image/upload/v1/main.webp', $sp->urlAnh());
        $this->assertCount(2, $sp->thuVienAnh());
    }
}
