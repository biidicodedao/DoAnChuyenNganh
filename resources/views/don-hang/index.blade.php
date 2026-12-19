@extends('layouts.app')

@section('title', 'Đơn hàng của tôi')

@php
  $trang = 'don-hang';
  $nd = auth()->user();
@endphp

@section('content')
<main class="page-container">
  <div class="collection-heading">
    <div>
      <p class="eyebrow">Tài khoản: {{ $nd->ho_ten }}</p>
      <h1 class="page-title">Đơn hàng của tôi</h1>
    </div>
  </div>

  @if ($chiTietDon !== null)
    <section class="admin-card">
      <h2>Chi tiết đơn hàng #{{ $chiTietDon->ma_don }}</h2>
      <p class="inline-note">
        Người nhận: <strong>{{ $chiTietDon->ho_ten }}</strong> · SĐT: {{ $chiTietDon->sdt }} ·
        Địa chỉ: {{ $chiTietDon->dia_chi }}, {{ $chiTietDon->tinh_thanh }} ·
        Trạng thái: <strong>{{ \App\Support\AuraHelper::nhanTrangThaiDon($chiTietDon->trang_thai, $chiTietDon->phuong_thuc) }}</strong>
      </p>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>Sản phẩm</th>
              <th>Size / Màu</th>
              <th>Số lượng</th>
              <th>Đơn giá lúc đặt</th>
              <th>Thành tiền</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($chiTietDon->chiTiets as $ct)
              <tr>
                <td><strong>{{ $ct->sanPham?->ten ?? 'Sản phẩm' }}</strong> ({{ $ct->sanPham?->sku ?? '' }})</td>
                <td>@if($ct->kich_co !== ''){{ $ct->kich_co }} · @endif{{ \App\Support\AuraHelper::tenMau($ct->mau_sac) }}</td>
                <td>{{ $ct->so_luong }}</td>
                <td>{{ \App\Support\AuraHelper::vnd($ct->don_gia) }}</td>
                <td><strong>{{ \App\Support\AuraHelper::vnd($ct->don_gia * $ct->so_luong) }}</strong></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <div class="admin-actions" style="margin-top: 14px;">
        <a class="secondary-button" href="{{ route('don-hang.index') }}">← Quay lại danh sách đơn hàng</a>
        @if ($chiTietDon->trang_thai === 'Pending')
          <form class="inline-form" method="post" action="{{ route('don-hang.cancel', $chiTietDon->id) }}">
            @csrf
            <button type="submit" class="secondary-button" style="color: var(--red); border-color: var(--red);">Hủy đơn hàng</button>
          </form>
        @endif
      </div>

      @if ($chiTietDon->phuong_thuc === 'BANK_TRANSFER' && $chiTietDon->trang_thai === 'Pending')
        @php
          $qrInfo = \App\Support\AuraHelper::vietQrInfo();
          $noiDungCk = $chiTietDon->ma_don . ' ' . $chiTietDon->sdt;
          $qrOrderUrl = \App\Support\AuraHelper::vietQrUrl((int) $chiTietDon->tong_tien, $noiDungCk);
        @endphp
        <div class="vietqr-box" id="vietqr-cho-thanh-toan" data-don-hang-id="{{ $chiTietDon->id }}">
          <h3>Quét mã VietQR để thanh toán tự động</h3>
          <p class="vietqr-sub">Mở ứng dụng Ngân hàng trên điện thoại và quét mã bên dưới (giữ nguyên nội dung chuyển khoản để hệ thống tự duyệt).</p>
          <img class="vietqr-img" src="{{ $qrOrderUrl }}" alt="Mã VietQR thanh toán đơn {{ $chiTietDon->ma_don }}" width="220" height="260">
          <div class="vietqr-meta">
            <div><span>Ngân hàng:</span><strong>{{ $qrInfo['bank'] }}</strong></div>
            <div><span>Số tài khoản:</span><strong>{{ $qrInfo['account'] }}</strong></div>
            <div><span>Chủ tài khoản:</span><strong>{{ $qrInfo['name'] }}</strong></div>
            <div><span>Số tiền:</span><strong>{{ \App\Support\AuraHelper::vnd((int) $chiTietDon->tong_tien) }}</strong></div>
            <div><span>Nội dung CK:</span><strong>{{ $noiDungCk }}</strong></div>
          </div>
          <p class="inline-note" id="trang-thai-qr">Đang chờ hệ thống nhận tiền từ ngân hàng...</p>
        </div>
      @elseif ($chiTietDon->phuong_thuc === 'BANK_TRANSFER' && in_array($chiTietDon->trang_thai, ['Processing', 'Shipped'], true))
        <div class="alert-success" role="status">
          Đã xác nhận thanh toán chuyển khoản. Trạng thái đơn hàng: <strong>{{ \App\Support\AuraHelper::nhanTrangThaiDon($chiTietDon->trang_thai, $chiTietDon->phuong_thuc) }}</strong>.
        </div>
      @endif
    </section>
  @endif

  @if ($dsDon->isEmpty())
    <div class="empty-state">
      <p>Bạn chưa có đơn hàng nào.</p>
      <a class="primary-button" href="{{ route('san-pham.index') }}">Mua sắm ngay</a>
    </div>
  @else
    <div class="table-scroll">
      <table class="data-table">
        <thead>
          <tr>
            <th>Mã đơn</th>
            <th>Ngày đặt</th>
            <th>Số món</th>
            <th>Thanh toán</th>
            <th>Trạng thái</th>
            <th>Tổng tiền</th>
            <th>Chi tiết</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($dsDon as $don)
            @php
              $cls = in_array($don->trang_thai, ['Processing', 'Shipped'], true) ? 'badge-green' : ($don->trang_thai === 'Cancelled' ? 'badge-red' : 'badge-amber');
            @endphp
            <tr>
              <td><strong>#{{ $don->ma_don }}</strong></td>
              <td>{{ $don->ngay_dat }}</td>
              <td>{{ (int) ($don->tong_mon ?? 0) }}</td>
              <td>{{ \App\Support\AuraHelper::nhanPhuongThucThanhToan($don->phuong_thuc) }}</td>
              <td>
                <span class="badge {{ $cls }}">{{ \App\Support\AuraHelper::nhanTrangThaiDon($don->trang_thai, $don->phuong_thuc) }}</span>
              </td>
              <td><strong>{{ \App\Support\AuraHelper::vnd((int) $don->tong_tien) }}</strong></td>
              <td><a class="secondary-button" href="{{ route('don-hang.show', $don->id) }}">Xem</a></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</main>
@endsection

@if ($chiTietDon !== null && $chiTietDon->phuong_thuc === 'BANK_TRANSFER' && $chiTietDon->trang_thai === 'Pending')
  @push('scripts')
    <script type="module" src="{{ asset('js/don-hang.js') }}"></script>
  @endpush
@endif
