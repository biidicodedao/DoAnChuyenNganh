@extends('layouts.app')

@section('title', 'Đăng ký')

@php $trang = 'dang-ky'; @endphp

@section('content')
<main class="page-container">
  <div class="auth-card">
    <p class="eyebrow">AURA Membership</p>
    <h1 class="page-title">Đăng ký tài khoản</h1>
    <p class="inline-note">Đã có tài khoản? <a href="{{ route('dang-nhap') }}">Đăng nhập tại đây</a>.</p>

    <form class="variant-form" method="post" action="{{ route('dang-ky.post') }}" novalidate>
      @csrf

      <div class="form-field">
        <label for="ho_ten">Họ và tên *</label>
        <input id="ho_ten" type="text" name="ho_ten" value="{{ old('ho_ten', '') }}" required>
        @error('ho_ten')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <div class="form-field">
        <label for="email">Email *</label>
        <input id="email" type="email" name="email" value="{{ old('email', '') }}" required>
        @error('email')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <div class="form-field">
        <label for="mat_khau">Mật khẩu (tối thiểu 8 ký tự) *</label>
        <input id="mat_khau" type="password" name="mat_khau" minlength="8" required>
        @error('mat_khau')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <div class="form-field">
        <label for="xac_nhan">Nhập lại mật khẩu *</label>
        <input id="xac_nhan" type="password" name="xac_nhan" minlength="8" required>
        @error('xac_nhan')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <button type="submit" class="primary-button">Tạo tài khoản</button>
    </form>
  </div>
</main>
@endsection
