<?php
// inc/header.php — Khung đầu trang dùng chung cho toàn bộ AURA STUDIO (hỗ trợ cả thư mục con qua $goc)
$goc    ??= '';
$trang  ??= '';
$tieuDe ??= 'AURA STUDIO';

$gio = new App\Services\GioHang();
$nd  = nguoiDung();
$tbFlash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="AURA STUDIO — Thời trang tối giản cao cấp, thiết kế tinh tế cho nam và nữ.">
  <meta name="csrf-token" content="<?= csrfToken() ?>">
  <title><?= e($tieuDe) ?> | AURA STUDIO</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap">
  <link rel="stylesheet" href="<?= $goc ?>css/store.css">
  <?php if (!empty($extraCss)): ?>
    <link rel="stylesheet" href="<?= $goc . e($extraCss) ?>">
  <?php endif; ?>
</head>
<body>
  <header class="site-header">
    <a href="<?= $goc ?>index.php" class="brand" aria-label="AURA STUDIO Trang chủ">AURA STUDIO</a>

    <button type="button" class="nut-menu" aria-label="Mở menu" aria-expanded="false" aria-controls="main-nav">
      ☰ Menu
    </button>

    <nav id="main-nav" class="main-nav" aria-label="Điều hướng chính">
      <a href="<?= $goc ?>index.php" <?= $trang === 'index' ? 'aria-current="page" class="active"' : '' ?>>Trang chủ</a>
      <a href="<?= $goc ?>danh-sach.php" <?= $trang === 'danh-sach' ? 'aria-current="page" class="active"' : '' ?>>Sản phẩm</a>
      <a href="<?= $goc ?>gioi-thieu.php" <?= $trang === 'gioi-thieu' ? 'aria-current="page" class="active"' : '' ?>>Về chúng tôi</a>
      <a href="<?= $goc ?>lien-he.php" <?= $trang === 'lien-he' ? 'aria-current="page" class="active"' : '' ?>>Liên hệ</a>
    </nav>

    <div class="header-actions">
      <div class="action-pill">
        <a href="<?= $goc ?>danh-sach.php" class="pill-icon" id="pill-search-trigger" aria-label="Tìm kiếm sản phẩm" aria-expanded="false" aria-controls="header-search-popover" title="Tìm kiếm">
          <svg aria-hidden="true" viewBox="0 0 24 24">
            <circle cx="11" cy="11" r="6.5" />
            <path d="m16 16 4 4" />
          </svg>
        </a>

        <a href="<?= $goc . ($nd === null ? 'dang-nhap.php' : 'don-hang.php') ?>"
           class="pill-icon"
           id="pill-user-trigger"
           aria-label="<?= $nd === null ? 'Đăng nhập' : 'Tài khoản: ' . e($nd['ho_ten']) ?>"
           <?= $nd !== null ? 'aria-expanded="false" aria-controls="header-user-popover"' : '' ?>
           title="<?= $nd === null ? 'Đăng nhập' : e($nd['ho_ten']) ?>">
          <svg aria-hidden="true" viewBox="0 0 24 24">
            <circle cx="12" cy="8" r="3.8" />
            <path d="M5 19.5c0-3.5 3.1-5.5 7-5.5s7 2 7 5.5" />
          </svg>
        </a>

        <a href="<?= $goc ?>gio-hang.php" class="pill-icon pill-bag" aria-label="Giỏ hàng" title="Giỏ hàng">
          <svg aria-hidden="true" viewBox="0 0 24 24">
            <path d="M6 8.5h12l-1 11H7L6 8.5Z" />
            <path d="M9.5 8.5V6.5a2.5 2.5 0 0 1 5 0v2" />
          </svg>
          <span class="pill-badge" id="header-cart-count"><?= $gio->soMon() ?></span>
        </a>
      </div>

      <?php if ($nd !== null): ?>
        <div class="user-popover" id="header-user-popover" hidden>
          <div class="user-menu-head">
            <strong><?= e($nd['ho_ten']) ?></strong>
            <span><?= $nd['vai_tro'] === 'quan_tri' ? 'Quản trị viên' : 'Khách hàng' ?></span>
          </div>
          <a href="<?= $goc ?>don-hang.php" class="user-menu-link">Đơn hàng của tôi</a>
          <?php if ($nd['vai_tro'] === 'quan_tri'): ?>
            <a href="<?= $goc ?>quan-tri.php" class="user-menu-link">Quản trị hệ thống</a>
          <?php endif; ?>
          <form method="post" action="<?= $goc ?>dang-xuat.php" class="user-menu-logout">
            <?= csrfField() ?>
            <button type="submit" class="user-menu-link user-menu-btn">Đăng xuất</button>
          </form>
        </div>
      <?php endif; ?>

      <form class="search-popover" id="header-search-popover" method="get" action="<?= $goc ?>danh-sach.php" role="search" hidden>
        <label class="sr-only" for="header-search">Tìm kiếm sản phẩm</label>
        <input id="header-search" type="search" name="q" placeholder="Tìm sản phẩm..." value="<?= e(chuoi($_GET['q'] ?? '')) ?>">
        <button type="submit" class="primary-button">Tìm</button>
      </form>
    </div>
  </header>

  <?php if ($tbFlash !== ''): ?>
    <div class="flash-banner" role="status" aria-live="polite">
      <p><?= e($tbFlash) ?></p>
    </div>
  <?php endif; ?>
