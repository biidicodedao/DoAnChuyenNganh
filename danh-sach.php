<?php
// danh-sach.php — Tìm kiếm, lọc (danh mục, giới tính, giá tối đa), sắp xếp, phân trang; hỗ trợ tìm tức thời qua API
require __DIR__ . '/inc/config.php';

use App\Data\KhoSanPham;

$kho   = new KhoSanPham(db());
$duong = ['options' => ['min_range' => 1]];

$gtRaw = chuoi($_GET['gt'] ?? '');
$loc   = [
    'q'        => trim(chuoi($_GET['q'] ?? '')),
    'dm'       => filter_var(chuoi($_GET['dm'] ?? ''), FILTER_VALIDATE_INT, $duong),
    'gt'       => in_array($gtRaw, ['Women', 'Men', 'Unisex'], true) ? $gtRaw : '',
    'giaToiDa' => filter_var(chuoi($_GET['gia'] ?? ''), FILTER_VALIDATE_INT, $duong),
];
$sx       = chuoi($_GET['sx'] ?? 'moi');
$moiTrang = 8;
$tong     = $kho->dem($loc);
$soTrang  = max(1, (int) ceil($tong / $moiTrang));
$hienTai  = filter_var(chuoi($_GET['trang'] ?? '1'), FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'default' => 1],
]);
$hienTai  = min($hienTai, $soTrang);
$ds       = $kho->trang($loc, $sx, $moiTrang, ($hienTai - 1) * $moiTrang);

$dsDanhMuc = db()->query('SELECT id, ten FROM danh_muc ORDER BY ten')->fetchAll();
$kieuSx    = [
    'moi'      => 'Mới nhất',
    'gia-tang' => 'Giá tăng dần',
    'gia-giam' => 'Giá giảm dần',
    'ten'      => 'Tên A–Z',
];

function lienKetTrang(int $so): string
{
    $params = [];
    foreach (['q', 'dm', 'gt', 'gia', 'sx'] as $k) {
        if (isset($_GET[$k]) && is_string($_GET[$k]) && $_GET[$k] !== '') {
            $params[$k] = $_GET[$k];
        }
    }
    $params['trang'] = $so;
    return '?' . http_build_query($params);
}

$tieuDe  = 'Sản phẩm';
$trang   = $loc['gt'] === 'Women' ? 'women' : ($loc['gt'] === 'Men' ? 'men' : 'danh-sach');
$extraJs = 'js/tim-kiem.js';
require __DIR__ . '/inc/header.php';
?>
<main class="collection">
  <div class="collection-heading">
    <div>
      <p class="eyebrow">Bộ sưu tập AURA STUDIO</p>
      <h1>Danh sách sản phẩm</h1>
    </div>
    <p class="collection-count" id="result-count" aria-live="polite"><?= $tong ?> sản phẩm</p>
  </div>

  <form class="filter-bar" method="get" action="danh-sach.php">
    <div class="filter-group">
      <label class="sr-only" for="filter-q">Từ khóa</label>
      <input id="filter-q" type="search" name="q" placeholder="Tìm tên sản phẩm (vd: áo khoác, Levi's)..." value="<?= e($loc['q']) ?>">

      <label class="sr-only" for="filter-dm">Danh mục</label>
      <select id="filter-dm" name="dm">
        <option value="">Tất cả danh mục</option>
        <?php foreach ($dsDanhMuc as $dm): ?>
          <option value="<?= (int) $dm['id'] ?>" <?= $loc['dm'] === (int) $dm['id'] ? 'selected' : '' ?>>
            <?= e($dm['ten']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <label class="sr-only" for="filter-gt">Giới tính</label>
      <select id="filter-gt" name="gt">
        <option value="">Mọi giới tính</option>
        <?php foreach (['Women', 'Men', 'Unisex'] as $gtOpt): ?>
          <option value="<?= $gtOpt ?>" <?= $loc['gt'] === $gtOpt ? 'selected' : '' ?>><?= $gtOpt ?></option>
        <?php endforeach; ?>
      </select>

      <label class="sr-only" for="filter-gia">Giá tối đa</label>
      <select id="filter-gia" name="gia">
        <option value="">Mọi mức giá</option>
        <?php foreach ([1000000 => 'Dưới 1.000.000₫', 1500000 => 'Dưới 1.500.000₫', 2000000 => 'Dưới 2.000.000₫'] as $muc => $nhan): ?>
          <option value="<?= $muc ?>" <?= $loc['giaToiDa'] === $muc ? 'selected' : '' ?>><?= $nhan ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="filter-group">
      <label class="sr-only" for="filter-sx">Sắp xếp</label>
      <select id="filter-sx" name="sx">
        <?php foreach ($kieuSx as $ma => $nhan): ?>
          <option value="<?= $ma ?>" <?= $sx === $ma ? 'selected' : '' ?>><?= $nhan ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="primary-button">Lọc</button>
      <a href="danh-sach.php" class="secondary-button">Đặt lại</a>
    </div>
  </form>

  <div id="live-search-status" class="inline-note" aria-live="polite"></div>

  <?php if (!empty($ds)): ?>
    <div class="product-grid" id="product-grid">
      <?php foreach ($ds as $sp): ?>
        <article class="product-card">
          <a class="product-image" href="chi-tiet.php?id=<?= $sp->id ?>">
            <img src="<?= e($sp->urlAnh()) ?>" alt="<?= e($sp->ten) ?>" width="600" height="800" loading="lazy">
            <?php if ($sp->giaGoc && $sp->giaGoc > $sp->gia): ?>
              <span class="sale-badge">Sale</span>
            <?php endif; ?>
            <?php if ($sp->tonKho === 0): ?>
              <span class="out-badge">Hết hàng</span>
            <?php endif; ?>
          </a>
          <div class="product-details">
            <div>
              <h3><a href="chi-tiet.php?id=<?= $sp->id ?>"><?= e($sp->ten) ?></a></h3>
              <p class="product-price">
                <?= vnd($sp->gia) ?>
                <?php if ($sp->giaGoc && $sp->giaGoc > $sp->gia): ?>
                  <span class="price-old"><?= vnd($sp->giaGoc) ?></span>
                <?php endif; ?>
              </p>
            </div>
            <div class="swatches" aria-label="Màu sắc">
              <?php foreach ($sp->mauSac as $mau): ?>
                <span class="swatch <?= lopMau($mau) ?>"></span>
              <?php endforeach; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <?php if ($soTrang > 1): ?>
      <nav class="pagination" aria-label="Phân trang">
        <?php if ($hienTai > 1): ?>
          <a href="<?= e(lienKetTrang($hienTai - 1)) ?>">← Trước</a>
        <?php endif; ?>
        <?php for ($i = 1; $i <= $soTrang; $i++): ?>
          <a href="<?= e(lienKetTrang($i)) ?>" class="<?= $i === $hienTai ? 'active' : '' ?>" <?= $i === $hienTai ? 'aria-current="page"' : '' ?>>
            <?= $i ?>
          </a>
        <?php endfor; ?>
        <?php if ($hienTai < $soTrang): ?>
          <a href="<?= e(lienKetTrang($hienTai + 1)) ?>">Sau →</a>
        <?php endif; ?>
      </nav>
    <?php endif; ?>
  <?php else: ?>
    <div class="empty-state" id="product-grid">
      <p>Không tìm thấy sản phẩm nào phù hợp với bộ lọc hiện tại.</p>
      <a class="secondary-button" href="danh-sach.php">Xem tất cả sản phẩm</a>
    </div>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
