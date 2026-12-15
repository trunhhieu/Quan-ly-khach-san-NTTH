(() => {
    const dialog = document.getElementById('bookingReviewDialog');
    if (!dialog) return;
    const form = document.getElementById('bookingReviewForm');
    const save = document.getElementById('bookingReviewSave');
    const remove = document.getElementById('bookingReviewDelete');
    const close = document.getElementById('bookingReviewClose');
    const error = document.getElementById('bookingReviewError');
    const prompt = document.getElementById('bookingReviewDeletePrompt');
    const comment = document.getElementById('bookingReviewComment');
    const stars = [...form.querySelectorAll('input[name="rating"]')];
    let trigger = null, busy = false, hasReview = false, loaded = false;

    function ratingChanged() {
        const selected = Number(stars.find(star => star.checked)?.value || 0);
        stars.forEach(star => star.closest('label').classList.toggle('is-selected', Number(star.value) <= selected));
        document.getElementById('bookingRatingLabel').textContent = selected ? `${selected} / 5 sao` : 'Chưa chọn số sao';
    }
    stars.forEach(star => star.addEventListener('change', ratingChanged));
    function setBusy(value) {
        busy = value;
        form.setAttribute('aria-busy', String(value));
        [save, remove, close, document.getElementById('bookingReviewConfirmDelete'), document.getElementById('bookingReviewKeep'), ...stars].forEach(el => el.disabled = value);
        save.disabled = value || !loaded;
        comment.readOnly = value;
        save.textContent = value ? 'Đang xử lý…' : hasReview ? 'Lưu thay đổi' : 'Gửi đánh giá';
    }
    async function send(action, rating = null) {
        const body = new FormData(form);
        body.set('action', action);
        if (action === 'save') body.set('rating', rating);
        const response = await fetch(form.action, { method: 'POST', body, credentials: 'same-origin', cache: 'no-store' });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || 'Không thể xử lý đánh giá.');
        return result;
    }
    function showError(failure) {
        error.textContent = failure instanceof SyntaxError ? 'Máy chủ chưa thể trả dữ liệu. Vui lòng thử lại.' : failure.message;
    }
    document.querySelectorAll('[data-booking-review]').forEach(button => button.addEventListener('click', async () => {
        if (busy || dialog.open) return;
        trigger = button;
        form.reset();
        hasReview = false;
        loaded = false;
        error.textContent = '';
        prompt.hidden = true;
        remove.hidden = true;
        document.getElementById('bookingReviewId').value = button.dataset.bookingReview;
        document.getElementById('bookingReviewTitle').textContent = `Đánh giá phòng ${button.dataset.reviewRoom}`;
        ratingChanged();
        dialog.showModal();
        setBusy(true);
        try {
            const url = new URL(form.action);
            url.searchParams.set('booking_id', button.dataset.bookingReview);
            const response = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'Không thể tải đánh giá.');
            hasReview = Boolean(result.review);
            loaded = true;
            if (result.review) {
                stars.forEach(star => star.checked = Number(star.value) === result.review.rating);
                comment.value = result.review.comment;
            }
            remove.hidden = !hasReview;
            ratingChanged();
        } catch (failure) {
            showError(failure);
        } finally {
            setBusy(false);
        }
    }));
    close.addEventListener('click', () => dialog.close());
    dialog.addEventListener('cancel', event => { if (busy) event.preventDefault(); });
    dialog.addEventListener('close', () => { form.reset(); prompt.hidden = true; error.textContent = ''; });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy || !loaded || !form.reportValidity()) return;
        error.textContent = '';
        const selected = stars.find(star => star.checked)?.value;
        setBusy(true);
        try {
            await send('save', selected);
            trigger.textContent = 'Xem lại đánh giá';
            hasReview = true;
            dialog.close();
        } catch (failure) { showError(failure); }
        finally { setBusy(false); }
    });
    remove.addEventListener('click', () => { prompt.hidden = false; document.getElementById('bookingReviewKeep').focus(); });
    document.getElementById('bookingReviewKeep').addEventListener('click', () => prompt.hidden = true);
    document.getElementById('bookingReviewConfirmDelete').addEventListener('click', async () => {
        if (busy) return;
        error.textContent = '';
        setBusy(true);
        try {
            await send('delete');
            trigger.textContent = 'Đánh giá';
            hasReview = false;
            dialog.close();
        } catch (failure) { showError(failure); }
        finally { setBusy(false); }
    });
})();
