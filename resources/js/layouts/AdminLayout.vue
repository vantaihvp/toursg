<script setup>
import { computed, ref } from 'vue';
import { RouterLink, RouterView, useRoute, useRouter } from 'vue-router';
import { storeToRefs } from 'pinia';
import { useAuthStore } from '../stores/auth';
import AppIcon from '../components/AppIcon.vue';
import ToastHost from '../components/ToastHost.vue';

const auth = useAuthStore();
const router = useRouter();
const route = useRoute();
const { user } = storeToRefs(auth);

const sidebarOpen = ref(false);

const nav = computed(() => [
    { to: '/admin', label: 'Tổng quan', icon: 'dashboard', exact: true },
    { to: '/admin/tours', label: 'Quản lý tour', icon: 'map', exact: false },
    { to: '/admin/bookings', label: 'Đơn đặt tour', icon: 'tag', exact: false },
    { to: '/admin/reports', label: 'Báo cáo', icon: 'chart', exact: false },
    { to: '/admin/posts', label: 'Bài viết', icon: 'info', exact: false },
    ...(auth.isAdmin ? [{ to: '/admin/settings', label: 'Cài đặt', icon: 'settings', exact: false }] : []),
]);

function isActive(item) {
    return item.exact ? route.path === item.to : route.path.startsWith(item.to);
}

// Breadcrumb derived from the matched route.
const crumbs = computed(() => {
    const map = {
        'admin.dashboard': ['Tổng quan'],
        'admin.tours': ['Quản lý tour'],
        'admin.tours.create': ['Quản lý tour', 'Thêm tour'],
        'admin.tours.edit': ['Quản lý tour', 'Chỉnh sửa'],
        'admin.bookings': ['Đơn đặt tour'],
        'admin.reports': ['Báo cáo'],
        'admin.settings': ['Cài đặt'],
        'admin.posts': ['Bài viết'],
        'admin.posts.create': ['Bài viết', 'Viết bài mới'],
        'admin.posts.edit': ['Bài viết', 'Chỉnh sửa'],
    };
    return map[route.name] ?? [];
});

const initials = computed(() =>
    (user.value?.name ?? '?')
        .split(' ')
        .map((w) => w[0])
        .slice(0, 2)
        .join('')
        .toUpperCase(),
);

async function logout() {
    await auth.logout();
    router.push('/login');
}
</script>

<template>
    <div class="min-h-screen bg-slate-50 text-slate-900">
        <!-- Mobile overlay -->
        <div
            v-if="sidebarOpen"
            class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"
            @click="sidebarOpen = false"
        ></div>

        <!-- Sidebar -->
        <aside
            :class="[
                'fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-slate-900 transition-transform duration-200 lg:translate-x-0',
                sidebarOpen ? 'translate-x-0' : '-translate-x-full',
            ]"
        >
            <div class="flex h-16 items-center gap-3 border-b border-white/5 px-6">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-linear-to-br from-indigo-500 to-violet-500 shadow-lg shadow-indigo-500/30">
                    <AppIcon name="pin" class="h-5 w-5 text-white" />
                </div>
                <div>
                    <p class="text-sm font-bold tracking-tight text-white">Tour SG</p>
                    <p class="text-[11px] text-slate-400">Bảng điều khiển</p>
                </div>
            </div>

            <nav class="flex-1 space-y-1 px-3 py-4">
                <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Menu</p>
                <RouterLink
                    v-for="item in nav"
                    :key="item.to"
                    :to="item.to"
                    class="group relative flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition"
                    :class="isActive(item)
                        ? 'bg-white/10 text-white'
                        : 'text-slate-300 hover:bg-white/5 hover:text-white'"
                    @click="sidebarOpen = false"
                >
                    <span
                        v-if="isActive(item)"
                        class="absolute inset-y-1.5 left-0 w-1 rounded-r-full bg-indigo-400"
                    ></span>
                    <AppIcon :name="item.icon" class="h-5 w-5" />
                    {{ item.label }}
                </RouterLink>

                <p class="px-3 pb-2 pt-5 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Khác</p>
                <RouterLink
                    to="/"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-300 transition hover:bg-white/5 hover:text-white"
                >
                    <AppIcon name="external" class="h-5 w-5" />
                    Xem trang chủ
                </RouterLink>
            </nav>

            <!-- User card -->
            <div class="border-t border-white/5 p-3">
                <div class="flex items-center gap-3 rounded-xl bg-white/5 p-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-linear-to-br from-indigo-500 to-violet-500 text-xs font-bold text-white">
                        {{ initials }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-white">{{ user?.name }}</p>
                        <p class="truncate text-[11px] text-slate-400">{{ user?.role_label }}</p>
                    </div>
                    <button
                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-white/10 hover:text-white"
                        title="Đăng xuất"
                        @click="logout"
                    >
                        <AppIcon name="logout" class="h-5 w-5" />
                    </button>
                </div>
            </div>
        </aside>

        <!-- Main -->
        <div class="lg:pl-64">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white/80 px-4 backdrop-blur sm:px-6">
                <div class="flex items-center gap-3">
                    <button
                        class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden"
                        @click="sidebarOpen = true"
                    >
                        <AppIcon name="menu" class="h-5 w-5" />
                    </button>
                    <nav class="flex items-center gap-1.5 text-sm">
                        <span class="font-medium text-slate-400">CMS</span>
                        <template v-for="(c, i) in crumbs" :key="i">
                            <AppIcon name="chevron" class="h-3.5 w-3.5 text-slate-300" />
                            <span :class="i === crumbs.length - 1 ? 'font-semibold text-slate-900' : 'text-slate-400'">
                                {{ c }}
                            </span>
                        </template>
                    </nav>
                </div>

                <div class="flex items-center gap-2">
                    <button class="relative rounded-lg p-2 text-slate-500 hover:bg-slate-100">
                        <AppIcon name="bell" class="h-5 w-5" />
                        <span class="absolute right-2 top-2 h-1.5 w-1.5 rounded-full bg-indigo-500"></span>
                    </button>
                    <div class="hidden items-center gap-2 rounded-lg py-1 pl-1 pr-2 sm:flex">
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-linear-to-br from-indigo-500 to-violet-500 text-xs font-bold text-white">
                            {{ initials }}
                        </div>
                        <span class="text-sm font-medium text-slate-700">{{ user?.name }}</span>
                    </div>
                </div>
            </header>

            <main class="p-4 sm:p-6 lg:p-8">
                <RouterView v-slot="{ Component }">
                    <Transition
                        mode="out-in"
                        enter-active-class="transition duration-200 ease-out"
                        enter-from-class="translate-y-1 opacity-0"
                        enter-to-class="translate-y-0 opacity-100"
                    >
                        <component :is="Component" />
                    </Transition>
                </RouterView>
            </main>
        </div>

        <ToastHost />
    </div>
</template>
