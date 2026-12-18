@extends('layouts.app')

@section('title', '429 — Quá nhiều yêu cầu')

@section('content')
<main class="error-page">
  <div class="error-card">
    <span class="error-code" aria-hidden="true">429</span>
    <p class="eyebrow">HTTP 429 · Giới hạn tốc độ</p>
    <h1>Bạn đã gửi quá nhiều yêu cầu</h1>
    <p class="error-desc">Để bảo vệ tài khoản và hệ thống, vui lòng đợi ít phút trước khi thử lại.</p>
    <div class="error-actions">
      <a class="primary-button" href="{{ route('home') }}">Quay về Trang chủ</a>
    </div>
  </div>
</main>
@endsection
