@extends('layouts.app')

@section('title', 'Giỏ hàng')

@php
  $trang = 'gio-hang';
  $gioService = app(\App\Services\GioHangService::class);
@endphp

@section('content')
<main class="page-container">
  <div class="collection-heading">
    <div>
      <p class="eyebrow">Shopping Bag</p>
      <h1 class="page-title">Giỏ hàng của bạn</h1>
    </div>
    <p class="collection-count">{{ $gioService->soMon() }} sản phẩm</p>
  </div>

  @if (empty($mucGio))
    <div class="empty-state">
      <p>Giỏ hàng hiện đang trống.</p>
      <a class="primary-button" href="{{ route('san-pham.index') }}">Tiếp tục mua sắm</a>
    </div>
  @else
    <div class="table-scroll">
      <table class="data-table">
        <thead>
          <tr>
            <th>Sản phẩm</th>
            <th>Phân loại</th>
            <th>Đơn giá</th>
            <th>Số lượng</th>
            <th>Thành tiền</th>
            <th>Thao tác</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($mucGio as $khoa => $muc)
            @php
              $sp = $dsSp->get((int) $muc['san_pham_id']);
              if ($sp === null) continue;
              $sl = (int) $muc['so_luong'];
              $thanhTien = $sp->gia * $sl;
            @endphp
            <tr>
              <td>
                <a href="{{ route('san-pham.show', $sp->id) }}">
                  <img class="cart-thumb" src="{{ $sp->urlAnh() }}" alt="{{ $sp->ten }}" width="56" height="72">
                  <strong>{{ $sp->ten }}</strong>
                </a>
              </td>
              <td>@if($muc['kich_co'] !== '')Size: {{ $muc['kich_co'] }} · @endif Màu: {{ \App\Support\AuraHelper::tenMau($muc['mau_sac']) }}</td>
              <td>{{ \App\Support\AuraHelper::vnd($sp->gia) }}</td>
              <td>
                <div class="qty-pill" aria-label="Điều chỉnh số lượng">
                  <form class="inline-form" method="post" action="{{ route('gio-hang.store') }}">
                    @csrf
                    <input type="hidden" name="hanh_dong" value="cap_nhat">
                    <input type="hidden" name="khoa" value="{{ $khoa }}">
                    <input type="hidden" name="sl" value="{{ max(1, $sl - 1) }}">
                    <button type="submit" class="qty-pill-btn" aria-label="Giảm số lượng" @disabled($sl <= 1)>−</button>
                  </form>
                  <span class="qty-pill-val">{{ $sl }}</span>
                  <form class="inline-form" method="post" action="{{ route('gio-hang.store') }}">
                    @csrf
                    <input type="hidden" name="hanh_dong" value="cap_nhat">
                    <input type="hidden" name="khoa" value="{{ $khoa }}">
                    <input type="hidden" name="sl" value="{{ min(99, max(1, $sp->ton_kho), $sl + 1) }}">
                    <button type="submit" class="qty-pill-btn" aria-label="Tăng số lượng" @disabled($sl >= min(99, max(1, $sp->ton_kho)))>+</button>
                  </form>
                </div>
              </td>
              <td><strong>{{ \App\Support\AuraHelper::vnd($thanhTien) }}</strong></td>
              <td>
                <form class="inline-form" method="post" action="{{ route('gio-hang.store') }}">
                  @csrf
                  <input type="hidden" name="hanh_dong" value="xoa">
                  <input type="hidden" name="khoa" value="{{ $khoa }}">
                  <button type="submit" class="secondary-button">Xóa</button>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div class="cart-summary">
      <div class="summary-row">
        <span>Tổng cộng</span>
        <strong>{{ \App\Support\AuraHelper::vnd($tong) }}</strong>
      </div>
      <div class="admin-actions">
        <a class="primary-button" href="{{ route('dat-hang.create') }}">Tiến hành đặt hàng</a>
        <form class="inline-form" method="post" action="{{ route('gio-hang.store') }}">
          @csrf
          <input type="hidden" name="hanh_dong" value="xoa_het">
          <button type="submit" class="secondary-button">Xóa hết</button>
        </form>
      </div>
    </div>
  @endif
</main>
@endsection
