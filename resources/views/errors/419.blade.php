@extends('layouts.app')

@section('title', '419 — Phiên làm việc hết hạn')

@section('content')
<main class="error-page">
  <div class="error-card">
    <span class="error-code" aria-hidden="true">419</span>
    <p class="eyebrow">HTTP 419 · Hết hạn bảo mật</p>
    <h1>Phiên làm việc đã hết hạn</h1>
    <p class="error-desc">Mã bảo mật (CSRF) không còn hợp lệ do trang đã mở quá lâu. Vui lòng tải lại trang và thử gửi lại biểu mẫu.</p>
    <div class="error-actions">
      <a class="primary-button" href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}">Tải lại & Thử lại</a>
      <a class="secondary-button" href="{{ route('home') }}">Quay về Trang chủ</a>
    </div>
  </div>
</main>
@endsection
