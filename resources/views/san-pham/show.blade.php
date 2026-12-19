@extends('layouts.app')

@section('title', $sp->ten)

@php
  $trang = 'danh-sach';
  $anhChinh = $sp->urlAnh();
  $thuVienAnh = $sp->thuVienAnh(6);
  $mauList = $sp->danhSachMauSac();
  $szList = $sp->danhSachKichCo();
  $mauMacDinh = $mauList[0] ?? '#171717';
@endphp

@section('content')
<main class="page-container">
  <div class="detail-grid">
    <div class="detail-gallery">
      <div class="detail-thumbs" aria-label="Ảnh sản phẩm">
        @foreach ($thuVienAnh as $idx => $anhUrl)
          <button type="button" class="thumb-btn {{ $idx === 0 ? 'active' : '' }}" data-img="{{ $anhUrl }}" aria-label="Xem ảnh {{ $idx + 1 }}">
            <img src="{{ $anhUrl }}" alt="{{ $sp->ten }}" width="80" height="106">
          </button>
        @endforeach
      </div>
      <div class="detail-image">
        <img id="main-product-img" src="{{ $anhChinh }}" alt="{{ $sp->ten }}" width="800" height="1066">
      </div>
    </div>

    <div class="detail-info">
      @if ($sp->noi_bat)
        <span class="detail-pill-badge">New Arrivals</span>
      @elseif ($sp->gia_goc && $sp->gia_goc > $sp->gia)
        <span class="detail-pill-badge">Sale</span>
      @else
        <span class="detail-pill-badge">{{ $sp->danhMuc?->ten ?? $sp->gioi_tinh }}</span>
      @endif

      <h1>{{ $sp->ten }}</h1>
      <p class="detail-price">
        {{ \App\Support\AuraHelper::vnd($sp->gia) }}
        @if ($sp->gia_goc && $sp->gia_goc > $sp->gia)
          <span class="price-old">{{ \App\Support\AuraHelper::vnd($sp->gia_goc) }}</span>
        @endif
      </p>

      @if ($sp->ton_kho > 0)
        <form class="variant-form" id="add-to-cart-form" method="post" action="{{ route('gio-hang.store') }}" data-product-id="{{ $sp->id }}">
          @csrf
          <input type="hidden" name="hanh_dong" value="them">
          <input type="hidden" name="id" value="{{ $sp->id }}">

          <div class="variant-block">
            <div class="variant-label">
              Màu sắc: <strong id="selected-color-name">{{ \App\Support\AuraHelper::tenMau($mauMacDinh) }}</strong>
            </div>
            <div class="color-radio-group" role="radiogroup" aria-label="Chọn màu sắc">
              @foreach ($mauList as $idx => $mau)
                @php $tenM = \App\Support\AuraHelper::tenMau($mau); @endphp
                <label class="color-radio-item">
                  <input type="radio"
                         name="mau_sac"
                         value="{{ $mau }}"
                         data-color-name="{{ $tenM }}"
                         @checked($idx === 0)>
                  <span class="color-swatch-box {{ \App\Support\AuraHelper::lopMau($mau) }}" title="{{ $tenM }}"></span>
                </label>
              @endforeach
            </div>
          </div>

          @if (!empty($szList))
            <div class="variant-block">
              <div class="variant-label">Size</div>
              <div class="size-radio-group" role="radiogroup" aria-label="Chọn kích cỡ">
                @foreach ($szList as $idx => $sz)
                  <label class="size-radio-item">
                    <input type="radio" name="kich_co" value="{{ $sz }}" @checked($idx === 0)>
                    <span class="size-pill-btn">{{ $sz }}</span>
                  </label>
                @endforeach
              </div>
            </div>
          @endif

          <div class="qty-inline-row">
            <label class="variant-label" for="sl">Số lượng:</label>
            <div class="qty-pill">
              <button type="button" class="qty-pill-btn" id="qty-minus" aria-label="Giảm số lượng">−</button>
              <input id="sl" class="qty-pill-input" type="number" name="sl" value="1" min="1" max="{{ min(99, $sp->ton_kho) }}" required>
              <button type="button" class="qty-pill-btn" id="qty-plus" aria-label="Tăng số lượng">+</button>
            </div>
            <span class="stock-note">Còn {{ $sp->ton_kho }} sản phẩm</span>
          </div>

          <div class="cta-stack">
            <button type="submit" name="mua_ngay" value="1" class="btn-buy-now">MUA NGAY</button>
            <button type="submit" id="btn-add-ajax" class="btn-add-outline">THÊM VÀO GIỎ HÀNG</button>
          </div>

          <p id="cart-feedback" class="toast-live" aria-live="polite"></p>
        </form>
      @else
        <p class="badge badge-red">Tạm hết hàng</p>
      @endif

      <div class="detail-desc-block">
        <p class="detail-desc">{{ $sp->mo_ta }}</p>
        <p class="inline-note">SKU: {{ $sp->sku }} · Danh mục: {{ $sp->danhMuc?->ten ?? '' }}</p>
      </div>
    </div>
  </div>

  @if ($lienQuan->isNotEmpty())
    <section class="collection" aria-labelledby="related-title">
      <div class="collection-heading">
        <div>
          <p class="eyebrow">Gợi ý phối đồ</p>
          <h2 id="related-title">Sản phẩm cùng danh mục</h2>
        </div>
      </div>
      <div class="product-grid">
        @foreach ($lienQuan as $lq)
          <article class="product-card">
            <a class="product-image" href="{{ route('san-pham.show', $lq->id) }}">
              <img src="{{ $lq->urlAnh() }}" alt="{{ $lq->ten }}" width="600" height="800" loading="lazy">
            </a>
            <div class="product-details">
              <div>
                <h3><a href="{{ route('san-pham.show', $lq->id) }}">{{ $lq->ten }}</a></h3>
                <p class="product-price">{{ \App\Support\AuraHelper::vnd($lq->gia) }}</p>
              </div>
            </div>
          </article>
        @endforeach
      </div>
    </section>
  @endif
</main>
@endsection

@push('scripts')
  <script type="module" src="{{ asset('js/gio-hang.js') }}"></script>
@endpush
