/**
 * Tiện ích tương tác cho trang Đăng nhập và Đổi mật khẩu:
 * - Chuyển đổi trạng thái ẩn/hiện mật khẩu độc lập cho từng ô nhập
 * - Chống gửi biểu mẫu trùng lặp (single-submit) và hiển thị trạng thái đang xử lý
 */
document.addEventListener('DOMContentLoaded', () => {
    // Chuyển đổi trạng thái ẩn/hiện mật khẩu theo thuộc tính data-password-toggle.
    document.querySelectorAll('[data-password-toggle]').forEach((toggleButton) => {
        toggleButton.addEventListener('click', () => {
            const targetId = toggleButton.getAttribute('data-password-toggle');
            const passwordInput = targetId ? document.getElementById(targetId) : null;

            if (!(passwordInput instanceof HTMLInputElement)) {
                return;
            }

            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            toggleButton.setAttribute('aria-pressed', isHidden ? 'true' : 'false');

            const currentLabel = toggleButton.getAttribute('aria-label') || '';
            if (isHidden) {
                toggleButton.setAttribute('aria-label', currentLabel.replace(/^Hiện/, 'Ẩn') || 'Ẩn mật khẩu');
            } else {
                toggleButton.setAttribute('aria-label', currentLabel.replace(/^Ẩn/, 'Hiện') || 'Hiện mật khẩu');
            }

            const icon = toggleButton.querySelector('i');
            if (icon) {
                icon.classList.toggle('ti-eye', !isHidden);
                icon.classList.toggle('ti-eye-off', isHidden);
            }
        });
    });

    document.querySelectorAll('form[data-single-submit]').forEach((form) => {
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const submitButton = form.querySelector('[data-submit-btn], button[type="submit"]');
        if (!(submitButton instanceof HTMLButtonElement)) {
            return;
        }

        let isSubmitting = false;

        form.addEventListener('submit', (event) => {
            if (isSubmitting) {
                event.preventDefault();
                return;
            }

            isSubmitting = true;
            submitButton.disabled = true;

            const loadingText = submitButton.getAttribute('data-loading-text') || 'Đang xử lý...';
            submitButton.innerHTML = `<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>${loadingText}`;
        });
    });
});
