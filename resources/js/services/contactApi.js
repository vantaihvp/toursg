import http, { ensureCsrfCookie } from './http';

/**
 * Contact form (public send) + CMS inbox (guarded).
 */
export default {
    async send(payload) {
        await ensureCsrfCookie();
        const { data } = await http.post('/api/contacts', payload);
        return data.data;
    },
    async list(params = {}) {
        const { data } = await http.get('/api/contacts', { params });
        return data;
    },
    async get(id) {
        const { data } = await http.get(`/api/contacts/${id}`);
        return data.data;
    },
    async setRead(id, isRead) {
        await ensureCsrfCookie();
        const { data } = await http.patch(`/api/contacts/${id}`, { is_read: isRead });
        return data.data;
    },
    async remove(id) {
        await ensureCsrfCookie();
        await http.delete(`/api/contacts/${id}`);
    },
};
