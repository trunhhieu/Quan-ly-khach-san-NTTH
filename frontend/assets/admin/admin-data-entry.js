(() => {
  const root = window.HotelApp?.root || new URL('../../../', document.baseURI);
  const api = path => new URL(`admin/api/${path}`, root);
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const page = document.querySelector('#modulePage');
  const labels = {
    bookings: 'Đặt phòng', rooms: 'Quản lý phòng', people: 'Khách hàng & nhân viên',
    services: 'Dịch vụ', pricing: 'Giá phòng & ưu đãi'
  };
  let dataCache;
  let currentAction = null;
  let toastTimer;

  const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
  const dialog = document.createElement('dialog');
  dialog.className = 'admin-entry-dialog';
  dialog.id = 'adminEntryDialog';
  dialog.innerHTML = `<form id="adminEntryForm"><div class="admin-entry-heading"><div><h2 id="adminEntryTitle"></h2></div><button type="button" class="admin-entry-close" id="adminEntryClose" aria-label="Đóng">×</button></div><div id="adminEntryFields" class="admin-entry-fields"></div><p id="adminEntryError" class="admin-entry-error" role="alert" hidden></p><div class="admin-entry-actions"><button type="button" class="admin-entry-cancel" id="adminEntryCancel">Hủy</button><button type="submit" class="admin-entry-save" id="adminEntrySave">Lưu vào MySQL</button></div></form>`;
  document.body.append(dialog);

  function notify(message, error = false) {
    const toast = document.querySelector('#toast');
    if (!toast) return;
    toast.textContent = message;
    toast.classList.toggle('error', error);
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 3000);
  }

  async function loadOptions(force = false) {
    if (dataCache && !force) return dataCache;
    const response = await fetch(api('modules'), {headers:{Accept:'application/json'}, credentials:'same-origin', cache:'no-store'});
    const result = await response.json();
    if (!response.ok || !result.success) throw new Error(result.message || 'Không tải được danh sách lựa chọn.');
    dataCache = result.data || {};
    return dataCache;
  }

  function input(name, label, type = 'text', value = '', required = true, extra = '') {
    return `<label class="admin-entry-field">${escapeHtml(label)}<input name="${escapeHtml(name)}" type="${type}" value="${escapeHtml(value)}" ${required ? 'required' : ''} ${extra}></label>`;
  }

  function select(name, label, options, value = '', required = true) {
    const rendered = options.map(option => {
      const item = typeof option === 'string' ? {value:option, label:option} : option;
      return `<option value="${escapeHtml(item.value)}" ${String(item.value) === String(value) ? 'selected' : ''}>${escapeHtml(item.label)}</option>`;
    }).join('');
    return `<label class="admin-entry-field">${escapeHtml(label)}<select name="${escapeHtml(name)}" ${required ? 'required' : ''}>${required ? '' : '<option value="">Không chọn</option>'}${rendered}</select></label>`;
  }

  function roomOptions(data) {
    return (data.rooms || []).filter(room => room.status === 'Available').map(room => ({value:room.id, label:`Phòng ${room.number} · ${room.tier} · ${room.address}`}));
  }

  function branchOptions(data) {
    return (data.branches || []).map(branch => ({value:branch.address, label:branch.address}));
  }

  function fieldsFor(type, data, item = {}) {
    if (type === 'bookings') return [
      select('room_id', 'Phòng', roomOptions(data)),
      input('guest_name', 'Tên khách'),
      input('contact_email', 'Email liên hệ', 'email', '', false), input('contact_phone', 'Điện thoại liên hệ', 'tel', '', false),
      input('check_in', 'Ngày nhận phòng', 'date'), input('check_out', 'Ngày trả phòng', 'date'),
      select('status', 'Trạng thái đặt phòng', [{value:'Pending',label:'Chờ xác nhận'},{value:'Confirmed',label:'Đã xác nhận'},{value:'Cancelled',label:'Đã hủy'}]),
      select('payment_status', 'Thanh toán', [{value:'Unpaid',label:'Chưa thanh toán'},{value:'Paid',label:'Đã thanh toán'}])
    ].join('');
    if (type === 'rooms') return [
      input('number','Số phòng'), select('type','Loại phòng',['Small','Large']),
      select('tier','Hạng phòng',['Tiêu chuẩn','Cao cấp','Sang trọng','Thượng hạng']),
      select('address','Cơ sở',branchOptions(data)), input('location','Vị trí trong cơ sở','text','',false),
      select('has_balcony','Ban công',[{value:'0',label:'Không'},{value:'1',label:'Có'}]),
      select('status','Tình trạng',[{value:'Available',label:'Đang trống'},{value:'Maintenance',label:'Bảo trì'},{value:'Inactive',label:'Ngừng hoạt động'}])
    ].join('');
    if (type === 'customers') return [
      input('username','Tên đăng nhập'), input('name','Họ tên'), input('email','Email','email'),
      input('phone','Số điện thoại','tel','',false), input('password','Mật khẩu ban đầu','password','',true,'minlength="8" autocomplete="new-password"')
    ].join('');
    if (type === 'employees') return [
      input('code','Mã nhân viên'), input('username','Tên đăng nhập'), input('name','Họ tên'),
      input('email','Email','email','',false), input('phone','Số điện thoại','tel','',false),
      select('position','Chức vụ',['Nhân viên','Admin']), select('address','Cơ sở làm việc',branchOptions(data),'',false),
      select('status','Trạng thái',[{value:'Active',label:'Đang hoạt động'},{value:'Inactive',label:'Tạm ngưng'}]),
      input('password','Mật khẩu ban đầu','password','',true,'minlength="8" autocomplete="new-password"')
    ].join('');
    if (type === 'services') return [input('name','Tên dịch vụ'),input('price','Đơn giá (₫)','number','',true,'min="0" step="1000"')].join('');
    if (type === 'pricing') return [
      `<div class="admin-entry-readonly"><strong>${escapeHtml(item.tier)}</strong><span>${escapeHtml(item.address)}</span></div>`,
      input('price','Giá phòng mỗi đêm (₫)','number',item.price,true,'min="0" step="1000"'),
      input('discount','Giảm giá (%)','number',item.discount,true,'min="0" max="100" step="0.01"')
    ].join('');
    return '';
  }

  async function openDialog(type, item = null) {
    try {
      const data = await loadOptions();
      currentAction = item ? {type, id:item.id} : {type};
      document.querySelector('#adminEntryTitle').textContent = item ? 'Thay đổi giá phòng và ưu đãi' : `Thêm ${labels[type] || 'dữ liệu'}`;
      document.querySelector('#adminEntryFields').innerHTML = fieldsFor(type, data, item || {});
      document.querySelector('#adminEntryError').hidden = true;
      document.querySelector('#adminEntryError').textContent = '';
      document.querySelector('#adminEntrySave').disabled = false;
      document.querySelector('#adminEntrySave').textContent = item ? 'Lưu thay đổi' : 'Lưu vào MySQL';
      document.querySelector('#adminEntryForm').reset();
      if (type === 'bookings') {
        const today = new Date();
        const tomorrow = new Date(today.getFullYear(),today.getMonth(),today.getDate()+1);
        const after = new Date(today.getFullYear(),today.getMonth(),today.getDate()+2);
        const fmt = date => `${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,'0')}-${String(date.getDate()).padStart(2,'0')}`;
        document.querySelector('[name="check_in"]').value = fmt(tomorrow);
        document.querySelector('[name="check_out"]').value = fmt(after);
      }
      if (type === 'pricing') {
        document.querySelector('[name="price"]').value = item.price;
        document.querySelector('[name="discount"]').value = item.discount;
      }
      dialog.showModal();
    } catch (error) { notify(error.message, true); }
  }

  function addCreateButton(container, type, label) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'admin-entry-trigger';
    button.dataset.adminCreate = type;
    button.textContent = `+ ${label}`;
    container.append(button);
  }

  async function addPricingButtons() {
    const table = page.querySelector('.module-table');
    if (!table || table.dataset.pricingActions) return;
    table.dataset.pricingActions = 'loading';
    const heading = table.querySelector('thead tr');
    const rows = [...table.querySelectorAll('tbody tr')];
    if (!heading || !rows.length || rows[0].querySelector('.module-empty')) return;
    const data = await loadOptions();
    heading.insertAdjacentHTML('beforeend','<th>THAO TÁC</th>');
    const prices = data.pricing || [];
    rows.forEach((row,index) => {
      const item = prices[index];
      if (!item) return;
      const cell = document.createElement('td');
      cell.innerHTML = `<button type="button" class="admin-entry-edit" data-admin-price="${Number(item.id)}">Thay đổi</button>`;
      row.append(cell);
    });
    table.dataset.pricingActions = 'true';
  }

  function decoratePage() {
    const title = page.querySelector('.page-heading h1')?.textContent.trim();
    const type = Object.keys(labels).find(key => labels[key] === title);
    if (!type) return;
    const heading = page.querySelector('.page-heading');
    if (!heading) return;
    let actions = heading.querySelector('.admin-entry-toolbar');
    if (!actions) {
      actions = document.createElement('div');
      actions.className = 'admin-entry-toolbar';
      const existingRefresh = heading.querySelector(':scope > .refresh-button');
      if (existingRefresh) actions.append(existingRefresh);
      heading.append(actions);
    }
    if (type === 'bookings' && !actions.querySelector('[data-admin-create="bookings"]')) addCreateButton(actions,'bookings','Thêm đặt phòng');
    if (type === 'rooms' && !actions.querySelector('[data-admin-create="rooms"]')) addCreateButton(actions,'rooms','Thêm phòng');
    if (type === 'people') {
      if (!actions.querySelector('[data-admin-create="customers"]')) addCreateButton(actions,'customers','Thêm khách hàng');
      if (!actions.querySelector('[data-admin-create="employees"]')) addCreateButton(actions,'employees','Thêm nhân viên');
    }
    if (type === 'services' && !actions.querySelector('[data-admin-create="services"]')) addCreateButton(actions,'services','Thêm dịch vụ');
    if (type === 'pricing') addPricingButtons().catch(error => notify(error.message,true));
  }

  const observer = new MutationObserver(decoratePage);
  observer.observe(page,{childList:true,subtree:true});
  decoratePage();

  document.addEventListener('click',event => {
    const create = event.target.closest('[data-admin-create]');
    const edit = event.target.closest('[data-admin-price]');
    if (create) openDialog(create.dataset.adminCreate);
    if (edit) loadOptions().then(data => {
      const item = (data.pricing || []).find(row => Number(row.id) === Number(edit.dataset.adminPrice));
      if (item) openDialog('pricing',item); else notify('Không tìm thấy giá phòng này.',true);
    }).catch(error => notify(error.message,true));
  });

  document.querySelector('#adminEntryClose').addEventListener('click',() => dialog.close());
  document.querySelector('#adminEntryCancel').addEventListener('click',() => dialog.close());
  document.querySelector('#adminEntryForm').addEventListener('submit',async event => {
    event.preventDefault();
    if (!currentAction) return;
    const formData = new FormData(event.currentTarget);
    const payload = Object.fromEntries(formData.entries());
    const isPricing = currentAction.type === 'pricing';
    const routes = {bookings:'bookings',rooms:'rooms',customers:'customers',employees:'employees',services:'services'};
    const endpoint = isPricing ? `pricing/${currentAction.id}` : routes[currentAction.type];
    const button = document.querySelector('#adminEntrySave');
    const errorBox = document.querySelector('#adminEntryError');
    button.disabled = true;
    errorBox.hidden = true;
    try {
      const response = await fetch(api(endpoint),{
        method:isPricing?'PATCH':'POST', credentials:'same-origin', cache:'no-store',
        headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},
        body:JSON.stringify(payload)
      });
      const result = await response.json().catch(()=>({}));
      if (!response.ok || result.success === false) {
        const detail = Object.values(result.errors || {}).flat().join(' ');
        throw new Error(detail || result.message || 'Không thể lưu dữ liệu.');
      }
      dialog.close();
      dataCache = null;
      notify(result.message || (isPricing?'Đã cập nhật giá phòng.':'Đã thêm dữ liệu.'));
      page.querySelector('#refreshModule')?.click();
    } catch (error) {
      errorBox.textContent = error.message;
      errorBox.hidden = false;
    } finally { button.disabled = false; }
  });
})();