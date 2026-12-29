/**
 * Authentication page enhancements:
 * - Password visibility toggle
 * - Single-submit loading guard (form still submits normally when JS is disabled)
 */
document.addEventListener('DOMContentLoaded', () => {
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
            toggleButton.setAttribute('aria-label', isHidden ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');

            const icon = toggleButton.querySelector('i');
            if (icon) {
                icon.classList.toggle('ti-eye', !isHidden);
                icon.classList.toggle('ti-eye-off', isHidden);
            }
        });
    });

    const loginForm = document.getElementById('login-form');
    const submitButton = document.getElementById('login-submit-btn');

    if (loginForm instanceof HTMLFormElement && submitButton instanceof HTMLButtonElement) {
        let isSubmitting = false;

        loginForm.addEventListener('submit', (event) => {
            if (isSubmitting) {
                event.preventDefault();
                return;
            }

            isSubmitting = true;
            submitButton.disabled = true;

            const loadingText = submitButton.getAttribute('data-loading-text') || 'Đang xử lý...';
            submitButton.innerHTML = `<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>${loadingText}`;
        });
    }
});
