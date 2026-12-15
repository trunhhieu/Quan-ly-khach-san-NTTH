(() => {
  const root = window.HotelApp?.root || new URL('../../../', document.baseURI);
  const apiUrl = new URL('admin/api/banners', root);
  const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const bannersGrid = document.querySelector('#bannerGrid');
  const dialog = document.querySelector('#bannerDialog');
  const form = document.querySelector('#bannerForm');
  const fileInput = document.querySelector('#bannerImage');
  const previewWrap = document.querySelector('#previewWrap');
  const previewImage = document.querySelector('#imagePreview');
  let banners = [];
  let editingId = null;
  let pendingImage = '';
  let toastTimer;

  const number = value => new Intl.NumberFormat('vi-VN').format(Number(value) || 0);
  const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
  const imageUrl = path => new URL(String(path || '').replace(/^\/+/, ''), root).href;

  async function request(path = '', options = {}) {
    const endpoint = path ? new URL(`${apiUrl.href}/${encodeURIComponent(path)}`) : apiUrl;
    const response = await fetch(endpoint, {
      credentials: 'same-origin', cache: 'no-store',
      headers: {Accept: 'application/json', 'X-CSRF-TOKEN': token, ...(options.body instanceof FormData ? {} : {'Content-Type': 'application/json'}), ...(options.headers || {})},
      ...options,
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok || result.success === false) throw new Error(result.message || 'Không thể hoàn tất thao tác banner.');
    return result;
  }

  function showToast(message, error = false) {
    const toast = document.querySelector('#toast');
    toast.textContent = message;
    toast.classList.toggle('error', error);
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 2800);
  }

  function render() {
    const query = document.querySelector('#bookingSearch').value.trim().toLocaleLowerCase('vi');
    const visible = banners.filter(item => `banner ${String(item.sort_order).padStart(2, '0')} ${item.image}`.toLocaleLowerCase('vi').includes(query));
    bannersGrid.innerHTML = visible.map(item => {
      const order = Number(item.sort_order) || 1;
      const active = Boolean(Number(item.is_active));
      return `<article class="banner-card" data-id="${Number(item.id)}">
        <div class="banner-visual"><img class="banner-image" src="${escapeHtml(imageUrl(item.image))}" alt="Banner ${String(order).padStart(2, '0')}" loading="lazy"><span class="image-shade"></span><span class="banner-chip">BANNER ${String(order).padStart(2, '0')}</span><span class="drag-handle" aria-label="Sắp xếp"><svg><use href="#i-grip"/></svg></span></div>
        <div class="banner-meta"><div class="banner-title-row"><span class="banner-name">Banner ${String(order).padStart(2, '0')}</span><label class="banner-order">Thứ tự <input class="order-input" aria-label="Thứ tự banner ${order}" type="number" min="1" value="${order}" data-order="${Number(item.id)}"></label></div>
          <div class="banner-details"><span class="status-badge ${active ? '' : 'is-hidden'}"><i></i>${active ? 'Đang hiển thị' : 'Đã ẩn'}</span><div class="card-actions"><button class="switch" type="button" role="switch" aria-checked="${active}" aria-label="${active ? 'Ẩn' : 'Hiện'} banner ${order}" data-toggle="${Number(item.id)}"></button><button class="action-button" type="button" aria-label="Chỉnh sửa banner ${order}" title="Chỉnh sửa" data-edit="${Number(item.id)}"><svg><use href="#i-settings"/></svg></button><button class="action-button delete" type="button" aria-label="Xóa banner ${order}" title="Xóa" data-delete="${Number(item.id)}"><svg><use href="#i-close"/></svg></button></div></div>
        </div></article>`;
    }).join('');
    document.querySelector('#emptyState').hidden = visible.length > 0;
    document.querySelector('#resultLabel').textContent = `${number(visible.length)} banner`;
    document.querySelector('#totalCount').textContent = number(banners.length);
    document.querySelector('#activeCount').textContent = number(banners.filter(item => Boolean(Number(item.is_active))).length);
    document.querySelector('#hiddenCount').textContent = number(banners.filter(item => !Boolean(Number(item.is_active))).length);
  }

  async function loadBanners() {
    bannersGrid.innerHTML = '<div class="loading-state">Đang tải danh sách banner…</div>';
    try {
      const result = await request();
      banners = result.data || [];
      render();
    } catch (error) {
      bannersGrid.innerHTML = `<div class="loading-state error-text">${escapeHtml(error.message)}</div>`;
      showToast(error.message, true);
    }
  }

  function clearPreview() {
    pendingImage = '';
    fileInput.value = '';
    previewWrap.hidden = true;
    previewImage.removeAttribute('src');
  }

  function openDialog(item = null) {
    editingId = item ? Number(item.id) : null;
    form.reset();
    clearPreview();
    document.querySelector('#dialogTitle').textContent = item ? 'Chỉnh sửa banner' : 'Thêm banner';
    document.querySelector('#saveBanner').textContent = item ? 'Lưu thay đổi' : 'Lưu banner';
    document.querySelector('#displayOrder').value = item?.sort_order ?? (banners.length + 1);
    document.querySelector('#isActive').value = String(Boolean(Number(item?.is_active ?? 1)));
    if (item) {
      pendingImage = item.image;
      previewImage.src = imageUrl(item.image);
      previewWrap.hidden = false;
    }
    dialog.showModal();
  }

  document.querySelector('#openModal').addEventListener('click', () => openDialog());
  document.querySelector('#closeModal').addEventListener('click', () => dialog.close());
  document.querySelector('#cancelModal').addEventListener('click', () => dialog.close());
  document.querySelector('#removeImage').addEventListener('click', event => { event.preventDefault(); event.stopPropagation(); clearPreview(); });
  fileInput.addEventListener('change', () => {
    const file = fileInput.files?.[0];
    if (!file) return;
    if (file.size > 8 * 1024 * 1024) { clearPreview(); showToast('Ảnh vượt quá dung lượng 8 MB.', true); return; }
    const reader = new FileReader();
    reader.onload = () => { pendingImage = String(reader.result); previewImage.src = pendingImage; previewWrap.hidden = false; };
    reader.readAsDataURL(file);
  });

  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (!pendingImage && !fileInput.files?.length) { showToast('Vui lòng chọn ảnh banner.', true); return; }
    const data = new FormData();
    if (fileInput.files?.[0]) data.append('image', fileInput.files[0]);
    data.append('sort_order', document.querySelector('#displayOrder').value);
    data.append('is_active', document.querySelector('#isActive').value === 'true' ? '1' : '0');
    if (editingId) data.append('_method', 'PATCH');
    const saveButton = document.querySelector('#saveBanner');
    saveButton.disabled = true;
    try {
      await request(editingId ? String(editingId) : '', {method: 'POST', body: data});
      dialog.close();
      await loadBanners();
      showToast(editingId ? 'Đã cập nhật banner.' : 'Đã thêm banner.');
    } catch (error) { showToast(error.message, true); }
    finally { saveButton.disabled = false; }
  });

  bannersGrid.addEventListener('click', async event => {
    const toggle = event.target.closest('[data-toggle]');
    const edit = event.target.closest('[data-edit]');
    const remove = event.target.closest('[data-delete]');
    if (edit) { openDialog(banners.find(item => Number(item.id) === Number(edit.dataset.edit))); return; }
    try {
      if (toggle) {
        const item = banners.find(banner => Number(banner.id) === Number(toggle.dataset.toggle));
        await request(String(item.id), {method: 'PATCH', body: JSON.stringify({is_active: !Boolean(Number(item.is_active))})});
        await loadBanners();
        showToast('Đã cập nhật trạng thái hiển thị.');
      }
      if (remove) {
        const item = banners.find(banner => Number(banner.id) === Number(remove.dataset.delete));
        if (!window.confirm(`Bạn có chắc muốn xóa Banner ${String(item.sort_order).padStart(2, '0')}?`)) return;
        await request(String(item.id), {method: 'DELETE'});
        await loadBanners();
        showToast('Đã xóa banner.');
      }
    } catch (error) { showToast(error.message, true); }
  });

  bannersGrid.addEventListener('change', async event => {
    const input = event.target.closest('[data-order]');
    if (!input) return;
    try {
      await request(String(input.dataset.order), {method: 'PATCH', body: JSON.stringify({sort_order: Math.max(1, Number(input.value) || 1)})});
      await loadBanners();
      showToast('Đã cập nhật thứ tự banner.');
    } catch (error) { showToast(error.message, true); }
  });

  document.querySelector('#bookingSearch').addEventListener('input', render);
  const logoutToken = document.querySelector('#logoutToken');
  if (logoutToken) logoutToken.value = token;
  loadBanners();
})();
