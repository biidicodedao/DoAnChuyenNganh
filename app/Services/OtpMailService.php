<?php

namespace App\Services;

use App\Models\MaOtp;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class OtpMailService
{
    public const LOAI_DANG_KY = 'dang_ky';
    public const LOAI_QUEN_MAT_KHAU = 'quen_mat_khau';

    public function conBaoNhieuGiayGuiLai(string $email, string $loai, int $giayCho = 30): int
    {
        $email = mb_strtolower(trim($email));
        $ganNhat = MaOtp::where('email', $email)
            ->where('loai', $loai)
            ->orderByDesc('id')
            ->first();

        if ($ganNhat === null || $ganNhat->ngay_tao === null) {
            return 0;
        }

        $daQua = (int) $ganNhat->ngay_tao->diffInSeconds(now(), false);
        if ($daQua < 0) {
            return 0;
        }
        return max(0, $giayCho - $daQua);
    }

    public function taoVaGuiOtp(string $email, string $hoTen, string $loai): void
    {
        $email = mb_strtolower(trim($email));

        // Vô hiệu hóa các mã cũ chưa sử dụng của cùng email & loại
        MaOtp::where('email', $email)
            ->where('loai', $loai)
            ->whereNull('da_dung_luc')
            ->update(['da_dung_luc' => now()]);

        $otp = (string) random_int(100000, 999999);

        MaOtp::create([
            'email'       => $email,
            'loai'        => $loai,
            'ma_hash'     => Hash::make($otp),
            'so_lan_sai'  => 0,
            'het_han_luc' => now()->addMinutes(10),
        ]);

        $tieuDe = $loai === self::LOAI_DANG_KY
            ? '[AURA STUDIO] Mã OTP xác thực tài khoản'
            : '[AURA STUDIO] Mã OTP khôi phục mật khẩu';

        $noiDungHtml = $this->renderEmailHtml($hoTen, $otp, $loai);
        $this->guiQuaGoogleAppsScript($email, $tieuDe, $noiDungHtml);
    }

    public function xacThucOtp(string $email, string $loai, string $maInput): void
    {
        $email = mb_strtolower(trim($email));
        $maInput = preg_replace('/\s+/', '', $maInput);

        $record = MaOtp::where('email', $email)
            ->where('loai', $loai)
            ->whereNull('da_dung_luc')
            ->orderByDesc('id')
            ->first();

        if ($record === null) {
            throw new RuntimeException('Mã OTP không tồn tại hoặc đã được sử dụng. Vui lòng yêu cầu gửi lại mã mới.');
        }

        if ($record->het_han_luc->isPast()) {
            throw new RuntimeException('Mã OTP đã hết hạn (quá 10 phút). Vui lòng yêu cầu gửi lại mã mới.');
        }

        if ($record->so_lan_sai >= 5) {
            throw new RuntimeException('Bạn đã nhập sai OTP quá 5 lần. Vui lòng yêu cầu gửi lại mã mới.');
        }

        if (!Hash::check($maInput, $record->ma_hash)) {
            $record->increment('so_lan_sai');
            $conLai = max(0, 5 - $record->so_lan_sai);
            throw new RuntimeException(
                $conLai > 0
                    ? "Mã OTP không đúng (còn {$conLai} lần thử)."
                    : 'Mã OTP không đúng và đã hết lượt thử. Vui lòng gửi lại mã mới.'
            );
        }

        $record->da_dung_luc = now();
        $record->save();
    }

    private function guiQuaGoogleAppsScript(string $to, string $subject, string $html): void
    {
        $url = trim((string) config('services.gas_mail.url', ''));
        $secret = (string) config('services.gas_mail.secret', '');

        if ($url === '') {
            Log::info('[OTP Mail Fallback] Chua cau hinh MAIL_GAS_URL', ['to' => $to, 'subject' => $subject]);
            return;
        }

        try {
            $res = Http::timeout(15)
                ->withHeaders(['Accept' => 'application/json'])
                ->post($url, [
                    'secret'  => $secret,
                    'to'      => $to,
                    'subject' => $subject,
                    'html'    => $html,
                ]);

            if (!$res->successful()) {
                Log::error('[OTP Mail GAS Error]', ['status' => $res->status(), 'body' => $res->body()]);
                throw new RuntimeException('Không thể gửi email OTP lúc này. Vui lòng thử lại sau ít phút.');
            }

            $json = $res->json();
            if (is_array($json) && isset($json['ok']) && $json['ok'] === false) {
                Log::error('[OTP Mail GAS Rejected]', ['resp' => $json]);
                throw new RuntimeException('Dịch vụ gửi email từ chối yêu cầu. Vui lòng kiểm tra cấu hình Google Apps Script.');
            }
        } catch (RuntimeException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('[OTP Mail Exception] ' . $e->getMessage());
            throw new RuntimeException('Lỗi kết nối dịch vụ gửi email. Vui lòng thử lại sau.');
        }
    }

    private function renderEmailHtml(string $hoTen, string $otp, string $loai): string
    {
        $tenAnToan = htmlspecialchars($hoTen, ENT_QUOTES, 'UTF-8');
        $moTa = $loai === self::LOAI_DANG_KY
            ? 'Cảm ơn bạn đã đăng ký tài khoản tại <strong>AURA STUDIO</strong>. Vui lòng nhập mã OTP bên dưới để hoàn tất xác thực email:'
            : 'Bạn vừa yêu cầu đặt lại mật khẩu tài khoản <strong>AURA STUDIO</strong>. Vui lòng nhập mã OTP bên dưới để tiếp tục:';

        return "<div style=\"font-family:Arial,sans-serif;max-width:520px;margin:0 auto;padding:24px;border:1px solid #e5e7eb;border-radius:10px;\">"
            . "<h2 style=\"margin:0 0 12px;color:#171717;letter-spacing:0.12em;\">AURA STUDIO</h2>"
            . "<p>Xin chào <strong>{$tenAnToan}</strong>,</p>"
            . "<p>{$moTa}</p>"
            . "<div style=\"margin:20px 0;padding:16px;background:#f5f5f5;border-radius:8px;text-align:center;font-size:28px;font-weight:700;letter-spacing:8px;color:#171717;\">{$otp}</div>"
            . "<p style=\"color:#6b7280;font-size:13px;\">Mã có hiệu lực trong <strong>10 phút</strong> và chỉ dùng 1 lần. Nếu không phải bạn thực hiện, vui lòng bỏ qua email này.</p>"
            . "</div>";
    }
}
