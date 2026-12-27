import http, { ensureCsrfCookie } from './http';

/**
 * Moments API gateway (home-page scrapbook gallery, mirrors MomentController).
 * Create/update send multipart because a moment carries an image file.
 */
export default {
    async list(params = {}) {
        const { data } = await http.get('/api/moments', { params });
        return data;
    },
    async create({ file, caption, sort_order, is_active }) {
        await ensureCsrfCookie();
        const form = new FormData();
        form.append('file', file);
        if (caption != null) form.append('caption', caption);
        form.append('sort_order', sort_order ?? 0);
        form.append('is_active', is_active ? 1 : 0);
        const { data } = await http.post('/api/moments', form);
        return data.data;
    },
    async update(id, { file, caption, sort_order, is_active }) {
        await ensureCsrfCookie();
        // Method spoofing: PHP only parses multipart on POST.
        const form = new FormData();
        form.append('_method', 'PUT');
        if (file) form.append('file', file);
        if (caption != null) form.append('caption', caption);
        if (sort_order != null) form.append('sort_order', sort_order);
        form.append('is_active', is_active ? 1 : 0);
        const { data } = await http.post(`/api/moments/${id}`, form);
        return data.data;
    },
    async remove(id) {
        await ensureCsrfCookie();
        await http.delete(`/api/moments/${id}`);
    },
};
