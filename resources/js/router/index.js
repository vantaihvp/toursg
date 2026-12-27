import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';

import PublicLayout from '../layouts/PublicLayout.vue';
import AuthLayout from '../layouts/AuthLayout.vue';
import AdminLayout from '../layouts/AdminLayout.vue';

const routes = [
    {
        path: '/',
        component: PublicLayout,
        children: [
            { path: '', name: 'home', component: () => import('../pages/Home.vue') },
            { path: 'tours', name: 'tours', component: () => import('../pages/Tours.vue') },
            { path: 'tours/:slug', name: 'tour.detail', component: () => import('../pages/TourDetail.vue'), props: true },
            { path: 'gallery', name: 'gallery', component: () => import('../pages/Gallery.vue') },
            { path: 'blog', name: 'blog', component: () => import('../pages/Blog.vue') },
            { path: 'blog/:slug', name: 'blog.post', component: () => import('../pages/BlogPost.vue'), props: true },
            { path: 'booking', name: 'booking', component: () => import('../pages/Booking.vue') },
            { path: 'contact', name: 'contact', component: () => import('../pages/Contact.vue') },
            { path: 'about', name: 'about', component: () => import('../pages/About.vue') },
            { path: ':pathMatch(.*)*', name: 'not-found', component: () => import('../pages/NotFound.vue') },
        ],
    },
    {
        // Standalone full-page success receipt — no public header/footer.
        path: '/booking/success/:reference',
        name: 'booking.success',
        component: () => import('../pages/BookingSuccess.vue'),
        props: true,
    },
    {
        path: '/login',
        component: AuthLayout,
        meta: { guestOnly: true },
        children: [
            { path: '', name: 'login', component: () => import('../pages/auth/Login.vue') },
        ],
    },
    {
        path: '/admin',
        component: AdminLayout,
        meta: { requiresCms: true },
        children: [
            { path: '', name: 'admin.dashboard', component: () => import('../pages/admin/Dashboard.vue') },
            { path: 'tours', name: 'admin.tours', component: () => import('../pages/admin/TourList.vue') },
            {
                path: 'tours/create',
                name: 'admin.tours.create',
                component: () => import('../pages/admin/TourForm.vue'),
            },
            {
                path: 'tours/:id/edit',
                name: 'admin.tours.edit',
                component: () => import('../pages/admin/TourForm.vue'),
                props: true,
            },
            { path: 'slides', name: 'admin.slides', component: () => import('../pages/admin/SlideList.vue') },
            { path: 'moments', name: 'admin.moments', component: () => import('../pages/admin/MomentList.vue') },
            { path: 'bookings', name: 'admin.bookings', component: () => import('../pages/admin/BookingList.vue') },
            { path: 'reports', name: 'admin.reports', component: () => import('../pages/admin/Reports.vue') },
            { path: 'posts', name: 'admin.posts', component: () => import('../pages/admin/PostList.vue') },
            { path: 'posts/create', name: 'admin.posts.create', component: () => import('../pages/admin/PostEditor.vue') },
            { path: 'posts/:id/edit', name: 'admin.posts.edit', component: () => import('../pages/admin/PostEditor.vue'), props: true },
            { path: 'contacts', name: 'admin.contacts', component: () => import('../pages/admin/ContactList.vue') },
            { path: 'profile', name: 'admin.profile', component: () => import('../pages/admin/Profile.vue') },
            { path: 'users', name: 'admin.users', component: () => import('../pages/admin/UserList.vue'), meta: { requiresAdmin: true } },
            { path: 'settings', name: 'admin.settings', component: () => import('../pages/admin/Settings.vue'), meta: { requiresAdmin: true } },
        ],
    },
];

/**
 * Wait until the hash target exists AND its position stops shifting — otherwise
 * we'd scroll before lazy images/async content settle and land off-target.
 */
function waitForStableEl(hash, { timeout = 2500, stableFor = 150 } = {}) {
    return new Promise((resolve) => {
        const start = performance.now();
        let lastTop = null;
        let stableSince = null;
        const tick = () => {
            const el = document.querySelector(hash);
            const now = performance.now();
            if (el) {
                const top = Math.round(el.getBoundingClientRect().top + window.scrollY);
                if (top === lastTop) {
                    if (stableSince === null) stableSince = now;
                    if (now - stableSince >= stableFor) return resolve();
                } else {
                    lastTop = top;
                    stableSince = null;
                }
            }
            if (now - start >= timeout) return resolve();
            requestAnimationFrame(tick);
        };
        tick();
    });
}

const router = createRouter({
    history: createWebHistory(),
    routes,
    async scrollBehavior(to, from, saved) {
        if (to.hash) {
            await waitForStableEl(to.hash);
            return { el: to.hash, top: 90, behavior: 'smooth' };
        }
        if (saved) return saved;
        return { top: 0 };
    },
});

/**
 * Global navigation guard — enforces the same rules the API does, so the UI
 * never shows a screen the user can't actually use.
 */
router.beforeEach(async (to) => {
    const auth = useAuthStore();
    await auth.init(); // hydrate session once

    if (to.meta.requiresCms && !auth.canManageContent) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }

    if (to.meta.requiresAdmin && !auth.isAdmin) {
        return { name: 'admin.dashboard' };
    }

    if (to.meta.guestOnly && auth.isAuthenticated) {
        return { name: 'admin.dashboard' };
    }

    return true;
});

export default router;
