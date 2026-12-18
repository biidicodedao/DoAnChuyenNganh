@extends('layouts.app')

@section('title', '404 — Không tìm thấy trang')

@section('content')
<main class="error-page">
  <div class="error-card">
    <span class="error-code" aria-hidden="true">404</span>
    <p class="eyebrow">HTTP 404 · Không tìm thấy</p>
    <h1>Không tìm thấy nội dung bạn yêu cầu</h1>
    <p class="error-desc">Sản phẩm, đơn hàng hoặc đường dẫn này không tồn tại, đã hết hạn hoặc vừa được gỡ bỏ khỏi hệ thống.</p>
    <div class="error-actions">
      <a class="primary-button" href="{{ route('home') }}">Quay về Trang chủ</a>
      <a class="secondary-button" href="{{ route('san-pham.index') }}">Khám phá sản phẩm</a>
    </div>
    <div class="error-meta">
      <span>Hoặc thử <a href="{{ route('don-hang.index') }}">kiểm tra đơn hàng</a> · <a href="{{ route('lien-he.create') }}">liên hệ hỗ trợ</a></span>
    </div>
  </div>
</main>
@endsection
