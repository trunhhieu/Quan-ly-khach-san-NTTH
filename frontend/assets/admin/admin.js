(() => {
  const root = window.HotelApp?.root ?? new URL('../../../', document.baseURI);
  const url = path => new URL(path, root);
  const overviewUrl = url('admin/api/overview');
  const page = document.getElementById('pageContent');
  const placeholder = document.getElementById('modulePlaceholder');
  const syncMessage = document.getElementById('syncMessage');
  const sections = {
    overview: 'Tổng quan', bookings: 'Đặt phòng', rooms: 'Phòng & cơ sở',
    people: 'Khách hàng & nhân viên', content: 'Nội dung website',
    reports: 'Báo cáo', settings: 'Cài đặt'
  };
  const number = value => new Intl.NumberFormat('vi-VN').format(Number(value) || 0);
  const money = value => new Intl.NumberFormat('vi-VN', {maximumFractionDigits: 0}).format(Number(value) || 0) + ' ₫';
  const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

  document.querySelectorAll('.csrf-value').forEach(input => { input.value = csrfToken; });
  document.getElementById('todayDate').textContent = new Intl.DateTimeFormat('vi-VN', {
    weekday: 'short', day: '2-digit', month: '2-digit', year: 'numeric', timeZone: 'Asia/Ho_Chi_Minh'
  }).format(new Date());

  async function loadOverview() {
    syncMessage.classList.remove('error');
    syncMessage.lastChild.textContent = 'Đang tải dữ liệu tổng quan…';
    try {
      const response = await fetch(overviewUrl, {headers: {Accept: 'application/json'}, credentials: 'same-origin', cache: 'no-store'});
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.message || 'Không tải được dữ liệu quản trị.');
      renderOverview(result.data);
      syncMessage.lastChild.textContent = 'Số liệu đã được đồng bộ';
      document.getElementById('lastUpdated').textContent = 'Cập nhật lúc ' + new Intl.DateTimeFormat('vi-VN', {
        hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Ho_Chi_Minh'
      }).format(new Date(result.data.server_time));
    } catch (error) {
      syncMessage.classList.add('error');
      syncMessage.lastChild.textContent = error.message;
      document.getElementById('recentBookings').innerHTML = `<tr><td colspan="7" class="table-message">${escapeHtml(error.message)}</td></tr>`;
      document.getElementById('bookingChart').innerHTML = '<div class="chart-empty">Chưa có dữ liệu biểu đồ</div>';
    }
  }

  function renderOverview(data) {
    const rooms = data.rooms || {};
    const bookings = data.bookings || {};
    document.getElementById('roomsTotal').textContent = number(rooms.total);
    document.getElementById('roomsAvailable').textContent = `${number(rooms.available)} phòng trống`;
    document.getElementById('bookingsTotal').textContent = number(bookings.total);
    document.getElementById('bookingsPending').textContent = `${number(bookings.pending)} đang chờ`;
    document.getElementById('usersTotal').textContent = number(data.users);
    document.getElementById('employeesTotal').textContent = `${number(data.employees)} nhân viên hoạt động`;
    document.getElementById('revenueTotal').textContent = money(bookings.paid_revenue);
    document.getElementById('paidBookings').textContent = `${number(bookings.paid_count)} đơn đã thanh toán`;
    const notificationCount = document.getElementById('notificationCount');
    if (notificationCount) {
      notificationCount.textContent = number(bookings.pending);
      notificationCount.hidden = !(Number(bookings.pending) > 0);
      const notificationDot = document.querySelector('#notificationButton > i');
      if (notificationDot) notificationDot.hidden = !(Number(bookings.pending) > 0);
      const notificationSummary = document.getElementById('notificationSummary');
      if (notificationSummary) notificationSummary.textContent = Number(bookings.pending) > 0 ? number(bookings.pending) + ' đơn đang chờ xác nhận' : 'Không có đơn đặt phòng đang chờ';
    }
    document.getElementById('roomSummaryTotal').textContent = number(rooms.total);
    document.getElementById('roomAvailableCount').textContent = number(rooms.available);
    document.getElementById('roomMaintenanceCount').textContent = number(rooms.maintenance);
    document.getElementById('roomInactiveCount').textContent = number(rooms.inactive);
    const capacity = Number(rooms.total) || 0;
    const availablePercent = capacity ? Math.round((Number(rooms.available) || 0) / capacity * 100) : 0;
    document.getElementById('roomProgress').style.width = `${availablePercent}%`;
    document.getElementById('roomCaption').textContent = `${availablePercent}% phòng hiện đang trống`;
    document.getElementById('activeBannerCount').textContent = `${number(data.active_banners)} banner đang hiển thị`;
    renderTrend(data.trend || []);
    renderRecent(data.recent_bookings || []);
  }

  function renderTrend(rows) {
    const counts = new Map(rows.map(row => [String(row.day), Number(row.count) || 0]));
    const days = [];
    const today = new Date();
    for (let offset = 6; offset >= 0; offset--) {
      const day = new Date(today.getFullYear(), today.getMonth(), today.getDate() - offset);
      const key = `${day.getFullYear()}-${String(day.getMonth() + 1).padStart(2, '0')}-${String(day.getDate()).padStart(2, '0')}`;
      days.push({key, label: new Intl.DateTimeFormat('vi-VN', {weekday: 'short'}).format(day), count: counts.get(key) || 0});
    }
    const max = Math.max(1, ...days.map(day => day.count));
    document.getElementById('bookingChart').innerHTML = days.map(day => {
      const height = Math.max(day.count ? 8 : 3, Math.round(day.count / max * 100));
      return `<div class="chart-column" title="${escapeHtml(day.key)}: ${day.count} đơn"><span class="chart-count">${day.count}</span><div class="chart-bar" style="height:${height}%"></div><span class="chart-day">${escapeHtml(day.label)}</span></div>`;
    }).join('');
  }

  function renderRecent(rows) {
    const statusLabels = {Pending: ['Chờ xác nhận', 'status-pending'], Confirmed: ['Đã xác nhận', 'status-confirmed'], InHouse: ['Đang lưu trú', 'status-confirmed'], Completed: ['Hoàn tất', 'status-confirmed'], Cancelled: ['Đã hủy', 'status-cancelled']};
    const body = document.getElementById('recentBookings');
    if (!rows.length) {
      body.innerHTML = '<tr><td colspan="7" class="table-message">Chưa có đơn đặt phòng.</td></tr>';
      return;
    }
    body.innerHTML = rows.map(row => {
      const [status, statusClass] = statusLabels[row.status] || [row.status || '—', ''];
      const bookedAt = row.booked_at ? new Intl.DateTimeFormat('vi-VN', {day: '2-digit', month: '2-digit', year: 'numeric'}).format(new Date(row.booked_at)) : '—';
      const payment = row.payment_status === 'Paid' ? ['Đã thanh toán', 'payment-paid'] : ['Chưa thanh toán', 'payment-unpaid'];
      return `<tr><td>#${escapeHtml(row.id)}</td><td class="guest-cell"><strong>${escapeHtml(row.guest)}</strong><small>Khách lưu trú</small></td><td>${escapeHtml(row.room)}</td><td>${bookedAt}</td><td>${money(row.total)}</td><td><span class="status-badge ${statusClass}">${escapeHtml(status)}</span></td><td><span class="${payment[1]}">${payment[0]}</span></td></tr>`;
    }).join('');
  }

  function selectSection(name) {
    const section = sections[name] ? name : 'overview';
    document.querySelectorAll('.nav-item').forEach(item => {
      const active = item.dataset.section === section;
      item.classList.toggle('active', active);
      if (active) item.setAttribute('aria-current', 'page');
      else item.removeAttribute('aria-current');
    });
    document.getElementById('crumbTitle').textContent = sections[section];
    page.hidden = section !== 'overview';
    if (placeholder) placeholder.hidden = section === 'overview' || section === 'content';
    const moduleTitle = document.getElementById('moduleTitle');
    if (moduleTitle && section !== 'overview') moduleTitle.textContent = sections[section];
    history.replaceState(null, '', section === 'overview' ? location.pathname : `#${section}`);
    document.getElementById('adminSidebar').classList.remove('open');
    document.getElementById('sidebarBackdrop').classList.remove('show');
  }

  document.querySelectorAll('[data-section]').forEach(item => item.addEventListener('click', event => {
    event.preventDefault();
    if (item.dataset.section === 'content') {
      window.location.href = window.HotelApp.url('admin/banners.html').href;
      return;
    }
    selectSection(item.dataset.section);
  }));
  document.getElementById('refreshButton').addEventListener('click', loadOverview);
  document.getElementById('menuToggle').addEventListener('click', () => {
    document.getElementById('adminSidebar').classList.toggle('open');
    document.getElementById('sidebarBackdrop').classList.toggle('show');
  });
  document.getElementById('sidebarBackdrop').addEventListener('click', () => {
    document.getElementById('adminSidebar').classList.remove('open');
    document.getElementById('sidebarBackdrop').classList.remove('show');
  });
  document.getElementById('bookingSearch').addEventListener('input', event => {
    const term = event.target.value.trim().toLocaleLowerCase('vi');
    document.querySelectorAll('#recentBookings tr').forEach(row => {
      row.hidden = term !== '' && !row.textContent.toLocaleLowerCase('vi').includes(term);
    });
  });

  if (location.hash && sections[location.hash.slice(1)]) selectSection(location.hash.slice(1));
  loadOverview();
})();
