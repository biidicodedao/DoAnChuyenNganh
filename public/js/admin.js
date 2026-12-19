// js/admin.js — Biểu đồ thống kê SVG, lọc đơn hàng & cập nhật trạng thái 1 chạm (không tải lại trang)

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

function formatVnd(n) {
  return `${new Intl.NumberFormat('vi-VN').format(Number(n) || 0)}đ`;
}

function showAdminToast(msg, isError = false) {
  let toast = document.getElementById('admin-toast');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'admin-toast';
    toast.className = 'admin-toast';
    document.body.appendChild(toast);
  }
  toast.textContent = msg;
  toast.classList.toggle('is-error', isError);
  toast.classList.add('is-visible');
  clearTimeout(toast._timer);
  toast._timer = setTimeout(() => toast.classList.remove('is-visible'), 3200);
}

// Tooltip nổi tức thời khi di chuột vào biểu đồ
let chartTooltip = null;
function getChartTooltip() {
  if (!chartTooltip) {
    chartTooltip = document.createElement('div');
    chartTooltip.className = 'chart-tooltip';
    chartTooltip.hidden = true;
    document.body.appendChild(chartTooltip);
  }
  return chartTooltip;
}

function bindChartTooltips(container) {
  if (!container) return;
  const tip = getChartTooltip();
  container.querySelectorAll('[data-tip-title]').forEach((el) => {
    el.addEventListener('mouseenter', () => {
      const title = el.dataset.tipTitle || '';
      const sub = el.dataset.tipSub || '';
      tip.innerHTML = `<strong>${title}</strong>${sub ? `<span>${sub}</span>` : ''}`;
      tip.hidden = false;
    });
    el.addEventListener('mousemove', (e) => {
      tip.style.left = `${e.clientX + 12}px`;
      tip.style.top = `${e.clientY - 12}px`;
    });
    el.addEventListener('mouseleave', () => {
      tip.hidden = true;
    });
  });
}

// 1. Vẽ biểu đồ cột Doanh thu theo ngày (SVG thuần, tương thích CSP)
const revCanvas = document.getElementById('chart-revenue');
if (revCanvas) {
  const raw = JSON.parse(revCanvas.dataset.series || '[]');
  if (!raw.length) {
    revCanvas.innerHTML = '<p class="chart-empty">Chưa có dữ liệu doanh thu.</p>';
  } else {
    const W = 640;
    const H = 240;
    const padL = 62;
    const padR = 16;
    const padT = 20;
    const padB = 34;
    const plotW = W - padL - padR;
    const plotH = H - padT - padB;
    const maxVal = Math.max(...raw.map((d) => Number(d.doanh_thu) || 0), 100000);
    const stepW = plotW / raw.length;
    const barW = Math.min(38, Math.max(14, stepW * 0.52));

    let gridSvg = '';
    for (let i = 0; i <= 4; i++) {
      const y = padT + (plotH * i) / 4;
      const val = Math.round(maxVal * (1 - i / 4));
      const label = val >= 1000000 ? `${(val / 1000000).toFixed(1)}M` : `${Math.round(val / 1000)}k`;
      gridSvg += `<line x1="${padL}" y1="${y}" x2="${W - padR}" y2="${y}" stroke="#e5e7eb" stroke-dasharray="3 3" />`;
      gridSvg += `<text x="${padL - 8}" y="${y + 4}" text-anchor="end" font-size="10" fill="#6b7280">${label}</text>`;
    }

    let barsSvg = '';
    raw.forEach((d, idx) => {
      const val = Number(d.doanh_thu) || 0;
      const h = Math.max(2, (val / maxVal) * plotH);
      const x = padL + idx * stepW + (stepW - barW) / 2;
      const y = padT + plotH - h;
      const ngayLabel = String(d.ngay || '').slice(5).replace('-', '/');
      const shortVal = val >= 1000000 ? `${(val / 1000000).toFixed(2)}M` : `${Math.round(val / 1000)}k`;
      barsSvg += `
        <g class="chart-bar-group" data-tip-title="Ngày ${ngayLabel} (${d.ngay})" data-tip-sub="Doanh thu: ${formatVnd(val)} · ${d.so_don} đơn">
          <rect x="${x}" y="${y}" width="${barW}" height="${h}" rx="4" fill="#171717" />
          <text x="${x + barW / 2}" y="${Math.max(12, y - 6)}" text-anchor="middle" font-size="10" font-weight="600" fill="#171717">${shortVal}</text>
          <text x="${x + barW / 2}" y="${H - 12}" text-anchor="middle" font-size="10" fill="#6b7280">${ngayLabel}</text>
        </g>
      `;
    });

    revCanvas.innerHTML = `<svg viewBox="0 0 ${W} ${H}" class="svg-chart" role="img" aria-label="Biểu đồ doanh thu theo ngày">${gridSvg}${barsSvg}</svg>`;
    bindChartTooltips(revCanvas);
  }
}

