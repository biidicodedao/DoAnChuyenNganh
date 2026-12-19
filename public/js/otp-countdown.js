// js/otp-countdown.js — Đếm ngược 30 giây trước khi cho phép bấm gửi lại mã OTP

const btnGuiLai = document.getElementById('btn-gui-lai-otp');
if (btnGuiLai) {
  let conLai = Math.max(0, parseInt(btnGuiLai.dataset.waitSeconds || '0', 10) || 0);
  const nhanGoc = btnGuiLai.dataset.label || 'Gửi lại mã OTP mới';

  const capNhatNut = () => {
    if (conLai > 0) {
      btnGuiLai.disabled = true;
      btnGuiLai.textContent = `${nhanGoc} (${conLai}s)`;
    } else {
      btnGuiLai.disabled = false;
      btnGuiLai.textContent = nhanGoc;
    }
  };

  capNhatNut();

  if (conLai > 0) {
    const timer = setInterval(() => {
      conLai -= 1;
      capNhatNut();
      if (conLai <= 0) {
        clearInterval(timer);
      }
    }, 1000);
  }
}
