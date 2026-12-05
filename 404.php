<?php
// 404.php — Trang báo không tìm thấy tài nguyên (HTTP 404 Not Found)
if (http_response_code() !== 404) {
    http_response_code(404);
}
$tieuDe = '404 — Không tìm thấy trang';
require __DIR__ . '/inc/header.php';
?>
<main class="error-page">
  <p class="eyebrow">Lỗi 404</p>
  <h1>Không tìm thấy nội dung bạn yêu cầu</h1>
  <p>Sản phẩm, đơn hàng hoặc đường dẫn này không tồn tại hoặc đã bị xóa.</p>
  <a class="primary-button" href="index.php">Quay về Trang chủ</a>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
