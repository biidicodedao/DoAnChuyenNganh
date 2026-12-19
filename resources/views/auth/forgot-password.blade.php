@extends('layouts.app')

@section('title', 'Quên mật khẩu')

@php
  $trang = 'dang-nhap';
@endphp

@section('content')
<main class="page-container">
  <div class="auth-card">
    <p class="eyebrow">Password Recovery</p>
    <h1 class="page-title">Quên mật khẩu</h1>
    <p class="inline-note">
      Nhập email đã đăng ký tài khoản để nhận mã OTP 6 chữ số khôi phục mật khẩu.
    </p>

    <form class="variant-form" method="post" action="{{ route('quen-mat-khau.send') }}" novalidate>
      @csrf
      <div class="form-field">
        <label for="email">Email *</label>
        <input id="email" type="email" name="email" value="{{ old('email', '') }}" placeholder="name@example.com" required autofocus>
        @error('email')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <button type="submit" class="primary-button">Gửi mã OTP</button>
      <a href="{{ route('dang-nhap') }}" class="secondary-button">Quay lại đăng nhập</a>
    </form>
  </div>
</main>
@endsection
