<?php
// 500.php — Trang báo lỗi máy chủ thân thiện (TUYỆT ĐỐI KHÔNG truy vấn CSDL tại đây)
if (http_response_code() !== 500) {
    http_response_code(500);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>500 — Lỗi máy chủ | AURA STUDIO</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap">
  <link rel="stylesheet" href="css/store.css">
</head>
<body class="error-standalone">
  <header class="site-header">
    <a href="index.php" class="brand" aria-label="AURA STUDIO Trang chủ">AURA STUDIO</a>
  </header>

  <main class="error-page">
    <div class="error-card">
      <span class="error-code" aria-hidden="true">500</span>
      <p class="eyebrow">HTTP 500 · Sự cố hệ thống</p>
      <h1>Xin lỗi, hệ thống đang gặp sự cố</h1>
      <p class="error-desc">Yêu cầu của bạn tạm thời chưa thể xử lý. Chi tiết kỹ thuật đã được ghi nhận vào nhật ký máy chủ để đội ngũ khắc phục.</p>
      <div class="error-actions">
        <a class="primary-button" href="index.php">Thử lại Trang chủ</a>
        <a class="secondary-button" href="danh-sach.php">Xem bộ sưu tập</a>
      </div>
      <div class="error-meta">
        <span>Nếu lỗi tiếp tục xảy ra, vui lòng quay lại sau ít phút.</span>
      </div>
    </div>
  </main>

  <footer class="site-footer">
    <div class="footer-bottom">
      <span>© 2026 AURA STUDIO — Nhóm 01 UED</span>
      <span>Hệ thống đang bảo trì tạm thời</span>
    </div>
  </footer>
</body>
</html>
