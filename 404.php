<?php
// 404.php — Trang báo không tìm thấy tài nguyên (HTTP 404 Not Found)
if (http_response_code() !== 404) {
    http_response_code(404);
}
if (!function_exists('e')) {
    require_once __DIR__ . '/inc/config.php';
}
$tieuDe = '404 — Không tìm thấy trang';
require __DIR__ . '/inc/header.php';
?>
<main class="error-page">
  <div class="error-card">
    <span class="error-code" aria-hidden="true">404</span>
    <p class="eyebrow">HTTP 404 · Không tìm thấy</p>
    <h1>Không tìm thấy nội dung bạn yêu cầu</h1>
    <p class="error-desc">Sản phẩm, đơn hàng hoặc đường dẫn này không tồn tại, đã hết hạn hoặc vừa được gỡ bỏ khỏi hệ thống.</p>
    <div class="error-actions">
      <a class="primary-button" href="<?= e($goc ?? '') ?>index.php">Quay về Trang chủ</a>
      <a class="secondary-button" href="<?= e($goc ?? '') ?>danh-sach.php">Khám phá sản phẩm</a>
    </div>
    <div class="error-meta">
      <span>Hoặc thử <a href="<?= e($goc ?? '') ?>don-hang.php">kiểm tra đơn hàng</a> · <a href="<?= e($goc ?? '') ?>lien-he.php">liên hệ hỗ trợ</a></span>
    </div>
  </div>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
