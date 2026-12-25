(() => {
    'use strict';
    let state = JSON.parse(document.getElementById('staffData').textContent);
    const appUrl = path => new URL(path, window.HotelApp?.root ?? (location.origin + '/'));
    let busy = false, refreshing = false;
    let serverOffset = Number(state.serverNow) - Date.now();
    const csrfInput = document.querySelector('form[action*="staff/logout.html"] input[name="csrf_token"]');
    let csrfToken = csrfInput?.value || '';
    let view = 'overview', bookingFilter = 'all', roomFilter = 'all', floorFilter = 'all', search = '';
    let tierFilter = 'all', typeFilter = 'all';
    let pendingAction = null, toastTimer;
    const content = document.getElementById('viewContent');
    const drawer = document.getElementById('detailDrawer');
    const modal = document.getElementById('actionDialog');
    const titles = {
        overview: ['Tổng quan khách sạn', 'Một góc nhìn rõ ràng để bắt đầu ca làm việc.'],
        rooms: ['Sơ đồ phòng', 'Theo dõi tình trạng phòng và xử lý nhanh tại một nơi.'],
        bookings: ['Quản lý đặt phòng', 'Theo dõi yêu cầu mới, xác nhận và đón khách.'],
        payments: ['Thanh toán', 'Theo dõi các khoản cần thu và đơn đã thanh toán.'],
        services: ['Dịch vụ khách sạn', 'Chăm chút từng trải nghiệm trong kỳ nghỉ.'],
        reviews: ['Đánh giá của khách', 'Lắng nghe để mỗi kỳ nghỉ ngày một tốt hơn.'],
        notifications: ['Thông báo', 'Những việc cần bạn quan tâm trong ca làm.']
    };
    const roomLabels = {available:'Trống',reserved:'Đã đặt',occupied:'Đang sử dụng',cleaning:'Chờ dọn',maintenance:'Bảo trì',inactive:'Ngừng hoạt động'};
    const roomMapLabels = {occupied:roomLabels.occupied, reserved:roomLabels.reserved, available:roomLabels.available, other:'Khác'};
    const roomMapStatus = status => Object.hasOwn(roomMapLabels, status) ? status : 'other';
    const bookingLabels = {Pending:'Chờ xác nhận',Confirmed:'Đã xác nhận',InHouse:'Đang ở',Completed:'Hoàn tất',Cancelled:'Đã hủy'};
    const bookingColors = {Pending:'pending',Confirmed:'confirmed',InHouse:'occupied',Completed:'completed',Cancelled:'cancelled'};
    const esc = value => String(value ?? '').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const icon = name => `<svg class="icon" aria-hidden="true"><use href="#icon-${esc(name)}"></use></svg>`;
    const money = value => new Intl.NumberFormat('vi-VN').format(value)+' ₫';
    const date = value => value ? value.split('-').reverse().join('/') : '—';
    const normalize = value => String(value).normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/đ/gi,'d').toLowerCase();
    const matches = value => normalize(value).includes(normalize(search));
    const badge = b => `<span class="badge badge-${bookingColors[b.status]}">${bookingLabels[b.status]}</span>`;
    const paidBadge = b => `<span class="badge badge-${b.paid?'paid':'unpaid'}">${b.paid?'Đã thanh toán':'Chưa thanh toán'}</span>`;
    const bookingById = id => state.bookings.find(b=>String(b.id)===String(id));
    const activeBooking = number => state.bookings.filter(b=>b.room===number && (b.status==='InHouse' || (['Pending','Confirmed'].includes(b.status) && b.out>state.today))).sort((a,b)=> (a.status==='InHouse'?-1:b.status==='InHouse'?1:a.in.localeCompare(b.in)))[0];
    const roomByNumber = number => state.rooms.find(r=>r.number===number);
    const tierLabel = room => room?.tier || 'Chưa phân hạng';
    const typeLabel = type => ({Small: 'Nhỏ', Large: 'Lớn'})[type] ?? 'Chưa cập nhật';
    const matchesRoomFilters = room => (floorFilter === 'all' || room.number[0] === floorFilter)
        && (tierFilter === 'all' || room.tier === tierFilter)
        && (typeFilter === 'all' || room.type === typeFilter);
    const matchingBookings = () => state.bookings.filter(b=>matches(`${b.id} ${b.room} ${tierLabel(roomByNumber(b.room))} ${b.name} ${b.email} ${b.phone}`));
    const empty = (title='Không tìm thấy kết quả',text='Thử thay đổi từ khóa hoặc điều kiện lọc.') => `<div class="empty-state">${icon('search')}<strong>${esc(title)}</strong><span>${esc(text)}</span></div>`;
    const btn = (label,action,id='',style='') => `<button class="button ${style}" data-action="${action}" data-id="${esc(id)}">${label}</button>`;
    const detailList = items => `<dl class="detail-list">${items.map(([label,value])=>`<dt>${esc(label)}</dt><dd>${esc(value)}</dd>`).join('')}</dl>`;
    function roomSelect(id, label, allLabel, options, selected) {
        return `<label><span class="sr-only">${label}</span><select class="small-select" id="${id}"><option value="all">${allLabel}</option>${options.map(([value, text]) =>
            `<option value="${esc(value)}"${value === selected ? ' selected' : ''}>${esc(text)}</option>`).join('')}</select></label>`;
    }
    function roomFilters() {
        const floors = [...new Set(state.rooms.map(room => room.number[0]))].sort();
        const tiers = [...new Set(state.rooms.map(room => room.tier))].sort((a, b) => a.localeCompare(b, 'vi'));
        return roomSelect('floorFilter', 'Lọc tầng', 'Tất cả các tầng', floors.map(floor => [floor, 'Tầng ' + floor]), floorFilter)
            + roomSelect('tierFilter', 'Lọc hạng phòng', 'Tất cả hạng phòng', tiers.map(tier => [tier, tier || 'Chưa phân hạng']), tierFilter)
            + roomSelect('typeFilter', 'Lọc loại phòng', 'Tất cả loại phòng', [['Small', 'Phòng nhỏ'], ['Large', 'Phòng lớn']], typeFilter);
    }
    function notify(message){const el=document.getElementById('staffToast');el.textContent=message;el.hidden=false;clearTimeout(toastTimer);toastTimer=setTimeout(()=>el.hidden=true,4000);}
    async function request(action, id, extra = {}) {
        const response = await fetch(window.HotelApp?.url('staff/api.php') ?? new URL('../../../staff/api.php', document.baseURI), {
            method: action ? 'POST' : 'GET', credentials: 'same-origin', cache: 'no-store',
            headers: action ? {'Content-Type': 'application/json'} : {},
            body: action ? JSON.stringify({action, id, csrf_token: csrfToken, ...extra}) : undefined
        });
        const result = await response.json();
        if (result.csrf_token) { csrfToken = result.csrf_token; if (csrfInput) csrfInput.value = csrfToken; }
        if (result.login_required) { window.location.assign(window.HotelApp?.url('home.php?staff_login=1') ?? '../home.php?staff_login=1'); throw new Error(result.message); }
        if (!response.ok || !result.success) throw new Error(result.message || 'Không thể tải dữ liệu. Vui lòng thử lại.');
        state = result.data; serverOffset = Number(state.serverNow) - Date.now();
        document.getElementById('staffSyncStatus').textContent = 'Đã đồng bộ lúc ' + new Date().toLocaleTimeString('vi-VN', {timeZone:'Asia/Ho_Chi_Minh'});
        render(); return result;
    }
    async function mutate(action, id, extra) {
        if (busy) throw new Error('Đang xử lý thao tác trước.'); busy = true;
        try { return await request(action, id, extra); }
        catch (error) { await refresh(false); throw error; }
        finally { busy = false; }
    }
    async function refresh(showError = true) {
        if (refreshing) return; refreshing = true;
        try {
            await request();
            if (drawer.open) {
                if (drawer.dataset.kind === 'room' && roomByNumber(drawer.dataset.id)) openRoom(drawer.dataset.id);
                else if (drawer.dataset.kind === 'booking' && bookingById(drawer.dataset.id)) openBooking(drawer.dataset.id);
                else drawer.close();
            }
        } catch (error) {
            document.getElementById('staffSyncStatus').textContent = error instanceof SyntaxError ? 'Máy chủ chưa thể trả dữ liệu. Vui lòng kiểm tra CSDL.' : error.message;
            if (showError) notify('Chưa thể cập nhật dữ liệu. Vui lòng thử lại.');
        } finally { refreshing = false; }
    }
    
    function stats(){
        return `<div class="stats-grid">${[
            ['Phòng trống',state.rooms.filter(r=>r.status==='available').length,`${state.rooms.length} phòng tại cơ sở`,'bed','green'],
            ['Phòng đang sử dụng',state.rooms.filter(r=>r.status==='occupied').length,'Phòng đang phục vụ khách','users',''],
            ['Chờ xác nhận',state.bookings.filter(b=>b.status==='Pending').length,'Giữ phòng tối đa 60 phút','clock','gold'],
            ['Trả phòng hôm nay',state.bookings.filter(b=>b.status==='InHouse'&&b.out<=state.today).length,'Kiểm tra thanh toán trước khi trả','calendar','purple']
        ].map(([label,value,hint,ic,color])=>`<div class="stat-card"><span class="stat-icon ${color}">${icon(ic)}</span><div><span class="stat-label">${label}</span><strong class="stat-number">${String(value).padStart(2,'0')}</strong><div class="stat-description">${hint}</div></div></div>`).join('')}</div>`;
    }
    function roomMap(full=false){
        const rooms=state.rooms.filter(r=>{
            if ((roomFilter !== 'all' && roomMapStatus(r.status) !== roomFilter) || !matchesRoomFilters(r)) return false;
            const booking = activeBooking(r.number);
            return matches(`${r.number} ${tierLabel(r)} ${booking?.name ?? ''} ${booking?.phone ?? ''} ${booking?.email ?? ''}`);
        });
        const floors=[...new Set(rooms.map(r=>r.number[0]))];
        return `<section class="panel"><div class="panel-header"><div><h2>Sơ đồ phòng</h2><p>${esc(state.employee.workAddress)}</p></div><div class="panel-tools room-filter-tools">${roomFilters()}${full?'':`<button class="button button-link" data-view="rooms">Xem tất cả ${icon('arrow')}</button>`}</div></div>
        <div class="room-legend">${Object.entries(roomMapLabels).map(([key,label])=>`<span class="state-${key}"><i class="legend-dot"></i>${label}</span>`).join('')}</div>
        ${full?`<div class="filter-tabs"><button class="filter-tab ${roomFilter==='all'?'is-active':''}" data-room-filter="all">Tất cả</button>${Object.entries(roomMapLabels).map(([key,label])=>`<button class="filter-tab ${roomFilter===key?'is-active':''}" data-room-filter="${key}">${label}</button>`).join('')}</div>`:''}
        ${floors.length?`<div class="floor-list">${floors.map(floor=>`<div class="floor-row"><div class="floor-label">Tầng ${floor}</div><div class="floor-rooms">${rooms.filter(r=>r.number[0]===floor).map(r=>{
            const status=roomMapStatus(r.status), label=roomMapLabels[status];
            return `<button class="room-tile state-${status}" data-action="room" data-id="${esc(r.number)}" aria-label="Phòng ${esc(r.number)}, ${esc(tierLabel(r))}, ${label}"><span class="room-tile-header"><strong>${esc(r.number)}</strong>${icon('bed')}</span><small>${esc(tierLabel(r))} · ${esc(typeLabel(r.type))}</small><span class="room-tile-status">${label}</span></button>`;
        }).join('')}</div></div>`).join('')}</div>`:empty()}
        <div class="table-footer"><span>${rooms.length} phòng đang hiển thị</span><span>Chọn phòng để xem chi tiết</span></div></section>`;
    }
    function actions(b){let html=btn('Xem','booking',b.id);if(b.status==='Pending')html+=btn('Xác nhận','confirm',b.id,'button-gold');if(b.status==='Confirmed')html+=btn('Check-in','checkin',b.id,'button-primary');if(b.status==='InHouse')html+=btn(b.paid&&b.paymentConfirmed?'Check-out':'Thanh toán',b.paid&&b.paymentConfirmed?'checkout':'pay',b.id,'button-primary');return `<div class="table-actions">${html}</div>`;}
    function bookingsTable(onlyPending=false){
        const rows=matchingBookings().filter(b=>onlyPending?b.status==='Pending':bookingFilter==='all'||b.status===bookingFilter);
        return `<section class="panel"><div class="panel-header"><div><h2>${onlyPending?'Đơn đặt phòng cần xử lý':'Danh sách đặt phòng'}</h2><p>${onlyPending?'Xác nhận sớm để khách yên tâm về kỳ nghỉ.':'Theo dõi toàn bộ vòng đời đặt phòng.'}</p></div>${onlyPending?'<button class="button button-link" data-view="bookings">Xem tất cả '+icon('arrow')+'</button>':`<span class="badge badge-confirmed">${rows.length} đơn</span>`}</div>
        ${onlyPending?'':`<div class="filter-tabs">${[['all','Tất cả'],...Object.entries(bookingLabels)].map(([key,label])=>`<button class="filter-tab ${bookingFilter===key?'is-active':''}" data-booking-filter="${key}">${label}</button>`).join('')}</div>`}
        ${rows.length?`<div class="table-wrap"><table><thead><tr><th>Mã / phòng</th><th>Khách hàng</th><th>Ngày lưu trú</th><th>Trạng thái</th><th>${onlyPending?'Còn lại':'Tổng tiền'}</th><th>Thao tác</th></tr></thead><tbody>${rows.map(b=>`<tr><td><strong class="booking-id">#${b.id}</strong><small>Phòng ${esc(b.room)}</small></td><td><strong>${esc(b.name)}</strong><small>${esc(b.phone)}</small></td><td>${date(b.in)}<small>đến ${date(b.out)}</small></td><td>${badge(b)}</td><td>${onlyPending?`<span class="expiry">${icon('clock')}<span data-expiry="${b.expires}"></span></span>`:`<strong>${money(b.total)}</strong>`}</td><td>${actions(b)}</td></tr>`).join('')}</tbody></table></div>`:empty(onlyPending?'Không có đơn chờ xác nhận':'Không có đơn phù hợp',onlyPending?'Bạn đã xử lý hết các yêu cầu hiện tại.':'Thử thay đổi bộ lọc hoặc từ khóa tìm kiếm.')}
        <div class="table-footer"><span>${rows.length} đơn đặt phòng</span><span>${onlyPending?'Tự hết hạn sau 60 phút':'Dữ liệu CSDL'}</span></div></section>`;
    }
    function aside(){
        const vacant=state.rooms.filter(r=>r.status==='available').length,occupied=state.rooms.filter(r=>r.status==='occupied').length,total=state.rooms.filter(r=>!['maintenance','inactive'].includes(r.status)).length,ratio=Math.round(occupied/Math.max(total,1)*100);
        const reservedRooms = new Set(state.bookings.filter(b => ['Pending','Confirmed'].includes(b.status) && b.out > state.today).map(b => b.room));
        const heldOrBooked = state.rooms.filter(r => r.status === 'available' && reservedRooms.has(r.number)).length;
        const arrival=state.bookings.filter(b=>b.status==='Confirmed'&&b.in===state.today).length,departure=state.bookings.filter(b=>b.status==='InHouse'&&b.out<=state.today).length;
        return `<aside class="dashboard-aside"><section class="panel"><div class="panel-header"><h2>Công suất phòng</h2></div><div class="occupancy-body"><div class="occupancy-ring" style="--occupancy:${ratio}%"><div><strong>${ratio}%</strong><small>Đang có khách</small></div></div><div class="occupancy-row"><span>Phòng đang sử dụng</span><strong>${occupied} / ${total}</strong></div><div class="occupancy-row"><span>Phòng sẵn sàng</span><strong>${vacant} phòng</strong></div><div class="occupancy-row"><span>Phòng đang giữ / đặt</span><strong>${heldOrBooked} phòng</strong></div></div></section>
        <section class="panel"><div class="panel-header"><h2>Lịch hôm nay</h2></div><div class="quick-list">${[['calendar','Khách đến','Chuẩn bị phòng đón khách',arrival],['arrow','Khách trả phòng','Kiểm tra phòng và thanh toán',departure],['bed','Phòng chờ dọn','Cần hoàn tất trước khi đón khách',state.rooms.filter(r=>r.status==='cleaning').length]].map(([ic,title,subtitle,count])=>`<div class="quick-item"><span class="quick-item-icon">${icon(ic)}</span><div><strong>${title}</strong><small>${subtitle}</small></div><b>${String(count).padStart(2,'0')}</b></div>`).join('')}</div></section>
        <div class="tip-card"><strong>Một lời nhắc nhỏ</strong>Đơn chờ xác nhận giữ phòng trong 60 phút. Hãy ưu tiên xử lý các yêu cầu sắp hết hạn.</div></aside>`;
    }
    function payments(){
        const rows=matchingBookings().filter(b=>b.status!=='Cancelled');
        return `<div class="payment-summary">${[[false,'Cần thanh toán'],[true,'Đã thanh toán']].map(([paid,label])=>`<div class="panel"><span>${label}</span><strong>${money(rows.filter(b=>b.paid===paid).reduce((s,b)=>s+b.total,0))}</strong></div>`).join('')}</div><section class="panel"><div class="panel-header"><h2>Theo dõi thanh toán</h2><p>Phương thức: thanh toán tại khách sạn</p></div><div class="table-wrap"><table><thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Phòng</th><th>Tổng tiền</th><th>Thanh toán</th><th>Thao tác</th></tr></thead><tbody>${rows.map(b=>`<tr><td>#${b.id}</td><td><strong>${esc(b.name)}</strong></td><td>${esc(b.room)}</td><td><strong>${money(b.total)}</strong></td><td>${paidBadge(b)}</td><td>${b.status==='Pending'||b.paid&&b.paymentConfirmed?btn('Xem chi tiết','booking',b.id):btn('Xác nhận thanh toán','pay',b.id,'button-primary')}</td></tr>`).join('')}</tbody></table></div>${rows.length?'':empty()}</section>`;
    }
    function services(){const rows=state.services.filter(s=>matches(s.name));return rows.length?`<div class="cards-grid">${rows.map(s=>`<section class="panel service-card">${icon('coffee')}<h2>${esc(s.name)}</h2><p>${esc(state.employee.workAddress)}</p><p class="service-price">${money(s.price)}</p><div class="service-unit">Mỗi người / mỗi ngày</div><div class="drawer-actions">${btn('Điều chỉnh giá','service',s.id)}</div></section>`).join('')}</div>`:empty();}
    function reviews(){
        const rows = state.reviews.filter(review => {
            const room = roomByNumber(review.room);
            return room && matchesRoomFilters(room) && matches(`${review.room} ${tierLabel(room)} ${review.name} ${review.comment}`);
        });
        const average = rows.length ? new Intl.NumberFormat('vi-VN', {
            minimumFractionDigits: 1, maximumFractionDigits: 1
        }).format(rows.reduce((sum, review) => sum + review.rating, 0) / rows.length) : '—';
        return `<section class="panel">
            <div class="panel-header"><div><h2>Đánh giá của khách</h2><p>${rows.length} đánh giá · ★ ${average} / 5</p></div>
                <div class="panel-tools room-filter-tools">${roomFilters()}</div></div>
            <div class="reviews-list">${rows.map(r=>`<article class="review-item"><div class="review-top"><span class="avatar-circle">${esc(r.name.split(' ').slice(-1)[0][0])}</span><div><strong>${esc(r.name)}</strong><small>Phòng ${esc(r.room)} · ${esc(tierLabel(roomByNumber(r.room)))} · ${date(r.date)}</small></div><span class="stars" aria-label="${r.rating} trên 5 sao">${'★'.repeat(r.rating)}${'☆'.repeat(5-r.rating)}</span></div><p>${esc(r.comment)}</p></article>`).join('')||empty()}</div>
        </section>`;
    }
    function notifications(){
        const rows=state.bookings.filter(b=>b.status==='Pending'||(b.status==='InHouse'&&b.out<=state.today));
        return `<section class="panel"><div class="panel-header"><h2>Việc cần xử lý</h2><span class="badge badge-pending">${rows.length} thông báo</span></div><div class="notification-list">${rows.map(b=>`<article class="notice-item">${icon(b.status==='Pending'?'clock':'calendar')}<div><h3>${b.status==='Pending'?'Đơn mới cần xác nhận':'Khách trả phòng hôm nay'} · #${b.id}</h3><p>${esc(b.name)} · Phòng ${esc(b.room)}</p><small>${b.status==='Pending'?`Còn <span data-expiry="${b.expires}"></span> để xác nhận`:'Kiểm tra thanh toán trước khi hoàn tất trả phòng.'}</small></div>${btn('Xem chi tiết','booking',b.id)}</article>`).join('')||empty('Đã xử lý xong','Chưa có thông báo mới trong ca làm.')}</div></section>`;
    }
    function render(){
        document.getElementById('sidebarPending').textContent=state.bookings.filter(b=>b.status==='Pending').length;
        document.getElementById('viewTitle').textContent=titles[view][0];
        document.getElementById('viewDescription').textContent=search?`Kết quả tìm kiếm cho “${search}”.`:titles[view][1];
        document.getElementById('breadcrumbTitle').textContent=document.querySelector(`.staff-navigation [data-view="${view}"] span`).textContent;
        document.title=titles[view][0]+' | Nhân viên NTTH Hotel';
        document.querySelectorAll('.staff-navigation [data-view]').forEach(link=>{const active=link.dataset.view===view;link.classList.toggle('is-active',active);if(active)link.setAttribute('aria-current','page');else link.removeAttribute('aria-current');});
        const pages={overview:()=>stats()+`<div class="dashboard-columns"><div>${roomMap()}${bookingsTable(true)}</div>${aside()}</div>`,rooms:()=>stats()+roomMap(true),bookings:()=>bookingsTable(),payments,services,reviews,notifications};
        content.innerHTML=state.loadError ? empty('Chưa tải được dữ liệu',state.loadError) : pages[view]();updateTimers();
    }
    function go(next){view=Object.hasOwn(titles,next)?next:'overview';if(view!=='rooms')roomFilter='all';render();closeSidebar();}
    function bookingDetails(b){return `<section class="detail-section"><h3>Đơn #${b.id} ${badge(b)}</h3>${detailList([['Khách hàng',b.name],['Email',b.email],['Điện thoại',b.phone],['Ngày nhận',date(b.in)],['Ngày trả',date(b.out)],['Dịch vụ',b.services.join(', ')||'Không đăng ký'],['Tổng tiền',money(b.total)]])}<p>${paidBadge(b)}${b.status==='Pending'?` · Giữ phòng: <span data-expiry="${b.expires}"></span>`:''}</p></section>`;}
    function bookingButtons(b){if(b.status==='Pending')return btn('Từ chối','reject',b.id,'button-danger')+btn('Xác nhận đơn','confirm',b.id,'button-primary');if(b.status==='Confirmed')return btn('Hủy đặt phòng','cancel',b.id,'button-danger')+btn('Check-in','checkin',b.id,'button-primary');if(b.status==='InHouse')return b.paid&&b.paymentConfirmed?btn('Hoàn tất check-out','checkout',b.id,'button-primary'):btn('Xác nhận thanh toán','pay',b.id,'button-primary');return '';}
    function openRoom(number){
        const r=roomByNumber(number);if(!r)return;const b=activeBooking(number);drawer.dataset.kind='room';drawer.dataset.id=number;
        let roomAction = '';
        if (roomMapStatus(r.status) === 'other') {
            roomAction = btn('Hoàn tất', r.status === 'cleaning' ? 'clean' : 'activate', number, 'button-primary');
        } else if (r.status === 'available' && !b) {
            roomAction = btn('Đặt phòng tại quầy', 'create', number, 'button-primary');
        }
        document.getElementById('drawerEyebrow').textContent='CHI TIẾT PHÒNG';document.getElementById('drawerTitle').textContent='Phòng '+number;
        const imageParts = r.image?.split('/') ?? [];
        const imagePath = r.image?.startsWith('assets/images/') && !imageParts.some(part => part === '.' || part === '..')
            ? imageParts.map(encodeURIComponent).join('/') : '';
        const pricing = r.price === null ? [['Giá mỗi đêm', 'Chưa thiết lập']] : [
            ['Giá gốc mỗi đêm', money(r.basePrice)],
            ['Giảm giá', `${r.discountPercent}%`],
            ['Giá mỗi đêm', money(r.price)],
        ];
        const imageSrc = imagePath ? new URL(imagePath, window.HotelApp?.root ?? (location.origin + '/')).href : '';
        document.getElementById('drawerContent').innerHTML = `
            <div class="drawer-room-banner state-${r.status}">${icon('bed')}<strong>${roomLabels[r.status]}</strong><span>${esc(tierLabel(r))}</span></div>
            ${imageSrc ? `<img class="drawer-room-image" src="${esc(imageSrc)}" alt="Ảnh hạng phòng ${esc(tierLabel(r))}">` : ''}
            <section class="detail-section"><h3>Thông tin phòng</h3>${detailList([
                ['Địa chỉ', r.address], ['Tầng', number[0]], ['Loại phòng', typeLabel(r.type)],
                ['Ban công', r.balcony ? 'Có' : 'Không'], ...pricing, ['Lượt hoàn tất', r.completedCount]
            ])}</section>
            ${b ? bookingDetails(b) : '<section class="detail-section"><h3>Lịch đặt phòng</h3><p>Chưa có khách hoặc đơn đặt đang hoạt động.</p></section>'}
            <div class="drawer-actions">${roomAction}${b ? bookingButtons(b) + `<a class="button" href="${esc(appUrl('bookings/' + b.id + '/invoice').href)}" target="_blank" rel="noopener">Hoá đơn / VietQR</a>` : ''}</div>`;
        if(!drawer.open)drawer.showModal();updateTimers();
    }
    function openBooking(id){
        const b=bookingById(id);if(!b)return;drawer.dataset.kind='booking';drawer.dataset.id=String(id);
        const room = roomByNumber(b.room);
        document.getElementById('drawerEyebrow').textContent='CHI TIẾT ĐẶT PHÒNG';document.getElementById('drawerTitle').textContent=`Đơn #${b.id}`;
        document.getElementById('drawerContent').innerHTML=`<div class="drawer-room-banner state-${room?.status ?? 'other'}">${icon('bed')}<strong>Phòng ${esc(b.room)} · ${esc(tierLabel(room))}</strong><span>${date(b.in)} → ${date(b.out)}</span></div>${bookingDetails(b)}<div class="drawer-actions">${bookingButtons(b)}<a class="button" href="${esc(appUrl('bookings/' + b.id + '/invoice').href)}" target="_blank" rel="noopener">Hoá đơn / VietQR</a></div>`;
        if(!drawer.open)drawer.showModal();updateTimers();
    }
    function showModal(title,html){document.getElementById('actionTitle').textContent=title;document.getElementById('actionContent').innerHTML=html;if(!modal.open)modal.showModal();}
    function confirmAction(title,text,callback){pendingAction=callback;showModal(title,`<p>${esc(text)}</p><div class="dialog-actions"><button class="button" data-close="actionDialog">Quay lại</button>${btn('Xác nhận','execute','','button-primary')}</div>`);}
    function changeBooking(action,id){
        const b=bookingById(id);if(!b)return;
        const labels={confirm:'Xác nhận đặt phòng',reject:'Từ chối đặt phòng',cancel:'Hủy đặt phòng',checkin:'Xác nhận check-in',checkout:'Hoàn tất check-out',pay:'Xác nhận thanh toán'};
        if(!labels[action])return;
        confirmAction(labels[action], labels[action]+' cho đơn #'+id+', phòng '+b.room+', khách '+b.name+(action==='pay'?' — '+money(b.total):'')+'?',async()=>{
            const result = await mutate(action, Number(id));
            if (drawer.open) openBooking(id);
            if (action === 'pay') {
                notify(result.payment_email_sent
                    ? 'Đã xác nhận thanh toán và gửi email thông báo.'
                    : 'Đã xác nhận thanh toán. Email thông báo chưa gửi được.');
            } else {
                notify(labels[action] + ' thành công.');
            }
        });
    }
    
    const addDay=value=>new Date(Date.parse(value+'T00:00:00Z')+86400000).toISOString().slice(0,10);
    function createBooking(number = '') {
        const rooms = state.rooms.filter(room => room.status === 'available' && room.price > 0);
        if (!rooms.length) return notify('Hiện chưa có phòng trống để tạo đặt phòng tại quầy.');
        const earliest = state.minimumCheckIn || state.today;
        const serviceOptions = state.services.map(service => `
            <label class="counter-service-option">
                <input type="checkbox" name="service_ids" value="${esc(service.id)}" data-price="${esc(service.price)}">
                <span>${esc(service.name)} <small>${money(service.price)}/người/đêm</small></span>
            </label>`).join('');
        showModal('Đặt phòng tại quầy', `
            <form class="staff-form" id="createBookingForm">
                <label for="counterRoom">Phòng</label>
                <select id="counterRoom" name="room" required>${rooms.map(room =>
                    `<option value="${esc(room.number)}" ${room.number === number ? 'selected' : ''}>Phòng ${esc(room.number)} · ${esc(tierLabel(room))} · ${money(room.price)}/đêm</option>`
                ).join('')}</select>
                <label for="counterName">Tên khách</label>
                <input id="counterName" name="name" maxlength="100" required>
                <label for="counterEmail">Email liên hệ</label>
                <input id="counterEmail" type="email" name="email" maxlength="254" required>
                <label for="counterPhone">Số điện thoại</label>
                <input id="counterPhone" type="tel" name="phone" pattern="[+0-9 ]{7,32}" required>
                <label for="counterIn">Ngày nhận phòng</label>
                <input id="counterIn" type="date" name="in" min="${earliest}" value="${earliest}" required>
                <label for="counterOut">Ngày trả phòng</label>
                <input id="counterOut" type="date" name="out" min="${addDay(earliest)}" value="${addDay(earliest)}" required>
                <fieldset class="counter-services">
                    <legend>Dịch vụ bổ sung (tùy chọn)</legend>
                    ${serviceOptions || '<p>Hiện chưa có dịch vụ.</p>'}
                    <div class="counter-service-guests" hidden>
                        <label for="counterServiceGuests">Số khách sử dụng dịch vụ</label>
                        <input id="counterServiceGuests" name="service_guests" type="number" min="1" value="1" required disabled>
                    </div>
                </fieldset>
                <p id="counterTotal" aria-live="polite"></p>
                <p class="form-error" id="counterError" role="alert"></p>
                <button class="button button-primary" type="submit">Tạo đặt phòng</button>
            </form>`);
        updateCounterTotal();
    }
    function updateCounterTotal() {
        const form = document.getElementById('createBookingForm');
        if (!form) return;
        const room = roomByNumber(form.elements.room.value);
        const guests = form.elements.service_guests;
        const selected = [...form.querySelectorAll('input[name="service_ids"]:checked')];
        const maxGuests = room?.type === 'Small' ? 2 : 4;
        guests.max = maxGuests;
        guests.disabled = selected.length === 0;
        guests.parentElement.hidden = guests.disabled;
        if (guests.valueAsNumber > maxGuests) guests.value = maxGuests;
        form.elements.out.min = addDay(form.elements.in.value || state.today);
        const nights = Math.max(0, (Date.parse(form.elements.out.value) - Date.parse(form.elements.in.value)) / 86400000) || 0;
        const roomTotal = nights * (room?.bookingRate ?? room?.price ?? 0);
        const serviceRate = selected.reduce((sum, option) => sum + Number(option.dataset.price), 0);
        const serviceTotal = nights * serviceRate * (guests.validity.valid ? Number(guests.value) : 0);
        const serviceSummary = selected.length ? ` · Dịch vụ: ${money(serviceTotal)}` : '';
        document.getElementById('counterTotal').textContent = `${nights} đêm${serviceSummary} · Tổng tiền: ${money(Math.round(roomTotal + serviceTotal))}`;
    }
    function updateTimers(){document.querySelectorAll('[data-expiry]').forEach(el=>{const seconds=Math.max(0,Math.ceil(Number(el.dataset.expiry)-(Date.now()+serverOffset)/1000));el.textContent=`${String(Math.floor(seconds/60)).padStart(2,'0')}:${String(seconds%60).padStart(2,'0')}`;});}
    function closeSidebar(){document.getElementById('staffSidebar').classList.remove('is-open');document.getElementById('sidebarBackdrop').hidden=true;document.getElementById('sidebarToggle').setAttribute('aria-expanded','false');}
    document.addEventListener('click',async event=>{
        const close=event.target.closest('[data-close]');if(close){document.getElementById(close.dataset.close).close();return;}
        const nav=event.target.closest('[data-view]');if(nav){event.preventDefault();location.hash=nav.dataset.view;go(nav.dataset.view);return;}
        const tab=event.target.closest('[data-booking-filter]');if(tab){bookingFilter=tab.dataset.bookingFilter;render();return;}
        const roomTab=event.target.closest('[data-room-filter]');if(roomTab){roomFilter=roomTab.dataset.roomFilter;render();return;}
        const button=event.target.closest('[data-action]');if(!button)return;const action=button.dataset.action,id=button.dataset.id;
        if(action==='room')openRoom(id);else if(action==='booking')openBooking(id);else if(action==='create')createBooking(id);
        else if(action==='execute'){
            if(busy)return;button.disabled=true;
            try{await pendingAction?.();pendingAction=null;modal.close();}catch(error){notify(error instanceof SyntaxError?'Không thể xử lý phản hồi máy chủ.':error.message);}finally{button.disabled=false;}
        }
        else if(['confirm','reject','cancel','checkin','checkout','pay'].includes(action))changeBooking(action,id);
        else if (['clean', 'activate'].includes(action)) {
            const room = roomByNumber(id);
            if (!room) return;
            const cleaning = action === 'clean';
            const title = cleaning ? 'Hoàn tất dọn phòng' : 'Mở lại phòng';
            const message = cleaning ? `Xác nhận đã dọn xong phòng ${id}?` : `Xác nhận mở lại phòng ${id}?`;
            confirmAction(title, message, async () => {
                await mutate(action, room.id);
                openRoom(id);
                const updated = state.rooms.find(item => item.id === room.id);
                notify(updated?.status === 'available' ? 'Phòng đã chuyển về trạng thái Trống.' : 'Đã cập nhật trạng thái phòng.');
            });
        }
        else if(action==='service'){const s=state.services.find(item=>String(item.id)===id);showModal('Điều chỉnh giá '+s.name,`<form class="staff-form" id="servicePriceForm" data-service="${s.id}"><label for="servicePrice">Giá mỗi người / mỗi ngày (₫)</label><input id="servicePrice" type="number" min="0" max="10000000" step="0.01" value="${s.price}" required><p>Giá mới áp dụng cho các đơn tiếp theo tại ${esc(state.employee.workAddress)}.</p><button type="submit" class="button button-primary">Lưu giá dịch vụ</button></form>`);}
    });
    document.addEventListener('change', event => {
        const {id, value} = event.target;
        if (id === 'floorFilter') floorFilter = value;
        if (id === 'tierFilter') tierFilter = value;
        if (id === 'typeFilter') typeFilter = value;
        if (['floorFilter', 'tierFilter', 'typeFilter'].includes(id)) {
            render();
            document.getElementById(id)?.focus();
        }
        if (event.target.closest('#createBookingForm')) updateCounterTotal();
    });
    document.addEventListener('submit',async event=>{
        if(event.target.id==='staffSearchForm'){event.preventDefault();search=document.getElementById('staffSearch').value.trim();render();}
        if(event.target.id==='servicePriceForm'){
            event.preventDefault();if(busy)return;const button=event.target.querySelector('button[type=submit]');button.disabled=true;
            try{await mutate('service-price',Number(event.target.dataset.service),{price:Number(document.getElementById('servicePrice').value)});modal.close();notify('Đã lưu giá dịch vụ vào CSDL.');}
            catch(error){notify(error.message);}finally{button.disabled=false;}
        }
        
    if(event.target.id==='createBookingForm'){
            event.preventDefault();if(busy)return;
            const form=event.target;
            const fields = new FormData(form);
            const serviceIds = fields.getAll('service_ids');
            fields.delete('service_ids');
            const {room: roomNumber, ...data} = Object.fromEntries(fields);
            const room=roomByNumber(roomNumber),button=form.querySelector('button[type=submit]');
            if(!room)return;button.disabled=true;document.getElementById('counterError').textContent='';
            try{
                const result=await mutate('create',0,{...data,room_id:room.id,service_ids:serviceIds});
                modal.close();openBooking(result.booking_id);notify('Đã tạo đơn #'+result.booking_id+' trong CSDL.');
            }catch(error){document.getElementById('counterError').textContent=error.message;}finally{button.disabled=false;}
        }
    });
    
    document.getElementById('staffSearch').addEventListener('input',event=>{search=event.target.value.trim();render();});
    document.getElementById('sidebarToggle').addEventListener('click',()=>{const open=document.getElementById('staffSidebar').classList.toggle('is-open');document.getElementById('sidebarBackdrop').hidden=!open;document.getElementById('sidebarToggle').setAttribute('aria-expanded',String(open));});
    document.getElementById('sidebarBackdrop').addEventListener('click',closeSidebar);
    document.addEventListener('keydown',event=>{if(event.key==='Escape')closeSidebar();if(event.key==='/'&&!['INPUT','TEXTAREA','SELECT'].includes(document.activeElement.tagName)&&!drawer.open&&!modal.open){event.preventDefault();document.getElementById('staffSearch').focus();}});
    document.getElementById('staffProfileButton').addEventListener('click',()=>{
        showModal('Thông tin nhân viên', detailList([
            ['Họ tên', state.employee.name],
            ['Chức vụ', state.employee.role],
            ['Cơ sở', state.employee.workAddress || 'Chưa cập nhật']
        ]));
    });
    document.getElementById('staffRefresh').addEventListener('click',()=>{if(!busy)refresh();});
    
    window.addEventListener('hashchange',()=>go(location.hash.slice(1)));
    document.getElementById('todayLabel').textContent=new Intl.DateTimeFormat('vi-VN',{weekday:'short',day:'2-digit',month:'2-digit',year:'numeric',timeZone:'Asia/Ho_Chi_Minh'}).format(new Date());
    setInterval(updateTimers,1000);
    setInterval(()=>{if(!busy&&!modal.open)refresh(false);},30000);
    
    go(location.hash.slice(1));
    refresh(false);
})();
