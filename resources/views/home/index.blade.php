@extends('layouts.app')

@section('title', 'Trang chủ')

@php $trang = 'index'; @endphp

@section('content')
<main>
  <section class="hero" aria-labelledby="hero-title">
    <img src="https://images.unsplash.com/photo-1603189343302-e603f7add05a?auto=format&fit=crop&w=1800&q=85" alt="Người mẫu trong thiết kế áo khoác đen tối giản" width="1800" height="1012">
    <div class="hero-overlay"></div>
    <div class="hero-content">
      <p>Edition No. 05 — 2026</p>
      <h1 id="hero-title">Autumn / Winter<br>Collection</h1>
      <a class="primary-button" href="{{ route('san-pham.index') }}">Khám phá bộ sưu tập ↗</a>
    </div>
  </section>

  <section class="collection" aria-labelledby="collection-title">
    <div class="collection-heading">
      <div>
        <p class="eyebrow">The latest edit</p>
        <h2 id="collection-title">Sản phẩm nổi bật</h2>
      </div>
      <a class="secondary-button" href="{{ route('san-pham.index') }}">Xem tất cả</a>
    </div>

    <div class="product-grid">
      @foreach ($moiVe as $sp)
        <article class="product-card">
          <a class="product-image" href="{{ route('san-pham.show', $sp->id) }}">
            <img src="{{ $sp->urlAnh() }}" alt="{{ $sp->ten }}" width="600" height="800" loading="lazy">
            @if ($sp->gia_goc && $sp->gia_goc > $sp->gia)
              <span class="sale-badge">Sale</span>
            @endif
            @if ($sp->ton_kho === 0)
              <span class="out-badge">Hết hàng</span>
            @endif
          </a>
          <div class="product-details">
            <div>
              <h3><a href="{{ route('san-pham.show', $sp->id) }}">{{ $sp->ten }}</a></h3>
              <p class="product-price">
                {{ \App\Support\AuraHelper::vnd($sp->gia) }}
                @if ($sp->gia_goc && $sp->gia_goc > $sp->gia)
                  <span class="price-old">{{ \App\Support\AuraHelper::vnd($sp->gia_goc) }}</span>
                @endif
              </p>
            </div>
            <div class="swatches" aria-label="Màu sắc có sẵn">
              @foreach ($sp->danhSachMauSac() as $mau)
                <span class="swatch {{ \App\Support\AuraHelper::lopMau($mau) }}"></span>
              @endforeach
            </div>
          </div>
        </article>
      @endforeach
    </div>
  </section>

  @if ($daXem->isNotEmpty())
    <section class="collection" aria-labelledby="recent-title">
      <div class="collection-heading">
        <div>
          <p class="eyebrow">Lịch sử duyệt</p>
          <h2 id="recent-title">Đã xem gần đây</h2>
        </div>
      </div>
      <div class="product-grid">
        @foreach ($daXem as $sp)
          <article class="product-card">
            <a class="product-image" href="{{ route('san-pham.show', $sp->id) }}">
              <img src="{{ $sp->urlAnh() }}" alt="{{ $sp->ten }}" width="600" height="800" loading="lazy">
            </a>
            <div class="product-details">
              <div>
                <h3><a href="{{ route('san-pham.show', $sp->id) }}">{{ $sp->ten }}</a></h3>
                <p class="product-price">{{ \App\Support\AuraHelper::vnd($sp->gia) }}</p>
              </div>
            </div>
          </article>
        @endforeach
      </div>
    </section>
  @endif
</main>
@endsection
