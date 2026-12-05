// js/dat-hang.js — Địa giới 63 tỉnh thành VN, phương thức giao/thanh toán & áp dụng mã giảm giá
const selectTinh = document.querySelector('#tinh_thanh');
const selectQuan = document.querySelector('#quan_huyen');
const selectPhuong = document.querySelector('#phuong_xa');
const hopGiaoHang = document.querySelector('#shipping-method-box');
const radiosThanhToan = document.querySelectorAll('input[name="phuong_thuc"]');

// 1. Highlight thẻ phương thức thanh toán được chọn (không hiện QR ở trang đặt hàng)
function capNhatThanhToan() {
  radiosThanhToan.forEach((radio) => {
    const card = radio.closest('.pay-option');
    if (card) {
      card.classList.toggle('is-selected', radio.checked);
    }
  });
}

radiosThanhToan.forEach((radio) => {
  radio.addEventListener('change', capNhatThanhToan);
});
capNhatThanhToan();

// 2. Cập nhật phương thức giao hàng theo Tỉnh/Thành phố
function capNhatGiaoHang() {
  if (!hopGiaoHang || !selectTinh) return;
  if (selectTinh.value) {
    hopGiaoHang.innerHTML = `
      <div class="shipping-option is-selected">
        <div>
          <strong>Giao hàng tiêu chuẩn</strong>
          <p class="shipping-sub">Giao đến ${selectTinh.value} · Dự kiến 2–4 ngày làm việc</p>
        </div>
        <strong class="shipping-fee">Miễn phí</strong>
      </div>
    `;
  } else {
    hopGiaoHang.innerHTML = '<div class="shipping-placeholder">Chọn Tỉnh/Thành phố để xem phương thức giao hàng</div>';
  }
}

// 3. Tải Quận/Huyện & Phường/Xã từ provinces.open-api.vn
const API_TINH = 'https://provinces.open-api.vn/api';
let dsTinhApi = [];

