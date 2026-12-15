
document.addEventListener("DOMContentLoaded", function () {

    /* =========================
       ELEMENTS
    ========================= */

    const roomSearchForm =
        document.getElementById("roomSearchForm");

    const checkIn =
        document.getElementById("checkIn");

    const checkOut =
        document.getElementById("checkOut");

    const roomSize =
        document.getElementById("roomSize");

    if (!roomSearchForm || !checkIn || !checkOut) {
        return;
    }
    if (document.getElementById('roomCalendarData')) return;
    const autoSearch = roomSearchForm.hasAttribute('data-auto-search');
    const serverNow = Number(roomSearchForm.dataset.serverNow) || Date.now();
    const clockStarted = performance.now();


    /* =========================
       FORMAT DATE YYYY-MM-DD
    ========================= */

    function formatDate(date) {

        const year = date.getFullYear();

        const month = String(
            date.getMonth() + 1
        ).padStart(2, "0");

        const day = String(
            date.getDate()
        ).padStart(2, "0");

        return `${year}-${month}-${day}`;

    }


    /* =========================
       CỘNG THÊM NGÀY
    ========================= */

    function addDays(dateString, days) {

        const date = new Date(
            dateString + "T00:00:00"
        );

        if (Number.isNaN(date.getTime())) {
            return "";
        }

        date.setDate(
            date.getDate() + days
        );

        return formatDate(date);

    }


    /* =========================
       MỞ LỊCH KHI CLICK
    ========================= */

    function enableFullDateClick(input) {

        input.addEventListener("click", function () {
            updateDateLimits();

            if (typeof input.showPicker === "function") {

                try {
                    input.showPicker();
                } catch (error) {
                    // Trình duyệt sử dụng lịch mặc định
                }

            }

        });

    }

    enableFullDateClick(checkIn);
    enableFullDateClick(checkOut);


    /* =========================
       LẤY NGÀY HÔM NAY
    ========================= */

    function getToday() {
        const parts = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Ho_Chi_Minh', year: 'numeric', month: '2-digit', day: '2-digit',
            hour: '2-digit', hourCycle: 'h23'
        }).formatToParts(new Date(serverNow + performance.now() - clockStarted));
        const values = Object.fromEntries(parts.map(part => [part.type, part.value]));
        const date = `${values.year}-${values.month}-${values.day}`;
        return Number(values.hour) >= 12 ? addDays(date, 1) : date;
    }


    /* =========================
       CẬP NHẬT GIỚI HẠN NGÀY
    ========================= */

    function updateDateLimits() {

        const today = getToday();

        // Không chọn ngày nhận trong quá khứ
        checkIn.min = today;

        // Ngày nhận đang chọn đã qua
        if (checkIn.value && checkIn.value < today) {
            checkIn.value = "";
        }

        // Ngày trả tối thiểu
        const minimumCheckOut = checkIn.value
            ? addDays(checkIn.value, 1)
            : addDays(today, 1);

        checkOut.min = minimumCheckOut;

        // Điều chỉnh ngày trả nếu đã có giá trị sai
        if (
            checkOut.value &&
            checkOut.value < minimumCheckOut
        ) {
            checkOut.value = minimumCheckOut;
        }

    }


    /* =========================
       KHI CHỌN NGÀY NHẬN PHÒNG
    ========================= */

    checkIn.addEventListener("change", function () {

        updateDateLimits();

        if (autoSearch || !checkIn.value) {
            return;
        }

        const minimumCheckOut =
            addDays(checkIn.value, 1);

        // Tự chọn ngày trả nếu đang bỏ trống
        if (!checkOut.value) {
            checkOut.value = minimumCheckOut;
        }

    });


    /* =========================
       KHI CHỌN NGÀY TRẢ PHÒNG
    ========================= */

    checkOut.addEventListener("change", function () {

        updateDateLimits();

    });


    /* =========================
       ĐỒNG BỘ LOẠI PHÒNG
    ========================= */

    function normalizeRoomSize(value) {

        const normalized =
            String(value || "").trim().toLowerCase();

        if (normalized === "small") {
            return "Small";
        }

        if (normalized === "large") {
            return "Large";
        }

        return "";

    }


    /* =========================
       KIỂM TRA FORM TRƯỚC KHI GỬI
    ========================= */

    roomSearchForm.addEventListener("submit", function (event) {

        updateDateLimits();

        if (autoSearch) return;

        const today = getToday();

        // Kiểm tra ngày nhận
        if (!checkIn.value || checkIn.value < today) {

            event.preventDefault();

            alert("Vui lòng chọn ngày nhận phòng hợp lệ.");

            checkIn.focus();

            return;
        }

        // Kiểm tra ngày trả
        if (
            !checkOut.value ||
            checkOut.value <= checkIn.value
        ) {

            event.preventDefault();

            alert("Ngày trả phòng phải sau ngày nhận phòng.");

            checkOut.focus();

            return;
        }

        // Kiểm tra loại phòng
        if (roomSize) {

            const selectedSize =
                normalizeRoomSize(roomSize.value);

            if (!selectedSize) {

                event.preventDefault();

                alert("Vui lòng chọn loại phòng.");

                roomSize.focus();

                return;
            }

            /*
                Giữ đúng value hiện có trong select.

                room-search.php sử dụng:
                Small / Large
            */

            roomSize.value = selectedSize;
        }

        /*
            Không cần tự cập nhật URL tại đây.

            Form GET sẽ gửi về rooms.php.

            Room-filter.js chịu trách nhiệm
            giữ các điều kiện lọc:
            floor, balcony, discount.
        */

    });


    /* =========================
       KHỞI TẠO KHI TẢI TRANG
    ========================= */

    updateDateLimits();
    setInterval(updateDateLimits, 30000);

});