// 2. Vẽ biểu đồ tròn Trạng thái đơn hàng (SVG Donut)
const statusCanvas = document.getElementById('chart-status');
if (statusCanvas) {
  const stats = JSON.parse(statusCanvas.dataset.series || '[]');
  const total = stats.reduce((s, item) => s + (Number(item.count) || 0), 0);
  if (total === 0) {
    statusCanvas.innerHTML = '<p class="chart-empty">Chưa có đơn hàng nào.</p>';
  } else {
    const size = 180;
    const cx = 90;
    const cy = 90;
    const r = 64;
    const circ = 2 * Math.PI * r;
    let offset = 0;
    let arcs = '';

    stats.forEach((item) => {
      const count = Number(item.count) || 0;
      if (count <= 0) return;
      const dash = (count / total) * circ;
      const pct = Math.round((count / total) * 100);
      arcs += `<circle class="donut-arc" cx="${cx}" cy="${cy}" r="${r}" fill="none" stroke="${item.color}" stroke-width="22" stroke-dasharray="${dash} ${circ - dash}" stroke-dashoffset="${-offset}" transform="rotate(-90 ${cx} ${cy})" data-tip-title="${item.label}" data-tip-sub="${count} đơn hàng (${pct}%)" />`;
      offset += dash;
    });

    const dotClassMap = {
      Pending: 'dot-pending',
      Processing: 'dot-processing',
      Shipped: 'dot-shipped',
      Cancelled: 'dot-cancelled',
    };

    const legend = stats.map((item) => {
      const count = Number(item.count) || 0;
      const pct = Math.round((count / total) * 100);
      const dotCls = dotClassMap[item.key] || 'dot-pending';
      return `
        <div class="donut-legend-item" data-tip-title="${item.label}" data-tip-sub="${count} đơn hàng (${pct}%)">
          <span class="donut-dot ${dotCls}"></span>
          <span>${item.label}</span>
          <strong>${count} (${pct}%)</strong>
        </div>
      `;
    }).join('');

    statusCanvas.innerHTML = `
      <div class="donut-wrap">
        <svg viewBox="0 0 ${size} ${size}" class="svg-donut" role="img" aria-label="Tỷ lệ trạng thái đơn hàng">
          ${arcs}
          <text x="${cx}" y="${cy - 4}" text-anchor="middle" font-size="22" font-weight="600" fill="#171717">${total}</text>
          <text x="${cx}" y="${cy + 14}" text-anchor="middle" font-size="11" fill="#6b7280">Tổng đơn</text>
        </svg>
        <div class="donut-legend">${legend}</div>
      </div>
    `;
    bindChartTooltips(statusCanvas);
  }
}

// 3. Lọc & Tìm kiếm đơn hàng tức thời trên tab Đơn hàng
const filterBtns = document.querySelectorAll('.order-filter-btn');
const searchDon = document.getElementById('tim-don-hang');
const orderRows = document.querySelectorAll('tr[data-order-row]');
let activeStatusFilter = 'ALL';

