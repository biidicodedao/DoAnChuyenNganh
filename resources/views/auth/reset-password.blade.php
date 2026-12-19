@extends('layouts.app')

@section('title', 'Đặt lại mật khẩu')

@php
  $trang = 'dang-nhap';
@endphp

@section('content')
<main class="page-container">
  <div class="auth-card">
    <p class="eyebrow">Reset Password</p>
    <h1 class="page-title">Đặt lại mật khẩu</h1>
    <p class="inline-note">
      Nhập mã OTP 6 chữ số đã gửi tới <strong>{{ $email }}</strong> cùng mật khẩu mới của bạn.
    </p>

    <form class="variant-form" method="post" action="{{ route('dat-lai-mat-khau.reset') }}" novalidate>
      @csrf
      <div class="form-field">
        <label for="otp">Mã OTP (6 chữ số) *</label>
        <input id="otp" type="text" name="otp" inputmode="numeric" maxlength="6" placeholder="123456" required autofocus>
        @error('otp')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <div class="form-field">
        <label for="mat_khau_moi">Mật khẩu mới (tối thiểu 8 ký tự) *</label>
        <input id="mat_khau_moi" type="password" name="mat_khau_moi" required>
        @error('mat_khau_moi')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <div class="form-field">
        <label for="xac_nhan_moi">Xác nhận mật khẩu mới *</label>
        <input id="xac_nhan_moi" type="password" name="xac_nhan_moi" required>
        @error('xac_nhan_moi')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <button type="submit" class="primary-button">Đặt lại mật khẩu</button>
      <a href="{{ route('quen-mat-khau.show') }}" class="secondary-button">Gửi lại OTP khác</a>
    </form>
  </div>
</main>
@endsection
