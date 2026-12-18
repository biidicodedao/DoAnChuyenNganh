<?php
// dat-hang.php — Đặt hàng từ giỏ (bắt buộc đăng nhập, 63 tỉnh thành VN, xử lý trong Transaction)
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/don-hang.php';
require __DIR__ . '/inc/dia-chi.php';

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

$dsTinh = tinhThanhVietNam();

$du = [
    'ho_ten'      => $nd['ho_ten'],
    'sdt'         => '',
    'dia_chi'     => '',
    'tinh_thanh'  => '',
    'quan_huyen'  => '',
    'phuong_xa'   => '',
    'ghi_chu'     => '',
    'phuong_thuc' => 'COD',
    'ma_giam_gia' => '',
];
$loi = [];
$loiChung = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $du = [
        'ho_ten'      => trim(chuoi($_POST['ho_ten'] ?? '')),
        'sdt'         => trim(chuoi($_POST['sdt'] ?? '')),
        'dia_chi'     => trim(chuoi($_POST['dia_chi'] ?? '')),
        'tinh_thanh'  => trim(chuoi($_POST['tinh_thanh'] ?? '')),
        'quan_huyen'  => trim(chuoi($_POST['quan_huyen'] ?? '')),
        'phuong_xa'   => trim(chuoi($_POST['phuong_xa'] ?? '')),
        'ghi_chu'     => trim(chuoi($_POST['ghi_chu'] ?? '')),
        'phuong_thuc' => chuoi($_POST['phuong_thuc'] ?? 'COD'),
        'ma_giam_gia' => trim(chuoi($_POST['ma_giam_gia'] ?? '')),
    ];

    if (mb_strlen($du['ho_ten']) < 2 || mb_strlen($du['ho_ten']) > 100) {
        $loi['ho_ten'] = 'Họ tên phải dài 2 – 100 ký tự';
    }
    if (!preg_match('/^0[0-9]{8,10}$/', preg_replace('/\s+/', '', $du['sdt']))) {
        $loi['sdt'] = 'Số điện thoại không hợp lệ (ví dụ: 0905123456)';
    }
    if (!in_array($du['tinh_thanh'], $dsTinh, true)) {
        $loi['tinh_thanh'] = 'Vui lòng chọn Tỉnh / Thành phố';
    }
    if (mb_strlen($du['dia_chi']) < 3 || mb_strlen($du['dia_chi']) > 255) {
        $loi['dia_chi'] = 'Vui lòng nhập số nhà, tên đường nhận hàng';
    }
    if (!in_array($du['phuong_thuc'], ['COD', 'BANK_TRANSFER'], true)) {
        $du['phuong_thuc'] = 'COD';
    }

    if (empty($loi)) {
        $diaChiDayDu = implode(', ', array_filter([
            $du['dia_chi'],
            $du['phuong_xa'],
            $du['quan_huyen'],
        ], fn($v) => $v !== ''));

        $duLuu = $du;
        $duLuu['dia_chi'] = mb_substr($diaChiDayDu, 0, 255);

        try {
            $ketQua = luuDonHang((int) $nd['id'], $duLuu, $mucGio);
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

$tieuDe  = 'Thanh toán đơn hàng';
$trang   = 'gio-hang';
$extraJs = 'js/dat-hang.js';
require __DIR__ . '/inc/header.php';
?>
<main class="page-container">
  <div class="collection-heading">
    <div>
      <p class="eyebrow">Checkout</p>
      <h1 class="page-title">Thanh toán đơn hàng</h1>
    </div>
  </div>

  <?php if ($loiChung !== ''): ?>
    <div class="alert-error" role="alert"><?= e($loiChung) ?></div>
  <?php endif; ?>

  <div class="checkout-layout">
    <form id="checkout-form" class="checkout-left" method="post" action="dat-hang.php" novalidate>
      <?= csrfField() ?>
      <input type="hidden" name="ma_giam_gia" id="ma_giam_gia_hidden" value="<?= e($du['ma_giam_gia']) ?>">

      <section class="checkout-card">
        <h2 class="checkout-card-title">Thông tin giao hàng</h2>

        <div class="form-field">
          <label for="ho_ten">Họ và tên người nhận *</label>
          <input id="ho_ten" type="text" name="ho_ten" value="<?= e($du['ho_ten']) ?>" placeholder="Nguyễn Văn A" required>
          <?php if (isset($loi['ho_ten'])): ?><p class="field-error"><?= e($loi['ho_ten']) ?></p><?php endif; ?>
        </div>

        <div class="checkout-row-2">
          <div class="form-field">
            <label for="sdt">Số điện thoại *</label>
            <div class="phone-input-wrap">
              <input id="sdt" type="tel" name="sdt" value="<?= e($du['sdt']) ?>" placeholder="0905 123 456" required>
              <span class="phone-flag" aria-label="Việt Nam">VN</span>
            </div>
            <?php if (isset($loi['sdt'])): ?><p class="field-error"><?= e($loi['sdt']) ?></p><?php endif; ?>
          </div>

          <div class="form-field">
            <label for="quoc_gia">Quốc gia</label>
            <input id="quoc_gia" type="text" value="Việt Nam" readonly>
          </div>
        </div>

        <div class="form-field">
          <label for="tinh_thanh">Tỉnh / Thành phố (63 tỉnh thành) *</label>
          <select id="tinh_thanh" name="tinh_thanh" required>
            <option value="">-- Chọn Tỉnh / Thành phố --</option>
            <?php foreach ($dsTinh as $tp): ?>
              <option value="<?= e($tp) ?>" <?= $du['tinh_thanh'] === $tp ? 'selected' : '' ?>><?= e($tp) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($loi['tinh_thanh'])): ?><p class="field-error"><?= e($loi['tinh_thanh']) ?></p><?php endif; ?>
        </div>

        <div class="checkout-row-2">
          <div class="form-field">
            <label for="quan_huyen">Quận / Huyện</label>
            <select id="quan_huyen" name="quan_huyen">
              <option value="">-- Chọn Quận / Huyện --</option>
            </select>
          </div>

          <div class="form-field">
            <label for="phuong_xa">Phường / Xã</label>
            <select id="phuong_xa" name="phuong_xa">
              <option value="">-- Chọn Phường / Xã --</option>
            </select>
          </div>
        </div>

        <div class="form-field">
          <label for="dia_chi">Địa chỉ, số nhà, tên đường *</label>
          <input id="dia_chi" type="text" name="dia_chi" value="<?= e($du['dia_chi']) ?>" placeholder="Ví dụ: 123 Lê Duẩn" required>
          <?php if (isset($loi['dia_chi'])): ?><p class="field-error"><?= e($loi['dia_chi']) ?></p><?php endif; ?>
        </div>

        <div class="form-field">
          <label for="ghi_chu">Ghi chú giao hàng (tùy chọn)</label>
          <textarea id="ghi_chu" name="ghi_chu" rows="2" placeholder="Giao giờ hành chính, gọi trước khi giao..."><?= e($du['ghi_chu']) ?></textarea>
        </div>
      </section>

      <section class="checkout-card">
        <h2 class="checkout-card-title">Phương thức giao hàng</h2>
        <div id="shipping-method-box">
          <div class="shipping-placeholder">Chọn Tỉnh/Thành phố để xem phương thức giao hàng</div>
        </div>
      </section>

      <section class="checkout-card">
        <h2 class="checkout-card-title">Phương thức thanh toán</h2>
        <div class="pay-options">
          <label class="pay-option <?= $du['phuong_thuc'] === 'COD' ? 'is-selected' : '' ?>">
            <input type="radio" name="phuong_thuc" value="COD" <?= $du['phuong_thuc'] === 'COD' ? 'checked' : '' ?>>
            <div>
              <strong>Thanh toán khi giao hàng (COD)</strong>
              <p class="pay-sub">Kiểm tra hàng và thanh toán tiền mặt cho shipper khi nhận.</p>
            </div>
          </label>

          <label class="pay-option <?= $du['phuong_thuc'] === 'BANK_TRANSFER' ? 'is-selected' : '' ?>">
            <input type="radio" name="phuong_thuc" value="BANK_TRANSFER" <?= $du['phuong_thuc'] === 'BANK_TRANSFER' ? 'checked' : '' ?>>
            <div>
              <strong>Chuyển khoản qua ngân hàng (VietQR · Tự động xác nhận)</strong>
              <p class="pay-sub">Bấm Đặt hàng để hiển thị mã VietQR riêng theo đơn hàng.</p>
            </div>
          </label>
        </div>
      </section>
    </form>

    <aside class="checkout-right">
      <section class="checkout-card">
        <h2 class="checkout-card-title">Giỏ hàng (<?= count($mucGio) ?>)</h2>
        <div class="checkout-items">
          <?php foreach ($mucGio as $muc): ?>
            <?php $sp = $dsSp[(int) $muc['san_pham_id']] ?? null; if (!$sp) continue; ?>
            <div class="checkout-item">
              <img class="checkout-thumb" src="<?= e($sp->urlAnh()) ?>" alt="<?= e($sp->ten) ?>" width="64" height="76">
              <div class="checkout-item-info">
                <p class="checkout-item-name"><?= e($sp->ten) ?></p>
                <span class="checkout-item-variant"><?= e($muc['kich_co']) ?> · <?= e(tenMau($muc['mau_sac'])) ?></span>
                <div class="checkout-item-bottom">
                  <strong><?= vnd($sp->gia * (int) $muc['so_luong']) ?></strong>
                  <span class="checkout-item-qty">SL: <?= (int) $muc['so_luong'] ?></span>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <section class="checkout-card">
        <h2 class="checkout-card-title">Mã giảm giá</h2>
        <div class="coupon-input-row">
          <input id="ma_giam_gia_input" type="text" value="<?= e($du['ma_giam_gia']) ?>" placeholder="Nhập mã giảm giá (nếu có)" maxlength="32">
          <button type="button" id="btn-ap-dung-ma" class="secondary-button">Áp dụng</button>
        </div>
        <p id="thong-bao-ma" class="coupon-msg" hidden></p>
      </section>

      <section class="checkout-card checkout-sticky" data-tong-hang="<?= (int) $tong ?>">
        <h2 class="checkout-card-title">Tóm tắt đơn hàng</h2>
        <div class="summary-row">
          <span>Tổng tiền hàng</span>
          <strong><?= vnd($tong) ?></strong>
        </div>
        <div class="summary-row">
          <span>Phí vận chuyển</span>
          <strong>Miễn phí</strong>
        </div>
        <div class="summary-row" id="dong-giam-gia" hidden>
          <span>Giảm giá (<span id="ten-ma-giam"></span>)</span>
          <strong id="so-tien-giam-text">-0đ</strong>
        </div>
        <div class="summary-row summary-total">
          <span>Tổng thanh toán</span>
          <strong id="tong-thanh-toan-text"><?= vnd($tong) ?></strong>
        </div>

        <button type="submit" form="checkout-form" id="btn-dat-hang-submit" class="primary-button checkout-submit">
          Đặt hàng (<?= vnd($tong) ?>)
        </button>
      </section>
    </aside>
  </div>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
