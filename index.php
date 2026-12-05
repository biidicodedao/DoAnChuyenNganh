<?php
// index.php — Trang chủ AURA STUDIO: đọc sản phẩm nổi bật & khối "Đã xem gần đây" từ MySQL
require __DIR__ . '/inc/config.php';

use App\Data\KhoSanPham;

$kho   = new KhoSanPham(db());
$moiVe = $kho->noiBat(8);

// Đọc cookie "da_xem" an toàn bằng 1 câu SQL WHERE id IN (?, ...) — không truy vấn trong vòng lặp
$daXemIds = [];
foreach (explode(',', chuoi($_COOKIE['da_xem'] ?? '')) as $x) {
    $id = filter_var($x, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id !== false) {
        $daXemIds[] = $id;
    }
}
$daXemMap = $kho->timTheoDanhSachId($daXemIds);
$daXem    = [];
foreach ($daXemIds as $id) {
    if (isset($daXemMap[$id])) {
        $daXem[] = $daXemMap[$id];
    }
}

$tieuDe = 'Trang chủ';
$trang  = 'index';
require __DIR__ . '/inc/header.php';
?>
<main>
  <section class="hero" aria-labelledby="hero-title">
    <img src="https://images.unsplash.com/photo-1603189343302-e603f7add05a?auto=format&fit=crop&w=1800&q=85" alt="Người mẫu trong thiết kế áo khoác đen tối giản" width="1800" height="1012">
    <div class="hero-overlay"></div>
    <div class="hero-content">
      <p>Edition No. 05 — 2026</p>
      <h1 id="hero-title">Autumn / Winter<br>Collection</h1>
      <a class="primary-button" href="danh-sach.php">Khám phá bộ sưu tập ↗</a>
    </div>
  </section>

  <section class="collection" aria-labelledby="collection-title">
    <div class="collection-heading">
      <div>
        <p class="eyebrow">The latest edit</p>
        <h2 id="collection-title">Sản phẩm nổi bật</h2>
      </div>
      <a class="secondary-button" href="danh-sach.php">Xem tất cả</a>
    </div>

    <div class="product-grid">
      <?php foreach ($moiVe as $sp): ?>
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
            <div class="swatches" aria-label="Màu sắc có sẵn">
              <?php foreach ($sp->mauSac as $mau): ?>
                <span class="swatch <?= lopMau($mau) ?>"></span>
              <?php endforeach; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

  <?php if (!empty($daXem)): ?>
    <section class="collection" aria-labelledby="recent-title">
      <div class="collection-heading">
        <div>
          <p class="eyebrow">Lịch sử duyệt</p>
          <h2 id="recent-title">Đã xem gần đây</h2>
        </div>
      </div>
      <div class="product-grid">
        <?php foreach ($daXem as $sp): ?>
          <article class="product-card">
            <a class="product-image" href="chi-tiet.php?id=<?= $sp->id ?>">
              <img src="<?= e($sp->urlAnh()) ?>" alt="<?= e($sp->ten) ?>" width="600" height="800" loading="lazy">
            </a>
            <div class="product-details">
              <div>
                <h3><a href="chi-tiet.php?id=<?= $sp->id ?>"><?= e($sp->ten) ?></a></h3>
                <p class="product-price"><?= vnd($sp->gia) ?></p>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
