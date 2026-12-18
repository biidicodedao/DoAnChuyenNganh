@extends('layouts.app')

@section('title', 'Liên hệ')

@php $trang = 'lien-he'; @endphp

@section('content')
<main class="page-container">
  <div class="contact-card">
    <p class="eyebrow">Customer Care</p>
    <h1 class="page-title">Liên hệ AURA STUDIO</h1>
    <p class="inline-note">Gửi câu hỏi về size, đơn hàng hoặc góp ý. Có thể đính kèm ảnh (JPG, PNG, WebP ≤ 2 MB).</p>

    <form class="variant-form" method="post" action="{{ route('lien-he.store') }}" enctype="multipart/form-data" novalidate>
      @csrf

      <div class="form-field">
        <label for="ho_ten">Họ và tên *</label>
        <input id="ho_ten" type="text" name="ho_ten" value="{{ old('ho_ten', '') }}" required>
        @error('ho_ten')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <div class="form-field">
        <label for="email">Email *</label>
        <input id="email" type="email" name="email" value="{{ old('email', '') }}" required>
        @error('email')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <div class="form-field">
        <label for="sdt">Số điện thoại *</label>
        <input id="sdt" type="tel" name="sdt" value="{{ old('sdt', '') }}" required>
        @error('sdt')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <div class="form-field">
        <label for="noi_dung">Nội dung liên hệ *</label>
        <textarea id="noi_dung" name="noi_dung" rows="4" required>{{ old('noi_dung', '') }}</textarea>
        @error('noi_dung')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <div class="form-field">
        <label for="anh">Ảnh đính kèm (tùy chọn)</label>
        <input id="anh" type="file" name="anh" accept="image/jpeg,image/png,image/webp">
        @error('anh')<p class="field-error">{{ $message }}</p>@enderror
      </div>

      <button type="submit" class="primary-button">Gửi liên hệ</button>
    </form>
  </div>
</main>
@endsection
