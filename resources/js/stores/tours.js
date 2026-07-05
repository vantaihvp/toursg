import { defineStore } from 'pinia';
import axios from '../bootstrap';

export const useToursStore = defineStore('tours', {
    state: () => ({
        items: [],
        loading: false,
        error: null,
    }),
    actions: {
        async fetchTours() {
            this.loading = true;
            this.error = null;
            try {
                const { data } = await axios.get('/api/tours');
                this.items = data.data ?? data;
            } catch (e) {
                this.error = e.response?.data?.message ?? 'Không tải được danh sách tour.';
            } finally {
                this.loading = false;
            }
        },
    },
});
