@extends('layouts.app')

@section('title', 'Đặt lại mật khẩu')

@php
  $trang = 'dang-nhap';
@endphp

@section('content')
<main class="page-container">
  <div class="auth-card">
    <p class="eyebrow">Step 3 · New Password</p>
    <h1 class="page-title">Đặt lại mật khẩu</h1>
    <p class="inline-note">
      Tài khoản <strong>{{ $email }}</strong> đã xác thực OTP thành công. Hãy nhập mật khẩu mới của bạn.
    </p>

    <form class="variant-form" method="post" action="{{ route('dat-lai-mat-khau.reset') }}" novalidate>
      @csrf
      <div class="form-field">
        <label for="mat_khau_moi">Mật khẩu mới (tối thiểu 8 ký tự) *</label>
        <input id="mat_khau_moi" type="password" name="mat_khau_moi" required autofocus>
        @error('mat_khau_moi')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <div class="form-field">
        <label for="xac_nhan_moi">Xác nhận mật khẩu mới *</label>
        <input id="xac_nhan_moi" type="password" name="xac_nhan_moi" required>
        @error('xac_nhan_moi')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <button type="submit" class="primary-button">Lưu mật khẩu mới</button>
    </form>
  </div>
</main>
@endsection
