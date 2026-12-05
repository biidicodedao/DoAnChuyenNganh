// js/tim-kiem.js — Tìm kiếm tức thời ở danh-sach.php bằng fetch + debounce, dựng DOM qua createElement + textContent
const oTim = document.querySelector('#filter-q');
const luoi = document.querySelector('#product-grid');
const demKetQua = document.querySelector('#result-count');
const trangThai = document.querySelector('#live-search-status');

if (oTim && luoi) {
  let henGio = null;

  function dinhDangTien(gia) {
    return new Intl.NumberFormat('vi-VN').format(gia) + '₫';
  }

  function taoTheSanPham(sp) {
    const art = document.createElement('article');
    art.className = 'product-card';

    const linkAnh = document.createElement('a');
    linkAnh.className = 'product-image';
    linkAnh.href = `chi-tiet.php?id=${sp.id}`;

    const img = document.createElement('img');
    img.src = sp.anh;
    img.alt = sp.ten;
    img.width = 600;
    img.height = 800;
    img.loading = 'lazy';
    linkAnh.appendChild(img);

    if (sp.ton_kho === 0) {
      const outBadge = document.createElement('span');
      outBadge.className = 'out-badge';
      outBadge.textContent = 'Hết hàng';
      linkAnh.appendChild(outBadge);
    }

    const details = document.createElement('div');
    details.className = 'product-details';

    const info = document.createElement('div');
    const h3 = document.createElement('h3');
    const linkTen = document.createElement('a');
    linkTen.href = `chi-tiet.php?id=${sp.id}`;
    linkTen.textContent = sp.ten;
    h3.appendChild(linkTen);

    const pGia = document.createElement('p');
    pGia.className = 'product-price';
    pGia.textContent = dinhDangTien(sp.gia);

    info.appendChild(h3);
    info.appendChild(pGia);
    details.appendChild(info);

    art.appendChild(linkAnh);
    art.appendChild(details);
    return art;
  }

  async function timTucThoi(tuKhoa) {
    if (trangThai) trangThai.textContent = 'Đang tìm kiếm...';
    try {
      const res = await fetch(`api/san-pham.php?q=${encodeURIComponent(tuKhoa)}`);
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const json = await res.json();

      luoi.replaceChildren();
      const ds = Array.isArray(json.du_lieu) ? json.du_lieu : [];
      if (demKetQua) demKetQua.textContent = `${json.tong ?? ds.length} sản phẩm`;

      if (ds.length === 0) {
        const rong = document.createElement('p');
        rong.textContent = 'Không tìm thấy sản phẩm nào khớp từ khóa.';
        luoi.appendChild(rong);
      } else {
        ds.forEach((sp) => luoi.appendChild(taoTheSanPham(sp)));
      }
      if (trangThai) trangThai.textContent = '';
    } catch (err) {
      if (trangThai) trangThai.textContent = 'Không tải được kết quả, vui lòng thử lại.';
      console.error(err);
    }
  }

  oTim.addEventListener('input', () => {
    clearTimeout(henGio);
    henGio = setTimeout(() => {
      timTucThoi(oTim.value.trim());
    }, 300);
  });
}
