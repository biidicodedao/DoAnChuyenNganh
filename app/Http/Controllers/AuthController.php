<?php

namespace App\Http\Controllers;

use App\Models\DangNhapSai;
use App\Models\NguoiDung;
use App\Support\AuraHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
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
        $validated = $request->validate([
            'ho_ten'   => ['required', 'string', 'min:2', 'max:100'],
            'email'    => ['required', 'email', 'max:255', 'unique:nguoi_dung,email'],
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

        NguoiDung::create([
            'ho_ten'   => trim($validated['ho_ten']),
            'email'    => mb_strtolower(trim($validated['email'])),
            'mat_khau' => Hash::make($validated['mat_khau']),
            'vai_tro'  => 'khach_hang',
        ]);

        return redirect()->route('dang-nhap')
            ->with('flash', 'Đăng ký thành công! Bạn có thể đăng nhập ngay.');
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
