<?php
// don-hang.php — "Đơn hàng của tôi": liệt kê đơn (JOIN + GROUP BY + SUM) và xem chi tiết đúng chủ sở hữu
require __DIR__ . '/inc/config.php';

$nd = yeuCauDangNhap();
$xemId = filter_var(chuoi($_GET['id'] ?? ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

$chiTietDon = null;
$dsChiTiet  = [];

if ($xemId !== false) {
    // Kiểm tra quyền chủ sở hữu ngay trong câu SQL: AND nguoi_dung_id = ?
    $st = db()->prepare('SELECT * FROM don_hang WHERE id = ? AND nguoi_dung_id = ?');
    $st->execute([$xemId, (int) $nd['id']]);
    $chiTietDon = $st->fetch();
    if ($chiTietDon === false) {
        http_response_code(404);
        require __DIR__ . '/404.php';
        exit;
    }

    $stCt = db()->prepare(
        'SELECT ct.*, sp.ten, sp.sku
         FROM chi_tiet_don ct
         JOIN san_pham sp ON sp.id = ct.san_pham_id
         WHERE ct.don_hang_id = ?'
    );
    $stCt->execute([$xemId]);
    $dsChiTiet = $stCt->fetchAll();
}

$stDs = db()->prepare(
    'SELECT dh.*, COALESCE(SUM(ct.so_luong), 0) AS tong_mon
     FROM don_hang dh
     LEFT JOIN chi_tiet_don ct ON ct.don_hang_id = dh.id
     WHERE dh.nguoi_dung_id = ?
     GROUP BY dh.id
     ORDER BY dh.ngay_dat DESC, dh.id DESC'
);
$stDs->execute([(int) $nd['id']]);
$dsDon = $stDs->fetchAll();

$tieuDe = 'Đơn hàng của tôi';
$trang  = 'don-hang';
if ($chiTietDon !== null && $chiTietDon['phuong_thuc'] === 'BANK_TRANSFER' && $chiTietDon['trang_thai'] === 'Pending') {
    $extraJs = 'js/don-hang.js';
}
require __DIR__ . '/inc/header.php';
?>
<main class="page-container">
  <div class="collection-heading">
    <div>
      <p class="eyebrow">Tài khoản: <?= e($nd['ho_ten']) ?></p>
      <h1 class="page-title">Đơn hàng của tôi</h1>
    </div>
  </div>

  <?php if ($chiTietDon !== null): ?>
    <section class="admin-card">
      <h2>Chi tiết đơn hàng #<?= e($chiTietDon['ma_don']) ?></h2>
      <p class="inline-note">
        Người nhận: <strong><?= e($chiTietDon['ho_ten']) ?></strong> · SĐT: <?= e($chiTietDon['sdt']) ?> ·
        Địa chỉ: <?= e($chiTietDon['dia_chi']) ?>, <?= e($chiTietDon['tinh_thanh']) ?> ·
        Trạng thái: <strong><?= e(nhanTrangThaiDon($chiTietDon['trang_thai'], $chiTietDon['phuong_thuc'])) ?></strong>
      </p>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>Sản phẩm</th>
              <th>Size / Màu</th>
              <th>Số lượng</th>
              <th>Đơn giá lúc đặt</th>
              <th>Thành tiền</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($dsChiTiet as $ct): ?>
              <tr>
                <td><strong><?= e($ct['ten']) ?></strong> (<?= e($ct['sku']) ?>)</td>
                <td><?= e($ct['kich_co']) ?> · <?= e(tenMau($ct['mau_sac'])) ?></td>
                <td><?= (int) $ct['so_luong'] ?></td>
                <td><?= vnd((int) $ct['don_gia']) ?></td>
                <td><strong><?= vnd((int) $ct['don_gia'] * (int) $ct['so_luong']) ?></strong></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="inline-note"><a class="secondary-button" href="don-hang.php">← Quay lại danh sách đơn hàng</a></p>

      <?php if ($chiTietDon['phuong_thuc'] === 'BANK_TRANSFER' && $chiTietDon['trang_thai'] === 'Pending'): ?>
        <?php
          $qrInfo    = vietQrInfo();
          $noiDungCk = $chiTietDon['ma_don'] . ' ' . $chiTietDon['sdt'];
          $qrOrderUrl = vietQrUrl((int) $chiTietDon['tong_tien'], $noiDungCk);
        ?>
        <div class="vietqr-box" id="vietqr-cho-thanh-toan" data-don-hang-id="<?= (int) $chiTietDon['id'] ?>">
          <h3>Quét mã VietQR để thanh toán tự động</h3>
          <p class="vietqr-sub">Mở ứng dụng Ngân hàng trên điện thoại và quét mã bên dưới (giữ nguyên nội dung chuyển khoản để hệ thống tự duyệt).</p>
          <img class="vietqr-img" src="<?= e($qrOrderUrl) ?>" alt="Mã VietQR thanh toán đơn <?= e($chiTietDon['ma_don']) ?>" width="220" height="260">
          <div class="vietqr-meta">
            <div><span>Ngân hàng:</span><strong><?= e($qrInfo['bank']) ?></strong></div>
            <div><span>Số tài khoản:</span><strong><?= e($qrInfo['account']) ?></strong></div>
            <div><span>Chủ tài khoản:</span><strong><?= e($qrInfo['name']) ?></strong></div>
            <div><span>Số tiền:</span><strong><?= vnd((int) $chiTietDon['tong_tien']) ?></strong></div>
            <div><span>Nội dung CK:</span><strong><?= e($noiDungCk) ?></strong></div>
          </div>
          <p class="inline-note" id="trang-thai-qr">Đang chờ hệ thống nhận tiền từ ngân hàng...</p>
        </div>
      <?php elseif ($chiTietDon['phuong_thuc'] === 'BANK_TRANSFER' && in_array($chiTietDon['trang_thai'], ['Processing', 'Shipped'], true)): ?>
        <div class="alert-success" role="status">
          Đã xác nhận thanh toán chuyển khoản. Trạng thái đơn hàng: <strong><?= e(nhanTrangThaiDon($chiTietDon['trang_thai'], $chiTietDon['phuong_thuc'])) ?></strong>.
        </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <?php if (empty($dsDon)): ?>
    <div class="empty-state">
      <p>Bạn chưa có đơn hàng nào.</p>
      <a class="primary-button" href="danh-sach.php">Mua sắm ngay</a>
    </div>
  <?php else: ?>
    <div class="table-scroll">
      <table class="data-table">
        <thead>
          <tr>
            <th>Mã đơn</th>
            <th>Ngày đặt</th>
            <th>Số món</th>
            <th>Thanh toán</th>
            <th>Trạng thái</th>
            <th>Tổng tiền</th>
            <th>Chi tiết</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($dsDon as $don): ?>
            <tr>
              <td><strong>#<?= e($don['ma_don']) ?></strong></td>
              <td><?= e($don['ngay_dat']) ?></td>
              <td><?= (int) $don['tong_mon'] ?></td>
              <td><?= e(nhanPhuongThucThanhToan($don['phuong_thuc'])) ?></td>
              <td>
                <?php
                  $cls = in_array($don['trang_thai'], ['Processing', 'Shipped'], true) ? 'badge-green' : ($don['trang_thai'] === 'Cancelled' ? 'badge-red' : 'badge-amber');
                ?>
                <span class="badge <?= $cls ?>"><?= e(nhanTrangThaiDon($don['trang_thai'], $don['phuong_thuc'])) ?></span>
              </td>
              <td><strong><?= vnd((int) $don['tong_tien']) ?></strong></td>
              <td><a class="secondary-button" href="don-hang.php?id=<?= (int) $don['id'] ?>">Xem</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
