@extends('layouts.app')

@section('title', 'Xác thực OTP khôi phục mật khẩu')

@php
  $trang = 'dang-nhap';
@endphp

@section('content')
<main class="page-container">
  <div class="auth-card">
    <p class="eyebrow">Step 2 · Verify OTP</p>
    <h1 class="page-title">Nhập mã OTP</h1>
    <p class="inline-note">
      Vui lòng nhập mã OTP 6 chữ số đã được gửi tới <strong>{{ $email }}</strong> trước khi đặt lại mật khẩu mới.
    </p>

    <form class="variant-form" method="post" action="{{ route('quen-mat-khau.verify') }}" novalidate>
      @csrf
      <div class="form-field">
        <label for="otp">Mã OTP (6 chữ số) *</label>
        <input id="otp" type="text" name="otp" inputmode="numeric" maxlength="6" placeholder="123456" required autofocus>
        @error('otp')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <button type="submit" class="primary-button">Xác nhận mã OTP</button>
    </form>

    <form method="post" action="{{ route('quen-mat-khau.resend') }}" style="margin-top: 10px;">
      @csrf
      <button
        type="submit"
        id="btn-gui-lai-otp"
        class="secondary-button"
        data-wait-seconds="{{ (int) ($giayCho ?? 0) }}"
        data-label="Gửi lại mã OTP mới"
        style="width: 100%; justify-content: center;"
        @disabled(($giayCho ?? 0) > 0)
      >Gửi lại mã OTP mới{{ ($giayCho ?? 0) > 0 ? ' (' . (int) $giayCho . 's)' : '' }}</button>
    </form>
  </div>
</main>
@endsection

@push('scripts')
  <script type="module" src="{{ asset('js/otp-countdown.js') }}"></script>
@endpush
