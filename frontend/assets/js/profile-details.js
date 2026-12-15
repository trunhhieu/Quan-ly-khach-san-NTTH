(() => {
    const dialog = document.getElementById('profileEditDialog');
    if (!dialog) return;
    const form = document.getElementById('profileEditForm');
    const input = document.getElementById('profileEditValue');
    const field = document.getElementById('profileEditField');
    const error = document.getElementById('profileEditError');
    const confirm = document.getElementById('profileEditConfirm');
    const close = document.getElementById('profileEditClose');
    const otpSection = document.getElementById('profileEmailOtpSection');
    const otpInput = document.getElementById('profileEmailOtp');
    const notice = document.getElementById('profileEmailOtpNotice');
    const resend = document.getElementById('profileEmailOtpResend');
    const settings = {
        displayname: { label: 'Tên người dùng', type: 'text', max: 100, autocomplete: 'nickname' },
        email: { label: 'Email', type: 'email', max: 254, autocomplete: 'email' },
        phone: { label: 'Số điện thoại', type: 'tel', max: 32, autocomplete: 'tel' }
    };
    let pendingEmail = '';
    let resendAt = 0;
    let cooldownTimer;
    let busy = false;

    function updateResend() {
        const seconds = Math.max(0, Math.ceil((resendAt - Date.now()) / 1000));
        resend.disabled = busy || seconds > 0;
        resend.textContent = seconds > 0 ? `Gửi lại mã (${seconds}s)` : 'Gửi lại mã';
    }
    function resetOtp() {
        pendingEmail = '';
        otpSection.hidden = true;
        otpInput.disabled = true;
        otpInput.required = false;
        otpInput.value = '';
        notice.textContent = '';
        clearInterval(cooldownTimer);
    }
    document.querySelectorAll('[data-profile-edit]').forEach(button => {
        button.addEventListener('click', () => {
            const key = button.dataset.profileEdit;
            const config = settings[key];
            resetOtp();
            field.value = key;
            document.getElementById('profileEditTitle').textContent = `Thay đổi ${config.label.toLowerCase()}`;
            document.getElementById('profileEditLabel').textContent = `${config.label} mới`;
            input.type = config.type;
            input.maxLength = config.max;
            input.autocomplete = config.autocomplete;
            input.value = document.querySelector(`[data-profile-value="${key}"]`).dataset.value;
            error.textContent = '';
            dialog.showModal();
            input.focus();
            input.select();
        });
    });
    input.addEventListener('input', () => {
        if (pendingEmail && input.value.trim() !== pendingEmail) resetOtp();
        error.textContent = '';
    });
    close.addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', resetOtp);
    dialog.addEventListener('cancel', event => {
        if (busy) event.preventDefault();
    });
    resend.addEventListener('click', () => submit(true));
    form.addEventListener('submit', event => {
        event.preventDefault();
        submit(false);
    });

    async function submit(resending) {
        if (busy || (!resending && !form.reportValidity())) return;
        if (resending && (!input.reportValidity() || Date.now() < resendAt)) return;
        const key = field.value;
        const verifying = key === 'email' && pendingEmail === input.value.trim() && !resending;
        const sending = key === 'email' && !verifying;
        const data = new FormData(form);
        if (key === 'email') data.set('action', verifying ? 'verify-email-otp' : 'send-email-otp');
        error.textContent = '';
        busy = true;
        confirm.disabled = true;
        close.disabled = true;
        input.readOnly = true;
        confirm.textContent = sending ? 'Đang gửi mã…' : 'Đang xác nhận…';
        form.setAttribute('aria-busy', 'true');
        updateResend();
        try {
            const response = await fetch(form.action, {
                method: 'POST', body: data, credentials: 'same-origin'
            });
            const result = await response.json();
            if (result.retry_after) resendAt = Date.now() + result.retry_after * 1000;
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Chưa thể lưu thông tin. Vui lòng thử lại.');
            }
            if (result.requires_otp) {
                pendingEmail = input.value.trim();
                otpSection.hidden = false;
                otpInput.disabled = false;
                otpInput.required = true;
                otpInput.value = '';
                notice.textContent = `Mã xác thực đã được gửi đến ${pendingEmail}. Mã có hiệu lực trong 10 phút.`;
                clearInterval(cooldownTimer);
                cooldownTimer = setInterval(updateResend, 1000);
                otpInput.focus();
                return;
            }
            const value = document.querySelector(`[data-profile-value="${key}"]`);
            value.textContent = result.value;
            value.dataset.value = result.value;
            if (key === 'displayname') {
                document.querySelectorAll('.main-header .user-display-name').forEach(name => {
                    name.textContent = result.value;
                    name.title = result.value;
                });
            }
            dialog.close();
        } catch (failure) {
            error.textContent = failure instanceof SyntaxError
                ? 'Máy chủ chưa thể xử lý yêu cầu. Vui lòng thử lại.' : failure.message;
        } finally {
            busy = false;
            confirm.disabled = false;
            close.disabled = false;
            input.readOnly = false;
            confirm.textContent = 'Xác nhận';
            form.removeAttribute('aria-busy');
            updateResend();
        }
    }
})();
