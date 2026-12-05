// js/dat-hang.js — Tự động hiện/ẩn khối xem trước VietQR khi người dùng chọn phương thức thanh toán
const selectPhuongThuc = document.querySelector('#phuong_thuc');
const hopVietQr = document.querySelector('#vietqr-preview-box');

if (selectPhuongThuc && hopVietQr) {
  function capNhatHienThiQr() {
    if (selectPhuongThuc.value === 'BANK_TRANSFER') {
      hopVietQr.removeAttribute('hidden');
    } else {
      hopVietQr.setAttribute('hidden', '');
    }
  }

  selectPhuongThuc.addEventListener('change', capNhatHienThiQr);
  capNhatHienThiQr();
}