function chuanHoaTen(str) {
  return (str || '')
    .toLowerCase()
    .replace(/^(thành phố|tỉnh)\s+/i, '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/đ/g, 'd')
    .trim();
}

function datLaiSelect(el, placeholder) {
  if (!el) return;
  el.innerHTML = `<option value="">${placeholder}</option>`;
}

async function taiDanhSachTinh() {
  if (!selectTinh) return;
  try {
    const res = await fetch(`${API_TINH}/p/`);
    if (!res.ok) return;
    dsTinhApi = await res.json();
    if (selectTinh.value) {
      await taiQuanHuyen(selectTinh.value);
    }
  } catch {
    // Giữ nguyên danh sách 63 tỉnh thành có sẵn từ PHP nếu API ngoài chậm/lỗi
  }
}

async function taiQuanHuyen(tenTinh) {
  if (!selectQuan || !selectPhuong) return;
  datLaiSelect(selectQuan, '-- Chọn Quận / Huyện --');
  datLaiSelect(selectPhuong, '-- Chọn Phường / Xã --');

  if (!tenTinh || dsTinhApi.length === 0) return;

  const khoa = chuanHoaTen(tenTinh);
  const tim = dsTinhApi.find((p) => chuanHoaTen(p.name) === khoa);
  if (!tim) return;

  try {
    const res = await fetch(`${API_TINH}/p/${tim.code}?depth=2`);
    if (!res.ok) return;
    const data = await res.json();
    (data.districts || []).forEach((d) => {
      const opt = document.createElement('option');
      opt.value = d.name;
      opt.textContent = d.name;
      opt.dataset.code = d.code;
      selectQuan.appendChild(opt);
    });
  } catch {
    // Bỏ qua nếu không tải được
  }
}

async function taiPhuongXa(maQuan) {
  if (!selectPhuong) return;
  datLaiSelect(selectPhuong, '-- Chọn Phường / Xã --');
  if (!maQuan) return;

  try {
    const res = await fetch(`${API_TINH}/d/${maQuan}?depth=2`);
    if (!res.ok) return;
    const data = await res.json();
    (data.wards || []).forEach((w) => {
      const opt = document.createElement('option');
      opt.value = w.name;
      opt.textContent = w.name;
      selectPhuong.appendChild(opt);
    });
  } catch {
    // Bỏ qua nếu không tải được
  }
}

if (selectTinh) {
  selectTinh.addEventListener('change', () => {
    capNhatGiaoHang();
    taiQuanHuyen(selectTinh.value);
  });
  capNhatGiaoHang();
  taiDanhSachTinh();
}

if (selectQuan) {
  selectQuan.addEventListener('change', () => {
    const opt = selectQuan.selectedOptions[0];
    taiPhuongXa(opt?.dataset?.code || '');
  });
}

// 4. Kiểm tra và áp dụng mã giảm giá (do Admin cấp, dùng 1 lần)
const inputMa = document.querySelector('#ma_giam_gia_input');
const hiddenMa = document.querySelector('#ma_giam_gia_hidden');
const btnApDung = document.querySelector('#btn-ap-dung-ma');
const thongBaoMa = document.querySelector('#thong-bao-ma');
const dongGiamGia = document.querySelector('#dong-giam-gia');
const tenMaGiam = document.querySelector('#ten-ma-giam');
const soTienGiamText = document.querySelector('#so-tien-giam-text');
const tongThanhToanText = document.querySelector('#tong-thanh-toan-text');
const btnDatHang = document.querySelector('#btn-dat-hang-submit');
const stickyBox = document.querySelector('.checkout-sticky');

function formatVnd(n) {
  return `${new Intl.NumberFormat('vi-VN').format(n)}đ`;
}

function datTrangThaiMa(msg, isOk) {
  if (!thongBaoMa) return;
  thongBaoMa.textContent = msg;
  thongBaoMa.className = `coupon-msg ${isOk ? 'is-ok' : 'is-err'}`;
  thongBaoMa.hidden = !msg;
}

function xoaMaDaApDung() {
  const tongHang = Number(stickyBox?.dataset?.tongHang || 0);
  if (hiddenMa) hiddenMa.value = '';
  if (dongGiamGia) dongGiamGia.hidden = true;
  if (tongThanhToanText) tongThanhToanText.textContent = formatVnd(tongHang);
  if (btnDatHang) btnDatHang.textContent = `Đặt hàng (${formatVnd(tongHang)})`;
}

async function apDungMa() {
  if (!inputMa) return;
  const ma = inputMa.value.trim();
  if (!ma) {
    xoaMaDaApDung();
    datTrangThaiMa('', false);
    return;
  }

  const csrfToken = document.querySelector('input[name="_csrf"]')?.value
    || document.querySelector('meta[name="csrf-token"]')?.content
    || '';

  try {
    const res = await fetch('api/kiem-tra-ma-giam.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrfToken,
      },
      credentials: 'same-origin',
      body: JSON.stringify({ ma }),
    });
    const data = await res.json();
    if (!res.ok || !data.ok) {
      xoaMaDaApDung();
      datTrangThaiMa(data.loi || 'Mã giảm giá không hợp lệ.', false);
      return;
    }

    if (hiddenMa) hiddenMa.value = data.ma;
    if (inputMa) inputMa.value = data.ma;
    if (tenMaGiam) tenMaGiam.textContent = data.ma;
    if (soTienGiamText) soTienGiamText.textContent = `-${formatVnd(data.so_tien_giam)}`;
    if (dongGiamGia) dongGiamGia.hidden = false;
    if (tongThanhToanText) tongThanhToanText.textContent = formatVnd(data.tong_sau_giam);
    if (btnDatHang) btnDatHang.textContent = `Đặt hàng (${formatVnd(data.tong_sau_giam)})`;
    datTrangThaiMa(`Đã áp dụng mã ${data.ma} (-${formatVnd(data.so_tien_giam)}).`, true);
  } catch {
    xoaMaDaApDung();
    datTrangThaiMa('Không thể kiểm tra mã lúc này, vui lòng thử lại.', false);
  }
}

if (btnApDung) {
  btnApDung.addEventListener('click', apDungMa);
}
if (inputMa) {
  inputMa.addEventListener('input', () => {
    if (!inputMa.value.trim()) {
      xoaMaDaApDung();
      datTrangThaiMa('', false);
    }
  });
}
