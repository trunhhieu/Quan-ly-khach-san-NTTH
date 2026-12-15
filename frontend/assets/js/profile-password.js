(() => {
    const dialog = document.getElementById('profilePasswordDialog');
    if (!dialog) return;
    const form = document.getElementById('profilePasswordForm');
    const current = document.getElementById('profileCurrentPassword');
    const next = document.getElementById('profileNewPassword');
    const error = document.getElementById('profilePasswordError');
    const close = document.getElementById('profilePasswordClose');
    const confirm = document.getElementById('profilePasswordConfirm');
    let busy = false;

    document.getElementById('profilePasswordChange').addEventListener('click', () => {
        form.reset();
        error.textContent = '';
        dialog.showModal();
        current.focus();
    });
    close.addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        form.reset();
        error.textContent = '';
    });
    dialog.addEventListener('cancel', event => {
        if (busy) event.preventDefault();
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy || !form.reportValidity()) return;
        const data = new FormData(form);
        busy = true;
        confirm.disabled = close.disabled = true;
        current.readOnly = next.readOnly = true;
        confirm.textContent = 'Đang xác nhận…';
        error.textContent = '';
        form.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(form.action, {
                method: 'POST', body: data, credentials: 'same-origin'
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Chưa thể lưu mật khẩu. Vui lòng thử lại.');
            }
            dialog.close();
        } catch (failure) {
            error.textContent = failure instanceof SyntaxError
                ? 'Máy chủ chưa thể xử lý yêu cầu. Vui lòng thử lại.' : failure.message;
        } finally {
            busy = false;
            confirm.disabled = close.disabled = false;
            current.readOnly = next.readOnly = false;
            confirm.textContent = 'Xác nhận';
            form.removeAttribute('aria-busy');
        }
    });
})();
