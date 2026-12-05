<?php
// chi-tiet.php — Chi tiết sản phẩm theo ?id=, lưu cookie "da_xem" (HttpOnly, SameSite=Lax), 4 sản phẩm cùng danh mục
require __DIR__ . '/inc/config.php';

use App\Data\KhoSanPham;

$kho = new KhoSanPham(db());
$id  = filter_var(chuoi($_GET['id'] ?? ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$sp  = $id ? $kho->timTheoId($id) : null;

if ($sp === null) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

// Ghi cookie "da_xem" tối đa 4 id, mới nhất đứng đầu (phải gọi trước mọi output HTML)
$cu  = [];
foreach (explode(',', chuoi($_COOKIE['da_xem'] ?? '')) as $x) {
    $v = filter_var($x, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($v !== false) {
        $cu[] = $v;
    }
}
$moi = array_values(array_unique([$sp->id, ...$cu]));
setcookie('da_xem', implode(',', array_slice($moi, 0, 4)), [
    'expires'  => time() + 30 * 24 * 3600,
    'path'     => '/',
    'secure'   => !empty($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Lax',
]);

$lienQuan = $kho->cungDanhMuc($sp->danhMucId, $sp->id, 4);

$tieuDe  = $sp->ten;
$trang   = 'danh-sach';
$extraJs = 'js/gio-hang.js';
require __DIR__ . '/inc/header.php';

$anhChinh   = $sp->urlAnh();
$thuVienAnh = $sp->thuVienAnh('', 6);
$mauMacDinh = $sp->mauSac[0] ?? '#171717';
$szMacDinh  = $sp->kichCo[0] ?? 'S';
?>
<main class="page-container">
  <div class="detail-grid">
    <div class="detail-gallery">
      <div class="detail-thumbs" aria-label="Ảnh sản phẩm">
        <?php foreach ($thuVienAnh as $idx => $anhUrl): ?>
          <button type="button" class="thumb-btn <?= $idx === 0 ? 'active' : '' ?>" data-img="<?= e($anhUrl) ?>" aria-label="Xem ảnh <?= $idx + 1 ?>">
            <img src="<?= e($anhUrl) ?>" alt="<?= e($sp->ten) ?>" width="80" height="106">
          </button>
        <?php endforeach; ?>
      </div>
      <div class="detail-image">
        <img id="main-product-img" src="<?= e($anhChinh) ?>" alt="<?= e($sp->ten) ?>" width="800" height="1066">
      </div>
    </div>

    <div class="detail-info">
      <?php if ($sp->noiBat): ?>
        <span class="detail-pill-badge">New Arrivals</span>
      <?php elseif ($sp->giaGoc && $sp->giaGoc > $sp->gia): ?>
        <span class="detail-pill-badge">Sale</span>
      <?php else: ?>
        <span class="detail-pill-badge"><?= e($sp->tenDanhMuc ?? $sp->gioiTinh) ?></span>
      <?php endif; ?>

      <h1><?= e($sp->ten) ?></h1>
      <p class="detail-price">
        <?= vnd($sp->gia) ?>
        <?php if ($sp->giaGoc && $sp->giaGoc > $sp->gia): ?>
          <span class="price-old"><?= vnd($sp->giaGoc) ?></span>
        <?php endif; ?>
      </p>

      <?php if ($sp->tonKho > 0): ?>
        <form class="variant-form" id="add-to-cart-form" method="post" action="gio-hang.php" data-product-id="<?= $sp->id ?>">
          <?= csrfField() ?>
          <input type="hidden" name="hanh_dong" value="them">
          <input type="hidden" name="id" value="<?= $sp->id ?>">

          <div class="variant-block">
            <div class="variant-label">
              Màu sắc: <strong id="selected-color-name"><?= e(tenMau($mauMacDinh)) ?></strong>
            </div>
            <div class="color-radio-group" role="radiogroup" aria-label="Chọn màu sắc">
              <?php foreach ($sp->mauSac as $idx => $mau): ?>
                <?php $tenM = tenMau($mau); ?>
                <label class="color-radio-item">
                  <input type="radio"
                         name="mau_sac"
                         value="<?= e($mau) ?>"
                         data-color-name="<?= e($tenM) ?>"
                         <?= $idx === 0 ? 'checked' : '' ?>>
                  <span class="color-swatch-box <?= lopMau($mau) ?>" title="<?= e($tenM) ?>"></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="variant-block">
            <div class="variant-label">Size</div>
            <div class="size-radio-group" role="radiogroup" aria-label="Chọn kích cỡ">
              <?php foreach ($sp->kichCo as $idx => $sz): ?>
                <label class="size-radio-item">
                  <input type="radio" name="kich_co" value="<?= e($sz) ?>" <?= $idx === 0 ? 'checked' : '' ?>>
                  <span class="size-pill-btn"><?= e($sz) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="qty-inline-row">
            <label class="variant-label" for="sl">Số lượng:</label>
            <div class="qty-pill">
              <button type="button" class="qty-pill-btn" id="qty-minus" aria-label="Giảm số lượng">−</button>
              <input id="sl" class="qty-pill-input" type="number" name="sl" value="1" min="1" max="<?= min(99, $sp->tonKho) ?>" required>
              <button type="button" class="qty-pill-btn" id="qty-plus" aria-label="Tăng số lượng">+</button>
            </div>
            <span class="stock-note">Còn <?= $sp->tonKho ?> sản phẩm</span>
          </div>

          <div class="cta-stack">
            <button type="submit" name="mua_ngay" value="1" class="btn-buy-now">MUA NGAY</button>
            <button type="submit" id="btn-add-ajax" class="btn-add-outline">THÊM VÀO GIỎ HÀNG</button>
          </div>

          <p id="cart-feedback" class="toast-live" aria-live="polite"></p>
        </form>
      <?php else: ?>
        <p class="badge badge-red">Tạm hết hàng</p>
      <?php endif; ?>

      <div class="detail-desc-block">
        <p class="detail-desc"><?= e($sp->moTa) ?></p>
        <p class="inline-note">SKU: <?= e($sp->sku) ?> · Danh mục: <?= e($sp->tenDanhMuc ?? '') ?></p>
      </div>
    </div>
  </div>

  <?php if (!empty($lienQuan)): ?>
    <section class="collection" aria-labelledby="related-title">
      <div class="collection-heading">
        <div>
          <p class="eyebrow">Gợi ý phối đồ</p>
          <h2 id="related-title">Sản phẩm cùng danh mục</h2>
        </div>
      </div>
      <div class="product-grid">
        <?php foreach ($lienQuan as $lq): ?>
          <article class="product-card">
            <a class="product-image" href="chi-tiet.php?id=<?= $lq->id ?>">
              <img src="<?= e($lq->urlAnh()) ?>" alt="<?= e($lq->ten) ?>" width="600" height="800" loading="lazy">
            </a>
            <div class="product-details">
              <div>
                <h3><a href="chi-tiet.php?id=<?= $lq->id ?>"><?= e($lq->ten) ?></a></h3>
                <p class="product-price"><?= vnd($lq->gia) ?></p>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
