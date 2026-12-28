import axios from 'axios';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const readCsrfToken = () => {
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');

    return csrfMeta instanceof HTMLMetaElement ? csrfMeta.content.trim() : '';
};

const stripCsrfHeader = (headers) => {
    if (!headers) {
        return;
    }

    if (typeof headers.delete === 'function') {
        headers.delete('X-CSRF-TOKEN');
    } else {
        delete headers['X-CSRF-TOKEN'];
    }
};

const setCsrfHeader = (headers, token) => {
    if (typeof headers.set === 'function') {
        headers.set('X-CSRF-TOKEN', token);
    } else {
        headers['X-CSRF-TOKEN'] = token;
    }
};

/**
 * Resolve the effective request URL (including config.baseURL / defaults.baseURL)
 * and check whether it matches the current window origin.
 */
export const isSameOriginRequest = (config, currentOrigin = window.location.origin) => {
    try {
        const effectiveBaseUrl = config.baseURL ?? window.axios.defaults.baseURL;
        const effectiveUri = axios.getUri({
            baseURL: effectiveBaseUrl,
            url: config.url ?? '',
        });
        const targetUrl = new URL(effectiveUri || '', currentOrigin);

        return targetUrl.origin === currentOrigin;
    } catch {
        return false;
    }
};

// Attach X-CSRF-TOKEN strictly on same-origin requests and strip it on cross-origin requests.
window.axios.interceptors.request.use((config) => {
    const csrfToken = readCsrfToken();

    if (!csrfToken) {
        return config;
    }

    if (isSameOriginRequest(config)) {
        config.headers = config.headers ?? {};
        setCsrfHeader(config.headers, csrfToken);
    } else {
        stripCsrfHeader(config.headers);
    }

    return config;
});
