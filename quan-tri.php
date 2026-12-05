<?php
// quan-tri.php — Trang quản trị AURA ADMIN (yêu cầu quyền quan_tri): tổng quan, sản phẩm phân trang, đơn hàng, liên hệ
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/ma-giam-gia.php';

$nd  = yeuCauQuyen('quan_tri');
$tab = chuoi($_GET['tab'] ?? 'san-pham');
if (!in_array($tab, ['san-pham', 'don-hang', 'lien-he', 'ma-giam-gia'], true)) {
    $tab = 'san-pham';
}

// Đổi trạng thái đơn hàng (POST + CSRF + danh sách trạng thái cho phép)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && chuoi($_POST['hanh_dong'] ?? '') === 'doi_trang_thai') {
    $donId     = filter_var(chuoi($_POST['don_id'] ?? ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $trangThai = chuoi($_POST['trang_thai'] ?? '');
    $choPhep   = ['Pending', 'Processing', 'Shipped', 'Cancelled'];

    if ($donId !== false && in_array($trangThai, $choPhep, true)) {
        $st = db()->prepare('UPDATE don_hang SET trang_thai = ? WHERE id = ?');
        $st->execute([$trangThai, $donId]);
        $_SESSION['flash'] = "Đã cập nhật trạng thái đơn #$donId thành " . nhanTrangThaiDon($trangThai) . '.';
    }
    header('Location: quan-tri.php?tab=don-hang');
    exit;
}

// Tạo mã giảm giá mới (dùng 1 lần)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && chuoi($_POST['hanh_dong'] ?? '') === 'tao_ma_giam') {
    $maInput    = chuanHoaMaGiamGia(chuoi($_POST['ma'] ?? ''));
    $ma         = $maInput !== '' ? $maInput : taoMaGiamGiaNgauNhien();
    $loai       = chuoi($_POST['loai'] ?? 'phan_tram');
    $giaTri     = filter_var(chuoi($_POST['gia_tri'] ?? ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $giamToiDa  = filter_var(chuoi($_POST['giam_toi_da'] ?? ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1000]]);
    $donToiThieu = filter_var(chuoi($_POST['don_toi_thieu'] ?? '0'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'default' => 0]]);
    $ngayHetHan = trim(chuoi($_POST['ngay_het_han'] ?? ''));

    if (!preg_match('/^[A-Z0-9_-]{3,32}$/', $ma)) {
        $_SESSION['flash'] = 'Mã giảm giá chỉ gồm chữ in hoa, số, dấu - hoặc _ (3–32 ký tự).';
    } elseif (!in_array($loai, ['phan_tram', 'so_tien'], true)) {
        $_SESSION['flash'] = 'Loại giảm giá không hợp lệ.';
    } elseif ($giaTri === false || ($loai === 'phan_tram' && $giaTri > 100)) {
        $_SESSION['flash'] = $loai === 'phan_tram' ? 'Phần trăm giảm phải từ 1 đến 100.' : 'Số tiền giảm phải lớn hơn 0.';
    } else {
        try {
            $st = db()->prepare(
                'INSERT INTO ma_giam_gia (ma, loai, gia_tri, giam_toi_da, don_toi_thieu, ngay_het_han)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $st->execute([
                $ma,
                $loai,
                $giaTri,
                ($loai === 'phan_tram' && $giamToiDa !== false) ? $giamToiDa : null,
                $donToiThieu,
                $ngayHetHan !== '' ? $ngayHetHan : null,
            ]);
            $_SESSION['flash'] = "Đã tạo mã giảm giá $ma (chỉ dùng 1 lần).";
        } catch (PDOException $e) {
            $_SESSION['flash'] = 'Mã giảm giá này đã tồn tại, hãy chọn mã khác.';
        }
    }
    header('Location: quan-tri.php?tab=ma-giam-gia');
    exit;
}

