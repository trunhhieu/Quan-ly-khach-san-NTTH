(() => {
    const form = document.getElementById('profileAvatarForm');
    if (!form) return;

    const input = document.getElementById('profileAvatarInput');
    const button = document.getElementById('profileAvatarChange');
    const avatar = document.getElementById('profileAvatar');
    const message = document.getElementById('profileAvatarMessage');

    function showMessage(text, isError = false) {
        message.textContent = text;
        message.classList.toggle('is-error', isError);
    }

    button.addEventListener('click', () => input.click());
    form.addEventListener('submit', event => event.preventDefault());
    input.addEventListener('change', async () => {
        const file = input.files[0];
        if (!file) return;
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 5 * 1024 * 1024) {
            showMessage('Vui lòng chọn ảnh JPG, PNG hoặc WebP tối đa 5 MB.', true);
            input.value = '';
            return;
        }

        button.disabled = true;
        button.textContent = 'Đang tải ảnh…';
        form.setAttribute('aria-busy', 'true');
        showMessage('');
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin'
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Không thể lưu ảnh đại diện.');
            }
            avatar.src = result.avatar;
            document.querySelectorAll('.main-header .avatar').forEach(image => {
                image.src = result.avatar;
            });
        } catch (error) {
            showMessage(error instanceof SyntaxError ? 'Máy chủ chưa thể xử lý ảnh. Vui lòng thử lại.' : error.message, true);
        } finally {
            button.disabled = false;
            button.textContent = 'Thay đổi';
            form.removeAttribute('aria-busy');
            input.value = '';
        }
    });
})();
