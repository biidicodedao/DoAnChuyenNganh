<?php
// dat-hang.php — Đặt hàng từ giỏ (bắt buộc đăng nhập, xử lý trong Transaction, trừ tồn kho nguyên tử)
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/don-hang.php';

use App\Data\KhoSanPham;
use App\Services\GioHang;

$nd  = yeuCauDangNhap();
$kho = new KhoSanPham(db());
$gio = new GioHang();

$mucGio = $gio->tatCa();
if (empty($mucGio)) {
    $_SESSION['flash'] = 'Giỏ hàng đang trống, hãy chọn sản phẩm trước khi đặt hàng.';
    header('Location: danh-sach.php');
    exit;
}

$du = [
    'ho_ten'      => $nd['ho_ten'],
    'sdt'         => '',
    'dia_chi'     => '',
    'tinh_thanh'  => 'Đà Nẵng',
    'ghi_chu'     => '',
    'phuong_thuc' => 'COD',
];
$loi = [];
$loiChung = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $du = [
        'ho_ten'      => trim(chuoi($_POST['ho_ten'] ?? '')),
        'sdt'         => trim(chuoi($_POST['sdt'] ?? '')),
        'dia_chi'     => trim(chuoi($_POST['dia_chi'] ?? '')),
        'tinh_thanh'  => trim(chuoi($_POST['tinh_thanh'] ?? 'Đà Nẵng')),
        'ghi_chu'     => trim(chuoi($_POST['ghi_chu'] ?? '')),
        'phuong_thuc' => chuoi($_POST['phuong_thuc'] ?? 'COD'),
    ];

    if (mb_strlen($du['ho_ten']) < 2 || mb_strlen($du['ho_ten']) > 100) {
        $loi['ho_ten'] = 'Họ tên phải dài 2 – 100 ký tự';
    }
    if (!preg_match('/^0[0-9]{8,10}$/', preg_replace('/\s+/', '', $du['sdt']))) {
        $loi['sdt'] = 'Số điện thoại không hợp lệ (ví dụ: 0905123456)';
    }
    if (mb_strlen($du['dia_chi']) < 5 || mb_strlen($du['dia_chi']) > 255) {
        $loi['dia_chi'] = 'Vui lòng nhập địa chỉ nhận hàng chi tiết';
    }
    if (!in_array($du['phuong_thuc'], ['COD', 'BANK_TRANSFER'], true)) {
        $du['phuong_thuc'] = 'COD';
    }

    if (empty($loi)) {
        try {
            $ketQua = luuDonHang((int) $nd['id'], $du, $mucGio);
            $gio->xoaHet();
            $_SESSION['flash'] = "Đặt hàng thành công! Mã đơn hàng của bạn là #{$ketQua['ma_don']}.";
            header('Location: don-hang.php?id=' . (int) $ketQua['id']);
            exit;
        } catch (RuntimeException $e) {
            $loiChung = $e->getMessage();
        }
    }
}

$ids  = array_map(fn($m) => (int) $m['san_pham_id'], $mucGio);
$dsSp = $kho->timTheoDanhSachId($ids);
$tong = $gio->tongTien($kho);
$qrInfo = vietQrInfo();
$qrPreviewUrl = vietQrUrl($tong, 'AURA STUDIO THANH TOAN');

