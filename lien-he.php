<?php
// lien-he.php — Biểu mẫu liên hệ: kiểm tra dữ liệu ở server, upload ảnh an toàn (finfo <= 2MB), lưu bảng lien_he + PRG
require __DIR__ . '/inc/config.php';

$du  = ['ho_ten' => '', 'email' => '', 'sdt' => '', 'noi_dung' => ''];
$loi = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $du = [
        'ho_ten'   => trim(chuoi($_POST['ho_ten'] ?? '')),
        'email'    => trim(chuoi($_POST['email'] ?? '')),
        'sdt'      => trim(chuoi($_POST['sdt'] ?? '')),
        'noi_dung' => trim(chuoi($_POST['noi_dung'] ?? '')),
    ];

    if (mb_strlen($du['ho_ten']) < 2 || mb_strlen($du['ho_ten']) > 100) {
        $loi['ho_ten'] = 'Họ tên phải từ 2 – 100 ký tự';
    }
    if (!filter_var($du['email'], FILTER_VALIDATE_EMAIL)) {
        $loi['email'] = 'Địa chỉ email không hợp lệ';
    }
    if (!preg_match('/^0[0-9]{8,10}$/', preg_replace('/\s+/', '', $du['sdt']))) {
        $loi['sdt'] = 'Số điện thoại không hợp lệ';
    }
    if (mb_strlen($du['noi_dung']) < 5 || mb_strlen($du['noi_dung']) > 2000) {
        $loi['noi_dung'] = 'Nội dung phải từ 5 – 2000 ký tự';
    }

    $tenAnh = null;
    if (empty($loi) && isset($_FILES['anh'])) {
        [$tenAnh, $loiAnh] = taiAnhAnToan($_FILES['anh'], __DIR__ . '/uploads');
        if ($loiAnh !== null) {
            $loi['anh'] = $loiAnh;
        }
    }

    if (empty($loi)) {
        $st = db()->prepare(
            'INSERT INTO lien_he (ho_ten, email, sdt, noi_dung, anh) VALUES (?, ?, ?, ?, ?)'
        );
        $st->execute([$du['ho_ten'], $du['email'], $du['sdt'], $du['noi_dung'], $tenAnh]);
        $_SESSION['flash'] = 'Đã gửi liên hệ thành công, cảm ơn bạn đã phản hồi!';
        header('Location: lien-he.php');
        exit;
    }
}

$tieuDe = 'Liên hệ';
$trang  = 'lien-he';
require __DIR__ . '/inc/header.php';
?>
<main class="page-container">
  <div class="contact-card">
    <p class="eyebrow">Customer Care</p>
    <h1 class="page-title">Liên hệ AURA STUDIO</h1>
    <p class="inline-note">Gửi câu hỏi về size, đơn hàng hoặc góp ý. Có thể đính kèm ảnh (JPG, PNG, WebP ≤ 2 MB).</p>

    <form class="variant-form" method="post" action="lien-he.php" enctype="multipart/form-data" novalidate>
      <?= csrfField() ?>

      <div class="form-field">
        <label for="ho_ten">Họ và tên *</label>
        <input id="ho_ten" type="text" name="ho_ten" value="<?= e($du['ho_ten']) ?>" required>
        <?php if (isset($loi['ho_ten'])): ?><p class="field-error"><?= e($loi['ho_ten']) ?></p><?php endif; ?>
      </div>

      <div class="form-field">
        <label for="email">Email *</label>
        <input id="email" type="email" name="email" value="<?= e($du['email']) ?>" required>
        <?php if (isset($loi['email'])): ?><p class="field-error"><?= e($loi['email']) ?></p><?php endif; ?>
      </div>

      <div class="form-field">
        <label for="sdt">Số điện thoại *</label>
        <input id="sdt" type="tel" name="sdt" value="<?= e($du['sdt']) ?>" required>
        <?php if (isset($loi['sdt'])): ?><p class="field-error"><?= e($loi['sdt']) ?></p><?php endif; ?>
      </div>

      <div class="form-field">
        <label for="noi_dung">Nội dung liên hệ *</label>
        <textarea id="noi_dung" name="noi_dung" rows="4" required><?= e($du['noi_dung']) ?></textarea>
        <?php if (isset($loi['noi_dung'])): ?><p class="field-error"><?= e($loi['noi_dung']) ?></p><?php endif; ?>
      </div>

      <div class="form-field">
        <label for="anh">Ảnh đính kèm (tùy chọn)</label>
        <input id="anh" type="file" name="anh" accept="image/jpeg,image/png,image/webp">
        <?php if (isset($loi['anh'])): ?><p class="field-error"><?= e($loi['anh']) ?></p><?php endif; ?>
      </div>

      <button type="submit" class="primary-button">Gửi liên hệ</button>
    </form>
  </div>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
