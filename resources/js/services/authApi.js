import http, { ensureCsrfCookie } from './http';

/**
 * Auth API gateway — the only module that knows the auth endpoint shapes.
 * Stores/components depend on this, not on axios directly.
 */
export default {
    async register(payload) {
        await ensureCsrfCookie();
        const { data } = await http.post('/api/auth/register', payload);
        return data.data;
    },

    async login(credentials) {
        await ensureCsrfCookie();
        const { data } = await http.post('/api/auth/login', credentials);
        return data.data;
    },

    async logout() {
        await http.post('/api/auth/logout');
    },

    async me() {
        const { data } = await http.get('/api/auth/me');
        return data.data;
    },

    async updateProfile(payload) {
        await ensureCsrfCookie();
        const { data } = await http.patch('/api/auth/profile', payload);
        return data.data;
    },
};
