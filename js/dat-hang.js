// js/dat-hang.js — Địa giới hành chính 63 tỉnh thành VN, phương thức giao hàng & thanh toán
const selectTinh = document.querySelector('#tinh_thanh');
const selectQuan = document.querySelector('#quan_huyen');
const selectPhuong = document.querySelector('#phuong_xa');
const hopGiaoHang = document.querySelector('#shipping-method-box');
const hopVietQr = document.querySelector('#vietqr-preview-box');
const radiosThanhToan = document.querySelectorAll('input[name="phuong_thuc"]');

// 1. Hiện/ẩn hướng dẫn VietQR & highlight thẻ thanh toán được chọn
function capNhatThanhToan() {
  const dangChon = document.querySelector('input[name="phuong_thuc"]:checked');
  radiosThanhToan.forEach((radio) => {
    const card = radio.closest('.pay-option');
    if (card) {
      card.classList.toggle('is-selected', radio.checked);
    }
  });
  if (hopVietQr) {
    if (dangChon && dangChon.value === 'BANK_TRANSFER') {
      hopVietQr.removeAttribute('hidden');
    } else {
      hopVietQr.setAttribute('hidden', '');
    }
  }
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

// 3. Tải Quận/Huyện & Phường/Xã từ provinces.open-api.vn theo Tỉnh/Thành phố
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
