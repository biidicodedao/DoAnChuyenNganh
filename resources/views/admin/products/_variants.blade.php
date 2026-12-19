@php
  $sizeCoSan = ['S', 'M', 'L', 'XL', 'XXL', 'Free Size'];
  $sizeHienTai = array_values(array_filter(array_map('trim', explode(',', (string) $giaTriSize))));
  $sizeTuyChinh = array_values(array_diff($sizeHienTai, $sizeCoSan));

  $mauMacDinh = [
    '#171717' => 'Đen',
    '#EEEAE2' => 'Kem',
    '#D7D0C6' => 'Be đá',
    '#827769' => 'Nâu đất',
    '#5B5048' => 'Nâu đậm',
    '#C2B7A3' => 'Khaki',
    '#6B7280' => 'Xám',
  ];
  $mauHienTai = array_values(array_filter(array_map(fn($c) => strtoupper(trim($c)), explode(',', (string) $giaTriMau))));
@endphp

<div class="form-field">
  <label>Kích cỡ (bấm để chọn/bỏ chọn)</label>
  <input type="hidden" name="kich_co" id="kich_co_hidden" value="{{ implode(',', $sizeHienTai) }}">
  <div class="picker-pills" data-size-picker>
    @foreach (array_merge($sizeCoSan, $sizeTuyChinh) as $sz)
      <button type="button" class="picker-pill {{ in_array($sz, $sizeHienTai, true) ? 'is-active' : '' }}" data-size-val="{{ $sz }}">{{ $sz }}</button>
    @endforeach
  </div>
  <div class="picker-custom-row">
    <input type="text" id="size-tuy-chinh" placeholder="Thêm size khác (VD: 29, 30...)" maxlength="20">
    <button type="button" class="btn-sm" id="btn-them-size">+ Thêm</button>
  </div>
</div>

<div class="form-field">
  <label>Màu sắc (bấm chọn màu có sẵn hoặc tự pha màu)</label>
  <input type="hidden" name="mau_sac" id="mau_sac_hidden" value="{{ implode(',', $mauHienTai) }}">
  <div class="picker-pills" data-color-picker>
    @foreach ($mauMacDinh as $hex => $ten)
      <button type="button" class="color-chip {{ in_array($hex, $mauHienTai, true) ? 'is-active' : '' }}" data-color-val="{{ $hex }}">
        <span class="color-chip-dot" data-hex="{{ $hex }}"></span>
        <span>{{ $ten }}</span>
      </button>
    @endforeach
    @foreach ($mauHienTai as $hex)
      @if (!array_key_exists($hex, $mauMacDinh))
        <button type="button" class="color-chip is-active" data-color-val="{{ $hex }}">
          <span class="color-chip-dot" data-hex="{{ $hex }}"></span>
          <span>{{ \App\Support\AuraHelper::tenMau($hex) }}</span>
        </button>
      @endif
    @endforeach
  </div>
  <div class="picker-custom-row">
    <input type="color" id="mau-tuy-chinh" value="#1E3A8A" aria-label="Chọn mã màu tùy chỉnh">
    <button type="button" class="btn-sm" id="btn-them-mau">+ Thêm màu này</button>
  </div>
</div>
