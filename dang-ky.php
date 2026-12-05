<?php
// dang-ky.php — Đăng ký tài khoản mới (password_hash, bắt lỗi email trùng 1062, luôn gán vai_tro = 'khach_hang')
require __DIR__ . '/inc/config.php';

if (nguoiDung() !== null) {
    header('Location: index.php');
    exit;
}

$du  = ['ho_ten' => '', 'email' => ''];
$loi = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $du['ho_ten'] = trim(chuoi($_POST['ho_ten'] ?? ''));
    $du['email']  = mb_strtolower(trim(chuoi($_POST['email'] ?? '')));
    $matKhau      = chuoi($_POST['mat_khau'] ?? '');
    $xacNhan      = chuoi($_POST['xac_nhan'] ?? '');

    if (mb_strlen($du['ho_ten']) < 2 || mb_strlen($du['ho_ten']) > 100) {
        $loi['ho_ten'] = 'Họ tên phải từ 2 – 100 ký tự';
    }
    if (!filter_var($du['email'], FILTER_VALIDATE_EMAIL)) {
        $loi['email'] = 'Email không hợp lệ';
    }
    if (mb_strlen($matKhau) < 8) {
        $loi['mat_khau'] = 'Mật khẩu phải có ít nhất 8 ký tự';
    }
    if ($matKhau !== $xacNhan) {
        $loi['xac_nhan'] = 'Mật khẩu xác nhận không khớp';
    }

    if (empty($loi)) {
        $bam = password_hash($matKhau, PASSWORD_DEFAULT);
        try {
            // Không bao giờ nhận vai_tro từ form — luôn cố định 'khach_hang'
            $st = db()->prepare(
                "INSERT INTO nguoi_dung (email, ho_ten, mat_khau, vai_tro) VALUES (?, ?, ?, 'khach_hang')"
            );
            $st->execute([$du['email'], $du['ho_ten'], $bam]);
            $_SESSION['flash'] = 'Đăng ký thành công! Bạn có thể đăng nhập ngay.';
            header('Location: dang-nhap.php');
            exit;
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) {
                $loi['email'] = 'Email này đã được đăng ký';
            } else {
                throw $e;
            }
        }
    }
}

$tieuDe = 'Đăng ký';
$trang  = 'dang-ky';
require __DIR__ . '/inc/header.php';
?>
<main class="page-container">
  <div class="auth-card">
    <p class="eyebrow">AURA Membership</p>
    <h1 class="page-title">Đăng ký tài khoản</h1>
    <p class="inline-note">Đã có tài khoản? <a href="dang-nhap.php">Đăng nhập tại đây</a>.</p>

    <form class="variant-form" method="post" action="dang-ky.php" novalidate>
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
        <label for="mat_khau">Mật khẩu (tối thiểu 8 ký tự) *</label>
        <input id="mat_khau" type="password" name="mat_khau" minlength="8" required>
        <?php if (isset($loi['mat_khau'])): ?><p class="field-error"><?= e($loi['mat_khau']) ?></p><?php endif; ?>
      </div>

      <div class="form-field">
        <label for="xac_nhan">Nhập lại mật khẩu *</label>
        <input id="xac_nhan" type="password" name="xac_nhan" minlength="8" required>
        <?php if (isset($loi['xac_nhan'])): ?><p class="field-error"><?= e($loi['xac_nhan']) ?></p><?php endif; ?>
      </div>

      <button type="submit" class="primary-button">Tạo tài khoản</button>
    </form>
  </div>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