// Xóa mã giảm giá chưa sử dụng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && chuoi($_POST['hanh_dong'] ?? '') === 'xoa_ma_giam') {
    $maId = filter_var(chuoi($_POST['ma_id'] ?? ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($maId !== false) {
        $st = db()->prepare('DELETE FROM ma_giam_gia WHERE id = ? AND da_su_dung = 0');
        $st->execute([$maId]);
        $_SESSION['flash'] = $st->rowCount() === 1
            ? 'Đã xóa mã giảm giá.'
            : 'Không thể xóa mã đã được sử dụng.';
    }
    header('Location: quan-tri.php?tab=ma-giam-gia');
    exit;
}

$pdo = db();
$tongDoanhThu = (int) $pdo->query("SELECT COALESCE(SUM(tong_tien), 0) FROM don_hang WHERE trang_thai <> 'Cancelled'")->fetchColumn();
$tongDon      = (int) $pdo->query('SELECT COUNT(*) FROM don_hang')->fetchColumn();
$tongSp       = (int) $pdo->query('SELECT COUNT(*) FROM san_pham')->fetchColumn();
$tongLh       = (int) $pdo->query('SELECT COUNT(*) FROM lien_he')->fetchColumn();

// Phân trang danh sách sản phẩm
$moiTrang = 10;
$soTrang  = max(1, (int) ceil($tongSp / $moiTrang));
$hienTai  = filter_var(chuoi($_GET['trang'] ?? '1'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'default' => 1]]);
$hienTai  = min($hienTai, $soTrang);
$boQua    = ($hienTai - 1) * $moiTrang;

$stSp = $pdo->prepare(
    'SELECT sp.*, dm.ten AS ten_danh_muc
     FROM san_pham sp
     JOIN danh_muc dm ON dm.id = sp.danh_muc_id
     ORDER BY sp.id DESC
     LIMIT ? OFFSET ?'
);
$stSp->execute([$moiTrang, $boQua]);
$dsSp = $stSp->fetchAll();

// Danh sách đơn hàng
$dsDon = $pdo->query(
    'SELECT dh.*, nd.email, COALESCE(SUM(ct.so_luong), 0) AS tong_mon
     FROM don_hang dh
     JOIN nguoi_dung nd ON nd.id = dh.nguoi_dung_id
     LEFT JOIN chi_tiet_don ct ON ct.don_hang_id = dh.id
     GROUP BY dh.id
     ORDER BY dh.ngay_dat DESC, dh.id DESC'
)->fetchAll();

// Danh sách liên hệ mới nhất trước
$dsLh = $pdo->query('SELECT * FROM lien_he ORDER BY ngay_gui DESC, id DESC')->fetchAll();

// Danh sách mã giảm giá
$dsMaGiam = $pdo->query(
    'SELECT mg.*, dh.ma_don
     FROM ma_giam_gia mg
     LEFT JOIN don_hang dh ON dh.id = mg.don_hang_id
     ORDER BY mg.id DESC'
)->fetchAll();
$tongMaGiam = count($dsMaGiam);

