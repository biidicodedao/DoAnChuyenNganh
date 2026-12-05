<?php
// inc/footer.php — Chân trang dùng chung cho toàn bộ website AURA STUDIO
$goc ??= '';
?>
  <footer class="site-footer">
    <div class="footer-main">
      <div class="newsletter">
        <p class="footer-label">AURA STUDIO</p>
        <h2>Notes on style, delivered.</h2>
        <p>Thời trang tối giản cao cấp. Đặt hàng an toàn qua PHP + MySQL PDO.</p>
      </div>
      <div class="footer-links">
        <div>
          <p class="footer-label">Mua sắm</p>
          <a href="<?= $goc ?>danh-sach.php">Tất cả sản phẩm</a>
          <a href="<?= $goc ?>danh-sach.php?gt=Women">Thời trang Nữ</a>
          <a href="<?= $goc ?>danh-sach.php?gt=Men">Thời trang Nam</a>
          <a href="<?= $goc ?>gio-hang.php">Giỏ hàng</a>
        </div>
        <div>
          <p class="footer-label">Tài khoản</p>
          <a href="<?= $goc ?>dang-nhap.php">Đăng nhập</a>
          <a href="<?= $goc ?>dang-ky.php">Đăng ký</a>
          <a href="<?= $goc ?>don-hang.php">Đơn hàng của tôi</a>
          <a href="<?= $goc ?>lien-he.php">Liên hệ</a>
        </div>
        <div>
          <p class="footer-label">Thương hiệu</p>
          <a href="<?= $goc ?>gioi-thieu.php">Về chúng tôi</a>
          <a href="<?= $goc ?>quan-tri.php">Quản trị viên</a>
        </div>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© 2026 AURA STUDIO — Nhóm 01 UED</span>
      <span>PHP 8 + MySQL PDO</span>
    </div>
  </footer>

  <script type="module" src="<?= $goc ?>js/main.js"></script>
  <?php if (!empty($extraJs)): ?>
    <script type="module" src="<?= $goc . e($extraJs) ?>"></script>
  <?php endif; ?>
</body>
</html>
