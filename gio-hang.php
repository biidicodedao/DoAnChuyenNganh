<?php
// gio-hang.php — Giỏ hàng trong $_SESSION, lấy thông tin sản phẩm bằng 1 câu WHERE id IN (?, ...)
require __DIR__ . '/inc/config.php';

use App\Data\KhoSanPham;
use App\Services\GioHang;

$kho = new KhoSanPham(db());
$gio = new GioHang();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hanhDong = chuoi($_POST['hanh_dong'] ?? '');

    if ($hanhDong === 'them') {
        $id = filter_var(chuoi($_POST['id'] ?? ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $sl = filter_var(chuoi($_POST['sl'] ?? '1'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
        $sz = chuoi($_POST['kich_co'] ?? '');
        $ms = chuoi($_POST['mau_sac'] ?? '');

        $sp = $id ? $kho->timTheoId($id) : null;
        if ($sp === null || $sl === false) {
            $_SESSION['flash'] = 'Sản phẩm hoặc số lượng không hợp lệ.';
        } else {
            $szHopLe = in_array($sz, $sp->kichCo, true) ? $sz : ($sp->kichCo[0] ?? 'M');
            $msHopLe = in_array($ms, $sp->mauSac, true) ? $ms : ($sp->mauSac[0] ?? '#171717');
            $daCoTrongGio = $gio->soLuongSanPham($sp->id);

            if ($daCoTrongGio + $sl > $sp->tonKho) {
                $conLai = max(0, $sp->tonKho - $daCoTrongGio);
                $_SESSION['flash'] = "Sản phẩm \"{$sp->ten}\" chỉ còn {$sp->tonKho} món trong kho (bạn đã có {$daCoTrongGio} trong giỏ, có thể thêm tối đa {$conLai}).";
            } else {
                $gio->them($sp->id, $sl, $szHopLe, $msHopLe);
                if (isset($_POST['mua_ngay'])) {
                    header('Location: dat-hang.php');
                    exit;
                }
                $_SESSION['flash'] = "Đã thêm \"{$sp->ten}\" vào giỏ hàng.";
            }
        }
    } elseif ($hanhDong === 'cap_nhat') {
        $khoa = chuoi($_POST['khoa'] ?? '');
        $sl   = filter_var(chuoi($_POST['sl'] ?? '1'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 99]]);
        $mucCu = $gio->tatCa()[$khoa] ?? null;
        if ($khoa !== '' && $sl !== false && $mucCu !== null) {
            if ($sl === 0) {
                $gio->capNhat($khoa, 0);
                $_SESSION['flash'] = 'Đã xóa sản phẩm khỏi giỏ hàng.';
            } else {
                $sp = $kho->timTheoId((int) $mucCu['san_pham_id']);
                if ($sp === null) {
                    $gio->xoa($khoa);
                    $_SESSION['flash'] = 'Sản phẩm không còn tồn tại và đã được xóa khỏi giỏ.';
                } else {
                    $khacTrongGio = $gio->soLuongSanPham($sp->id, $khoa);
                    if ($khacTrongGio + $sl > $sp->tonKho) {
                        $_SESSION['flash'] = "Sản phẩm \"{$sp->ten}\" chỉ còn {$sp->tonKho} món trong kho.";
                    } else {
                        $gio->capNhat($khoa, $sl);
                        $_SESSION['flash'] = 'Đã cập nhật số lượng giỏ hàng.';
                    }
                }
            }
        }
    } elseif ($hanhDong === 'xoa') {
        $khoa = chuoi($_POST['khoa'] ?? '');
        if ($khoa !== '') {
            $gio->xoa($khoa);
            $_SESSION['flash'] = 'Đã xóa sản phẩm khỏi giỏ hàng.';
        }
    } elseif ($hanhDong === 'xoa_het') {
        $gio->xoaHet();
        $_SESSION['flash'] = 'Đã làm trống giỏ hàng.';
    }

    header('Location: gio-hang.php');
    exit;
}

$mucGio = $gio->tatCa();
$ids    = array_map(fn($m) => (int) $m['san_pham_id'], $mucGio);
$dsSp   = $kho->timTheoDanhSachId($ids);
foreach ($mucGio as $khoa => $muc) {
    if (!isset($dsSp[(int) $muc['san_pham_id']])) {
        $gio->xoa($khoa);
    }
}
$mucGio = $gio->tatCa();
$tong   = $gio->tongTien($kho);

$tieuDe = 'Giỏ hàng';
$trang  = 'gio-hang';
require __DIR__ . '/inc/header.php';
?>
<main class="page-container">
  <div class="collection-heading">
    <div>
      <p class="eyebrow">Shopping Bag</p>
      <h1 class="page-title">Giỏ hàng của bạn</h1>
    </div>
    <p class="collection-count"><?= $gio->soMon() ?> sản phẩm</p>
  </div>

  <?php if (empty($mucGio)): ?>
    <div class="empty-state">
      <p>Giỏ hàng hiện đang trống.</p>
      <a class="primary-button" href="danh-sach.php">Tiếp tục mua sắm</a>
    </div>
  <?php else: ?>
    <div class="table-scroll">
      <table class="data-table">
        <thead>
          <tr>
            <th>Sản phẩm</th>
            <th>Phân loại</th>
            <th>Đơn giá</th>
            <th>Số lượng</th>
            <th>Thành tiền</th>
            <th>Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($mucGio as $khoa => $muc): ?>
            <?php
              $sp = $dsSp[(int) $muc['san_pham_id']] ?? null;
              if ($sp === null) {
                  continue;
              }
              $sl        = (int) $muc['so_luong'];
              $thanhTien = $sp->gia * $sl;
            ?>
            <tr>
              <td>
                <a href="chi-tiet.php?id=<?= $sp->id ?>">
                  <img class="cart-thumb" src="<?= e($sp->urlAnh()) ?>" alt="<?= e($sp->ten) ?>" width="56" height="72">
                  <strong><?= e($sp->ten) ?></strong>
                </a>
              </td>
              <td>Size: <?= e($muc['kich_co']) ?> · Màu: <?= e(tenMau($muc['mau_sac'])) ?></td>
              <td><?= vnd($sp->gia) ?></td>
              <td>
                <div class="qty-pill" aria-label="Điều chỉnh số lượng">
                  <form class="inline-form" method="post" action="gio-hang.php">
                    <?= csrfField() ?>
                    <input type="hidden" name="hanh_dong" value="cap_nhat">
                    <input type="hidden" name="khoa" value="<?= e($khoa) ?>">
                    <input type="hidden" name="sl" value="<?= max(1, $sl - 1) ?>">
                    <button type="submit" class="qty-pill-btn" aria-label="Giảm số lượng" <?= $sl <= 1 ? 'disabled' : '' ?>>−</button>
                  </form>
                  <span class="qty-pill-val"><?= $sl ?></span>
                  <form class="inline-form" method="post" action="gio-hang.php">
                    <?= csrfField() ?>
                    <input type="hidden" name="hanh_dong" value="cap_nhat">
                    <input type="hidden" name="khoa" value="<?= e($khoa) ?>">
                    <input type="hidden" name="sl" value="<?= min(99, max(1, $sp->tonKho), $sl + 1) ?>">
                    <button type="submit" class="qty-pill-btn" aria-label="Tăng số lượng" <?= $sl >= min(99, max(1, $sp->tonKho)) ? 'disabled' : '' ?>>+</button>
                  </form>
                </div>
              </td>
              <td><strong><?= vnd($thanhTien) ?></strong></td>
              <td>
                <form class="inline-form" method="post" action="gio-hang.php">
                  <?= csrfField() ?>
                  <input type="hidden" name="hanh_dong" value="xoa">
                  <input type="hidden" name="khoa" value="<?= e($khoa) ?>">
                  <button type="submit" class="secondary-button">Xóa</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="cart-summary">
      <div class="summary-row">
        <span>Tổng cộng</span>
        <strong><?= vnd($tong) ?></strong>
      </div>
      <div class="admin-actions">
        <a class="primary-button" href="dat-hang.php">Tiến hành đặt hàng</a>
        <form class="inline-form" method="post" action="gio-hang.php">
          <?= csrfField() ?>
          <input type="hidden" name="hanh_dong" value="xoa_het">
          <button type="submit" class="secondary-button">Xóa hết</button>
        </form>
      </div>
    </div>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
