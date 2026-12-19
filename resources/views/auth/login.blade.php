@extends('layouts.app')

@section('title', 'Đăng nhập')

@php
  $trang = 'dang-nhap';
  $err = $loiAuth ?? session('loiAuth', '');
@endphp

@section('content')
<main class="page-container">
  <div class="auth-card">
    <p class="eyebrow">Sign In</p>
    <h1 class="page-title">Đăng nhập</h1>
    <p class="inline-note">Chưa có tài khoản? <a href="{{ route('dang-ky') }}">Đăng ký ngay</a>.</p>

    @if ($err !== '')
      <div class="alert-error" role="alert">{{ $err }}</div>
    @endif

    <form class="variant-form" method="post" action="{{ route('dang-nhap.post') }}" novalidate>
      @csrf

      <div class="form-field">
        <label for="email">Email *</label>
        <input id="email" type="email" name="email" value="{{ $oldEmail ?? old('email', '') }}" required>
      </div>

      <div class="form-field">
        <label for="mat_khau">Mật khẩu *</label>
        <input id="mat_khau" type="password" name="mat_khau" required>
      </div>

      <p class="inline-note" style="margin: -4px 0 10px; text-align: right;">
        <a href="{{ route('quen-mat-khau.show') }}">Quên mật khẩu?</a>
      </p>

      <button type="submit" class="primary-button">Đăng nhập</button>
      <a href="{{ route('dang-ky') }}" class="secondary-button">Tạo tài khoản mới (Đăng ký)</a>
    </form>

    <p class="inline-note">
      Tài khoản thử (mật khẩu <strong>matkhau123</strong>):<br>
      Quản trị: <code>admin@aurastudio.vn</code> · Khách: <code>lan@aurastudio.vn</code>
    </p>
  </div>
</main>
@endsection
