@extends('layouts.app')

@section('title', 'Xác thực email')

@php
  $trang = 'dang-ky';
@endphp

@section('content')
<main class="page-container">
  <div class="auth-card">
    <p class="eyebrow">Email Verification</p>
    <h1 class="page-title">Xác thực email</h1>
    <p class="inline-note">
      Nhập mã OTP 6 chữ số đã được gửi tới <strong>{{ $email }}</strong> (hiệu lực 10 phút).
    </p>

    <form class="variant-form" method="post" action="{{ route('xac-thuc-email.verify') }}" novalidate>
      @csrf
      <div class="form-field">
        <label for="otp">Mã OTP (6 chữ số) *</label>
        <input id="otp" type="text" name="otp" inputmode="numeric" maxlength="6" placeholder="123456" required autofocus>
        @error('otp')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <button type="submit" class="primary-button">Xác nhận email</button>
    </form>

    <form method="post" action="{{ route('xac-thuc-email.resend') }}" style="margin-top: 10px;">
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
