(() => {
  const calendarData = document.getElementById('roomCalendarData');
  if (calendarData) {
    try {
      const dates = JSON.parse(calendarData.textContent);
      dates.serverNow = Date.now();
      calendarData.textContent = JSON.stringify(dates);
    } catch {
      calendarData.textContent = JSON.stringify({serverNow: Date.now(), ranges: []});
    }
  }

  const appUrl = path => window.HotelApp?.url(path) ?? new URL(path, window.location.href);
  const apiUrl = appUrl('api/home');
  const safeImageUrl = (value) => {
    try {
      const url = new URL(value, window.HotelApp?.root ?? window.location.href);
      return ['http:', 'https:'].includes(url.protocol) ? url.href : '';
    } catch { return ''; }
  };

  function renderBanners(banners) {
    if (!Array.isArray(banners) || !banners.length) return;
    const slides = document.getElementById('homeBanners');
    const dots = document.getElementById('homeBannerDots');
    slides.replaceChildren();
    dots.replaceChildren();
    banners.forEach((banner, index) => {
      const slide = document.createElement('div');
      slide.className = `hero-slide${index === 0 ? ' active' : ''}`;
      const image = document.createElement('img');
      image.src = safeImageUrl(banner.image) || appUrl('assets/images/banner/banner1.jpg').href;
      image.alt = 'Banner NTTH Hotels & Resorts';
      image.decoding = 'async';
      image.loading = index === 0 ? 'eager' : 'lazy';
      if (index === 0) image.fetchPriority = 'high';
      if (banner.link) {
        const link = document.createElement('a');
        link.className = 'banner-link';
        link.href = banner.link;
        link.append(image);
        slide.append(link);
      } else slide.append(image);
      slides.append(slide);
      if (banners.length > 1) {
        const dot = document.createElement('button');
        dot.type = 'button';
        dot.className = `slider-dot${index === 0 ? ' active' : ''}`;
        dot.dataset.slide = String(index);
        dot.setAttribute('aria-label', `Banner ${index + 1}`);
        dots.append(dot);
      }
    });
    document.getElementById('sliderPrev').hidden = banners.length < 2;
    document.getElementById('sliderNext').hidden = banners.length < 2;
    document.dispatchEvent(new CustomEvent('home:banners-rendered'));
  }

  function renderFeatured(rooms) {
    const container = document.getElementById('homeFeaturedRooms');
    if (!container || !Array.isArray(rooms)) return;
    container.setAttribute('aria-busy', 'false');
    container.replaceChildren();
    if (!rooms.length) {
      const empty = document.createElement('p');
      empty.className = 'featured-rooms-empty';
      empty.textContent = 'Hiện chưa có hạng phòng nổi bật để hiển thị.';
      container.append(empty);
      return;
    }
    const money = new Intl.NumberFormat('vi-VN', {maximumFractionDigits: 0});
    rooms.forEach(room => {
      const article = document.createElement('article');
      article.className = 'featured-room';
      if (room.ImagePath) {
        const photo = document.createElement('div');
        photo.className = 'featured-room-photo';
        const image = document.createElement('img');
        image.src = safeImageUrl(room.ImagePath) || appUrl('assets/images/banner/banner1.jpg').href;
        image.alt = `Hạng ${room.RoomTier} tại ${room.Province}`;
        image.width = 360;
        image.height = 210;
        image.loading = 'lazy';
        image.decoding = 'async';
        photo.append(image);
        article.append(photo);
      }
      const content = document.createElement('div');
      content.className = 'featured-room-content';
      const title = document.createElement('h3');
      title.textContent = room.RoomTier || 'Phòng nghỉ';
      const meta = document.createElement('div');
      meta.className = 'featured-room-meta';
      const province = document.createElement('span');
      province.textContent = room.Province || '';
      meta.append(province);
      if (Number(room.DiscountPercent) > 0) {
        const discount = document.createElement('span');
        discount.className = 'featured-room-discount';
        discount.textContent = `Giảm ${Number(room.DiscountPercent)}%`;
        meta.append(discount);
      }
      const actions = document.createElement('div');
      actions.className = 'featured-room-actions';
      const price = document.createElement('span');
      const amount = document.createElement('strong');
      amount.textContent = `${money.format(Number(room.NightPrice) || 0)} ₫`;
      price.append(amount, document.createTextNode(' / đêm'));
      const url = appUrl('room-detail.html');
      url.search = new URLSearchParams({tier: room.RoomTier || '', province: room.Province || '', address: room.Address || ''});
      const link = document.createElement('a');
      link.href = url.href;
      link.textContent = 'Đặt phòng';
      actions.append(price, link);
      content.append(title, meta, actions);
      article.append(content);
      container.append(article);
    });
  }

  function renderIdentity(identity) {
    if (!identity?.logged_in) return;
    const account = document.querySelector('.account-area');
    if (!account) return;
    account.replaceChildren();
    const menu = document.createElement('div');
    menu.className = 'user-menu';
    const button = document.createElement('button');
    button.className = 'user-button';
    button.id = 'userButton';
    button.type = 'button';
    const avatar = document.createElement('img');
    avatar.className = 'avatar';
    avatar.alt = '';
    avatar.src = safeImageUrl(identity.avatar) || appUrl('assets/images/userimange/avata.jpg').href;
    const name = document.createElement('span');
    name.className = 'user-display-name';
    name.title = identity.name || '';
    name.textContent = identity.name || 'Tài khoản';
    const arrow = document.createElement('span');
    arrow.className = 'arrow';
    arrow.textContent = '▼';
    button.append(avatar, name, arrow);
    const dropdown = document.createElement('div');
    dropdown.className = 'user-dropdown';
    dropdown.id = 'userDropdown';
    [['profile.html', 'Hồ sơ cá nhân'], ['my-bookings.html', 'Lịch sử đặt phòng'], ['change-password.html', 'Thông báo'], ['logout', 'Đăng xuất']].forEach(([path, label]) => {
      if (label === 'Đăng xuất') {
        const divider = document.createElement('div');
        divider.className = 'dropdown-line';
        dropdown.append(divider);

        const form = document.createElement('form');
        form.method = 'post';
        form.action = appUrl(path).href;
        const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const csrf = document.createElement('input');
        csrf.type = 'hidden';
        csrf.name = '_token';
        csrf.value = token;
        const button = document.createElement('button');
        button.type = 'submit';
        button.className = 'logout-link';
        button.textContent = label;
        form.append(csrf, button);
        dropdown.append(form);
        return;
      }
      const link = document.createElement('a');
      link.href = appUrl(path).href;
      link.textContent = label;
      dropdown.append(link);
    });
    menu.append(button, dropdown);
    account.append(menu);
  }

  document.addEventListener('DOMContentLoaded', async () => {
    try {
      const response = await fetch(apiUrl, {headers: {Accept: 'application/json'}});
      if (!response.ok) throw new Error('Không thể tải dữ liệu trang chủ.');
      const result = await response.json();
      const data = result.data || {};
      renderBanners(data.banners);
      renderFeatured(data.featured_rooms);
      renderIdentity(data.identity);

      const options = document.getElementById('provinceOptions');
      if (options) {
        options.replaceChildren();
        (data.provinces || []).forEach(name => {
          const option = document.createElement('option');
          option.value = name;
          options.append(option);
        });
      }
      const branches = document.getElementById('homeFooterBranches');
      if (branches && data.provinces?.length) {
        branches.replaceChildren();
        data.provinces.forEach(name => {
          const item = document.createElement('li');
          const link = document.createElement('a');
          const branchUrl = appUrl('rooms.html');
          branchUrl.searchParams.set('province', name);
          link.href = branchUrl.href;
          link.textContent = `Chi nhánh ${name}`;
          item.append(link);
          branches.append(item);
        });
      }
    } catch (error) {
      console.error('Homepage data:', error);
      const container = document.getElementById('homeFeaturedRooms');
      if (container) {
        container.setAttribute('aria-busy', 'false');
        container.replaceChildren();
        const message = document.createElement('p');
        message.className = 'featured-rooms-empty';
        message.textContent = 'Chưa tải được dữ liệu hạng phòng. Vui lòng thử lại sau.';
        container.append(message);
      }
    }
  });
})();
