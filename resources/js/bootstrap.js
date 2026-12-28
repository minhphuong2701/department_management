import axios from 'axios';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const csrfMeta = document.querySelector('meta[name="csrf-token"]');
const csrfToken = csrfMeta instanceof HTMLMetaElement ? csrfMeta.content : '';

// Attach X-CSRF-TOKEN strictly on same-origin requests (never leak CSRF token to external domains).
window.axios.interceptors.request.use((config) => {
    if (!csrfToken) {
        return config;
    }

    try {
        const targetUrl = new URL(config.url ?? '', window.location.origin);
        if (targetUrl.origin === window.location.origin) {
            config.headers = config.headers ?? {};
            config.headers['X-CSRF-TOKEN'] = csrfToken;
        }
    } catch {
        // Ignore malformed URLs without attaching token.
    }

    return config;
});
