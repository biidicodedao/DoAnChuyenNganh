<?php
// 403.php — Trang báo không có quyền truy cập (HTTP 403 Forbidden)
if (http_response_code() !== 403) {
    http_response_code(403);
}
if (!function_exists('e')) {
    require_once __DIR__ . '/inc/config.php';
}
$tieuDe = '403 — Không có quyền truy cập';
$moTaLoi = $thongBaoLoi403 ?? 'Chức năng này chỉ dành cho Quản trị viên hoặc chủ sở hữu dữ liệu. Vui lòng kiểm tra lại tài khoản đăng nhập của bạn.';
require __DIR__ . '/inc/header.php';
?>
<main class="error-page">
  <div class="error-card">
    <span class="error-code" aria-hidden="true">403</span>
    <p class="eyebrow">HTTP 403 · Truy cập bị từ chối</p>
    <h1>Bạn không có quyền truy cập trang này</h1>
    <p class="error-desc"><?= e($moTaLoi) ?></p>
    <div class="error-actions">
      <a class="primary-button" href="<?= e($goc ?? '') ?>index.php">Quay về Trang chủ</a>
      <a class="secondary-button" href="<?= e($goc ?? '') ?>dang-nhap.php">Đăng nhập tài khoản khác</a>
    </div>
    <div class="error-meta">
      <span>Cần hỗ trợ? <a href="<?= e($goc ?? '') ?>lien-he.php">Liên hệ CSKH AURA STUDIO</a></span>
    </div>
  </div>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
