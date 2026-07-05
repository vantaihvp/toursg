<script setup>
import { onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { storeToRefs } from 'pinia';
import { useToursStore } from '../../stores/tours';
import { useAuthStore } from '../../stores/auth';

const store = useToursStore();
const auth = useAuthStore();
const { items, loading, error } = storeToRefs(store);
const { isAdmin } = storeToRefs(auth);

const deletingId = ref(null);

onMounted(() => store.fetch({ per_page: 50 }));

async function remove(tour) {
    if (!confirm(`Xoá tour "${tour.name}"?`)) return;
    deletingId.value = tour.id;
    try {
        await store.remove(tour.id);
    } catch (e) {
        alert(e.response?.data?.message ?? 'Không xoá được tour.');
    } finally {
        deletingId.value = null;
    }
}
</script>

<template>
    <div>
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold">Quản lý tour</h1>
            <RouterLink
                to="/admin/tours/create"
                class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500"
            >
                + Thêm tour
            </RouterLink>
        </div>

        <p v-if="loading" class="mt-6 text-gray-500">Đang tải…</p>
        <p v-else-if="error" class="mt-6 text-red-600">{{ error }}</p>

        <div v-else class="mt-6 overflow-x-auto rounded-xl border border-gray-200 bg-white">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Tên tour</th>
                        <th class="px-4 py-3">Giá</th>
                        <th class="px-4 py-3">Số ngày</th>
                        <th class="px-4 py-3 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="tour in items" :key="tour.id" class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <p class="font-medium text-gray-900">{{ tour.name }}</p>
                            <p class="text-xs text-gray-400">{{ tour.slug }}</p>
                        </td>
                        <td class="px-4 py-3 text-indigo-600">{{ tour.price_formatted }}</td>
                        <td class="px-4 py-3">{{ tour.duration_days }}</td>
                        <td class="px-4 py-3 text-right">
                            <RouterLink
                                :to="`/admin/tours/${tour.id}/edit`"
                                class="text-indigo-600 hover:underline"
                            >
                                Sửa
                            </RouterLink>
                            <button
                                v-if="isAdmin"
                                class="ml-4 text-red-600 hover:underline disabled:opacity-50"
                                :disabled="deletingId === tour.id"
                                @click="remove(tour)"
                            >
                                {{ deletingId === tour.id ? 'Đang xoá…' : 'Xoá' }}
                            </button>
                        </td>
                    </tr>
                    <tr v-if="!items.length">
                        <td colspan="4" class="px-4 py-8 text-center text-gray-400">Chưa có tour nào.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
