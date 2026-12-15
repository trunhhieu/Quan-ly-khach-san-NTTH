(() => {
    const dialog = document.getElementById('cancelBookingDialog');
    if (!dialog) return;
    const form = document.getElementById('cancelBookingForm');
    const confirm = document.getElementById('cancelBookingConfirm');
    const back = document.getElementById('cancelBookingBack');
    const close = document.getElementById('cancelBookingClose');
    let busy = false;
    document.querySelectorAll('[data-cancel-booking]').forEach(button => {
        button.addEventListener('click', () => {
            document.getElementById('cancelBookingId').value = button.dataset.cancelBooking;
            document.getElementById('cancelBookingDescription').textContent =
                `Bạn có chắc muốn hủy đơn #${button.dataset.cancelBooking} của phòng ${button.dataset.roomNumber}?`;
            dialog.showModal();
            back.focus();
        });
    });
    [close, back].forEach(button => button.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('cancel', event => {
        if (busy) event.preventDefault();
    });
    form.addEventListener('submit', event => {
        if (busy) { event.preventDefault(); return; }
        busy = true;
        confirm.disabled = back.disabled = close.disabled = true;
        confirm.textContent = 'Đang hủy…';
    });
})();