/* Province suggestions, sourced from rooms.Address. */
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('provinceSearch');
    const list = document.getElementById('provinceSuggestions');
    const data = document.getElementById('provinceSearchData');
    const status = document.getElementById('provinceSearchStatus');
    if (!input || !list || !data) return;

    const provinces = JSON.parse(data.textContent);
    let options = [];
    let activeIndex = -1;

    function normalize(value) {
        return value.trim().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/đ/gi, 'd').toLowerCase().replace(/^(tinh|thanh pho|tp\.?)[\s]+/, '');
    }

    function close() {
        list.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        activeIndex = -1;
    }

    function choose(value) {
        input.value = value;
        input.setCustomValidity('');
        close();
        status.textContent = '';
        input.dispatchEvent(new Event('change', {bubbles: true}));
    }

    function render() {
        const query = normalize(input.value);
        options = provinces.filter(value => normalize(value).startsWith(query));
        if (!query) {
            options = [...provinces];
            for (let i = options.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [options[i], options[j]] = [options[j], options[i]];
            }
            options = options.slice(0, 5);
        }
        list.replaceChildren();
        activeIndex = -1;
        input.removeAttribute('aria-activedescendant');
        options.forEach((value, index) => {
            const option = document.createElement('div');
            option.id = `province-option-${index}`;
            option.className = 'province-option';
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', 'false');
            option.textContent = value;
            option.addEventListener('mousedown', event => event.preventDefault());
            option.addEventListener('click', () => choose(value));
            list.appendChild(option);
        });
        list.hidden = options.length === 0;
        input.setAttribute('aria-expanded', String(options.length > 0));
        if (provinces.length > 0) {
            status.textContent = options.length ? '' : 'Không tìm thấy tỉnh phù hợp.';
        } else if (!status.textContent.trim()) {
            status.textContent = 'Chưa có tỉnh có phòng trong dữ liệu.';
        }
    }

    input.addEventListener('focus', render);
    input.addEventListener('input', () => { input.setCustomValidity(''); render(); });
    input.addEventListener('blur', () => {
        const match = provinces.find(value => normalize(value) === normalize(input.value));
        if (match) input.value = match;
        close();
    });
    input.addEventListener('keydown', event => {
        if (event.key === 'Escape') { close(); return; }
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            if (list.hidden) render();
            if (!options.length) return;
            activeIndex = (activeIndex + (event.key === 'ArrowDown' ? 1 : -1) + options.length) % options.length;
            [...list.children].forEach((option, index) => {
                option.setAttribute('aria-selected', String(index === activeIndex));
            });
            const active = list.children[activeIndex];
            input.setAttribute('aria-activedescendant', active.id);
            active.scrollIntoView({block: 'nearest'});
        } else if (event.key === 'Enter' && !list.hidden && activeIndex >= 0) {
            event.preventDefault();
            choose(options[activeIndex]);
        } else if (event.key === 'Enter' && input.form.hasAttribute('data-auto-search')) {
            event.preventDefault();
            input.form.requestSubmit();
        }
    });
    input.form.addEventListener('submit', event => {
        const match = provinces.find(value => normalize(value) === normalize(input.value));
        if (!match) {
            event.preventDefault();
            input.setCustomValidity('Vui lòng chọn một tỉnh trong danh sách gợi ý.');
            input.reportValidity();
            return;
        }
        input.value = match;
    });
});
