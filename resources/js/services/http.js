import axios from 'axios';

/**
 * Single axios instance for the whole SPA. Configured for Sanctum's
 * cookie/session auth: sends credentials + the XSRF-TOKEN cookie as a header.
 */
const http = axios.create({
    baseURL: '/',
    withCredentials: true,
    withXSRFToken: true,
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

let csrfReady = false;

/**
 * Ensure the CSRF cookie is set before the first state-changing request.
 * Cached so we only hit the endpoint once per page load.
 */
export async function ensureCsrfCookie() {
    if (csrfReady) return;
    await http.get('/sanctum/csrf-cookie');
    csrfReady = true;
}

export default http;