function applyOrderFilters() {
  const q = (searchDon?.value || '').trim().toLowerCase();
  orderRows.forEach((row) => {
    const st = row.dataset.status || '';
    const hay = (row.dataset.search || '').toLowerCase();
    const matchStatus = activeStatusFilter === 'ALL' || st === activeStatusFilter;
    const matchQuery = !q || hay.includes(q);
    row.hidden = !(matchStatus && matchQuery);
  });
}

filterBtns.forEach((btn) => {
  btn.addEventListener('click', () => {
    filterBtns.forEach((b) => b.classList.remove('active'));
    btn.classList.add('active');
    activeStatusFilter = btn.dataset.filter || 'ALL';
    applyOrderFilters();
  });
});

if (searchDon) {
  searchDon.addEventListener('input', applyOrderFilters);
}

// 4. Cập nhật trạng thái đơn hàng 1 chạm (AJAX fetch, không reload trang)
function renderOrderActions(donId, trangThai) {
  if (trangThai === 'Pending') {
    return `
      <button type="button" class="btn-step btn-step-blue" data-order-action data-don-id="${donId}" data-status="Processing">Xác nhận</button>
      <button type="button" class="btn-step btn-step-red" data-order-action data-don-id="${donId}" data-status="Cancelled">Hủy</button>
    `;
  }
  if (trangThai === 'Processing') {
    return `
      <button type="button" class="btn-step btn-step-green" data-order-action data-don-id="${donId}" data-status="Shipped">Giao hàng</button>
      <button type="button" class="btn-step btn-step-red" data-order-action data-don-id="${donId}" data-status="Cancelled">Hủy</button>
    `;
  }
  if (trangThai === 'Shipped') {
    return `<span class="step-done">Hoàn tất</span>`;
  }
  return `<button type="button" class="btn-step" data-order-action data-don-id="${donId}" data-status="Pending">Mở lại</button>`;
}

document.addEventListener('click', async (e) => {
  const btn = e.target.closest('[data-order-action]');
  if (!btn) return;

  const donId = btn.dataset.donId;
  const newStatus = btn.dataset.status;
  const row = btn.closest('tr[data-order-row]');
  const actionsWrap = btn.closest('.order-step-actions');

  if (!donId || !newStatus || !row) return;
  if (newStatus === 'Cancelled' && !window.confirm('Xác nhận hủy đơn hàng này và hoàn lại tồn kho?')) {
    return;
  }

  btn.disabled = true;
  try {
    const res = await fetch('/quan-tri/don-hang/trang-thai', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
      },
      credentials: 'same-origin',
      body: JSON.stringify({ don_id: Number(donId), trang_thai: newStatus }),
    });
    const data = await res.json();
    if (!res.ok || !data.ok) {
      showAdminToast(data.loi || 'Không thể cập nhật trạng thái.', true);
      btn.disabled = false;
      return;
    }

    row.dataset.status = data.trang_thai;
    const badge = row.querySelector('[data-status-badge]');
    if (badge) {
      badge.className = `badge ${data.badge_class}`;
      badge.textContent = data.nhan;
    }
    if (actionsWrap) {
      actionsWrap.innerHTML = renderOrderActions(donId, data.trang_thai);
    }
    applyOrderFilters();
    showAdminToast(data.thong_bao || 'Đã cập nhật trạng thái.');
  } catch {
    showAdminToast('Lỗi kết nối khi cập nhật đơn hàng.', true);
    btn.disabled = false;
  }
});

