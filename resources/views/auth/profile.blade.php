@extends('layouts.app')

@section('title', 'Đổi mật khẩu')

@php
  $trang = 'tai-khoan';
@endphp

@section('content')
<main class="page-container">
  <div class="auth-card">
    <p class="eyebrow">{{ $nd->ho_ten }} · {{ $nd->email }}</p>
    <h1 class="page-title" style="margin-bottom: 18px;">Đổi mật khẩu</h1>

    <form method="post" action="{{ route('tai-khoan.password') }}" novalidate>
      @csrf
      <div class="form-field">
        <label for="mk-cu">Mật khẩu hiện tại *</label>
        <input id="mk-cu" type="password" name="mat_khau_cu" required>
        @error('mat_khau_cu')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <div class="form-field">
        <label for="mk-moi">Mật khẩu mới (tối thiểu 8 ký tự) *</label>
        <input id="mk-moi" type="password" name="mat_khau_moi" required>
        @error('mat_khau_moi')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <div class="form-field">
        <label for="mk-xn">Xác nhận mật khẩu mới *</label>
        <input id="mk-xn" type="password" name="xac_nhan_moi" required>
        @error('xac_nhan_moi')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <button type="submit" class="primary-button" style="width: 100%; justify-content: center;">Cập nhật mật khẩu</button>
    </form>
  </div>
</main>
@endsection
