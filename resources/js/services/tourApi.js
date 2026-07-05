import http, { ensureCsrfCookie } from './http';

/**
 * Tour API gateway. Mirrors the backend TourController resource routes.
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
};
