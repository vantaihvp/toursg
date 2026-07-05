import http, { ensureCsrfCookie } from './http';

/**
 * Settings API gateway (admin only) + public subset.
 */
export default {
    async get() {
        const { data } = await http.get('/api/settings');
        return data;
    },
    async update(payload) {
        await ensureCsrfCookie();
        const { data } = await http.put('/api/settings', payload);
        return data;
    },
    async testEmail(to) {
        await ensureCsrfCookie();
        const { data } = await http.post('/api/settings/test-email', { to });
        return data;
    },
    async publicSettings() {
        const { data } = await http.get('/api/settings/public');
        return data;
    },
};
