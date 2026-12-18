@extends('layouts.app')

@section('title', 'Quản trị')

@php
  $trang = 'quan-tri';
  $nd = auth()->user();
@endphp

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush

@section('content')
<main class="admin-wrap">
  <div class="admin-top">
    <div>
      <p class="eyebrow">AURA ADMIN · {{ $nd->ho_ten }}</p>
      <h1>Bảng điều khiển quản trị</h1>
    </div>
    <a class="primary-button" href="{{ route('admin.san-pham.create') }}">+ Thêm sản phẩm mới</a>
  </div>

  <div class="metrics-grid">
    <div class="metric-box">
      <span>Tổng doanh thu</span>
      <strong>{{ \App\Support\AuraHelper::vnd($tongDoanhThu) }}</strong>
    </div>
    <div class="metric-box">
      <span>Tổng đơn hàng</span>
      <strong>{{ $tongDon }}</strong>
    </div>
    <div class="metric-box">
      <span>Sản phẩm trong kho</span>
      <strong>{{ $tongSp }}</strong>
    </div>
    <div class="metric-box">
      <span>Liên hệ đã nhận</span>
      <strong>{{ $tongLh }}</strong>
    </div>
  </div>

  <nav class="admin-tabs" aria-label="Mục quản trị">
    <a href="{{ route('admin.index', ['tab' => 'san-pham']) }}" class="{{ $tab === 'san-pham' ? 'active' : '' }}">Sản phẩm ({{ $tongSp }})</a>
    <a href="{{ route('admin.index', ['tab' => 'don-hang']) }}" class="{{ $tab === 'don-hang' ? 'active' : '' }}">Đơn hàng ({{ $tongDon }})</a>
    <a href="{{ route('admin.index', ['tab' => 'ma-giam-gia']) }}" class="{{ $tab === 'ma-giam-gia' ? 'active' : '' }}">Mã giảm giá ({{ $tongMaGiam }})</a>
    <a href="{{ route('admin.index', ['tab' => 'lien-he']) }}" class="{{ $tab === 'lien-he' ? 'active' : '' }}">Liên hệ ({{ $tongLh }})</a>
  </nav>

  @if ($tab === 'san-pham')
    <section class="admin-card">
      <h2>Quản lý sản phẩm</h2>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Sản phẩm</th>
              <th>SKU</th>
              <th>Danh mục</th>
              <th>Giá</th>
              <th>Tồn kho</th>
              <th>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($dsSp as $sp)
              <tr>
                <td>#{{ $sp->id }}</td>
                <td><strong>{{ $sp->ten }}</strong></td>
                <td>{{ $sp->sku }}</td>
                <td>{{ $sp->danhMuc?->ten }}</td>
                <td>{{ \App\Support\AuraHelper::vnd($sp->gia) }}</td>
                <td>
                  @if ($sp->ton_kho === 0)
                    <span class="badge badge-red">Hết hàng (0)</span>
                  @elseif ($sp->ton_kho <= 10)
                    <span class="badge badge-amber">Sắp hết ({{ $sp->ton_kho }})</span>
                  @else
                    <span class="badge badge-green">{{ $sp->ton_kho }}</span>
                  @endif
                </td>
                <td>
                  <div class="admin-actions">
                    <a class="btn-sm" href="{{ route('admin.san-pham.edit', $sp->id) }}">Sửa</a>
                    <form class="inline-form" method="post" action="{{ route('admin.san-pham.destroy') }}">
                      @csrf
                      <input type="hidden" name="id" value="{{ $sp->id }}">
                      <button type="submit" class="btn-sm btn-danger">Xóa</button>
                    </form>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      @if ($dsSp->lastPage() > 1)
        <nav class="pagination" aria-label="Phân trang quản trị">
          @for ($i = 1; $i <= $dsSp->lastPage(); $i++)
            <a href="{{ route('admin.index', ['tab' => 'san-pham', 'trang' => $i]) }}" class="{{ $i === $dsSp->currentPage() ? 'active' : '' }}">{{ $i }}</a>
          @endfor
        </nav>
      @endif
    </section>

  @elseif ($tab === 'don-hang')
    <section class="admin-card">
      <h2>Quản lý đơn hàng</h2>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>Mã đơn</th>
              <th>Khách hàng</th>
              <th>Ngày đặt</th>
              <th>Số món</th>
              <th>Tổng tiền</th>
              <th>Trạng thái</th>
              <th>Cập nhật</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($dsDon as $don)
              @php
                $clsDon = in_array($don->trang_thai, ['Processing', 'Shipped'], true) ? 'badge-green' : ($don->trang_thai === 'Cancelled' ? 'badge-red' : 'badge-amber');
              @endphp
              <tr>
                <td><strong>#{{ $don->ma_don }}</strong></td>
                <td>{{ $don->ho_ten }}<br><small>{{ $don->nguoiDung?->email }}</small></td>
                <td>{{ $don->ngay_dat }}</td>
                <td>{{ (int) ($don->tong_mon ?? 0) }}</td>
                <td><strong>{{ \App\Support\AuraHelper::vnd((int) $don->tong_tien) }}</strong></td>
                <td>
                  <span class="badge {{ $clsDon }}">{{ \App\Support\AuraHelper::nhanTrangThaiDon($don->trang_thai, $don->phuong_thuc) }}</span>
                </td>
                <td>
                  <form class="inline-form" method="post" action="{{ route('admin.don-hang.trang-thai') }}">
                    @csrf
                    <input type="hidden" name="don_id" value="{{ $don->id }}">
                    <label class="sr-only" for="st-{{ $don->id }}">Trạng thái</label>
                    <select id="st-{{ $don->id }}" name="trang_thai">
                      @foreach (['Pending', 'Processing', 'Shipped', 'Cancelled'] as $tt)
                        <option value="{{ $tt }}" @selected($don->trang_thai === $tt)>{{ \App\Support\AuraHelper::nhanTrangThaiDon($tt) }}</option>
                      @endforeach
                    </select>
                    <button type="submit" class="btn-sm">Lưu</button>
                  </form>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>

  @elseif ($tab === 'ma-giam-gia')
    <section class="admin-card">
      <h2>Tạo mã giảm giá mới (dùng 1 lần)</h2>
      <form class="coupon-admin-form" method="post" action="{{ route('admin.ma-giam-gia.store') }}">
        @csrf
        <div class="checkout-row-2">
          <div class="form-field">
            <label for="mg-ma">Mã giảm giá (để trống để tự sinh)</label>
            <input id="mg-ma" type="text" name="ma" placeholder="VD: VIP2026 hoặc để trống" maxlength="32">
          </div>
          <div class="form-field">
            <label for="mg-loai">Loại giảm</label>
            <select id="mg-loai" name="loai">
              <option value="phan_tram">Theo phần trăm (%)</option>
              <option value="so_tien">Số tiền cố định (VNĐ)</option>
            </select>
          </div>
        </div>
        <div class="checkout-row-2">
          <div class="form-field">
            <label for="mg-giatri">Giá trị giảm (% hoặc VNĐ) *</label>
            <input id="mg-giatri" type="number" name="gia_tri" min="1" placeholder="VD: 10 (cho 10%) hoặc 50000" required>
          </div>
          <div class="form-field">
            <label for="mg-toida">Giảm tối đa (VNĐ, nếu giảm %)</label>
            <input id="mg-toida" type="number" name="giam_toi_da" min="1000" step="1000" placeholder="Tùy chọn, VD: 100000">
          </div>
        </div>
        <div class="checkout-row-2">
          <div class="form-field">
            <label for="mg-toithieu">Đơn hàng tối thiểu (VNĐ)</label>
            <input id="mg-toithieu" type="number" name="don_toi_thieu" min="0" step="1000" value="0">
          </div>
          <div class="form-field">
            <label for="mg-hethan">Hạn sử dụng (tùy chọn)</label>
            <input id="mg-hethan" type="date" name="ngay_het_han">
          </div>
        </div>
        <button type="submit" class="primary-button">+ Tạo mã giảm giá</button>
      </form>
    </section>

    <section class="admin-card">
      <h2>Danh sách mã giảm giá</h2>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>Mã</th>
              <th>Mức giảm</th>
              <th>Đơn tối thiểu</th>
              <th>Hạn dùng</th>
              <th>Trạng thái</th>
              <th>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            @if ($dsMaGiam->isEmpty())
              <tr><td colspan="6">Chưa có mã giảm giá nào.</td></tr>
            @endif
            @foreach ($dsMaGiam as $mg)
              <tr>
                <td><strong>{{ $mg->ma }}</strong></td>
                <td>
                  @if ($mg->loai === 'phan_tram')
                    {{ $mg->gia_tri }}%{{ !empty($mg->giam_toi_da) ? ' (tối đa ' . \App\Support\AuraHelper::vnd($mg->giam_toi_da) . ')' : '' }}
                  @else
                    {{ \App\Support\AuraHelper::vnd($mg->gia_tri) }}
                  @endif
                </td>
                <td>{{ \App\Support\AuraHelper::vnd($mg->don_toi_thieu) }}</td>
                <td>{{ !empty($mg->ngay_het_han) ? $mg->ngay_het_han : 'Không giới hạn' }}</td>
                <td>
                  @if ($mg->da_su_dung)
                    <span class="badge badge-red">Đã dùng{{ $mg->donHang ? ' (#' . $mg->donHang->ma_don . ')' : '' }}</span>
                  @else
                    <span class="badge badge-green">Chưa dùng</span>
                  @endif
                </td>
                <td>
                  @if (!$mg->da_su_dung)
                    <form class="inline-form" method="post" action="{{ route('admin.ma-giam-gia.destroy') }}">
                      @csrf
                      <input type="hidden" name="ma_id" value="{{ $mg->id }}">
                      <button type="submit" class="btn-sm">Xóa</button>
                    </form>
                  @else
                    —
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>

  @else
    <section class="admin-card">
      <h2>Liên hệ đã nhận (mới nhất trước)</h2>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>Thời gian</th>
              <th>Khách hàng</th>
              <th>Nội dung</th>
              <th>Ảnh đính kèm</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($dsLh as $lh)
              <tr>
                <td>{{ $lh->ngay_gui }}</td>
                <td><strong>{{ $lh->ho_ten }}</strong><br><small>{{ $lh->email }} · {{ $lh->sdt }}</small></td>
                <td>{{ $lh->noi_dung }}</td>
                <td>
                  @if (!empty($lh->anh))
                    <a href="{{ asset('uploads/' . $lh->anh) }}" target="_blank" rel="noopener">
                      <img class="contact-thumb" src="{{ asset('uploads/' . $lh->anh) }}" alt="Ảnh đính kèm liên hệ">
                    </a>
                  @else
                    —
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>
  @endif
</main>
@endsection
