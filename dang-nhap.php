<?php
// dang-nhap.php — Đăng nhập (password_verify, password_needs_rehash, giới hạn 5 lần sai/15 phút → 429, đổi mã phiên)
require __DIR__ . '/inc/config.php';

if (nguoiDung() !== null) {
    header('Location: index.php');
    exit;
}

$email = '';
$loi   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mb_strtolower(trim(chuoi($_POST['email'] ?? '')));
    $mk    = chuoi($_POST['mat_khau'] ?? '');

    if ($email === '' || $mk === '') {
        $loi = 'Vui lòng nhập đầy đủ email và mật khẩu';
    } elseif (soLanSai($email) >= 5) {
        http_response_code(429);
        $loi = 'Sai quá nhiều lần, hãy thử lại sau 15 phút';
    } else {
        $st = db()->prepare('SELECT id, mat_khau FROM nguoi_dung WHERE email = ?');
        $st->execute([$email]);
        $nd = $st->fetch();

        if ($nd && password_verify($mk, $nd['mat_khau'])) {
            if (password_needs_rehash($nd['mat_khau'], PASSWORD_DEFAULT)) {
                $bamMoi = password_hash($mk, PASSWORD_DEFAULT);
                db()->prepare('UPDATE nguoi_dung SET mat_khau = ? WHERE id = ?')
                    ->execute([$bamMoi, (int) $nd['id']]);
            }
            db()->prepare('DELETE FROM dang_nhap_sai WHERE email = ?')->execute([$email]);
            dangNhap((int) $nd['id']);
            $_SESSION['flash'] = 'Đăng nhập thành công!';
            header('Location: index.php');
            exit;
        }

        ghiLanSai($email);
        $loi = 'Sai email hoặc mật khẩu';
    }
}

$tieuDe = 'Đăng nhập';
$trang  = 'dang-nhap';
require __DIR__ . '/inc/header.php';
?>
<main class="page-container">
  <div class="auth-card">
    <p class="eyebrow">Sign In</p>
    <h1 class="page-title">Đăng nhập</h1>
    <p class="inline-note">Chưa có tài khoản? <a href="dang-ky.php">Đăng ký ngay</a>.</p>

    <?php if ($loi !== ''): ?>
      <div class="alert-error" role="alert"><?= e($loi) ?></div>
    <?php endif; ?>

    <form class="variant-form" method="post" action="dang-nhap.php" novalidate>
      <?= csrfField() ?>

      <div class="form-field">
        <label for="email">Email *</label>
        <input id="email" type="email" name="email" value="<?= e($email) ?>" required>
      </div>

      <div class="form-field">
        <label for="mat_khau">Mật khẩu *</label>
        <input id="mat_khau" type="password" name="mat_khau" required>
      </div>

      <button type="submit" class="primary-button">Đăng nhập</button>
      <a href="dang-ky.php" class="secondary-button">Tạo tài khoản mới (Đăng ký)</a>
    </form>

    <p class="inline-note">
      Tài khoản thử (mật khẩu <strong>matkhau123</strong>):<br>
      Quản trị: <code>admin@aurastudio.vn</code> · Khách: <code>lan@aurastudio.vn</code>
    </p>
  </div>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
