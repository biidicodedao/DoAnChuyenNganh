<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ApiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DatHangController;
use App\Http\Controllers\DonHangController;
use App\Http\Controllers\GioHangController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LienHeController;
use App\Http\Controllers\SanPhamController;
use Illuminate\Support\Facades\Route;

// Storefront
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/gioi-thieu', [HomeController::class, 'gioiThieu'])->name('gioi-thieu');
Route::get('/san-pham', [SanPhamController::class, 'index'])->name('san-pham.index');
Route::get('/san-pham/{id}', [SanPhamController::class, 'show'])->whereNumber('id')->name('san-pham.show');

// Cart
Route::get('/gio-hang', [GioHangController::class, 'index'])->name('gio-hang.index');
Route::post('/gio-hang', [GioHangController::class, 'store'])->name('gio-hang.store');

// Contact
Route::get('/lien-he', [LienHeController::class, 'create'])->name('lien-he.create');
Route::post('/lien-he', [LienHeController::class, 'store'])->name('lien-he.store');

// Auth
Route::middleware('guest')->group(function () {
    Route::get('/dang-nhap', [AuthController::class, 'showLogin'])->name('dang-nhap');
    Route::post('/dang-nhap', [AuthController::class, 'login'])->name('dang-nhap.post');
    Route::get('/dang-ky', [AuthController::class, 'showRegister'])->name('dang-ky');
    Route::post('/dang-ky', [AuthController::class, 'register'])->name('dang-ky.post');
    Route::get('/xac-thuc-email', [AuthController::class, 'showVerifyEmail'])->name('xac-thuc-email.show');
    Route::post('/xac-thuc-email', [AuthController::class, 'verifyEmail'])->name('xac-thuc-email.verify');
    Route::post('/xac-thuc-email/gui-lai', [AuthController::class, 'resendVerifyOtp'])->name('xac-thuc-email.resend');
    Route::get('/quen-mat-khau', [AuthController::class, 'showForgotPassword'])->name('quen-mat-khau.show');
    Route::post('/quen-mat-khau', [AuthController::class, 'sendForgotOtp'])->name('quen-mat-khau.send');
    Route::get('/xac-thuc-otp-mat-khau', [AuthController::class, 'showVerifyResetOtp'])->name('quen-mat-khau.verify.show');
    Route::post('/xac-thuc-otp-mat-khau', [AuthController::class, 'verifyResetOtp'])->name('quen-mat-khau.verify');
    Route::post('/xac-thuc-otp-mat-khau/gui-lai', [AuthController::class, 'resendForgotOtp'])->name('quen-mat-khau.resend');
    Route::get('/dat-lai-mat-khau', [AuthController::class, 'showResetPassword'])->name('dat-lai-mat-khau.show');
    Route::post('/dat-lai-mat-khau', [AuthController::class, 'resetPassword'])->name('dat-lai-mat-khau.reset');
});
Route::post('/dang-xuat', [AuthController::class, 'logout'])->name('dang-xuat');

// Authenticated customer routes
Route::middleware('auth')->group(function () {
    Route::get('/tai-khoan', [AuthController::class, 'showProfile'])->name('tai-khoan.show');
    Route::post('/tai-khoan', [AuthController::class, 'updateProfile'])->name('tai-khoan.update');
    Route::post('/tai-khoan/mat-khau', [AuthController::class, 'updatePassword'])->name('tai-khoan.password');
    Route::get('/dat-hang', [DatHangController::class, 'create'])->name('dat-hang.create');
    Route::post('/dat-hang', [DatHangController::class, 'store'])->name('dat-hang.store');
    Route::get('/don-hang', [DonHangController::class, 'index'])->name('don-hang.index');
    Route::get('/don-hang/{id}', [DonHangController::class, 'index'])->whereNumber('id')->name('don-hang.show');
    Route::post('/don-hang/{id}/huy', [DonHangController::class, 'cancel'])->whereNumber('id')->name('don-hang.cancel');
});

// Admin routes
Route::middleware(['auth', 'admin'])->prefix('quan-tri')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('index');
    Route::post('/don-hang/trang-thai', [AdminController::class, 'doiTrangThai'])->name('don-hang.trang-thai');
    Route::post('/ma-giam-gia', [AdminController::class, 'taoMaGiam'])->name('ma-giam-gia.store');
    Route::post('/ma-giam-gia/xoa', [AdminController::class, 'xoaMaGiam'])->name('ma-giam-gia.destroy');

    Route::get('/san-pham/them', [AdminController::class, 'createProduct'])->name('san-pham.create');
    Route::post('/san-pham/them', [AdminController::class, 'storeProduct'])->name('san-pham.store');
    Route::get('/san-pham/{id}/sua', [AdminController::class, 'editProduct'])->whereNumber('id')->name('san-pham.edit');
    Route::post('/san-pham/{id}/sua', [AdminController::class, 'updateProduct'])->whereNumber('id')->name('san-pham.update');
    Route::post('/san-pham/xoa', [AdminController::class, 'destroyProduct'])->name('san-pham.destroy');
});

// JSON APIs (web session + CSRF for storefront AJAX, Apikey for SePay webhook)
Route::prefix('api')->name('api.')->group(function () {
    Route::get('/san-pham', [ApiController::class, 'sanPham'])->name('san-pham');
    Route::get('/gio-hang', [ApiController::class, 'gioHangGet'])->name('gio-hang.get');
    Route::post('/gio-hang', [ApiController::class, 'gioHangPost'])->name('gio-hang.post');
    Route::post('/kiem-tra-ma-giam', [ApiController::class, 'kiemTraMaGiam'])->name('kiem-tra-ma-giam');
    Route::get('/kiem-tra-thanh-toan', [ApiController::class, 'kiemTraThanhToan'])->name('kiem-tra-thanh-toan');
    Route::post('/sepay-webhook', [ApiController::class, 'sepayWebhook'])->name('sepay-webhook');
});
