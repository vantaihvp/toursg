import { defineStore } from 'pinia';
import tourApi from '../services/tourApi';

export const useToursStore = defineStore('tours', {
    state: () => ({
        items: [],
        meta: null,
        loading: false,
        saving: false,
        error: null,
    }),

    actions: {
        async fetch(params = {}) {
            this.loading = true;
            this.error = null;
            try {
                const res = await tourApi.list(params);
                this.items = res.data ?? res;
                this.meta = res.meta ?? null;
            } catch (e) {
                this.error = e.response?.data?.message ?? 'Không tải được danh sách tour.';
            } finally {
                this.loading = false;
            }
        },

        async create(payload) {
            this.saving = true;
            try {
                return await tourApi.create(payload);
            } finally {
                this.saving = false;
            }
        },

        async update(id, payload) {
            this.saving = true;
            try {
                return await tourApi.update(id, payload);
            } finally {
                this.saving = false;
            }
        },

        async remove(id) {
            await tourApi.remove(id);
            this.items = this.items.filter((t) => t.id !== id);
        },
    },
});
