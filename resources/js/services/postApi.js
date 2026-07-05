import http, { ensureCsrfCookie } from './http';

/**
 * Blog post API gateway (mirrors PostController).
 */
export default {
    async list(params = {}) {
        const { data } = await http.get('/api/posts', { params });
        return data;
    },
    async get(id) {
        const { data } = await http.get(`/api/posts/${id}`);
        return data.data;
    },
    async getBySlug(slug) {
        const { data } = await http.get(`/api/posts/slug/${slug}`);
        return data.data;
    },
    async create(payload) {
        await ensureCsrfCookie();
        const { data } = await http.post('/api/posts', payload);
        return data.data;
    },
    async update(id, payload) {
        await ensureCsrfCookie();
        const { data } = await http.put(`/api/posts/${id}`, payload);
        return data.data;
    },
    async remove(id) {
        await ensureCsrfCookie();
        await http.delete(`/api/posts/${id}`);
    },
    async uploadImage(id, file) {
        await ensureCsrfCookie();
        const form = new FormData();
        form.append('file', file);
        const { data } = await http.post(`/api/posts/${id}/image`, form);
        return data.data;
    },
    async deleteImage(id) {
        await ensureCsrfCookie();
        await http.delete(`/api/posts/${id}/image`);
    },
};
