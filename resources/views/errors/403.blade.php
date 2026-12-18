@extends('layouts.app')

@section('title', '403 — Không có quyền truy cập')

@section('content')
<main class="error-page">
  <div class="error-card">
    <span class="error-code" aria-hidden="true">403</span>
    <p class="eyebrow">HTTP 403 · Truy cập bị từ chối</p>
    <h1>Bạn không có quyền truy cập trang này</h1>
    <p class="error-desc">
      {{ $exception?->getMessage() ?: 'Chức năng này chỉ dành cho Quản trị viên hoặc chủ sở hữu dữ liệu. Vui lòng kiểm tra lại tài khoản đăng nhập của bạn.' }}
    </p>
    <div class="error-actions">
      <a class="primary-button" href="{{ route('home') }}">Quay về Trang chủ</a>
      <a class="secondary-button" href="{{ route('dang-nhap') }}">Đăng nhập tài khoản khác</a>
    </div>
    <div class="error-meta">
      <span>Cần hỗ trợ? <a href="{{ route('lien-he.create') }}">Liên hệ CSKH AURA STUDIO</a></span>
    </div>
  </div>
</main>
@endsection
