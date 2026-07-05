<script setup>
import { onMounted } from 'vue';
import { storeToRefs } from 'pinia';
import { useToursStore } from '../stores/tours';

const store = useToursStore();
const { items, loading, error } = storeToRefs(store);

onMounted(() => store.fetch());
</script>

<template>
    <section>
        <h1 class="text-2xl font-bold">Danh sách tour</h1>

        <p v-if="loading" class="mt-6 text-gray-500">Đang tải…</p>
        <p v-else-if="error" class="mt-6 text-red-600">{{ error }}</p>

        <div v-else class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <article
                v-for="tour in items"
                :key="tour.id"
                class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"
            >
                <h2 class="text-lg font-semibold">{{ tour.name }}</h2>
                <p class="mt-1 line-clamp-2 text-sm text-gray-600">{{ tour.description }}</p>
                <div class="mt-3 flex items-center justify-between">
                    <span class="font-semibold text-indigo-600">{{ tour.price_formatted }}</span>
                    <span class="text-xs text-gray-500">{{ tour.duration_days }} ngày</span>
                </div>
            </article>
        </div>
    </section>
</template>
