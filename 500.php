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
  <link rel="stylesheet" href="css/store.css">
</head>
<body>
  <main class="error-page">
    <p class="eyebrow">Lỗi 500</p>
    <h1>Xin lỗi, hệ thống đang gặp sự cố</h1>
    <p>Vui lòng thử lại sau ít phút. Chi tiết kỹ thuật đã được ghi nhận vào nhật ký máy chủ.</p>
    <a class="primary-button" href="index.php">Thử lại Trang chủ</a>
  </main>
</body>
</html>
