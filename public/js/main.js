// js/main.js — Nạp ở mọi trang: đánh dấu tiến bộ (progressive enhancement) & menu thu gọn trên điện thoại
document.documentElement.classList.add('js');

const nutMenu = document.querySelector('.nut-menu');
const mainNav = document.querySelector('#main-nav');

if (nutMenu && mainNav) {
  nutMenu.addEventListener('click', () => {
    const dangMo = mainNav.classList.toggle('mo');
    nutMenu.setAttribute('aria-expanded', dangMo ? 'true' : 'false');
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && mainNav.classList.contains('mo')) {
      mainNav.classList.remove('mo');
      nutMenu.setAttribute('aria-expanded', 'false');
      nutMenu.focus();
    }
  });
}

// Bật/tắt thanh tìm kiếm nhanh & menu tài khoản khi bấm icon trong .action-pill
const nutTim = document.querySelector('#pill-search-trigger');
const hopTim = document.querySelector('#header-search-popover');
const oTimHeader = document.querySelector('#header-search');

const nutUser = document.querySelector('#pill-user-trigger');
const hopUser = document.querySelector('#header-user-popover');

function dongHopTim() {
  if (hopTim && !hopTim.hasAttribute('hidden')) {
    hopTim.setAttribute('hidden', '');
    if (nutTim) nutTim.setAttribute('aria-expanded', 'false');
  }
}

function dongHopUser() {
  if (hopUser && !hopUser.hasAttribute('hidden')) {
    hopUser.setAttribute('hidden', '');
    if (nutUser) nutUser.setAttribute('aria-expanded', 'false');
  }
}

if (nutTim && hopTim) {
  nutTim.addEventListener('click', (e) => {
    e.preventDefault();
    dongHopUser();
    const dangAn = hopTim.hasAttribute('hidden');
    if (dangAn) {
      hopTim.removeAttribute('hidden');
      nutTim.setAttribute('aria-expanded', 'true');
      if (oTimHeader) oTimHeader.focus();
    } else {
      dongHopTim();
    }
  });
}

if (nutUser && hopUser) {
  nutUser.addEventListener('click', (e) => {
    e.preventDefault();
    dongHopTim();
    const dangAn = hopUser.hasAttribute('hidden');
    if (dangAn) {
      hopUser.removeAttribute('hidden');
      nutUser.setAttribute('aria-expanded', 'true');
    } else {
      dongHopUser();
    }
  });
}

document.addEventListener('click', (e) => {
  if (hopTim && nutTim && !hopTim.contains(e.target) && !nutTim.contains(e.target)) {
    dongHopTim();
  }
  if (hopUser && nutUser && !hopUser.contains(e.target) && !nutUser.contains(e.target)) {
    dongHopUser();
  }
});

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    if (hopTim && !hopTim.hasAttribute('hidden')) {
      dongHopTim();
      if (nutTim) nutTim.focus();
    }
    if (hopUser && !hopUser.hasAttribute('hidden')) {
      dongHopUser();
      if (nutUser) nutUser.focus();
    }
  }
});

// Tô màu thực tế cho các ô chọn màu tùy chỉnh (CSP-safe)
document.querySelectorAll('.color-swatch-box[data-hex]').forEach((el) => {
  if (el.dataset.hex) {
    el.style.backgroundColor = el.dataset.hex;
  }
});
