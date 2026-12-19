@extends('layouts.app')

@section('title', 'Sửa sản phẩm #' . $sp->id)

@php $trang = 'quan-tri'; @endphp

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
      <p class="eyebrow">Quản trị kho hàng</p>
      <h1>Sửa sản phẩm #{{ $sp->id }}</h1>
    </div>
    <a class="secondary-button" href="{{ route('admin.index') }}">← Quay lại</a>
  </div>

  <div class="admin-card">
    <form class="variant-form" method="post" action="{{ route('admin.san-pham.update', $sp->id) }}" enctype="multipart/form-data" novalidate>
      @csrf

      <div class="form-field">
        <label for="ten">Tên sản phẩm *</label>
        <input id="ten" type="text" name="ten" value="{{ old('ten', $sp->ten) }}" required>
        @error('ten')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <div class="form-field">
        <label for="danh_muc_id">Danh mục *</label>
        <select id="danh_muc_id" name="danh_muc_id">
          @foreach ($dsDanhMuc as $dm)
            <option value="{{ $dm->id }}" @selected((int) old('danh_muc_id', $sp->danh_muc_id) === (int) $dm->id)>
              {{ $dm->ten }}
            </option>
          @endforeach
        </select>
        @error('danh_muc_id')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <div class="form-field">
        <label for="gia">Giá bán (VNĐ, ≥ 1000) *</label>
        <input id="gia" type="number" name="gia" value="{{ old('gia', $sp->gia) }}" min="1000" required>
        @error('gia')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <div class="form-field">
        <label for="ton_kho">Số lượng tồn kho (0 – 9999) *</label>
        <input id="ton_kho" type="number" name="ton_kho" value="{{ old('ton_kho', $sp->ton_kho) }}" min="0" max="9999" required>
        @error('ton_kho')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <div class="form-field">
        <label for="kich_co">Kích cỡ (để trống nếu không có size)</label>
        <input id="kich_co" type="text" name="kich_co" value="{{ old('kich_co', $sp->kich_co) }}" placeholder="Để trống nếu là mũ / phụ kiện">
      </div>

      <div class="form-field">
        <label for="mau_sac">Mã màu</label>
        <input id="mau_sac" type="text" name="mau_sac" value="{{ old('mau_sac', $sp->mau_sac) }}">
      </div>

      <div class="form-field">
        <label for="anh">Đổi ảnh chính mới (tùy chọn)</label>
        <label class="upload-dropzone" for="anh">
          <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
            <polyline points="17 8 12 3 7 8" />
            <line x1="12" y1="3" x2="12" y2="15" />
          </svg>
          <span class="upload-dropzone-text" data-default="Chọn ảnh chính mới từ thiết bị">Chọn ảnh chính mới từ thiết bị</span>
          <input id="anh" class="sr-only" type="file" name="anh" accept="image/jpeg,image/png,image/webp" data-upload-input>
        </label>
        @error('anh')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <div class="form-field">
        <label for="anh_phu">Thêm ảnh phụ nhiều góc (chọn tối đa 5 ảnh)</label>
        <label class="upload-dropzone" for="anh_phu">
          <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="3" width="18" height="18" rx="2" ry="2" />
            <circle cx="8.5" cy="8.5" r="1.5" />
            <polyline points="21 15 16 10 5 21" />
          </svg>
          <span class="upload-dropzone-text" data-default="Chọn thêm ảnh phụ (tối đa 5 ảnh)">Chọn thêm ảnh phụ (tối đa 5 ảnh)</span>
          <input id="anh_phu" class="sr-only" type="file" name="anh_phu[]" accept="image/jpeg,image/png,image/webp" multiple data-upload-input>
        </label>
        @error('anh_phu')<p class="field-error">{{ $message }}</p>@enderror
        @error('anh_phu.*')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      @if ($sp->anhs->isNotEmpty())
        <div class="form-field">
          <label>Ảnh phụ hiện tại (tích để xóa)</label>
          <div class="admin-actions">
            @foreach ($sp->anhs as $anhPhu)
              <label style="display:flex;flex-direction:column;align-items:center;gap:4px;font-size:11px;">
                <img src="{{ $anhPhu->urlAnh() }}" alt="Ảnh phụ" style="width:56px;height:68px;object-fit:cover;border:1px solid var(--line);border-radius:6px;">
                <span><input type="checkbox" name="xoa_anh_phu[]" value="{{ $anhPhu->id }}"> Xóa</span>
              </label>
            @endforeach
          </div>
        </div>
      @endif

      <div class="form-field">
        <label for="mo_ta">Mô tả sản phẩm</label>
        <textarea id="mo_ta" name="mo_ta" rows="3">{{ old('mo_ta', $sp->mo_ta) }}</textarea>
        @error('mo_ta')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <button type="submit" class="primary-button">Lưu thay đổi</button>
    </form>
  </div>
</main>
@endsection
