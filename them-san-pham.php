<?php
// them-san-pham.php — Thêm sản phẩm mới (chỉ quan_tri, dùng kiemTraSanPham() chung, bắt lỗi SKU trùng 1062, PRG)
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/kiem-tra.php';

yeuCauQuyen('quan_tri');

$dsDanhMuc = db()->query('SELECT id, ten FROM danh_muc ORDER BY ten')->fetchAll();
$idDanhMuc = array_map('intval', array_column($dsDanhMuc, 'id'));

$f   = ['ten' => '', 'sku' => '', 'gioi_tinh' => 'Women', 'gia' => '', 'ton_kho' => '10', 'danh_muc_id' => $idDanhMuc[0] ?? 1, 'kich_co' => 'S,M,L,XL', 'mau_sac' => '#171717,#D7D0C6', 'mo_ta' => ''];
$loi = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = $_POST;
    [$du, $loi] = kiemTraSanPham($_POST, $idDanhMuc);

    $tenAnh = null;
    if (empty($loi) && isset($_FILES['anh'])) {
        [$tenAnh, $loiAnh] = taiAnhAnToan($_FILES['anh'], __DIR__ . '/uploads');
        if ($loiAnh !== null) {
            $loi['anh'] = $loiAnh;
        }
    }

    if (empty($loi)) {
        try {
            $st = db()->prepare(
                'INSERT INTO san_pham (danh_muc_id, sku, ten, gioi_tinh, gia, ton_kho, kich_co, mau_sac, anh, mo_ta)
                 VALUES (:danh_muc_id, :sku, :ten, :gioi_tinh, :gia, :ton_kho, :kich_co, :mau_sac, :anh, :mo_ta)'
            );
            $st->execute($du + ['anh' => $tenAnh]);
            $idMoi = db()->lastInsertId();
            $_SESSION['flash'] = "Đã thêm sản phẩm mới #$idMoi ({$du['ten']}).";
            header('Location: quan-tri.php');
            exit;
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) {
                $loi['sku'] = 'Mã SKU này đã tồn tại, vui lòng chọn mã khác';
            } else {
                throw $e;
            }
        }
    }
}

$tieuDe   = 'Thêm sản phẩm';
$trang    = 'quan-tri';
$extraCss = 'css/admin.css';
require __DIR__ . '/inc/header.php';
?>
<main class="admin-wrap">
  <div class="admin-top">
    <div>
      <p class="eyebrow">Quản trị kho hàng</p>
      <h1>Thêm sản phẩm mới</h1>
    </div>
    <a class="secondary-button" href="quan-tri.php">← Quay lại</a>
  </div>

  <div class="admin-card">
    <form class="variant-form" method="post" action="them-san-pham.php" enctype="multipart/form-data" novalidate>
      <?= csrfField() ?>

      <div class="form-field">
        <label for="ten">Tên sản phẩm *</label>
        <input id="ten" type="text" name="ten" value="<?= e(chuoi($f['ten'] ?? '')) ?>" required>
        <?php if (isset($loi['ten'])): ?><p class="field-error"><?= e($loi['ten']) ?></p><?php endif; ?>
      </div>

      <div class="form-field">
        <label for="sku">Mã SKU *</label>
        <input id="sku" type="text" name="sku" value="<?= e(chuoi($f['sku'] ?? '')) ?>" placeholder="AS-TOP-099" required>
        <?php if (isset($loi['sku'])): ?><p class="field-error"><?= e($loi['sku']) ?></p><?php endif; ?>
      </div>

      <div class="form-field">
        <label for="danh_muc_id">Danh mục *</label>
        <select id="danh_muc_id" name="danh_muc_id">
          <?php foreach ($dsDanhMuc as $dm): ?>
            <option value="<?= (int) $dm['id'] ?>" <?= (int) ($f['danh_muc_id'] ?? 0) === (int) $dm['id'] ? 'selected' : '' ?>>
              <?= e($dm['ten']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($loi['danh_muc_id'])): ?><p class="field-error"><?= e($loi['danh_muc_id']) ?></p><?php endif; ?>
      </div>

      <div class="form-field">
        <label for="gioi_tinh">Giới tính *</label>
        <select id="gioi_tinh" name="gioi_tinh">
          <?php foreach (['Women', 'Men', 'Unisex'] as $gt): ?>
            <option value="<?= $gt ?>" <?= chuoi($f['gioi_tinh'] ?? '') === $gt ? 'selected' : '' ?>><?= $gt ?></option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($loi['gioi_tinh'])): ?><p class="field-error"><?= e($loi['gioi_tinh']) ?></p><?php endif; ?>
      </div>

      <div class="form-field">
        <label for="gia">Giá bán (VNĐ, ≥ 1000) *</label>
        <input id="gia" type="number" name="gia" value="<?= e((string) ($f['gia'] ?? '')) ?>" min="1000" required>
        <?php if (isset($loi['gia'])): ?><p class="field-error"><?= e($loi['gia']) ?></p><?php endif; ?>
      </div>

      <div class="form-field">
        <label for="ton_kho">Số lượng tồn kho (0 – 9999) *</label>
        <input id="ton_kho" type="number" name="ton_kho" value="<?= e((string) ($f['ton_kho'] ?? '0')) ?>" min="0" max="9999" required>
        <?php if (isset($loi['ton_kho'])): ?><p class="field-error"><?= e($loi['ton_kho']) ?></p><?php endif; ?>
      </div>

      <div class="form-field">
        <label for="kich_co">Kích cỡ (cách nhau bởi dấu phẩy)</label>
        <input id="kich_co" type="text" name="kich_co" value="<?= e(chuoi($f['kich_co'] ?? 'S,M,L,XL')) ?>">
      </div>

      <div class="form-field">
        <label for="mau_sac">Mã màu (cách nhau bởi dấu phẩy)</label>
        <input id="mau_sac" type="text" name="mau_sac" value="<?= e(chuoi($f['mau_sac'] ?? '#171717,#D7D0C6')) ?>">
      </div>

      <div class="form-field">
        <label for="anh">Ảnh sản phẩm (JPG, PNG, WebP ≤ 2MB)</label>
        <input id="anh" type="file" name="anh" accept="image/jpeg,image/png,image/webp">
        <?php if (isset($loi['anh'])): ?><p class="field-error"><?= e($loi['anh']) ?></p><?php endif; ?>
      </div>

      <div class="form-field">
        <label for="mo_ta">Mô tả sản phẩm</label>
        <textarea id="mo_ta" name="mo_ta" rows="3"><?= e(chuoi($f['mo_ta'] ?? '')) ?></textarea>
        <?php if (isset($loi['mo_ta'])): ?><p class="field-error"><?= e($loi['mo_ta']) ?></p><?php endif; ?>
      </div>

      <button type="submit" class="primary-button">Lưu sản phẩm</button>
    </form>
  </div>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