$tieuDe   = 'Quản trị';
$trang    = 'quan-tri';
$extraCss = 'css/admin.css';
require __DIR__ . '/inc/header.php';
?>
<main class="admin-wrap">
  <div class="admin-top">
    <div>
      <p class="eyebrow">AURA ADMIN · <?= e($nd['ho_ten']) ?></p>
      <h1>Bảng điều khiển quản trị</h1>
    </div>
    <a class="primary-button" href="them-san-pham.php">+ Thêm sản phẩm mới</a>
  </div>

  <div class="metrics-grid">
    <div class="metric-box">
      <span>Tổng doanh thu</span>
      <strong><?= vnd($tongDoanhThu) ?></strong>
    </div>
    <div class="metric-box">
      <span>Tổng đơn hàng</span>
      <strong><?= $tongDon ?></strong>
    </div>
    <div class="metric-box">
      <span>Sản phẩm trong kho</span>
      <strong><?= $tongSp ?></strong>
    </div>
    <div class="metric-box">
      <span>Liên hệ đã nhận</span>
      <strong><?= $tongLh ?></strong>
    </div>
  </div>

  <nav class="admin-tabs" aria-label="Mục quản trị">
    <a href="quan-tri.php?tab=san-pham" class="<?= $tab === 'san-pham' ? 'active' : '' ?>">Sản phẩm (<?= $tongSp ?>)</a>
    <a href="quan-tri.php?tab=don-hang" class="<?= $tab === 'don-hang' ? 'active' : '' ?>">Đơn hàng (<?= $tongDon ?>)</a>
    <a href="quan-tri.php?tab=ma-giam-gia" class="<?= $tab === 'ma-giam-gia' ? 'active' : '' ?>">Mã giảm giá (<?= $tongMaGiam ?>)</a>
    <a href="quan-tri.php?tab=lien-he" class="<?= $tab === 'lien-he' ? 'active' : '' ?>">Liên hệ (<?= $tongLh ?>)</a>
  </nav>

  <?php if ($tab === 'san-pham'): ?>
    <section class="admin-card">
      <h2>Quản lý sản phẩm</h2>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Sản phẩm</th>
              <th>SKU</th>
              <th>Danh mục</th>
              <th>Giá</th>
              <th>Tồn kho</th>
              <th>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($dsSp as $sp): ?>
              <tr>
                <td>#<?= (int) $sp['id'] ?></td>
                <td><strong><?= e($sp['ten']) ?></strong></td>
                <td><?= e($sp['sku']) ?></td>
                <td><?= e($sp['ten_danh_muc']) ?></td>
                <td><?= vnd((int) $sp['gia']) ?></td>
                <td>
                  <?php if ((int) $sp['ton_kho'] === 0): ?>
                    <span class="badge badge-red">Hết hàng (0)</span>
                  <?php elseif ((int) $sp['ton_kho'] <= 10): ?>
                    <span class="badge badge-amber">Sắp hết (<?= (int) $sp['ton_kho'] ?>)</span>
                  <?php elseif ($tab === 'ma-giam-gia'): ?>
    <section class="admin-card">
      <h2>Tạo mã giảm giá mới (dùng 1 lần)</h2>
      <form class="coupon-admin-form" method="post" action="quan-tri.php?tab=ma-giam-gia">
        <?= csrfField() ?>
        <input type="hidden" name="hanh_dong" value="tao_ma_giam">
        <div class="checkout-row-2">
          <div class="form-field">
            <label for="mg-ma">Mã giảm giá (để trống để tự sinh)</label>
            <input id="mg-ma" type="text" name="ma" placeholder="VD: VIP2026 hoặc để trống" maxlength="32">
          </div>
          <div class="form-field">
            <label for="mg-loai">Loại giảm</label>
            <select id="mg-loai" name="loai">
              <option value="phan_tram">Theo phần trăm (%)</option>
              <option value="so_tien">Số tiền cố định (VNĐ)</option>
            </select>
          </div>
        </div>
        <div class="checkout-row-2">
          <div class="form-field">
            <label for="mg-giatri">Giá trị giảm (% hoặc VNĐ) *</label>
            <input id="mg-giatri" type="number" name="gia_tri" min="1" placeholder="VD: 10 (cho 10%) hoặc 50000" required>
          </div>
          <div class="form-field">
            <label for="mg-toida">Giảm tối đa (VNĐ, nếu giảm %)</label>
            <input id="mg-toida" type="number" name="giam_toi_da" min="1000" step="1000" placeholder="Tùy chọn, VD: 100000">
          </div>
        </div>
        <div class="checkout-row-2">
          <div class="form-field">
            <label for="mg-toithieu">Đơn hàng tối thiểu (VNĐ)</label>
            <input id="mg-toithieu" type="number" name="don_toi_thieu" min="0" step="1000" value="0">
          </div>
          <div class="form-field">
            <label for="mg-hethan">Hạn sử dụng (tùy chọn)</label>
            <input id="mg-hethan" type="date" name="ngay_het_han">
          </div>
        </div>
        <button type="submit" class="primary-button">+ Tạo mã giảm giá</button>
      </form>
    </section>

    <section class="admin-card">
      <h2>Danh sách mã giảm giá</h2>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>Mã</th>
              <th>Mức giảm</th>
              <th>Đơn tối thiểu</th>
              <th>Hạn dùng</th>
              <th>Trạng thái</th>
              <th>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($dsMaGiam)): ?>
              <tr><td colspan="6">Chưa có mã giảm giá nào.</td></tr>
            <?php endif; ?>
            <?php foreach ($dsMaGiam as $mg): ?>
              <tr>
                <td><strong><?= e($mg['ma']) ?></strong></td>
                <td>
                  <?php if ($mg['loai'] === 'phan_tram'): ?>
                    <?= (int) $mg['gia_tri'] ?>%<?= !empty($mg['giam_toi_da']) ? ' (tối đa ' . vnd((int) $mg['giam_toi_da']) . ')' : '' ?>
                  <?php else: ?>
                    <?= vnd((int) $mg['gia_tri']) ?>
                  <?php endif; ?>
                </td>
                <td><?= vnd((int) $mg['don_toi_thieu']) ?></td>
                <td><?= !empty($mg['ngay_het_han']) ? e($mg['ngay_het_han']) : 'Không giới hạn' ?></td>
                <td>
                  <?php if ((int) $mg['da_su_dung'] === 1): ?>
                    <span class="badge badge-red">Đã dùng<?= !empty($mg['ma_don']) ? ' (#' . e($mg['ma_don']) . ')' : '' ?></span>
                  <?php else: ?>
                    <span class="badge badge-green">Chưa dùng</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ((int) $mg['da_su_dung'] === 0): ?>
                    <form class="inline-form" method="post" action="quan-tri.php?tab=ma-giam-gia">
                      <?= csrfField() ?>
                      <input type="hidden" name="hanh_dong" value="xoa_ma_giam">
                      <input type="hidden" name="ma_id" value="<?= (int) $mg['id'] ?>">
                      <button type="submit" class="btn-sm">Xóa</button>
                    </form>
                  <?php else: ?>
                    —
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

  <?php else: ?>
                    <span class="badge badge-green"><?= (int) $sp['ton_kho'] ?></span>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="admin-actions">
                    <a class="btn-sm" href="sua-san-pham.php?id=<?= (int) $sp['id'] ?>">Sửa</a>
                    <form class="inline-form" method="post" action="xoa-san-pham.php">
                      <?= csrfField() ?>
                      <input type="hidden" name="id" value="<?= (int) $sp['id'] ?>">
                      <button type="submit" class="btn-sm btn-danger">Xóa</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <?php if ($soTrang > 1): ?>
        <nav class="pagination" aria-label="Phân trang quản trị">
          <?php for ($i = 1; $i <= $soTrang; $i++): ?>
            <a href="quan-tri.php?tab=san-pham&trang=<?= $i ?>" class="<?= $i === $hienTai ? 'active' : '' ?>"><?= $i ?></a>
          <?php endfor; ?>
        </nav>
      <?php endif; ?>
    </section>

  <?php elseif ($tab === 'don-hang'): ?>
    <section class="admin-card">
      <h2>Quản lý đơn hàng</h2>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>Mã đơn</th>
              <th>Khách hàng</th>
              <th>Ngày đặt</th>
              <th>Số món</th>
              <th>Tổng tiền</th>
              <th>Trạng thái</th>
              <th>Cập nhật</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($dsDon as $don): ?>
              <tr>
                <td><strong>#<?= e($don['ma_don']) ?></strong></td>
                <td><?= e($don['ho_ten']) ?><br><small><?= e($don['email']) ?></small></td>
                <td><?= e($don['ngay_dat']) ?></td>
                <td><?= (int) $don['tong_mon'] ?></td>
                <td><strong><?= vnd((int) $don['tong_tien']) ?></strong></td>
                <td>
                  <?php
                    $clsDon = in_array($don['trang_thai'], ['Processing', 'Shipped'], true) ? 'badge-green' : ($don['trang_thai'] === 'Cancelled' ? 'badge-red' : 'badge-amber');
                  ?>
                  <span class="badge <?= $clsDon ?>"><?= e(nhanTrangThaiDon($don['trang_thai'], $don['phuong_thuc'])) ?></span>
                </td>
                <td>
                  <form class="inline-form" method="post" action="quan-tri.php?tab=don-hang">
                    <?= csrfField() ?>
                    <input type="hidden" name="hanh_dong" value="doi_trang_thai">
                    <input type="hidden" name="don_id" value="<?= (int) $don['id'] ?>">
                    <label class="sr-only" for="st-<?= (int) $don['id'] ?>">Trạng thái</label>
                    <select id="st-<?= (int) $don['id'] ?>" name="trang_thai">
                      <?php foreach (['Pending', 'Processing', 'Shipped', 'Cancelled'] as $tt): ?>
                        <option value="<?= $tt ?>" <?= $don['trang_thai'] === $tt ? 'selected' : '' ?>><?= e(nhanTrangThaiDon($tt)) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn-sm">Lưu</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

  <?php elseif ($tab === 'ma-giam-gia'): ?>
    <section class="admin-card">
      <h2>Tạo mã giảm giá mới (dùng 1 lần)</h2>
      <form class="coupon-admin-form" method="post" action="quan-tri.php?tab=ma-giam-gia">
        <?= csrfField() ?>
        <input type="hidden" name="hanh_dong" value="tao_ma_giam">
        <div class="checkout-row-2">
          <div class="form-field">
            <label for="mg-ma">Mã giảm giá (để trống để tự sinh)</label>
            <input id="mg-ma" type="text" name="ma" placeholder="VD: VIP2026 hoặc để trống" maxlength="32">
          </div>
          <div class="form-field">
            <label for="mg-loai">Loại giảm</label>
            <select id="mg-loai" name="loai">
              <option value="phan_tram">Theo phần trăm (%)</option>
              <option value="so_tien">Số tiền cố định (VNĐ)</option>
            </select>
          </div>
        </div>
        <div class="checkout-row-2">
          <div class="form-field">
            <label for="mg-giatri">Giá trị giảm (% hoặc VNĐ) *</label>
            <input id="mg-giatri" type="number" name="gia_tri" min="1" placeholder="VD: 10 (cho 10%) hoặc 50000" required>
          </div>
          <div class="form-field">
            <label for="mg-toida">Giảm tối đa (VNĐ, nếu giảm %)</label>
            <input id="mg-toida" type="number" name="giam_toi_da" min="1000" step="1000" placeholder="Tùy chọn, VD: 100000">
          </div>
        </div>
        <div class="checkout-row-2">
          <div class="form-field">
            <label for="mg-toithieu">Đơn hàng tối thiểu (VNĐ)</label>
            <input id="mg-toithieu" type="number" name="don_toi_thieu" min="0" step="1000" value="0">
          </div>
          <div class="form-field">
            <label for="mg-hethan">Hạn sử dụng (tùy chọn)</label>
            <input id="mg-hethan" type="date" name="ngay_het_han">
          </div>
        </div>
        <button type="submit" class="primary-button">+ Tạo mã giảm giá</button>
      </form>
    </section>

    <section class="admin-card">
      <h2>Danh sách mã giảm giá</h2>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>Mã</th>
              <th>Mức giảm</th>
              <th>Đơn tối thiểu</th>
              <th>Hạn dùng</th>
              <th>Trạng thái</th>
              <th>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($dsMaGiam)): ?>
              <tr><td colspan="6">Chưa có mã giảm giá nào.</td></tr>
            <?php endif; ?>
            <?php foreach ($dsMaGiam as $mg): ?>
              <tr>
                <td><strong><?= e($mg['ma']) ?></strong></td>
                <td>
                  <?php if ($mg['loai'] === 'phan_tram'): ?>
                    <?= (int) $mg['gia_tri'] ?>%<?= !empty($mg['giam_toi_da']) ? ' (tối đa ' . vnd((int) $mg['giam_toi_da']) . ')' : '' ?>
                  <?php else: ?>
                    <?= vnd((int) $mg['gia_tri']) ?>
                  <?php endif; ?>
                </td>
                <td><?= vnd((int) $mg['don_toi_thieu']) ?></td>
                <td><?= !empty($mg['ngay_het_han']) ? e($mg['ngay_het_han']) : 'Không giới hạn' ?></td>
                <td>
                  <?php if ((int) $mg['da_su_dung'] === 1): ?>
                    <span class="badge badge-red">Đã dùng<?= !empty($mg['ma_don']) ? ' (#' . e($mg['ma_don']) . ')' : '' ?></span>
                  <?php else: ?>
                    <span class="badge badge-green">Chưa dùng</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ((int) $mg['da_su_dung'] === 0): ?>
                    <form class="inline-form" method="post" action="quan-tri.php?tab=ma-giam-gia">
                      <?= csrfField() ?>
                      <input type="hidden" name="hanh_dong" value="xoa_ma_giam">
                      <input type="hidden" name="ma_id" value="<?= (int) $mg['id'] ?>">
                      <button type="submit" class="btn-sm">Xóa</button>
                    </form>
                  <?php else: ?>
                    —
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

  <?php else: ?>
    <section class="admin-card">
      <h2>Liên hệ đã nhận (mới nhất trước)</h2>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>Thời gian</th>
              <th>Khách hàng</th>
              <th>Nội dung</th>
              <th>Ảnh đính kèm</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($dsLh as $lh): ?>
              <tr>
                <td><?= e($lh['ngay_gui']) ?></td>
                <td><strong><?= e($lh['ho_ten']) ?></strong><br><small><?= e($lh['email']) ?> · <?= e($lh['sdt']) ?></small></td>
                <td><?= e($lh['noi_dung']) ?></td>
                <td>
                  <?php if (!empty($lh['anh'])): ?>
                    <a href="uploads/<?= e($lh['anh']) ?>" target="_blank" rel="noopener">
                      <img class="contact-thumb" src="uploads/<?= e($lh['anh']) ?>" alt="Ảnh đính kèm liên hệ">
                    </a>
                  <?php elseif ($tab === 'ma-giam-gia'): ?>
    <section class="admin-card">
      <h2>Tạo mã giảm giá mới (dùng 1 lần)</h2>
      <form class="coupon-admin-form" method="post" action="quan-tri.php?tab=ma-giam-gia">
        <?= csrfField() ?>
        <input type="hidden" name="hanh_dong" value="tao_ma_giam">
        <div class="checkout-row-2">
          <div class="form-field">
            <label for="mg-ma">Mã giảm giá (để trống để tự sinh)</label>
            <input id="mg-ma" type="text" name="ma" placeholder="VD: VIP2026 hoặc để trống" maxlength="32">
          </div>
          <div class="form-field">
            <label for="mg-loai">Loại giảm</label>
            <select id="mg-loai" name="loai">
              <option value="phan_tram">Theo phần trăm (%)</option>
              <option value="so_tien">Số tiền cố định (VNĐ)</option>
            </select>
          </div>
        </div>
        <div class="checkout-row-2">
          <div class="form-field">
            <label for="mg-giatri">Giá trị giảm (% hoặc VNĐ) *</label>
            <input id="mg-giatri" type="number" name="gia_tri" min="1" placeholder="VD: 10 (cho 10%) hoặc 50000" required>
          </div>
          <div class="form-field">
            <label for="mg-toida">Giảm tối đa (VNĐ, nếu giảm %)</label>
            <input id="mg-toida" type="number" name="giam_toi_da" min="1000" step="1000" placeholder="Tùy chọn, VD: 100000">
          </div>
        </div>
        <div class="checkout-row-2">
          <div class="form-field">
            <label for="mg-toithieu">Đơn hàng tối thiểu (VNĐ)</label>
            <input id="mg-toithieu" type="number" name="don_toi_thieu" min="0" step="1000" value="0">
          </div>
          <div class="form-field">
            <label for="mg-hethan">Hạn sử dụng (tùy chọn)</label>
            <input id="mg-hethan" type="date" name="ngay_het_han">
          </div>
        </div>
        <button type="submit" class="primary-button">+ Tạo mã giảm giá</button>
      </form>
    </section>

    <section class="admin-card">
      <h2>Danh sách mã giảm giá</h2>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>Mã</th>
              <th>Mức giảm</th>
              <th>Đơn tối thiểu</th>
              <th>Hạn dùng</th>
              <th>Trạng thái</th>
              <th>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($dsMaGiam)): ?>
              <tr><td colspan="6">Chưa có mã giảm giá nào.</td></tr>
            <?php endif; ?>
            <?php foreach ($dsMaGiam as $mg): ?>
              <tr>
                <td><strong><?= e($mg['ma']) ?></strong></td>
                <td>
                  <?php if ($mg['loai'] === 'phan_tram'): ?>
                    <?= (int) $mg['gia_tri'] ?>%<?= !empty($mg['giam_toi_da']) ? ' (tối đa ' . vnd((int) $mg['giam_toi_da']) . ')' : '' ?>
                  <?php else: ?>
                    <?= vnd((int) $mg['gia_tri']) ?>
                  <?php endif; ?>
                </td>
                <td><?= vnd((int) $mg['don_toi_thieu']) ?></td>
                <td><?= !empty($mg['ngay_het_han']) ? e($mg['ngay_het_han']) : 'Không giới hạn' ?></td>
                <td>
                  <?php if ((int) $mg['da_su_dung'] === 1): ?>
                    <span class="badge badge-red">Đã dùng<?= !empty($mg['ma_don']) ? ' (#' . e($mg['ma_don']) . ')' : '' ?></span>
                  <?php else: ?>
                    <span class="badge badge-green">Chưa dùng</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ((int) $mg['da_su_dung'] === 0): ?>
                    <form class="inline-form" method="post" action="quan-tri.php?tab=ma-giam-gia">
                      <?= csrfField() ?>
                      <input type="hidden" name="hanh_dong" value="xoa_ma_giam">
                      <input type="hidden" name="ma_id" value="<?= (int) $mg['id'] ?>">
                      <button type="submit" class="btn-sm">Xóa</button>
                    </form>
                  <?php else: ?>
                    —
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

  <?php else: ?>
                    —
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
