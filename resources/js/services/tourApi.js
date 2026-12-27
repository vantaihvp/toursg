import http, { ensureCsrfCookie } from './http';

/**
 * Tour API gateway. Mirrors the backend TourController + TourImageController.
 */
export default {
    async list(params = {}) {
        const { data } = await http.get('/api/tours', { params });
        return data; // { data: [...], links, meta }
    },

    async get(id) {
        const { data } = await http.get(`/api/tours/${id}`);
        return data.data;
    },

    async getBySlug(slug) {
        const { data } = await http.get(`/api/tours/slug/${slug}`);
        return data.data;
    },

    async create(payload) {
        await ensureCsrfCookie();
        const { data } = await http.post('/api/tours', payload);
        return data.data;
    },

    async update(id, payload) {
        await ensureCsrfCookie();
        const { data } = await http.put(`/api/tours/${id}`, payload);
        return data.data;
    },

    async remove(id) {
        await ensureCsrfCookie();
        await http.delete(`/api/tours/${id}`);
    },

    // ---- Media ----
    async uploadImage(tourId, file, { featured = false, caption = '', alt = '' } = {}) {
        await ensureCsrfCookie();
        const form = new FormData();
        form.append('file', file);
        if (featured) form.append('featured', '1');
        if (caption) form.append('caption', caption);
        if (alt) form.append('alt', alt);
        const { data } = await http.post(`/api/tours/${tourId}/images`, form);
        return data.data; // tour (featured) or image (album)
    },

    async uploadIcon(tourId, file) {
        await ensureCsrfCookie();
        const form = new FormData();
        form.append('file', file);
        const { data } = await http.post(`/api/tours/${tourId}/icon`, form);
        return data.url; // public URL to store in the row's icon field
    },

    async deleteImage(tourId, imageId) {
        await ensureCsrfCookie();
        await http.delete(`/api/tours/${tourId}/images/${imageId}`);
    },

    async deleteFeatured(tourId) {
        await ensureCsrfCookie();
        await http.delete(`/api/tours/${tourId}/featured-image`);
    },
};
