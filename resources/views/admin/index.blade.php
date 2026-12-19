@extends('layouts.app')

@section('title', 'Quản trị')

@php
  $trang = 'quan-tri';
  $nd = auth()->user();
@endphp

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush

@push('scripts')
  <script type="module" src="{{ asset('js/admin.js') }}"></script>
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
      <span>Khách hàng</span>
      <strong>{{ $tongKh }}</strong>
    </div>
    <div class="metric-box">
      <span>Tiền về qua SePay</span>
      <strong>{{ \App\Support\AuraHelper::vnd($tongTienSepay) }}</strong>
    </div>
    <div class="metric-box">
      <span>Sản phẩm trong kho</span>
      <strong>{{ $tongSp }}</strong>
    </div>
  </div>

  <nav class="admin-tabs" aria-label="Mục quản trị">
    <a href="{{ route('admin.index', ['tab' => 'tong-quan']) }}" class="{{ $tab === 'tong-quan' ? 'active' : '' }}">Tổng quan &amp; Biểu đồ</a>
    <a href="{{ route('admin.index', ['tab' => 'don-hang']) }}" class="{{ $tab === 'don-hang' ? 'active' : '' }}">Đơn hàng ({{ $tongDon }})</a>
    <a href="{{ route('admin.index', ['tab' => 'san-pham']) }}" class="{{ $tab === 'san-pham' ? 'active' : '' }}">Sản phẩm ({{ $tongSp }})</a>
    <a href="{{ route('admin.index', ['tab' => 'ma-giam-gia']) }}" class="{{ $tab === 'ma-giam-gia' ? 'active' : '' }}">Mã giảm giá ({{ $tongMaGiam }})</a>
    <a href="{{ route('admin.index', ['tab' => 'khach-hang']) }}" class="{{ $tab === 'khach-hang' ? 'active' : '' }}">Khách hàng ({{ $tongKh }})</a>
    <a href="{{ route('admin.index', ['tab' => 'sepay']) }}" class="{{ $tab === 'sepay' ? 'active' : '' }}">Giao dịch SePay ({{ $tongSepay }})</a>
    <a href="{{ route('admin.index', ['tab' => 'lien-he']) }}" class="{{ $tab === 'lien-he' ? 'active' : '' }}">Liên hệ ({{ $tongLh }})</a>
  </nav>

  @if ($tab === 'tong-quan')
    <div class="admin-charts-grid">
      <section class="admin-card">
        <h2>Biểu đồ doanh thu theo ngày (10 ngày có đơn gần nhất)</h2>
        <div id="chart-revenue" data-series='@json($doanhThuTheoNgay)'></div>
      </section>

      <section class="admin-card">
        <h2>Tỷ lệ trạng thái đơn hàng</h2>
        <div id="chart-status" data-series='@json($trangThaiStats)'></div>
      </section>
    </div>

    <div class="admin-split-grid">
      <section class="admin-card">
        <h2>Cảnh báo tồn kho thấp (&le; 10)</h2>
        <div class="table-scroll">
          <table class="data-table">
            <thead>
              <tr>
                <th>Sản phẩm</th>
                <th>Tồn kho</th>
                <th>Sửa</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($spSapHet as $sp)
                <tr>
                  <td><strong>{{ $sp->ten }}</strong></td>
                  <td>
                    <span class="badge {{ $sp->ton_kho === 0 ? 'badge-red' : 'badge-amber' }}">{{ $sp->ton_kho }}</span>
                  </td>
                  <td><a class="btn-sm" href="{{ route('admin.san-pham.edit', $sp->id) }}">Nhập kho</a></td>
                </tr>
              @empty
                <tr><td colspan="3">Tất cả sản phẩm đều còn đủ hàng.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>

      <section class="admin-card">
        <h2>Đơn hàng gần nhất</h2>
        <div class="table-scroll">
          <table class="data-table">
            <thead>
              <tr>
                <th>Mã đơn</th>
                <th>Khách hàng</th>
                <th>Tổng tiền</th>
                <th>Trạng thái</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($dsDon->take(6) as $don)
                @php
                  $clsDon = in_array($don->trang_thai, ['Processing', 'Shipped'], true) ? 'badge-green' : ($don->trang_thai === 'Cancelled' ? 'badge-red' : 'badge-amber');
                @endphp
                <tr>
                  <td><strong>#{{ $don->ma_don }}</strong></td>
                  <td>{{ $don->ho_ten }}</td>
                  <td><strong>{{ \App\Support\AuraHelper::vnd((int) $don->tong_tien) }}</strong></td>
                  <td><span class="badge {{ $clsDon }}">{{ \App\Support\AuraHelper::nhanTrangThaiDon($don->trang_thai, $don->phuong_thuc) }}</span></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </section>
    </div>

  @elseif ($tab === 'san-pham')
    <section class="admin-card">
      <h2>Quản lý sản phẩm</h2>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Sản phẩm</th>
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
      <div class="orders-toolbar">
        <div class="order-filters" role="group" aria-label="Lọc trạng thái đơn hàng">
          <button type="button" class="order-filter-btn active" data-filter="ALL">Tất cả ({{ $tongDon }})</button>
          <button type="button" class="order-filter-btn" data-filter="Pending">Chờ xử lý / TT</button>
          <button type="button" class="order-filter-btn" data-filter="Processing">Đang xử lý</button>
          <button type="button" class="order-filter-btn" data-filter="Shipped">Đã giao</button>
          <button type="button" class="order-filter-btn" data-filter="Cancelled">Đã hủy</button>
        </div>
        <input type="search" id="tim-don-hang" class="orders-search-input" placeholder="Tìm mã đơn, tên khách, SĐT...">
      </div>

      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>Mã đơn</th>
              <th>Khách hàng</th>
              <th>Thanh toán</th>
              <th>Số món</th>
              <th>Tổng tiền</th>
              <th>Trạng thái</th>
              <th>Xử lý nhanh</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($dsDon as $don)
              @php
                $clsDon = in_array($don->trang_thai, ['Processing', 'Shipped'], true) ? 'badge-green' : ($don->trang_thai === 'Cancelled' ? 'badge-red' : 'badge-amber');
              @endphp
              <tr data-order-row data-status="{{ $don->trang_thai }}" data-search="{{ $don->ma_don }} {{ $don->ho_ten }} {{ $don->sdt }} {{ $don->nguoiDung?->email }}">
                <td>
                  <strong>#{{ $don->ma_don }}</strong><br>
                  <small>{{ $don->ngay_dat }}</small>
                </td>
                <td>
                  <strong>{{ $don->ho_ten }}</strong><br>
                  <small>{{ $don->sdt }} · {{ $don->tinh_thanh }}</small>
                </td>
                <td>
                  {{ $don->phuong_thuc === 'BANK_TRANSFER' ? 'VietQR' : 'COD' }}
                  @if (!empty($don->ma_giam_gia))
                    <br><small>Mã: {{ $don->ma_giam_gia }}</small>
                  @endif
                </td>
                <td>{{ (int) ($don->tong_mon ?? 0) }}</td>
                <td><strong>{{ \App\Support\AuraHelper::vnd((int) $don->tong_tien) }}</strong></td>
                <td>
                  <span class="badge {{ $clsDon }}" data-status-badge>{{ \App\Support\AuraHelper::nhanTrangThaiDon($don->trang_thai, $don->phuong_thuc) }}</span>
                </td>
                <td>
                  <div class="order-step-actions">
                    @if ($don->trang_thai === 'Pending')
                      <button type="button" class="btn-step btn-step-blue" data-order-action data-don-id="{{ $don->id }}" data-status="Processing">Xác nhận</button>
                      <button type="button" class="btn-step btn-step-red" data-order-action data-don-id="{{ $don->id }}" data-status="Cancelled">Hủy</button>
                    @elseif ($don->trang_thai === 'Processing')
                      <button type="button" class="btn-step btn-step-green" data-order-action data-don-id="{{ $don->id }}" data-status="Shipped">Giao hàng</button>
                      <button type="button" class="btn-step btn-step-red" data-order-action data-don-id="{{ $don->id }}" data-status="Cancelled">Hủy</button>
                    @elseif ($don->trang_thai === 'Shipped')
                      <span class="step-done">Hoàn tất</span>
                    @else
                      <button type="button" class="btn-step" data-order-action data-don-id="{{ $don->id }}" data-status="Pending">Mở lại</button>
                    @endif
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>

  @elseif ($tab === 'ma-giam-gia')
    <section class="admin-card">
      <h2>Tạo mã giảm giá mới</h2>
      <form class="coupon-admin-form" method="post" action="{{ route('admin.ma-giam-gia.store') }}">
        @csrf
        <div class="checkout-row-2">
          <div class="form-field">
            <label for="mg-ma">Mã giảm giá (để trống để tự sinh)</label>
            <input id="mg-ma" type="text" name="ma" placeholder="VD: VIP2026 hoặc để trống" maxlength="32">
          </div>
          <div class="form-field">
            <label for="mg-phamvi">Phạm vi sử dụng</label>
            <select id="mg-phamvi" name="pham_vi">
              <option value="moi_nguoi">Mỗi tài khoản dùng 1 lần (nhiều người)</option>
              <option value="mot_nguoi">Chỉ 1 người dùng duy nhất (1 lượt)</option>
            </select>
          </div>
        </div>
        <div class="checkout-row-2">
          <div class="form-field">
            <label for="mg-loai">Loại giảm</label>
            <select id="mg-loai" name="loai">
              <option value="phan_tram">Theo phần trăm (%)</option>
              <option value="so_tien">Số tiền cố định (VNĐ)</option>
            </select>
          </div>
          <div class="form-field">
            <label for="mg-giatri">Giá trị giảm (% hoặc VNĐ) *</label>
            <input id="mg-giatri" type="number" name="gia_tri" min="1" placeholder="VD: 10 (cho 10%) hoặc 50000" required>
          </div>
        </div>
        <div class="checkout-row-2">
          <div class="form-field">
            <label for="mg-toida">Giảm tối đa (VNĐ, nếu giảm %)</label>
            <input id="mg-toida" type="number" name="giam_toi_da" min="1000" step="1000" placeholder="Tùy chọn, VD: 100000">
          </div>
          <div class="form-field">
            <label for="mg-toithieu">Đơn hàng tối thiểu (VNĐ)</label>
            <input id="mg-toithieu" type="number" name="don_toi_thieu" min="0" step="1000" value="0">
          </div>
        </div>
        <div class="form-field">
          <label for="mg-hethan">Hạn sử dụng (tùy chọn)</label>
          <input id="mg-hethan" type="date" name="ngay_het_han">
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
                  @if ($mg->da_su_dung || ($mg->gioi_han_luot !== null && $mg->so_luot_da_dung >= $mg->gioi_han_luot))
                    <span class="badge badge-red">Hết lượt ({{ $mg->so_luot_da_dung }}/{{ $mg->gioi_han_luot ?? 1 }})</span>
                  @elseif ($mg->gioi_han_luot === null)
                    <span class="badge badge-green">Mỗi người 1 lần (đã dùng: {{ $mg->so_luot_da_dung }})</span>
                  @else
                    <span class="badge badge-green">Chưa dùng (0/1)</span>
                  @endif
                </td>
                <td>
                  @if ($mg->so_luot_da_dung === 0 && !$mg->da_su_dung)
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

  @elseif ($tab === 'khach-hang')
    <section class="admin-card">
      <h2>Danh sách tài khoản khách hàng ({{ $tongKh }})</h2>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Họ tên</th>
              <th>Email</th>
              <th>Vai trò</th>
              <th>Số đơn</th>
              <th>Tổng chi tiêu</th>
              <th>Ngày tạo</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($dsKhachHang as $kh)
              <tr>
                <td>#{{ $kh->id }}</td>
                <td><strong>{{ $kh->ho_ten }}</strong></td>
                <td>{{ $kh->email }}</td>
                <td>
                  <span class="badge {{ $kh->laQuanTri() ? 'badge-amber' : 'badge-green' }}">
                    {{ $kh->laQuanTri() ? 'Quản trị' : 'Khách hàng' }}
                  </span>
                </td>
                <td>{{ (int) $kh->don_hangs_count }}</td>
                <td><strong>{{ \App\Support\AuraHelper::vnd((int) ($kh->tong_chi_tieu ?? 0)) }}</strong></td>
                <td>{{ $kh->ngay_tao ?? '—' }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>

  @elseif ($tab === 'sepay')
    <section class="admin-card">
      <h2>Lịch sử đối soát chuyển khoản tự động (SePay Webhook)</h2>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>SePay ID</th>
              <th>Ngân hàng</th>
              <th>Mã đơn</th>
              <th>Số tiền</th>
              <th>Nội dung CK</th>
              <th>Mã tham chiếu</th>
              <th>Thời gian GD</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($dsSepay as $gd)
              <tr>
                <td>#{{ $gd->sepay_id }}</td>
                <td>{{ $gd->cong_thanh_toan ?? '—' }}</td>
                <td><strong>{{ $gd->ma_don ? '#' . $gd->ma_don : '—' }}</strong></td>
                <td><strong style="color: var(--green);">{{ \App\Support\AuraHelper::vnd((int) $gd->so_tien) }}</strong></td>
                <td>{{ $gd->noi_dung }}</td>
                <td><small>{{ $gd->ma_tham_chieu ?? '—' }}</small></td>
                <td>{{ $gd->ngay_giao_dich ?? $gd->ngay_nhan }}</td>
              </tr>
            @empty
              <tr><td colspan="7">Chưa có giao dịch SePay nào được ghi nhận.</td></tr>
            @endforelse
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
