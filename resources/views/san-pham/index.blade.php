@extends('layouts.app')

@section('title', 'Sản phẩm')

@php $trang = 'danh-sach'; @endphp

@section('content')
<main class="collection">
  <div class="collection-heading">
    <div>
      <p class="eyebrow">Bộ sưu tập AURA STUDIO</p>
      <h1>Danh sách sản phẩm</h1>
    </div>
    <p class="collection-count" id="result-count" aria-live="polite">{{ $ds->total() }} sản phẩm</p>
  </div>

  <form class="filter-bar" method="get" action="{{ route('san-pham.index') }}">
    <div class="filter-group">
      <label class="sr-only" for="filter-q">Từ khóa</label>
      <input id="filter-q" type="search" name="q" placeholder="Tìm tên sản phẩm (vd: áo khoác, Levi's)..." value="{{ $loc['q'] }}">

      <label class="sr-only" for="filter-dm">Danh mục</label>
      <select id="filter-dm" name="dm">
        <option value="">Tất cả danh mục</option>
        @foreach ($dsDanhMuc as $dm)
          <option value="{{ $dm->id }}" @selected($loc['dm'] === (int) $dm->id)>
            {{ $dm->ten }}
          </option>
        @endforeach
      </select>

      <label class="sr-only" for="filter-gt">Giới tính</label>
      <select id="filter-gt" name="gt">
        <option value="">Mọi giới tính</option>
        @foreach (['Women', 'Men', 'Unisex'] as $gtOpt)
          <option value="{{ $gtOpt }}" @selected($loc['gt'] === $gtOpt)>{{ $gtOpt }}</option>
        @endforeach
      </select>

      <label class="sr-only" for="filter-gia">Giá tối đa</label>
      <select id="filter-gia" name="gia">
        <option value="">Mọi mức giá</option>
        @foreach ([1000000 => 'Dưới 1.000.000₫', 1500000 => 'Dưới 1.500.000₫', 2000000 => 'Dưới 2.000.000₫'] as $muc => $nhan)
          <option value="{{ $muc }}" @selected($loc['giaToiDa'] === $muc)>{{ $nhan }}</option>
        @endforeach
      </select>
    </div>

    <div class="filter-group">
      <label class="sr-only" for="filter-sx">Sắp xếp</label>
      <select id="filter-sx" name="sx">
        @foreach ($kieuSx as $ma => $nhan)
          <option value="{{ $ma }}" @selected($sx === $ma)>{{ $nhan }}</option>
        @endforeach
      </select>
      <button type="submit" class="primary-button">Lọc</button>
      <a href="{{ route('san-pham.index') }}" class="secondary-button">Đặt lại</a>
    </div>
  </form>

  <div id="live-search-status" class="inline-note" aria-live="polite"></div>

  @if ($ds->isNotEmpty())
    <div class="product-grid" id="product-grid">
      @foreach ($ds as $sp)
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
            <div class="swatches" aria-label="Màu sắc">
              @foreach ($sp->danhSachMauSac() as $mau)
                <span class="swatch {{ \App\Support\AuraHelper::lopMau($mau) }}"></span>
              @endforeach
            </div>
          </div>
        </article>
      @endforeach
    </div>

    @if ($ds->lastPage() > 1)
      <nav class="pagination" aria-label="Phân trang">
        @if ($ds->currentPage() > 1)
          <a href="{{ $ds->previousPageUrl() }}">← Trước</a>
        @endif
        @for ($i = 1; $i <= $ds->lastPage(); $i++)
          <a href="{{ $ds->url($i) }}" class="{{ $i === $ds->currentPage() ? 'active' : '' }}" @if($i === $ds->currentPage()) aria-current="page" @endif>
            {{ $i }}
          </a>
        @endfor
        @if ($ds->hasMorePages())
          <a href="{{ $ds->nextPageUrl() }}">Sau →</a>
        @endif
      </nav>
    @endif
  @else
    <div class="empty-state" id="product-grid">
      <p>Không tìm thấy sản phẩm nào phù hợp với bộ lọc hiện tại.</p>
      <a class="secondary-button" href="{{ route('san-pham.index') }}">Xem tất cả sản phẩm</a>
    </div>
  @endif
</main>
@endsection

@push('scripts')
  <script type="module" src="{{ asset('js/tim-kiem.js') }}"></script>
@endpush
