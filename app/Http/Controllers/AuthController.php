<?php

namespace App\Http\Controllers;

use App\Models\DangNhapSai;
use App\Models\NguoiDung;
use App\Services\OtpMailService;
use App\Support\AuraHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AuthController extends Controller
{
    public function __construct(private OtpMailService $otpMailService)
    {
    }
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $email = mb_strtolower(trim((string) $request->input('email', '')));
        $matKhau = (string) $request->input('mat_khau', '');

        if ($email === '' || $matKhau === '') {
            return back()->withInput(['email' => $email])
                ->with('loiAuth', 'Vui lòng nhập đầy đủ email và mật khẩu');
        }

        $soLanSai = DangNhapSai::where('email', $email)
            ->where('thoi_gian', '>', now()->subMinutes(15))
            ->count();

        if ($soLanSai >= 5) {
            return response()
                ->view('auth.login', ['loiAuth' => 'Sai quá nhiều lần, hãy thử lại sau 15 phút', 'oldEmail' => $email], 429);
        }

        $nd = NguoiDung::where('email', $email)->first();
        if ($nd && Hash::check($matKhau, $nd->mat_khau)) {
            if (Hash::needsRehash($nd->mat_khau)) {
                $nd->mat_khau = Hash::make($matKhau);
                $nd->save();
            }
            DangNhapSai::where('email', $email)->delete();

            if ($nd->email_xac_thuc_luc === null) {
                try {
                    $this->otpMailService->taoVaGuiOtp($nd->email, $nd->ho_ten, OtpMailService::LOAI_DANG_KY);
                } catch (RuntimeException $e) {
                    return back()->withInput(['email' => $email])->with('loiAuth', $e->getMessage());
                }
                $request->session()->put('otp_email_dang_ky', $nd->email);
                return redirect()->route('xac-thuc-email.show')
                    ->with('flash', 'Tài khoản chưa xác thực email. Chúng tôi vừa gửi mã OTP mới tới email của bạn.');
            }

            Auth::login($nd);
            $request->session()->regenerate();

            return redirect()->intended(route('home'))->with('flash', 'Đăng nhập thành công!');
        }

        DangNhapSai::create([
            'email'     => $email,
            'ip'        => $request->ip() ?? '-',
            'thoi_gian' => now(),
        ]);
        AuraHelper::ghiLogBaoMat('dang_nhap_sai', ['email' => $email]);

        return back()->withInput(['email' => $email])
            ->with('loiAuth', 'Sai email hoặc mật khẩu');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $emailChuan = mb_strtolower(trim((string) $request->input('email', '')));
        $taiKhoanChuaXacThuc = NguoiDung::where('email', $emailChuan)
            ->whereNull('email_xac_thuc_luc')
            ->first();

        $uniqueRule = $taiKhoanChuaXacThuc ? [] : ['unique:nguoi_dung,email'];

        $validated = $request->validate([
            'ho_ten'   => ['required', 'string', 'min:2', 'max:100'],
            'email'    => array_merge(['required', 'email', 'max:255'], $uniqueRule),
            'mat_khau' => ['required', 'string', 'min:8'],
            'xac_nhan' => ['required', 'same:mat_khau'],
        ], [
            'ho_ten.required'   => 'Họ tên phải từ 2 – 100 ký tự',
            'ho_ten.min'        => 'Họ tên phải từ 2 – 100 ký tự',
            'ho_ten.max'        => 'Họ tên phải từ 2 – 100 ký tự',
            'email.required'    => 'Email không hợp lệ',
            'email.email'       => 'Email không hợp lệ',
            'email.unique'      => 'Email này đã được đăng ký',
            'mat_khau.required' => 'Mật khẩu phải có ít nhất 8 ký tự',
            'mat_khau.min'      => 'Mật khẩu phải có ít nhất 8 ký tự',
            'xac_nhan.required' => 'Mật khẩu xác nhận không khớp',
            'xac_nhan.same'     => 'Mật khẩu xác nhận không khớp',
        ]);

        $hoTen = trim($validated['ho_ten']);
        $matKhauHash = Hash::make($validated['mat_khau']);

        if ($taiKhoanChuaXacThuc !== null) {
            $taiKhoanChuaXacThuc->ho_ten = $hoTen;
            $taiKhoanChuaXacThuc->mat_khau = $matKhauHash;
            $taiKhoanChuaXacThuc->save();
        } else {
            NguoiDung::create([
                'ho_ten'             => $hoTen,
                'email'              => $emailChuan,
                'mat_khau'           => $matKhauHash,
                'vai_tro'            => 'khach_hang',
                'email_xac_thuc_luc' => null,
            ]);
        }

        try {
            $this->otpMailService->taoVaGuiOtp($emailChuan, $hoTen, OtpMailService::LOAI_DANG_KY);
        } catch (RuntimeException $e) {
            return back()->withInput(['ho_ten' => $hoTen, 'email' => $emailChuan])
                ->withErrors(['email' => $e->getMessage()]);
        }

        $request->session()->put('otp_email_dang_ky', $emailChuan);

        return redirect()->route('xac-thuc-email.show')
            ->with('flash', "Đã gửi mã OTP 6 số đến {$emailChuan}. Vui lòng kiểm tra hộp thư để xác thực.");
    }

    public function showVerifyEmail(Request $request)
    {
        $email = (string) $request->session()->get('otp_email_dang_ky', '');
        if ($email === '') {
            return redirect()->route('dang-nhap');
        }
        $giayCho = $this->otpMailService->conBaoNhieuGiayGuiLai($email, OtpMailService::LOAI_DANG_KY, 30);
        return view('auth.verify-otp', compact('email', 'giayCho'));
    }

    public function verifyEmail(Request $request)
    {
        $email = mb_strtolower(trim((string) $request->session()->get('otp_email_dang_ky', '')));
        if ($email === '') {
            return redirect()->route('dang-nhap');
        }

        $validated = $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Vui lòng nhập mã OTP gồm 6 chữ số',
            'otp.digits'   => 'Mã OTP phải gồm đúng 6 chữ số',
        ]);

        try {
            $this->otpMailService->xacThucOtp($email, OtpMailService::LOAI_DANG_KY, $validated['otp']);
        } catch (RuntimeException $e) {
            return back()->withErrors(['otp' => $e->getMessage()]);
        }

        $nd = NguoiDung::where('email', $email)->first();
        if ($nd !== null && $nd->email_xac_thuc_luc === null) {
            $nd->email_xac_thuc_luc = now();
            $nd->save();
        }
        $request->session()->forget('otp_email_dang_ky');

        return redirect()->route('dang-nhap')
            ->with('flash', 'Xác thực email thành công! Bạn có thể đăng nhập ngay.');
    }

    public function resendVerifyOtp(Request $request)
    {
        $email = mb_strtolower(trim((string) $request->session()->get('otp_email_dang_ky', '')));
        if ($email === '') {
            return redirect()->route('dang-nhap');
        }

        $nd = NguoiDung::where('email', $email)->first();
        if ($nd === null || $nd->email_xac_thuc_luc !== null) {
            $request->session()->forget('otp_email_dang_ky');
            return redirect()->route('dang-nhap');
        }

        $conLai = $this->otpMailService->conBaoNhieuGiayGuiLai($nd->email, OtpMailService::LOAI_DANG_KY, 30);
        if ($conLai > 0) {
            return back()->withErrors(['otp' => "Vui lòng đợi {$conLai} giây nữa trước khi gửi lại mã OTP."]);
        }

        try {
            $this->otpMailService->taoVaGuiOtp($nd->email, $nd->ho_ten, OtpMailService::LOAI_DANG_KY);
            return back()->with('flash', "Đã gửi lại mã OTP mới đến {$nd->email}.");
        } catch (RuntimeException $e) {
            return back()->withErrors(['otp' => $e->getMessage()]);
        }
    }

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendForgotOtp(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'Vui lòng nhập địa chỉ email',
            'email.email'    => 'Địa chỉ email không hợp lệ',
        ]);

        $email = mb_strtolower(trim($validated['email']));
        $nd = NguoiDung::where('email', $email)->first();

        if ($nd !== null) {
            try {
                $this->otpMailService->taoVaGuiOtp($nd->email, $nd->ho_ten, OtpMailService::LOAI_QUEN_MAT_KHAU);
            } catch (RuntimeException $e) {
                return back()->withInput()->withErrors(['email' => $e->getMessage()]);
            }
        }

        $request->session()->put('otp_email_quen_mk', $email);
        $request->session()->forget('otp_quen_mk_hop_le');

        return redirect()->route('quen-mat-khau.verify.show')
            ->with('flash', "Nếu email {$email} tồn tại trong hệ thống, mã OTP 6 số đã được gửi tới hộp thư của bạn.");
    }

    public function showVerifyResetOtp(Request $request)
    {
        $email = (string) $request->session()->get('otp_email_quen_mk', '');
        if ($email === '') {
            return redirect()->route('quen-mat-khau.show');
        }
        $giayCho = $this->otpMailService->conBaoNhieuGiayGuiLai($email, OtpMailService::LOAI_QUEN_MAT_KHAU, 30);
        return view('auth.verify-reset-otp', compact('email', 'giayCho'));
    }

    public function verifyResetOtp(Request $request)
    {
        $email = mb_strtolower(trim((string) $request->session()->get('otp_email_quen_mk', '')));
        if ($email === '') {
            return redirect()->route('quen-mat-khau.show');
        }

        $validated = $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Vui lòng nhập mã OTP gồm 6 chữ số',
            'otp.digits'   => 'Mã OTP phải gồm đúng 6 chữ số',
        ]);

        $nd = NguoiDung::where('email', $email)->first();
        if ($nd === null) {
            return back()->withErrors(['otp' => 'Mã OTP không hợp lệ hoặc đã hết hạn.']);
        }

        try {
            $this->otpMailService->xacThucOtp($email, OtpMailService::LOAI_QUEN_MAT_KHAU, $validated['otp']);
        } catch (RuntimeException $e) {
            return back()->withErrors(['otp' => $e->getMessage()]);
        }

        $request->session()->put('otp_quen_mk_hop_le', $email);
        $request->session()->forget('otp_email_quen_mk');

        return redirect()->route('dat-lai-mat-khau.show')
            ->with('flash', 'Xác thực OTP thành công! Bây giờ bạn có thể đặt lại mật khẩu mới.');
    }

    public function resendForgotOtp(Request $request)
    {
        $email = mb_strtolower(trim((string) $request->session()->get('otp_email_quen_mk', '')));
        if ($email === '') {
            return redirect()->route('quen-mat-khau.show');
        }

        $conLai = $this->otpMailService->conBaoNhieuGiayGuiLai($email, OtpMailService::LOAI_QUEN_MAT_KHAU, 30);
        if ($conLai > 0) {
            return back()->withErrors(['otp' => "Vui lòng đợi {$conLai} giây nữa trước khi gửi lại mã OTP."]);
        }

        $nd = NguoiDung::where('email', $email)->first();
        if ($nd !== null) {
            try {
                $this->otpMailService->taoVaGuiOtp($nd->email, $nd->ho_ten, OtpMailService::LOAI_QUEN_MAT_KHAU);
            } catch (RuntimeException $e) {
                return back()->withErrors(['otp' => $e->getMessage()]);
            }
        }

        return back()->with('flash', "Đã gửi lại mã OTP mới tới {$email} (nếu tài khoản tồn tại).");
    }

    public function showResetPassword(Request $request)
    {
        $email = (string) $request->session()->get('otp_quen_mk_hop_le', '');
        if ($email === '') {
            return redirect()->route('quen-mat-khau.show');
        }
        return view('auth.reset-password', compact('email'));
    }

    public function resetPassword(Request $request)
    {
        $email = mb_strtolower(trim((string) $request->session()->get('otp_quen_mk_hop_le', '')));
        if ($email === '') {
            return redirect()->route('quen-mat-khau.show');
        }

        $validated = $request->validate([
            'mat_khau_moi' => ['required', 'string', 'min:8'],
            'xac_nhan_moi' => ['required', 'same:mat_khau_moi'],
        ], [
            'mat_khau_moi.required' => 'Mật khẩu mới phải có ít nhất 8 ký tự',
            'mat_khau_moi.min'      => 'Mật khẩu mới phải có ít nhất 8 ký tự',
            'xac_nhan_moi.required' => 'Mật khẩu xác nhận không khớp',
            'xac_nhan_moi.same'     => 'Mật khẩu xác nhận không khớp',
        ]);

        $nd = NguoiDung::where('email', $email)->first();
        if ($nd === null) {
            return redirect()->route('quen-mat-khau.show');
        }

        $nd->mat_khau = Hash::make($validated['mat_khau_moi']);
        if ($nd->email_xac_thuc_luc === null) {
            $nd->email_xac_thuc_luc = now();
        }
        $nd->save();

        DangNhapSai::where('email', $email)->delete();
        $request->session()->forget('otp_quen_mk_hop_le');

        return redirect()->route('dang-nhap')
            ->with('flash', 'Đặt lại mật khẩu thành công! Bạn có thể đăng nhập bằng mật khẩu mới.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showProfile(Request $request)
    {
        return view('auth.profile', ['nd' => $request->user()]);
    }

    public function updateProfile(Request $request)
    {
        $validated = $request->validate([
            'ho_ten' => ['required', 'string', 'min:2', 'max:100'],
        ], [
            'ho_ten.required' => 'Họ tên phải từ 2 – 100 ký tự',
            'ho_ten.min'      => 'Họ tên phải từ 2 – 100 ký tự',
            'ho_ten.max'      => 'Họ tên phải từ 2 – 100 ký tự',
        ]);

        $nd = $request->user();
        $nd->ho_ten = trim($validated['ho_ten']);
        $nd->save();

        return redirect()->route('tai-khoan.show')->with('flash', 'Đã cập nhật thông tin tài khoản.');
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'mat_khau_cu'  => ['required', 'string'],
            'mat_khau_moi' => ['required', 'string', 'min:8'],
            'xac_nhan_moi' => ['required', 'same:mat_khau_moi'],
        ], [
            'mat_khau_cu.required'  => 'Vui lòng nhập mật khẩu hiện tại',
            'mat_khau_moi.required' => 'Mật khẩu mới phải có ít nhất 8 ký tự',
            'mat_khau_moi.min'      => 'Mật khẩu mới phải có ít nhất 8 ký tự',
            'xac_nhan_moi.required' => 'Mật khẩu xác nhận không khớp',
            'xac_nhan_moi.same'     => 'Mật khẩu xác nhận không khớp',
        ]);

        $nd = $request->user();
        if (!Hash::check($validated['mat_khau_cu'], $nd->mat_khau)) {
            return back()->withErrors(['mat_khau_cu' => 'Mật khẩu hiện tại không đúng.']);
        }

        $nd->mat_khau = Hash::make($validated['mat_khau_moi']);
        $nd->save();

        return redirect()->route('tai-khoan.show')->with('flash', 'Đổi mật khẩu thành công!');
    }
}
