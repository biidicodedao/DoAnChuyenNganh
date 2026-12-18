@php
  $gio = app(\App\Services\GioHangService::class);
  $nd = auth()->user();
  $tbFlash = session('flash', '');
  $trang = $trang ?? '';
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="AURA STUDIO — Thời trang tối giản cao cấp, thiết kế tinh tế cho nam và nữ.">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'AURA STUDIO') | AURA STUDIO</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap">
  <link rel="stylesheet" href="{{ asset('css/store.css') }}">
  @stack('styles')
</head>
<body>
  <header class="site-header">
    <a href="{{ route('home') }}" class="brand" aria-label="AURA STUDIO Trang chủ">AURA STUDIO</a>

    <button type="button" class="nut-menu" aria-label="Mở menu" aria-expanded="false" aria-controls="main-nav">
      <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
        <path d="M4 7h16M4 12h16M4 17h16" />
      </svg>
      <span class="sr-only">Menu</span>
    </button>

    <nav id="main-nav" class="main-nav" aria-label="Điều hướng chính">
      <a href="{{ route('home') }}" @if($trang === 'index') aria-current="page" class="active" @endif>Trang chủ</a>
      <a href="{{ route('san-pham.index') }}" @if($trang === 'danh-sach') aria-current="page" class="active" @endif>Sản phẩm</a>
      <a href="{{ route('gioi-thieu') }}" @if($trang === 'gioi-thieu') aria-current="page" class="active" @endif>Về chúng tôi</a>
      <a href="{{ route('lien-he.create') }}" @if($trang === 'lien-he') aria-current="page" class="active" @endif>Liên hệ</a>
    </nav>

    <div class="header-actions">
      <div class="action-pill">
        <a href="{{ route('san-pham.index') }}" class="pill-icon" id="pill-search-trigger" aria-label="Tìm kiếm sản phẩm" aria-expanded="false" aria-controls="header-search-popover" title="Tìm kiếm">
          <svg aria-hidden="true" viewBox="0 0 24 24">
            <circle cx="11" cy="11" r="6.5" />
            <path d="m16 16 4 4" />
          </svg>
        </a>

        <a href="{{ $nd === null ? route('dang-nhap') : route('don-hang.index') }}"
           class="pill-icon"
           id="pill-user-trigger"
           aria-label="{{ $nd === null ? 'Đăng nhập' : 'Tài khoản: ' . $nd->ho_ten }}"
           @if($nd !== null) aria-expanded="false" aria-controls="header-user-popover" @endif
           title="{{ $nd === null ? 'Đăng nhập' : $nd->ho_ten }}">
          <svg aria-hidden="true" viewBox="0 0 24 24">
            <circle cx="12" cy="8" r="3.8" />
            <path d="M5 19.5c0-3.5 3.1-5.5 7-5.5s7 2 7 5.5" />
          </svg>
        </a>

        <a href="{{ route('gio-hang.index') }}" class="pill-icon pill-bag" aria-label="Giỏ hàng" title="Giỏ hàng">
          <svg aria-hidden="true" viewBox="0 0 24 24">
            <path d="M6 8.5h12l-1 11H7L6 8.5Z" />
            <path d="M9.5 8.5V6.5a2.5 2.5 0 0 1 5 0v2" />
          </svg>
          <span class="pill-badge" id="header-cart-count">{{ $gio->soMon() }}</span>
        </a>
      </div>

      @if ($nd !== null)
        <div class="user-popover" id="header-user-popover" hidden>
          <div class="user-menu-head">
            <strong>{{ $nd->ho_ten }}</strong>
            <span>{{ $nd->laQuanTri() ? 'Quản trị viên' : 'Khách hàng' }}</span>
          </div>
          <a href="{{ route('tai-khoan.show') }}" class="user-menu-link">Đổi mật khẩu</a>
          <a href="{{ route('don-hang.index') }}" class="user-menu-link">Đơn hàng của tôi</a>
          @if ($nd->laQuanTri())
            <a href="{{ route('admin.index') }}" class="user-menu-link">Quản trị hệ thống</a>
          @endif
          <form method="post" action="{{ route('dang-xuat') }}" class="user-menu-logout">
            @csrf
            <button type="submit" class="user-menu-link user-menu-btn">Đăng xuất</button>
          </form>
        </div>
      @endif

      <form class="search-popover" id="header-search-popover" method="get" action="{{ route('san-pham.index') }}" role="search" hidden>
        <label class="sr-only" for="header-search">Tìm kiếm sản phẩm</label>
        <input id="header-search" type="search" name="q" placeholder="Tìm sản phẩm..." value="{{ request()->query('q', '') }}">
        <button type="submit" class="primary-button">Tìm</button>
      </form>
    </div>
  </header>

  @if ($tbFlash !== '')
    <div class="flash-banner" role="status" aria-live="polite">
      <p>{{ $tbFlash }}</p>
    </div>
  @endif

  @yield('content')

  <footer class="site-footer">
    <div class="footer-main">
      <div class="newsletter">
        <p class="footer-label">AURA STUDIO</p>
        <h2>Notes on style, delivered.</h2>
        <p>Thời trang tối giản cao cấp. Đặt hàng an toàn trên nền tảng Laravel.</p>
      </div>
      <div class="footer-links">
        <div>
          <p class="footer-label">Mua sắm</p>
          <a href="{{ route('san-pham.index') }}">Tất cả sản phẩm</a>
          <a href="{{ route('san-pham.index', ['gt' => 'Women']) }}">Thời trang Nữ</a>
          <a href="{{ route('san-pham.index', ['gt' => 'Men']) }}">Thời trang Nam</a>
          <a href="{{ route('gio-hang.index') }}">Giỏ hàng</a>
        </div>
        <div>
          <p class="footer-label">Tài khoản</p>
          <a href="{{ route('dang-nhap') }}">Đăng nhập</a>
          <a href="{{ route('dang-ky') }}">Đăng ký</a>
          <a href="{{ route('don-hang.index') }}">Đơn hàng của tôi</a>
          <a href="{{ route('lien-he.create') }}">Liên hệ</a>
        </div>
        <div>
          <p class="footer-label">Thương hiệu</p>
          <a href="{{ route('gioi-thieu') }}">Về chúng tôi</a>
          <a href="{{ route('admin.index') }}">Quản trị viên</a>
        </div>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© 2026 AURA STUDIO — Nhóm 01 UED</span>
      <span>Laravel {{ app()->version() }} · PHP {{ PHP_VERSION }}</span>
    </div>
  </footer>

  <script type="module" src="{{ asset('js/main.js') }}"></script>
  @stack('scripts')
</body>
</html>