// 5. Hiển thị tên ảnh đã chọn trên khung upload tùy biến
document.querySelectorAll('[data-upload-input]').forEach((input) => {
  input.addEventListener('change', () => {
    const zone = input.closest('.upload-dropzone');
    const label = zone?.querySelector('.upload-dropzone-text');
    if (!zone || !label) return;

    const files = Array.from(input.files || []);
    if (files.length === 0) {
      zone.classList.remove('has-file');
      label.textContent = label.dataset.default || 'Chọn ảnh';
    } else if (files.length === 1) {
      zone.classList.add('has-file');
      label.textContent = `Đã chọn: ${files[0].name}`;
    } else {
      zone.classList.add('has-file');
      label.textContent = `Đã chọn ${files.length} ảnh: ${files.map((f) => f.name).join(', ')}`;
    }
  });
});

// 6. Bộ chọn Kích cỡ & Màu sắc dạng viên nang trực quan (không cần gõ thủ công)
const sizePicker = document.querySelector('[data-size-picker]');
const sizeHidden = document.getElementById('kich_co_hidden');
const inputSizeMoi = document.getElementById('size-tuy-chinh');
const btnThemSize = document.getElementById('btn-them-size');

function syncSizes() {
  if (!sizePicker || !sizeHidden) return;
  const active = Array.from(sizePicker.querySelectorAll('.picker-pill.is-active'))
    .map((btn) => btn.dataset.sizeVal)
    .filter(Boolean);
  sizeHidden.value = active.join(',');
}

if (sizePicker) {
  sizePicker.addEventListener('click', (e) => {
    const btn = e.target.closest('.picker-pill');
    if (!btn) return;
    btn.classList.toggle('is-active');
    syncSizes();
  });
}

if (btnThemSize && inputSizeMoi && sizePicker) {
  btnThemSize.addEventListener('click', () => {
    const val = inputSizeMoi.value.trim();
    if (!val) return;
    const existing = Array.from(sizePicker.querySelectorAll('.picker-pill'))
      .find((b) => (b.dataset.sizeVal || '').toLowerCase() === val.toLowerCase());
    if (existing) {
      existing.classList.add('is-active');
    } else {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'picker-pill is-active';
      btn.dataset.sizeVal = val;
      btn.textContent = val;
      sizePicker.appendChild(btn);
    }
    inputSizeMoi.value = '';
    syncSizes();
  });
}

const colorPicker = document.querySelector('[data-color-picker]');
const colorHidden = document.getElementById('mau_sac_hidden');
const inputMauMoi = document.getElementById('mau-tuy-chinh');
const btnThemMau = document.getElementById('btn-them-mau');

function paintColorDots() {
  if (!colorPicker) return;
  colorPicker.querySelectorAll('.color-chip-dot[data-hex]').forEach((dot) => {
    dot.style.backgroundColor = dot.dataset.hex;
  });
}

function syncColors() {
  if (!colorPicker || !colorHidden) return;
  const active = Array.from(colorPicker.querySelectorAll('.color-chip.is-active'))
    .map((btn) => btn.dataset.colorVal)
    .filter(Boolean);
  colorHidden.value = active.join(',');
}

if (colorPicker) {
  paintColorDots();
  colorPicker.addEventListener('click', (e) => {
    const btn = e.target.closest('.color-chip');
    if (!btn) return;
    btn.classList.toggle('is-active');
    syncColors();
  });
}

if (btnThemMau && inputMauMoi && colorPicker) {
  btnThemMau.addEventListener('click', () => {
    const hex = (inputMauMoi.value || '').toUpperCase().trim();
    if (!hex) return;
    const existing = Array.from(colorPicker.querySelectorAll('.color-chip'))
      .find((b) => (b.dataset.colorVal || '').toUpperCase() === hex);
    if (existing) {
      existing.classList.add('is-active');
    } else {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'color-chip is-active';
      btn.dataset.colorVal = hex;
      const dot = document.createElement('span');
      dot.className = 'color-chip-dot';
      dot.dataset.hex = hex;
      dot.style.backgroundColor = hex;
      const txt = document.createElement('span');
      txt.textContent = hex;
      btn.append(dot, txt);
      colorPicker.appendChild(btn);
    }
    syncColors();
  });
}
