(() => {
    const pad = value => String(value).padStart(2, '0');
    const iso = date => `${date.getUTCFullYear()}-${pad(date.getUTCMonth() + 1)}-${pad(date.getUTCDate())}`;
    const validDate = value => /^\d{4}-\d{2}-\d{2}$/.test(value) &&
        !Number.isNaN(Date.parse(value + 'T00:00:00Z')) && iso(new Date(value + 'T00:00:00Z')) === value;
    const addDays = (value, count) => iso(new Date(Date.parse(value + 'T00:00:00Z') + count * 86400000));
    function localTime(now) {
        const parts = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Ho_Chi_Minh', year: 'numeric', month: '2-digit', day: '2-digit',
            hour: '2-digit', hourCycle: 'h23'
        }).formatToParts(new Date(now));
        const values = Object.fromEntries(parts.map(part => [part.type, part.value]));
        return { today: `${values.year}-${values.month}-${values.day}`, afterNoon: Number(values.hour) >= 12 };
    }
    const activeRanges = (data, now) => data.ranges.filter(range => range.expires == null || Number(range.expires) * 1000 > now);
    const occupied = (date, data, now) => activeRanges(data, now).some(range => range.start <= date && date < range.end);
    function earliestCheckIn(now) {
        const time = localTime(now);
        return time.afterNoon ? addDays(time.today, 1) : time.today;
    }
    function canCheckIn(date, data, now) {
        return !data.unavailable && validDate(date) && date >= earliestCheckIn(now) &&
            (data.rooms ? data.rooms.some(ranges => !occupied(date, {ranges}, now)) : !occupied(date, data, now));
    }
    function canStay(start, end, data, now) {
        if (!canCheckIn(start, data, now) || !validDate(end) || end <= start) return false;
        const hasNoOverlap = ranges => !activeRanges({ranges}, now).some(range => range.start < end && range.end > start);
        return data.rooms ? data.rooms.some(hasNoOverlap) : hasNoOverlap(data.ranges);
    }
    globalThis.HotelBookingDates = { validDate, addDays, localTime, occupied, canCheckIn, canStay };
    if (typeof document === 'undefined') return;

    document.addEventListener('DOMContentLoaded', () => {
        const source = document.getElementById('roomCalendarData');
        if (!source) return;
        const data = JSON.parse(source.textContent);
        const startedAt = performance.now();
        const now = () => data.serverNow + performance.now() - startedAt;
        const checkIn = document.getElementById('checkIn');
        const checkOut = document.getElementById('checkOut');
        const form = document.getElementById('roomSearchForm');
        const isRoomList = form.hasAttribute('data-auto-search');
        const isHomeSearch = form.hasAttribute('data-home-search');
        const dialog = document.getElementById('roomDateDialog');
        const grid = document.getElementById('roomDateGrid');
        const error = document.getElementById('roomStayError');
        let target = checkIn;
        let month;

        window.hotelRoomStayIsBlocked = () => !canStay(checkIn.value, checkOut.value, data, now());
        function validate() {
            const invalid = checkIn.value && checkOut.value && window.hotelRoomStayIsBlocked();
            error.hidden = !invalid && !data.unavailable;
            error.textContent = data.unavailable ? 'Chưa thể kiểm tra lịch phòng. Vui lòng tải lại trang.'
                : 'Khoảng ngày đã chọn không còn trống hoặc hôm nay đã bị khóa theo quy tắc 12:00 trưa. Vui lòng chọn ngày khác.';
        }
        function render() {
            const current = now();
            const checkoutStart = checkIn.value || (isRoomList ? earliestCheckIn(current) : '');
            const year = month.getUTCFullYear(), monthIndex = month.getUTCMonth();
            document.getElementById('roomDateMonth').textContent = `Tháng ${monthIndex + 1}/${year}`;
            const firstDay = new Date(Date.UTC(year, monthIndex, 1));
            const lastDay = new Date(Date.UTC(year, monthIndex + 1, 0)).getUTCDate();
            grid.replaceChildren();
            for (let index = 0; index < (firstDay.getUTCDay() + 6) % 7; index++) {
                grid.appendChild(document.createElement('span'));
            }
            for (let day = 1; day <= lastDay; day++) {
                const date = `${year}-${pad(monthIndex + 1)}-${pad(day)}`;
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = String(day);
                button.disabled = target === checkIn ? !canCheckIn(date, data, current)
                    : !canStay(checkoutStart, date, data, current);
                button.setAttribute('aria-label', `${day}/${monthIndex + 1}/${year}${button.disabled ? ' — Không thể chọn' : ''}`);
                button.setAttribute('aria-pressed', String(target.value === date));
                if (date === localTime(current).today) button.setAttribute('aria-current', 'date');
                button.addEventListener('click', () => {
                    target.value = date;
                    if (target === checkIn && !canStay(date, checkOut.value, data, now())) {
                        const next = addDays(date, 1);
                        checkOut.value = canStay(date, next, data, now()) ? next : '';
                    }
                    validate();
                    if (!isRoomList && !data.rooms) {
                        const url = new URL(window.location.href);
                        for (const input of [checkIn, checkOut]) {
                            if (validDate(input.value)) url.searchParams.set(input.name, input.value);
                            else url.searchParams.delete(input.name);
                        }
                        window.history.replaceState(window.history.state, '', url);
                    }
                    target.dispatchEvent(new Event('change', { bubbles: true }));
                    dialog.close();
                });
                grid.appendChild(button);
            }
            const today = localTime(current).today;
            document.getElementById('roomDatePrevious').disabled = iso(firstDay).slice(0, 7) <= today.slice(0, 7);
        }
        function open(input) {
            target = !isRoomList && input === checkOut && !canCheckIn(checkIn.value, data, now()) ? checkIn : input;
            const today = localTime(now()).today;
            const preferredDate = target.value || (target === checkOut ? checkIn.value : '');
            const selected = validDate(preferredDate) && preferredDate >= today ? preferredDate : today;
            month = new Date(selected.slice(0, 7) + '-01T00:00:00Z');
            document.getElementById('roomDateTitle').textContent = target === checkIn ? 'Chọn ngày nhận phòng' : 'Chọn ngày trả phòng';
            render();
            dialog.showModal();
            grid.querySelector('button[aria-pressed="true"]:not(:disabled), button:not(:disabled)')?.focus();
        }
        [checkIn, checkOut].forEach(input => {
            input.addEventListener('click', () => open(input));
            input.addEventListener('keydown', event => {
                if (['Enter', ' ', 'ArrowDown'].includes(event.key)) { event.preventDefault(); open(input); }
            });
        });
        document.getElementById('roomDateClose').addEventListener('click', () => dialog.close());
        document.getElementById('roomDatePrevious').addEventListener('click', () => {
            month.setUTCMonth(month.getUTCMonth() - 1); render();
        });
        document.getElementById('roomDateNext').addEventListener('click', () => {
            month.setUTCMonth(month.getUTCMonth() + 1); render();
        });
        if (!isRoomList && !isHomeSearch) form.addEventListener('submit', event => event.preventDefault());
        validate();
        setInterval(() => {
            validate();
            if (dialog.open) render();
            if (!isRoomList) checkIn.dispatchEvent(new Event('change', { bubbles: true }));
        }, 30000);
    });
})();
