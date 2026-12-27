import http, { ensureCsrfCookie } from './http';

/**
 * CMS user management (admin only).
 */
export default {
    async list(params = {}) {
        const { data } = await http.get('/api/users', { params });
        return data;
    },
    async create(payload) {
        await ensureCsrfCookie();
        const { data } = await http.post('/api/users', payload);
        return data.data;
    },
    async update(id, payload) {
        await ensureCsrfCookie();
        const { data } = await http.put(`/api/users/${id}`, payload);
        return data.data;
    },
    async remove(id) {
        await ensureCsrfCookie();
        await http.delete(`/api/users/${id}`);
    },
};
