<script setup>
import { RouterLink, RouterView, useRouter } from 'vue-router';
import { storeToRefs } from 'pinia';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
const router = useRouter();
const { user, isAdmin } = storeToRefs(auth);

const nav = [
    { to: '/admin', label: 'Tổng quan', exact: true },
    { to: '/admin/tours', label: 'Quản lý tour', exact: false },
];

async function logout() {
    await auth.logout();
    router.push('/login');
}
</script>

<template>
    <div class="flex min-h-screen bg-gray-100 text-gray-900">
        <aside class="hidden w-64 shrink-0 flex-col border-r border-gray-200 bg-white sm:flex">
            <div class="border-b border-gray-200 px-6 py-5">
                <RouterLink to="/" class="text-lg font-bold text-indigo-600">Tour SG</RouterLink>
                <p class="mt-1 text-xs text-gray-500">Bảng điều khiển</p>
            </div>
            <nav class="flex-1 space-y-1 p-4 text-sm font-medium">
                <RouterLink
                    v-for="item in nav"
                    :key="item.to"
                    :to="item.to"
                    :class="[
                        'block rounded-lg px-3 py-2 hover:bg-indigo-50 hover:text-indigo-600',
                        ($route.path === item.to || (!item.exact && $route.path.startsWith(item.to)))
                            ? 'bg-indigo-50 text-indigo-600'
                            : 'text-gray-700',
                    ]"
                >
                    {{ item.label }}
                </RouterLink>
            </nav>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex items-center justify-between border-b border-gray-200 bg-white px-6 py-4">
                <h1 class="text-sm font-semibold text-gray-500">CMS Quản trị Tour</h1>
                <div class="flex items-center gap-4 text-sm">
                    <span class="text-gray-600">
                        {{ user?.name }}
                        <span class="ml-1 rounded bg-gray-100 px-2 py-0.5 text-xs text-gray-500">
                            {{ user?.role_label }}
                        </span>
                    </span>
                    <button class="text-red-600 hover:underline" @click="logout">Đăng xuất</button>
                </div>
            </header>

            <main class="flex-1 overflow-y-auto p-6">
                <RouterView />
            </main>
        </div>
    </div>
</template>
