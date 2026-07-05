<script setup>
import { onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import tourApi from '../../services/tourApi';

const total = ref(0);
const loading = ref(true);

onMounted(async () => {
    try {
        const res = await tourApi.list({ per_page: 1 });
        total.value = res.meta?.total ?? 0;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <div>
        <h1 class="text-2xl font-bold">Tổng quan</h1>

        <div class="mt-6 grid gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Tổng số tour</p>
                <p class="mt-2 text-3xl font-bold text-indigo-600">
                    {{ loading ? '…' : total }}
                </p>
            </div>
            <RouterLink
                to="/admin/tours"
                class="flex flex-col justify-between rounded-xl border border-gray-200 bg-white p-5 shadow-sm hover:border-indigo-300"
            >
                <p class="text-sm text-gray-500">Quản lý</p>
                <p class="mt-2 font-semibold text-gray-900">Danh sách tour →</p>
            </RouterLink>
            <RouterLink
                to="/admin/tours/create"
                class="flex flex-col justify-between rounded-xl border border-dashed border-indigo-300 bg-indigo-50 p-5 hover:bg-indigo-100"
            >
                <p class="text-sm text-indigo-500">Tạo mới</p>
                <p class="mt-2 font-semibold text-indigo-700">+ Thêm tour</p>
            </RouterLink>
        </div>
    </div>
</template>
