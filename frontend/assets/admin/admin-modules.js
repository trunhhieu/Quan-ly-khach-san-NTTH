(() => {
  const names = {
    overview: 'Tổng quan', bookings: 'Đặt phòng', rooms: 'Quản lý phòng',
    people: 'Khách hàng & nhân viên', services: 'Dịch vụ', pricing: 'Giá phòng & ưu đãi',
    content: 'Quản lý banner', reviews: 'Đánh giá', reports: 'Báo cáo doanh thu', settings: 'Cài đặt'
  };
  const placeholders = {
    overview: 'Tìm trong tổng quan...', bookings: 'Tìm mã đặt phòng hoặc khách...',
    rooms: 'Tìm số phòng hoặc hạng phòng...', people: 'Tìm khách hàng hoặc nhân viên...',
    services: 'Tìm tên dịch vụ...', pricing: 'Tìm hạng phòng hoặc ưu đãi...',
    content: 'Tìm banner...', reviews: 'Tìm khách hoặc nội dung đánh giá...',
    reports: 'Lọc báo cáo theo thời gian...', settings: 'Tìm cài đặt...'
  };
  const config = {
    bookings: {eyebrow:'VẬN HÀNH KHÁCH SẠN', description:'Theo dõi trạng thái đặt phòng và thông tin lưu trú.', columns:['MÃ ĐẶT PHÒNG','KHÁCH HÀNG','PHÒNG','NGÀY ĐẶT','NHẬN PHÒNG','TỔNG TIỀN','TRẠNG THÁI','THANH TOÁN']},
    rooms: {eyebrow:'VẬN HÀNH KHÁCH SẠN', description:'Tình trạng phòng và thông tin từng hạng phòng.', columns:['SỐ PHÒNG','HẠNG PHÒNG','CƠ SỞ','TÌNH TRẠNG']},
    people: {eyebrow:'QUẢN LÝ TÀI KHOẢN', description:'Tra cứu riêng khách hàng và nhân viên khách sạn.', columns:['HỌ TÊN','NHÓM TÀI KHOẢN','EMAIL','ĐIỆN THOẠI','VAI TRÒ','TRẠNG THÁI']},
    services: {eyebrow:'DỊCH VỤ KHÁCH SẠN', description:'Danh sách dịch vụ bổ sung và mức giá hiện tại.', columns:['TÊN DỊCH VỤ','ĐƠN GIÁ','MÃ DỊCH VỤ']},
    pricing: {eyebrow:'GIÁ PHÒNG & ƯU ĐÃI', description:'Giá theo hạng phòng, cơ sở và tỷ lệ ưu đãi.', columns:['HẠNG PHÒNG','CƠ SỞ','GIÁ / ĐÊM','ƯU ĐÃI']},
    reviews: {eyebrow:'PHẢN HỒI KHÁCH HÀNG', description:'Theo dõi đánh giá sau khi khách hoàn tất lưu trú.', columns:['KHÁCH HÀNG','PHÒNG','ĐIỂM','NỘI DUNG','NGÀY ĐÁNH GIÁ']}
  };
  const root = window.HotelApp?.root ?? new URL('../../../', document.baseURI);
  const modulesUrl = new URL('admin/api/modules', root);
  const reportUrl = new URL('admin/api/reports', root);
  const number = value => new Intl.NumberFormat('vi-VN').format(Number(value) || 0);
  const money = value => new Intl.NumberFormat('vi-VN', {maximumFractionDigits:0}).format(Number(value) || 0) + ' ₫';
  const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
  const page = document.querySelector('#modulePage');
  let activeSection = 'overview';
  let moduleData = null;

  async function loadData(force = false) {
    if (moduleData && !force) return moduleData;
    const response = await fetch(modulesUrl, {headers:{Accept:'application/json'},credentials:'same-origin',cache:'no-store'});
    const result = await response.json();
    if (!response.ok || !result.success) throw new Error(result.message || 'Không tải được dữ liệu.');
    moduleData = result.data || {};
    return moduleData;
  }

  function rowsFor(section, data) {
    if (section === 'bookings') return (data.bookings || []).map(row => [
      `#${row.id}`, row.guest, row.room, row.booked_at ? new Intl.DateTimeFormat('vi-VN',{day:'2-digit',month:'2-digit',year:'numeric'}).format(new Date(row.booked_at)) : '—',
      row.check_in ? new Intl.DateTimeFormat('vi-VN',{day:'2-digit',month:'2-digit',year:'numeric'}).format(new Date(row.check_in)) : '—', money(row.total), ({Pending:'Chờ xác nhận',Confirmed:'Đã xác nhận',InHouse:'Đang lưu trú',Completed:'Hoàn tất',Cancelled:'Đã hủy'})[row.status] || row.status, row.payment_status === 'Paid' ? 'Đã thanh toán' : 'Chưa thanh toán'
    ]);
    if (section === 'rooms') return (data.rooms || []).map(row => [row.number, row.tier, row.address, ({Available:'Đang trống',Maintenance:'Bảo trì',Inactive:'Ngừng hoạt động'})[row.status] || row.status]);
    if (section === 'people') return [
      ...(data.customers || []).map(row => [row.name, 'Khách hàng', row.email, row.phone || '—', '—', row.status]),
      ...(data.employees || []).map(row => [row.name, 'Nhân viên', row.email || '—', row.phone || '—', row.position || '—', row.status === 'Active' ? 'Đang hoạt động' : 'Tạm ngưng'])
    ];
    if (section === 'services') return (data.services || []).map(row => [row.name, money(row.price), `DV-${row.id}`]);
    if (section === 'pricing') return (data.pricing || []).map(row => [row.tier, row.address, money(row.price), `${number(row.discount)}%`]);
    if (section === 'reviews') return (data.reviews || []).map(row => [row.name, row.room, `${number(row.rating)} / 5`, row.comment, row.created_at ? new Intl.DateTimeFormat('vi-VN',{day:'2-digit',month:'2-digit',year:'numeric'}).format(new Date(row.created_at)) : '—']);
    return [];
  }

  function metricsFor(section, data, rows) {
    if (section === 'bookings') {
      const items = data.bookings || [];
      return [['Đơn trong danh sách', items.length], ['Chờ xác nhận', items.filter(row=>row.status==='Pending').length],
        ['Đã xác nhận', items.filter(row=>row.status==='Confirmed').length], ['Đã thanh toán', items.filter(row=>row.payment_status==='Paid').length]];
    }
    if (section === 'rooms') {
      const items = data.rooms || [];
      return [['Tổng số phòng', items.length], ['Đang trống', items.filter(row=>row.status==='Available').length],
        ['Bảo trì', items.filter(row=>row.status==='Maintenance').length], ['Ngừng hoạt động', items.filter(row=>row.status==='Inactive').length]];
    }
    if (section === 'people') return [['Khách hàng', (data.customers||[]).length], ['Nhân viên', (data.employees||[]).length], ['Khách đã xác minh', (data.customers||[]).filter(row=>row.status==='Đã xác minh').length], ['Tài khoản nhân viên hoạt động', (data.employees||[]).filter(row=>row.status==='Active').length]];
    if (section === 'services') return [['Dịch vụ', rows.length], ['Mức giá thấp nhất', rows.length ? money(Math.min(...data.services.map(row=>Number(row.price)||0))) : '—'], ['Mức giá cao nhất', rows.length ? money(Math.max(...data.services.map(row=>Number(row.price)||0))) : '—'], ['Nguồn dữ liệu', 'MySQL']];
    if (section === 'pricing') return [['Hạng giá', (data.pricing||[]).length], ['Có ưu đãi', (data.pricing||[]).filter(row=>Number(row.discount)>0).length], ['Giảm cao nhất', `${Math.max(0,...(data.pricing||[]).map(row=>Number(row.discount)||0))}%`], ['Nguồn dữ liệu', 'MySQL']];
    if (section === 'reviews') return [['Đánh giá', (data.reviews||[]).length], ['Điểm trung bình', data.reviews?.length ? `${(data.reviews.reduce((sum,row)=>sum+(Number(row.rating)||0),0)/data.reviews.length).toFixed(1)} / 5` : '—'], ['5 sao', (data.reviews||[]).filter(row=>Number(row.rating)===5).length], ['Nguồn dữ liệu', 'MySQL']];
    return [];
  }

  function renderRows(section, rows) {
    const columns = config[section].columns;
    const metrics = metricsFor(section, moduleData, rows);
    const metricsHtml = metrics.map(([label,value])=>`<article class="module-summary-card"><span>${escapeHtml(label)}</span><strong>${escapeHtml(value)}</strong></article>`).join('');
    const body = rows.length ? rows.map(row=>`<tr>${row.map((cell,index)=>`<td>${index===row.length-1 && ['bookings','rooms'].includes(section) ? `<span class="module-status">${escapeHtml(cell)}</span>` : escapeHtml(cell)}</td>`).join('')}</tr>`).join('') : `<tr><td class="module-empty" colspan="${columns.length}">Chưa có dữ liệu để hiển thị.</td></tr>`;
    page.innerHTML = `<div class="page-heading"><div><p class="eyebrow">${config[section].eyebrow}</p><h1>${escapeHtml(names[section])}</h1><p>${config[section].description}</p></div><button class="refresh-button" type="button" id="refreshModule">Làm mới dữ liệu</button></div><div class="module-summary-grid">${metricsHtml}</div><section class="panel module-panel"><div class="panel-heading"><div><h2>${escapeHtml(names[section])}</h2><p>Dữ liệu đang được tải từ cơ sở dữ liệu.</p></div><span class="result-label" id="moduleResultCount">${number(rows.length)} mục</span></div><div class="module-toolbar"><p>Tìm kiếm trong mục này bằng thanh tìm kiếm phía trên.</p><div class="module-filter"><select id="moduleFilter" aria-label="Lọc trạng thái"><option value="">Tất cả</option>${[...new Set(rows.map(row=>String(row[row.length-1]||'')))].filter(Boolean).map(value=>`<option>${escapeHtml(value)}</option>`).join('')}</select></div></div><div class="module-table-wrap"><table class="module-table"><thead><tr>${columns.map(col=>`<th>${escapeHtml(col)}</th>`).join('')}</tr></thead><tbody>${body}</tbody></table></div></section><footer class="page-footer"><span>NTTH Admin Console</span><span>${number(rows.length)} mục trong danh sách</span></footer>`;
    document.querySelector('#refreshModule').addEventListener('click',()=>loadModule(section,true));
    document.querySelector('#moduleFilter').addEventListener('change', filterRows);
  }

  function filterRows() {
    const term = document.querySelector('#bookingSearch').value.trim().toLocaleLowerCase('vi');
    const filter = document.querySelector('#moduleFilter')?.value || '';
    const rows = [...document.querySelectorAll('#modulePage tbody tr')];
    let count = 0;
    rows.forEach(row => {
      const matchesTerm = !term || row.textContent.toLocaleLowerCase('vi').includes(term);
      const matchesFilter = !filter || row.textContent.includes(filter);
      row.hidden = !matchesTerm || !matchesFilter;
      if (!row.hidden && !row.querySelector('.module-empty')) count++;
    });
    const result = document.querySelector('#moduleResultCount');
    if (result) result.textContent = `${number(count)} mục`;
  }

  async function renderReport() {
    const toInput = document.querySelector('#reportTo');
    const fromInput = document.querySelector('#reportFrom');
    const today = new Date();
    const dateValue = date => `${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,'0')}-${String(date.getDate()).padStart(2,'0')}`;
    const to = toInput?.value || dateValue(today);
    const fromDate = new Date(today.getFullYear(),today.getMonth(),today.getDate()-6);
    const from = fromInput?.value || dateValue(fromDate);
    const requestUrl = new URL(reportUrl);
    requestUrl.searchParams.set('from',from);
    requestUrl.searchParams.set('to',to);
    const response = await fetch(requestUrl,{headers:{Accept:'application/json'},credentials:'same-origin',cache:'no-store'});
    const result = await response.json();
    if (!response.ok || !result.success) throw new Error(result.message || 'Không tải được báo cáo.');
    const data = result.data;
    const bookings = data.summary || {};
    const trend = data.trend || [];
    const max = Math.max(1,...trend.map(row=>Number(row.count)||0));
    page.innerHTML = `<div class="page-heading"><div><p class="eyebrow">BÁO CÁO & PHÂN TÍCH</p><h1>${names.reports}</h1><p>Tổng hợp doanh thu và nhịp độ đặt phòng theo thời gian.</p></div><div class="date-filter"><label>Từ ngày <input type="date" id="reportFrom" value="${from}"></label><label>Đến ngày <input type="date" id="reportTo" value="${to}"></label><button class="refresh-button" id="refreshReport" type="button">Cập nhật</button></div></div><div class="module-summary-grid"><article class="module-summary-card"><span>Doanh thu đã thu</span><strong>${money(bookings.paid_revenue)}</strong></article><article class="module-summary-card"><span>Đơn đã thanh toán</span><strong>${number(bookings.paid_count)}</strong></article><article class="module-summary-card"><span>Tổng đơn đặt phòng</span><strong>${number(bookings.total)}</strong></article><article class="module-summary-card"><span>Đơn chờ xác nhận</span><strong>${number(bookings.pending)}</strong></article></div><section class="panel module-panel"><div class="panel-heading"><div><h2>Đặt phòng theo ngày</h2><p>${new Intl.DateTimeFormat('vi-VN',{day:'2-digit',month:'2-digit',year:'numeric'}).format(new Date(`${from}T12:00:00`))} – ${new Intl.DateTimeFormat('vi-VN',{day:'2-digit',month:'2-digit',year:'numeric'}).format(new Date(`${to}T12:00:00`))}</p></div><span class="result-label">${number(trend.reduce((sum,row)=>sum+(Number(row.count)||0),0))} đơn</span></div><div class="module-chart">${trend.map(row=>`<div class="module-chart-col"><i style="height:${Math.max(4,Math.round((Number(row.count)||0)/max*100))}%"></i><span>${escapeHtml(new Intl.DateTimeFormat('vi-VN',{day:'2-digit',month:'2-digit'}).format(new Date(`${row.day}T12:00:00`)))}</span></div>`).join('')}</div></section><footer class="page-footer"><span>NTTH Admin Console</span><span>Đã đồng bộ từ backend</span></footer>`;
    document.querySelector('#refreshReport').addEventListener('click',renderReport);
  }

  async function loadModule(section, force = false) {
    if (section === 'settings') { renderSettings(); return; }
    if (section === 'reports') { try { await renderReport(); } catch(error) { renderError(error); } return; }
    page.innerHTML = '<section class="panel module-panel"><div class="module-empty">Đang tải dữ liệu…</div></section>';
    try {
      const data = await loadData(force);
      renderRows(section, rowsFor(section,data));
    } catch(error) { renderError(error); }
  }

  function renderError(error) {
    page.innerHTML = `<div class="page-heading"><div><p class="eyebrow">DỮ LIỆU QUẢN TRỊ</p><h1>${escapeHtml(names[activeSection])}</h1></div></div><section class="panel module-panel"><div class="module-empty error-text">${escapeHtml(error.message)}</div></section>`;
  }

  function renderSettings() {
    page.innerHTML = `<div class="page-heading"><div><p class="eyebrow">THIẾT LẬP HỆ THỐNG</p><h1>${names.settings}</h1><p>Thông tin khách sạn, tài khoản quản trị và tùy chọn thông báo.</p></div></div><div class="settings-grid"><section class="settings-card"><h2>Thông tin khách sạn</h2><p>Thông tin vận hành hiện tại.</p><div class="settings-row"><span>Tên khách sạn</span><strong>NTTH Hotels &amp; Resorts</strong></div><div class="settings-row"><span>Múi giờ</span><strong>Asia/Ho_Chi_Minh</strong></div><div class="settings-row"><span>Tiền tệ</span><strong>VND · ₫</strong></div></section><section class="settings-card"><h2>Tài khoản quản trị</h2><p>Thông tin phiên đăng nhập.</p><div class="settings-row"><span>Vai trò</span><strong>Quản trị viên</strong></div><div class="settings-row"><span>Bảo mật phiên</span><strong>Đang bật</strong></div><div class="settings-row"><span>Thông báo đặt phòng</span><strong>Đang bật</strong></div></section></div><footer class="page-footer"><span>NTTH Admin Console</span><span>Cài đặt</span></footer>`;
  }

  function selectSection(section) {
    if (!names[section]) section = 'overview';
    activeSection = section;
    document.querySelectorAll('.nav-item[data-section]').forEach(item=>{
      const current = item.dataset.section===section;
      item.classList.toggle('active',current);
      if(current)item.setAttribute('aria-current','page');else item.removeAttribute('aria-current');
    });
    document.querySelector('#crumbTitle').textContent=names[section];
    document.querySelector('#pageContent').hidden=section!=='overview';
    document.querySelector('#bannerPage').hidden=section!=='content';
    page.hidden=section==='overview'||section==='content';
    document.querySelector('#bookingSearch').placeholder=placeholders[section];
    document.querySelector('#bookingSearch').value='';
    if(!page.hidden)loadModule(section);
    document.querySelector('#notificationPopover').hidden=true;
    document.querySelector('#profilePopover').hidden=true;
    history.replaceState(null,'',section==='overview'?location.pathname:`#${section}`);
    document.querySelector('#adminSidebar').classList.remove('open');
    document.querySelector('#sidebarBackdrop').classList.remove('show');
  }

  document.addEventListener('click',event=>{
    const item=event.target.closest('[data-section]');
    if(!item)return;
    event.preventDefault();event.stopImmediatePropagation();selectSection(item.dataset.section);
  },true);
  document.querySelector('#bookingSearch').addEventListener('input',event=>{
    if(activeSection==='overview'||activeSection==='content')return;
    event.stopImmediatePropagation();filterRows();
  },true);
  document.querySelector('#collapseSidebar').addEventListener('click',()=>document.body.classList.toggle('sidebar-collapsed'));
  document.querySelector('#notificationButton').addEventListener('click',()=>{const panel=document.querySelector('#notificationPopover');panel.hidden=!panel.hidden;document.querySelector('#profilePopover').hidden=true;});
  document.querySelector('#profileButton').addEventListener('click',()=>{const panel=document.querySelector('#profilePopover');panel.hidden=!panel.hidden;document.querySelector('#notificationPopover').hidden=true;});
  document.addEventListener('click',event=>{
    if(!event.target.closest('#notificationButton,#notificationPopover'))document.querySelector('#notificationPopover').hidden=true;
    if(!event.target.closest('#profileButton,#profilePopover'))document.querySelector('#profilePopover').hidden=true;
  });
  selectSection(location.hash.slice(1)||'overview');
})();
