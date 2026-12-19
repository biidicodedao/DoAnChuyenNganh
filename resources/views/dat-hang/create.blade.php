@extends('layouts.app')

@section('title', 'Thanh toán đơn hàng')

@php
  $trang = 'gio-hang';
  $nd = auth()->user();
  $phuongThuc = old('phuong_thuc', 'COD');
@endphp

@section('content')
<main class="page-container">
  <div class="collection-heading">
    <div>
      <p class="eyebrow">Checkout</p>
      <h1 class="page-title">Thanh toán đơn hàng</h1>
    </div>
  </div>

  @if (session('loiChung'))
    <div class="alert-error" role="alert">{{ session('loiChung') }}</div>
  @endif

  <div class="checkout-layout">
    <form id="checkout-form" class="checkout-left" method="post" action="{{ route('dat-hang.store') }}" novalidate>
      @csrf
      <input type="hidden" name="ma_giam_gia" id="ma_giam_gia_hidden" value="{{ old('ma_giam_gia', '') }}">

      <section class="checkout-card">
        <h2 class="checkout-card-title">Thông tin giao hàng</h2>

        <div class="form-field">
          <label for="ho_ten">Họ và tên người nhận *</label>
          <input id="ho_ten" type="text" name="ho_ten" value="{{ old('ho_ten', $nd->ho_ten) }}" placeholder="Nguyễn Văn A" required>
          @error('ho_ten')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="checkout-row-2">
          <div class="form-field">
            <label for="sdt">Số điện thoại *</label>
            <div class="phone-input-wrap">
              <input id="sdt" type="tel" name="sdt" value="{{ old('sdt', '') }}" placeholder="0905 123 456" required>
              <span class="phone-flag" aria-label="Việt Nam">VN</span>
            </div>
            @error('sdt')<p class="field-error">{{ $message }}</p>@enderror
          </div>

          <div class="form-field">
            <label for="quoc_gia">Quốc gia</label>
            <input id="quoc_gia" type="text" value="Việt Nam" readonly>
          </div>
        </div>

        <div class="form-field">
          <label for="tinh_thanh">Tỉnh / Thành phố (63 tỉnh thành) *</label>
          <select id="tinh_thanh" name="tinh_thanh" required>
            <option value="">-- Chọn Tỉnh / Thành phố --</option>
            @foreach ($dsTinh as $tp)
              <option value="{{ $tp }}" @selected(old('tinh_thanh') === $tp)>{{ $tp }}</option>
            @endforeach
          </select>
          @error('tinh_thanh')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="checkout-row-2">
          <div class="form-field">
            <label for="quan_huyen">Quận / Huyện</label>
            <select id="quan_huyen" name="quan_huyen">
              <option value="">-- Chọn Quận / Huyện --</option>
            </select>
          </div>

          <div class="form-field">
            <label for="phuong_xa">Phường / Xã</label>
            <select id="phuong_xa" name="phuong_xa">
              <option value="">-- Chọn Phường / Xã --</option>
            </select>
          </div>
        </div>

        <div class="form-field">
          <label for="dia_chi">Địa chỉ, số nhà, tên đường *</label>
          <input id="dia_chi" type="text" name="dia_chi" value="{{ old('dia_chi', '') }}" placeholder="Ví dụ: 123 Lê Duẩn" required>
          @error('dia_chi')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="form-field">
          <label for="ghi_chu">Ghi chú giao hàng (tùy chọn)</label>
          <textarea id="ghi_chu" name="ghi_chu" rows="2" placeholder="Giao giờ hành chính, gọi trước khi giao...">{{ old('ghi_chu', '') }}</textarea>
        </div>
      </section>

      <section class="checkout-card">
        <h2 class="checkout-card-title">Phương thức giao hàng</h2>
        <div id="shipping-method-box">
          <div class="shipping-placeholder">Chọn Tỉnh/Thành phố để xem phương thức giao hàng</div>
        </div>
      </section>

      <section class="checkout-card">
        <h2 class="checkout-card-title">Phương thức thanh toán</h2>
        <div class="pay-options">
          <label class="pay-option {{ $phuongThuc === 'COD' ? 'is-selected' : '' }}">
            <input type="radio" name="phuong_thuc" value="COD" @checked($phuongThuc === 'COD')>
            <div>
              <strong>Thanh toán khi giao hàng (COD)</strong>
              <p class="pay-sub">Kiểm tra hàng và thanh toán tiền mặt cho shipper khi nhận.</p>
            </div>
          </label>

          <label class="pay-option {{ $phuongThuc === 'BANK_TRANSFER' ? 'is-selected' : '' }}">
            <input type="radio" name="phuong_thuc" value="BANK_TRANSFER" @checked($phuongThuc === 'BANK_TRANSFER')>
            <div>
              <strong>Chuyển khoản qua ngân hàng (VietQR · Tự động xác nhận)</strong>
              <p class="pay-sub">Bấm Đặt hàng để hiển thị mã VietQR riêng theo đơn hàng.</p>
            </div>
          </label>
        </div>
      </section>
    </form>

    <aside class="checkout-right">
      <section class="checkout-card">
        <h2 class="checkout-card-title">Giỏ hàng ({{ count($mucGio) }})</h2>
        <div class="checkout-items">
          @foreach ($mucGio as $muc)
            @php $sp = $dsSp->get((int) $muc['san_pham_id']); if (!$sp) continue; @endphp
            <div class="checkout-item">
              <img class="checkout-thumb" src="{{ $sp->urlAnh() }}" alt="{{ $sp->ten }}" width="64" height="76">
              <div class="checkout-item-info">
                <p class="checkout-item-name">{{ $sp->ten }}</p>
                <span class="checkout-item-variant">@if($muc['kich_co'] !== ''){{ $muc['kich_co'] }} · @endif{{ \App\Support\AuraHelper::tenMau($muc['mau_sac']) }}</span>
                <div class="checkout-item-bottom">
                  <strong>{{ \App\Support\AuraHelper::vnd($sp->gia * (int) $muc['so_luong']) }}</strong>
                  <span class="checkout-item-qty">SL: {{ (int) $muc['so_luong'] }}</span>
                </div>
              </div>
            </div>
          @endforeach
        </div>
      </section>

      <section class="checkout-card">
        <h2 class="checkout-card-title">Mã giảm giá</h2>
        <div class="coupon-input-row">
          <input id="ma_giam_gia_input" type="text" value="{{ old('ma_giam_gia', '') }}" placeholder="Nhập mã giảm giá (nếu có)" maxlength="32">
          <button type="button" id="btn-ap-dung-ma" class="secondary-button">Áp dụng</button>
        </div>
        <p id="thong-bao-ma" class="coupon-msg" hidden></p>
      </section>

      <section class="checkout-card checkout-sticky" data-tong-hang="{{ (int) $tong }}">
        <h2 class="checkout-card-title">Tóm tắt đơn hàng</h2>
        <div class="summary-row">
          <span>Tổng tiền hàng</span>
          <strong>{{ \App\Support\AuraHelper::vnd($tong) }}</strong>
        </div>
        <div class="summary-row">
          <span>Phí vận chuyển</span>
          <strong>Miễn phí</strong>
        </div>
        <div class="summary-row" id="dong-giam-gia" hidden>
          <span>Giảm giá (<span id="ten-ma-giam"></span>)</span>
          <strong id="so-tien-giam-text">-0đ</strong>
        </div>
        <div class="summary-row summary-total">
          <span>Tổng thanh toán</span>
          <strong id="tong-thanh-toan-text">{{ \App\Support\AuraHelper::vnd($tong) }}</strong>
        </div>

        <button type="submit" form="checkout-form" id="btn-dat-hang-submit" class="primary-button checkout-submit">
          Đặt hàng ({{ \App\Support\AuraHelper::vnd($tong) }})
        </button>
      </section>
    </aside>
  </div>
</main>
@endsection

@push('scripts')
  <script type="module" src="{{ asset('js/dat-hang.js') }}"></script>
@endpush
