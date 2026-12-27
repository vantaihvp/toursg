import http, { ensureCsrfCookie } from './http';

/**
 * Booking API gateway. Public create + CMS management.
 */
export default {
    async create(payload) {
        await ensureCsrfCookie();
        const { data } = await http.post('/api/bookings', payload);
        return data.data;
    },
    async list(params = {}) {
        const { data } = await http.get('/api/bookings', { params });
        return data;
    },
    async get(id) {
        const { data } = await http.get(`/api/bookings/${id}`);
        return data.data;
    },
    async getByReference(reference) {
        const { data } = await http.get(`/api/bookings/ref/${reference}`);
        return data.data;
    },
    async updateStatus(id, status) {
        await ensureCsrfCookie();
        const { data } = await http.patch(`/api/bookings/${id}`, { status });
        return data.data;
    },
    async remove(id) {
        await ensureCsrfCookie();
        await http.delete(`/api/bookings/${id}`);
    },
};
