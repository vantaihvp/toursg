import http from './http';

export default {
    async tours(params = {}) {
        const { data } = await http.get('/api/reports/tours', { params });
        return data;
    },
};
