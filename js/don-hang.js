// js/don-hang.js — Tự động kiểm tra trạng thái thanh toán VietQR qua SePay

const khungQr = document.getElementById('vietqr-cho-thanh-toan');
if (khungQr) {
  const donHangId = khungQr.dataset.donHangId;
  const chuTrangThai = document.getElementById('trang-thai-qr');
  let dangKiemTra = false;

  const kiemTra = async () => {
    if (!donHangId || dangKiemTra) return;
    dangKiemTra = true;
    try {
      const res = await fetch(`api/kiem-tra-thanh-toan.php?id=${encodeURIComponent(donHangId)}`, {
        credentials: 'same-origin',
        cache: 'no-store',
      });
      if (!res.ok) return;
      const data = await res.json();
      if (data.da_thanh_toan) {
        if (chuTrangThai) {
          chuTrangThai.textContent = 'Đã nhận được tiền! Đang cập nhật đơn hàng...';
        }
        window.location.reload();
      }
    } catch {
      // Bỏ qua lỗi mạng tạm thời, lần sau sẽ thử lại
    } finally {
      dangKiemTra = false;
    }
  };

  setInterval(kiemTra, 4000);
}
