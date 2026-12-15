
/* =========================================
   ROOM DETAIL SERVICES - NTTH HOTEL
   TÍNH TIỀN DỊCH VỤ VÀ TỔNG TIỀN
========================================= */

document.addEventListener("DOMContentLoaded", function () {

    /* =========================
       LẤY THÀNH PHẦN HTML
    ========================= */

    const priceSection =
        document.getElementById("roomPriceSection");

    const serviceCheckboxes =
        document.querySelectorAll(
            ".room-service-checkbox"
        );

    const guestSelect =
        document.getElementById("serviceGuestCount");

    const serviceTotalDisplay =
        document.getElementById("serviceTotalDisplay");

    const roomServicePrice =
        document.getElementById("roomServicePrice");

    const roomGrandTotal =
        document.getElementById("roomGrandTotal");

    const roomOnlyTotal =
        document.getElementById("roomOnlyTotal");


    /* =========================
       KIỂM TRA THÀNH PHẦN
    ========================= */

    if (!priceSection) {

        console.error(
            "Không tìm thấy #roomPriceSection"
        );

        return;
    }


    /* =========================
       LẤY THÔNG TIN PHÒNG
    ========================= */

    const roomPrice = Math.max(
        0,
        Number(priceSection.dataset.roomPrice) || 0
    );

    let numberOfNights = Math.max(
        0,
        Number(priceSection.dataset.nights) || 0
    );

    const checkIn = document.getElementById("checkIn");
    const checkOut = document.getElementById("checkOut");
    const paymentButton = document.getElementById("roomPaymentButton");
    const nightCount = document.getElementById("roomNightCount");
    const paymentDialog = document.getElementById("roomPaymentDialog");
    const paymentForm = document.getElementById("roomPaymentForm");
    const paymentTerms = document.getElementById("roomPaymentTerms");
    const paymentConfirm = document.getElementById("roomPaymentConfirm");
    const paymentTotal = document.getElementById("roomPaymentTotal");
    const isTierDetail = priceSection.hasAttribute("data-tier-detail");
    const quotedCheckIn = checkIn?.value;
    const quotedCheckOut = checkOut?.value;

    document.getElementById("roomPaymentClose")?.addEventListener("click", function () {
        paymentDialog.close();
    });
    paymentTerms?.addEventListener("change", function () {
        paymentConfirm.disabled = !paymentTerms.checked;
    });

    paymentButton?.addEventListener("click", function () {
        if (paymentButton.dataset.loggedIn !== "1") {
            document.getElementById("openLoginModal")?.click();
            return;
        }
        updateStayDates();
        if (paymentButton.hidden || hasBookingConflict() || !paymentDialog) {
            return;
        }
        paymentForm.reset();
        paymentConfirm.disabled = true;
        paymentTotal.textContent = formatMoney(Math.round(roomPrice * numberOfNights + calculateServiceTotal()));
        paymentDialog.showModal();
    });

    paymentForm?.addEventListener("submit", function (event) {
        event.preventDefault();
        if (paymentButton?.dataset.loggedIn !== "1") {
            paymentDialog?.close();
            document.getElementById("openLoginModal")?.click();
            return;
        }
        if (!paymentForm.reportValidity() || !paymentTerms.checked || paymentConfirm.disabled) return;
        updateStayDates();
        if (paymentButton.hidden || hasBookingConflict()) {
            paymentDialog.close();
            return;
        }

        const currentParams = new URLSearchParams(window.location.search);
        const bookingUrl = window.HotelApp?.url("booking.html") ?? new URL("booking.html", window.location.href);
        bookingUrl.searchParams.set("id", paymentButton.dataset.bookingRoomId);
        bookingUrl.searchParams.set("check_in", checkIn.value);
        bookingUrl.searchParams.set("check_out", checkOut.value);

        for (const name of ["tier", "province", "address", "room_size", "floor", "balcony", "discount", "sort"]) {
            if (currentParams.has(name)) bookingUrl.searchParams.set(name, currentParams.get(name));
        }

        if (guestSelect) {
            bookingUrl.searchParams.set("service_guests", guestSelect.value);
        }
        serviceCheckboxes.forEach(function (checkbox) {
            if (checkbox.checked) {
                bookingUrl.searchParams.append("selected_services[]", checkbox.value);
            }
        });

        bookingUrl.searchParams.set("payment_method", document.getElementById("roomPaymentMethod").value);
        bookingUrl.searchParams.set("terms_accepted", "1");
        paymentConfirm.disabled = true;
        window.location.assign(bookingUrl);
    });

    function hasBookingConflict() {
        if (isTierDetail && paymentButton?.dataset.bookingConflict === "1") return true;
        if (typeof window.hotelRoomStayIsBlocked === 'function') {
            return Boolean(checkIn?.value && checkOut?.value && window.hotelRoomStayIsBlocked());
        }
        return paymentButton?.dataset.bookingConflict === "1" &&
            checkIn?.value === paymentButton.dataset.bookingCheckIn &&
            checkOut?.value === paymentButton.dataset.bookingCheckOut;
    }

    function updateStayDates() {
        if (isTierDetail && (checkIn.value !== quotedCheckIn || checkOut.value !== quotedCheckOut)) {
            if (paymentButton) paymentButton.hidden = true;
            const url = new URL(window.location.href);
            for (const field of [checkIn, checkOut]) {
                if (field.value) url.searchParams.set(field.name, field.value);
                else url.searchParams.delete(field.name);
            }
            url.searchParams.delete("review_page");
            url.searchParams.delete("selected_services[]");
            for (const checkbox of serviceCheckboxes) {
                if (checkbox.checked) url.searchParams.append("selected_services[]", checkbox.value);
            }
            if (guestSelect) url.searchParams.set("service_guests", guestSelect.value);
            window.location.replace(url);
            return;
        }
        numberOfNights = 0;

        if (checkIn && checkOut) {
            const start = Date.parse(checkIn.value + "T00:00:00Z");
            const end = Date.parse(checkOut.value + "T00:00:00Z");

            if (
                Number.isFinite(start) && Number.isFinite(end) &&
                checkIn.value >= checkIn.min && end > start
            ) {
                // UTC avoids daylight-saving changes when counting nights.
                numberOfNights = (end - start) / 86400000;
            }
        }

        priceSection.dataset.nights = numberOfNights;

        if (nightCount) {
            nightCount.textContent = `${numberOfNights} đêm`;
        }

        priceSection.querySelectorAll(
            ".room-detail-date-error, .room-detail-date-notice"
        ).forEach(function (notice) {
            notice.hidden = numberOfNights > 0;
        });

        updateTotalPrice();
    }


    /* =========================
       ĐỊNH DẠNG TIỀN VIỆT NAM
    ========================= */

    function formatMoney(amount) {

        return new Intl.NumberFormat("vi-VN", {
            maximumFractionDigits: 0
        }).format(amount) + "đ";

    }


    /* =========================
       TÍNH TIỀN DỊCH VỤ
    ========================= */

    function calculateServiceTotal() {

        let dailyServicePrice = 0;

        // Lấy giá các dịch vụ được chọn
        serviceCheckboxes.forEach(function (checkbox) {

            if (checkbox.checked) {

                const servicePrice = Math.max(
                    0,
                    Number(checkbox.dataset.price) || 0
                );

                dailyServicePrice += servicePrice;

            }

        });


        /* =========================
           SỐ NGƯỜI SỬ DỤNG
        ========================= */

        const guestCount = guestSelect
            ? Math.max(1, Number(guestSelect.value) || 1)
            : 1;


        /* =========================
           TỔNG TIỀN DỊCH VỤ
        ========================= */

        const serviceTotal =
            dailyServicePrice *
            guestCount *
            numberOfNights;

        return serviceTotal;

    }


    /* =========================
       CẬP NHẬT TỔNG TIỀN
    ========================= */

    function updateTotalPrice() {

        // Tiền phòng
        const totalRoomPrice =
            roomPrice * numberOfNights;

        // Tiền dịch vụ
        const totalServicePrice =
            calculateServiceTotal();

        // Tổng tiền chuyến đi
        const grandTotal =
            totalRoomPrice + totalServicePrice;
        const showQuote = numberOfNights > 0 && (!isTierDetail || !hasBookingConflict());


        /* =========================
           TỔNG DỊCH VỤ
        ========================= */

        if (serviceTotalDisplay) {

            serviceTotalDisplay.textContent =
                showQuote
                    ? formatMoney(totalServicePrice)
                    : "Chưa chọn ngày lưu trú";

        }


        /* =========================
           TỔNG TIỀN PHÒNG
        ========================= */

        if (roomOnlyTotal) {

            roomOnlyTotal.textContent =
                showQuote
                    ? formatMoney(totalRoomPrice)
                    : "—";

        }


        /* =========================
           TIỀN DỊCH VỤ TRONG BẢNG GIÁ
        ========================= */

        if (roomServicePrice) {

            roomServicePrice.textContent =
                showQuote
                    ? formatMoney(totalServicePrice)
                    : "—";

        }


        /* =========================
           TỔNG TIỀN CUỐI CÙNG
        ========================= */

        if (paymentButton) {
            paymentButton.hidden = !(
                roomGrandTotal &&
                !hasBookingConflict() &&
                numberOfNights > 0 &&
                Number.isFinite(grandTotal) &&
                grandTotal > 0
            );
        }
        const conflictNotice = document.getElementById("roomBookingConflict");
        if (conflictNotice) conflictNotice.hidden = !hasBookingConflict();

        if (roomGrandTotal) {

            roomGrandTotal.textContent =
                showQuote
                    ? formatMoney(grandTotal)
                    : "—";

        }

    }


    /* =========================
       SỰ KIỆN CHỌN DỊCH VỤ
    ========================= */

    serviceCheckboxes.forEach(function (checkbox) {

        checkbox.addEventListener(
            "change",
            updateTotalPrice
        );

    });


    /* =========================
       SỰ KIỆN THAY ĐỔI SỐ NGƯỜI
    ========================= */

    if (guestSelect) {

        guestSelect.addEventListener(
            "change",
            updateTotalPrice
        );

    }


    /* =========================
       TÍNH TIỀN KHI TẢI TRANG
    ========================= */

    [checkIn, checkOut].forEach(function (input) {
        if (input) {
            input.addEventListener("input", updateStayDates);
            input.addEventListener("change", updateStayDates);
        }
    });

    updateStayDates();

});
