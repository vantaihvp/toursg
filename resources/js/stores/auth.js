import { defineStore } from 'pinia';
import authApi from '../services/authApi';

export const useAuthStore = defineStore('auth', {
    state: () => ({
        user: null,
        initialized: false, // whether we've tried to hydrate the session once
        loading: false,
    }),

    getters: {
        isAuthenticated: (state) => state.user !== null,
        isAdmin: (state) => state.user?.is_admin === true,
        canManageContent: (state) => state.user?.can_manage_content === true,
    },

    actions: {
        /** Hydrate the current user from the session cookie (called once on boot). */
        async init() {
            if (this.initialized) return;
            try {
                this.user = await authApi.me();
            } catch {
                this.user = null;
            } finally {
                this.initialized = true;
            }
        },

        async login(credentials) {
            this.loading = true;
            try {
                this.user = await authApi.login(credentials);
                return this.user;
            } finally {
                this.loading = false;
            }
        },

        async register(payload) {
            this.loading = true;
            try {
                this.user = await authApi.register(payload);
                return this.user;
            } finally {
                this.loading = false;
            }
        },

        async updateProfile(payload) {
            this.user = await authApi.updateProfile(payload);
            return this.user;
        },

        async logout() {
            try {
                await authApi.logout();
            } finally {
                this.user = null;
            }
        },
    },
});
