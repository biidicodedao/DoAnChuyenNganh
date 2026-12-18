@extends('layouts.app')

@section('title', 'Tài khoản của tôi')

@php
  $trang = 'tai-khoan';
@endphp

@section('content')
<main class="page-container">
  <div class="collection-heading">
    <div>
      <p class="eyebrow">Hồ sơ cá nhân</p>
      <h1 class="page-title">Tài khoản của tôi</h1>
    </div>
  </div>

  <div class="checkout-layout">
    <section class="checkout-card">
      <h2 class="checkout-card-title">Thông tin cá nhân</h2>
      <form method="post" action="{{ route('tai-khoan.update') }}" novalidate>
        @csrf
        <div class="form-field">
          <label for="tk-email">Email đăng nhập</label>
          <input id="tk-email" type="email" value="{{ $nd->email }}" readonly>
        </div>

        <div class="form-field">
          <label for="tk-hoten">Họ và tên *</label>
          <input id="tk-hoten" type="text" name="ho_ten" value="{{ old('ho_ten', $nd->ho_ten) }}" required>
          @error('ho_ten')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="form-field">
          <label>Vai trò</label>
          <input type="text" value="{{ $nd->laQuanTri() ? 'Quản trị viên' : 'Khách hàng' }}" readonly>
        </div>

        <button type="submit" class="primary-button">Lưu thông tin</button>
      </form>
    </section>

    <section class="checkout-card">
      <h2 class="checkout-card-title">Đổi mật khẩu</h2>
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

        <button type="submit" class="primary-button">Đổi mật khẩu</button>
      </form>
    </section>
  </div>
</main>
@endsection
