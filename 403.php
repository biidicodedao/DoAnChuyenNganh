<?php
// 403.php — Trang báo không có quyền truy cập (HTTP 403 Forbidden)
if (http_response_code() !== 403) {
    http_response_code(403);
}
$tieuDe = '403 — Không có quyền truy cập';
require __DIR__ . '/inc/header.php';
?>
<main class="error-page">
  <p class="eyebrow">Lỗi 403</p>
  <h1>Bạn không có quyền truy cập trang này</h1>
  <p>Chức năng này chỉ dành cho Quản trị viên hoặc chủ sở hữu dữ liệu.</p>
  <a class="primary-button" href="index.php">Quay về Trang chủ</a>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
