<?php
// quan-tri.php — Trang quản trị AURA ADMIN (yêu cầu quyền quan_tri): tổng quan, sản phẩm phân trang, đơn hàng, liên hệ
require __DIR__ . '/inc/config.php';

$nd  = yeuCauQuyen('quan_tri');
$tab = chuoi($_GET['tab'] ?? 'san-pham');
if (!in_array($tab, ['san-pham', 'don-hang', 'lien-he'], true)) {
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
        $_SESSION['flash'] = "Đã cập nhật trạng thái đơn #$donId thành $trangThai.";
    }
    header('Location: quan-tri.php?tab=don-hang');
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
                <td><span class="badge badge-amber"><?= e($don['trang_thai']) ?></span></td>
                <td>
                  <form class="inline-form" method="post" action="quan-tri.php?tab=don-hang">
                    <?= csrfField() ?>
                    <input type="hidden" name="hanh_dong" value="doi_trang_thai">
                    <input type="hidden" name="don_id" value="<?= (int) $don['id'] ?>">
                    <label class="sr-only" for="st-<?= (int) $don['id'] ?>">Trạng thái</label>
                    <select id="st-<?= (int) $don['id'] ?>" name="trang_thai">
                      <?php foreach (['Pending', 'Processing', 'Shipped', 'Cancelled'] as $tt): ?>
                        <option value="<?= $tt ?>" <?= $don['trang_thai'] === $tt ? 'selected' : '' ?>><?= $tt ?></option>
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
