// js/gio-hang.js — Tương tác trang chi tiết: đổi ảnh gallery, chọn màu/size, nút -/+ số lượng, thêm vào giỏ AJAX
const formGio = document.querySelector('#add-to-cart-form');
const phanHoi = document.querySelector('#cart-feedback');
const demHeader = document.querySelector('#header-cart-count');
const metaCsrf = document.querySelector('meta[name="csrf-token"]');

// 1. Đổi ảnh chính khi bấm thumbnail bên trái
const mainImg = document.querySelector('#main-product-img');
const thumbBtns = document.querySelectorAll('.thumb-btn');
thumbBtns.forEach((btn) => {
  btn.addEventListener('click', () => {
    const imgUrl = btn.dataset.img;
    if (mainImg && imgUrl) {
      mainImg.src = imgUrl;
    }
    thumbBtns.forEach((b) => b.classList.remove('active'));
    btn.classList.add('active');
  });
});

// 2. Cập nhật tên màu hiển thị khi chọn swatch màu
const colorNameEl = document.querySelector('#selected-color-name');
document.querySelectorAll('input[name="mau_sac"]').forEach((radio) => {
  radio.addEventListener('change', () => {
    if (colorNameEl && radio.dataset.colorName) {
      colorNameEl.textContent = radio.dataset.colorName;
    }
  });
});

// 3. Nút - / + điều chỉnh số lượng
const slInput = document.querySelector('#sl');
const btnMinus = document.querySelector('#qty-minus');
const btnPlus = document.querySelector('#qty-plus');

if (slInput && btnMinus && btnPlus) {
  const maxSl = Number(slInput.getAttribute('max') || 99);

  function syncStepperButtons() {
    const val = Number(slInput.value || 1);
    btnMinus.disabled = val <= 1;
    btnPlus.disabled = val >= maxSl;
  }

  btnMinus.addEventListener('click', () => {
    const val = Math.max(1, Number(slInput.value || 1) - 1);
    slInput.value = String(val);
    syncStepperButtons();
  });

  btnPlus.addEventListener('click', () => {
    const val = Math.min(maxSl, Number(slInput.value || 1) + 1);
    slInput.value = String(val);
    syncStepperButtons();
  });

  slInput.addEventListener('input', syncStepperButtons);
  syncStepperButtons();
}

// 4. Thêm vào giỏ hàng bằng fetch (nếu bấm MUA NGAY thì submit form chuyển thẳng sang dat-hang.php)
if (formGio && metaCsrf) {
  formGio.addEventListener('submit', async (e) => {
    const submitter = e.submitter;
    if (submitter && submitter.name === 'mua_ngay') {
      return;
    }

    e.preventDefault();
    const id = Number(formGio.dataset.productId);
    const kichCo = formGio.querySelector('input[name="kich_co"]:checked')?.value || 'M';
    const mauSac = formGio.querySelector('input[name="mau_sac"]:checked')?.value || '#171717';
    const sl = Number(slInput?.value || 1);

    if (phanHoi) phanHoi.textContent = 'Đang thêm vào giỏ hàng...';

    try {
      const res = await fetch('api/gio-hang.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': metaCsrf.getAttribute('content') || '',
        },
        body: JSON.stringify({
          id,
          sl,
          kich_co: kichCo,
          mau_sac: mauSac,
        }),
      });

      const data = await res.json();
      if (!res.ok) {
        if (phanHoi) phanHoi.textContent = data.loi || 'Không thể thêm vào giỏ hàng.';
        return;
      }

      if (demHeader && typeof data.so_mon === 'number') {
        demHeader.textContent = String(data.so_mon);
      }
      if (phanHoi) phanHoi.textContent = data.thong_bao || 'Đã thêm vào giỏ hàng!';
    } catch (err) {
      if (phanHoi) phanHoi.textContent = 'Lỗi kết nối máy chủ, vui lòng thử lại.';
      console.error(err);
    }
  });
}