$tieuDe  = 'Đặt hàng';
$trang   = 'gio-hang';
$extraJs = 'js/dat-hang.js';
require __DIR__ . '/inc/header.php';
?>
<main class="page-container">
  <div class="collection-heading">
    <div>
      <p class="eyebrow">Checkout</p>
      <h1 class="page-title">Thông tin giao hàng</h1>
    </div>
  </div>

  <?php if ($loiChung !== ''): ?>
    <div class="alert-error" role="alert"><?= e($loiChung) ?></div>
  <?php endif; ?>

  <div class="detail-grid">
    <form class="variant-form" method="post" action="dat-hang.php" novalidate>
      <?= csrfField() ?>

      <div class="form-field">
        <label for="ho_ten">Họ và tên người nhận *</label>
        <input id="ho_ten" type="text" name="ho_ten" value="<?= e($du['ho_ten']) ?>" required>
        <?php if (isset($loi['ho_ten'])): ?><p class="field-error"><?= e($loi['ho_ten']) ?></p><?php endif; ?>
      </div>

      <div class="form-field">
        <label for="sdt">Số điện thoại *</label>
        <input id="sdt" type="tel" name="sdt" value="<?= e($du['sdt']) ?>" placeholder="0905123456" required>
        <?php if (isset($loi['sdt'])): ?><p class="field-error"><?= e($loi['sdt']) ?></p><?php endif; ?>
      </div>

      <div class="form-field">
        <label for="dia_chi">Địa chỉ nhận hàng *</label>
        <input id="dia_chi" type="text" name="dia_chi" value="<?= e($du['dia_chi']) ?>" required>
        <?php if (isset($loi['dia_chi'])): ?><p class="field-error"><?= e($loi['dia_chi']) ?></p><?php endif; ?>
      </div>

      <div class="form-field">
        <label for="tinh_thanh">Tỉnh / Thành phố</label>
        <select id="tinh_thanh" name="tinh_thanh">
          <?php foreach (['Đà Nẵng', 'Hà Nội', 'TP. Hồ Chí Minh', 'Huế', 'Quảng Nam', 'Khác'] as $tp): ?>
            <option value="<?= e($tp) ?>" <?= $du['tinh_thanh'] === $tp ? 'selected' : '' ?>><?= e($tp) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-field">
        <label for="phuong_thuc">Phương thức thanh toán</label>
        <select id="phuong_thuc" name="phuong_thuc">
          <option value="COD" <?= $du['phuong_thuc'] === 'COD' ? 'selected' : '' ?>>Thanh toán khi nhận hàng (COD)</option>
          <option value="BANK_TRANSFER" <?= $du['phuong_thuc'] === 'BANK_TRANSFER' ? 'selected' : '' ?>>Chuyển khoản ngân hàng</option>
        </select>
      </div>

      <div class="form-field">
        <label for="ghi_chu">Ghi chú (tùy chọn)</label>
        <textarea id="ghi_chu" name="ghi_chu" rows="2"><?= e($du['ghi_chu']) ?></textarea>
      </div>

      <button type="submit" class="primary-button">Xác nhận đặt hàng (<?= vnd($tong) ?>)</button>
    </form>

    <div class="cart-summary">
      <h2>Tóm tắt đơn hàng</h2>
      <?php foreach ($mucGio as $muc): ?>
        <?php $sp = $dsSp[(int) $muc['san_pham_id']] ?? null; if (!$sp) continue; ?>
        <div class="summary-row">
          <span><?= e($sp->ten) ?> (<?= e($muc['kich_co']) ?>) × <?= (int) $muc['so_luong'] ?></span>
          <strong><?= vnd($sp->gia * (int) $muc['so_luong']) ?></strong>
        </div>
      <?php endforeach; ?>
      <div class="summary-row">
        <span>Tổng thanh toán</span>
        <strong><?= vnd($tong) ?></strong>
      </div>

      <div class="vietqr-box" id="vietqr-preview-box" <?= $du['phuong_thuc'] === 'BANK_TRANSFER' ? '' : 'hidden' ?>>
        <h3>Thanh toán trước qua VietQR</h3>
        <p class="vietqr-sub">Sau khi bấm <strong>Xác nhận đặt hàng</strong>, hệ thống sẽ tạo mã QR kèm mã đơn hàng riêng để bạn quét thanh toán ngay.</p>
        <img class="vietqr-img" src="<?= e($qrPreviewUrl) ?>" alt="Mã VietQR thanh toán trước" width="220" height="260">
        <div class="vietqr-meta">
          <div><span>Ngân hàng:</span><strong><?= e($qrInfo['bank']) ?></strong></div>
          <div><span>Số tài khoản:</span><strong><?= e($qrInfo['account']) ?></strong></div>
          <div><span>Chủ tài khoản:</span><strong><?= e($qrInfo['name']) ?></strong></div>
          <div><span>Số tiền:</span><strong><?= vnd($tong) ?></strong></div>
        </div>
      </div>
    </div>
  </div>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
