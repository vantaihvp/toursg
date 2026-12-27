<script setup>
import { computed, onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import tourApi from '../services/tourApi';
import { useHead } from '../composables/useHead';
import { imgLoading } from '../siteConfig';
import { stripHtml } from '../utils/html';

const items = ref([]);
const loading = ref(true);
const error = ref(null);
const search = ref('');

const EMOJIS = ['🚌', '🚗', '🚙', '🚐'];
const BGS = [
    'linear-gradient(160deg,#bcd9d3,#e7d9b4)',
    'linear-gradient(160deg,#e8c39a,#e7d1a6)',
    'linear-gradient(160deg,#c7dbe4,#dfe7d2)',
    'linear-gradient(160deg,#f0c27b,#e9a05a)',
];
const placeholder = (t) => ({ emoji: EMOJIS[t.id % EMOJIS.length], bg: BGS[t.id % BGS.length] });

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return items.value;
    return items.value.filter((t) => t.name.toLowerCase().includes(q));
});

useHead(() => ({
    title: 'Our Tours — The Retro Paths',
    description: 'Khám phá Sài Gòn theo cách retro với các tour xe cổ độc đáo.',
}));

onMounted(async () => {
    try {
        const res = await tourApi.list({ per_page: 60 });
        items.value = res.data ?? [];
    } catch {
        error.value = 'Không tải được danh sách tour.';
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <div class="py-8 px-4">
        <!-- Heading -->
        <div class="text-center">
            <p class="font-script text-3xl text-teal">Explore</p>
            <h1 class="font-display text-5xl font-black tracking-tight text-rust sm:text-6xl">OUR TOURS</h1>
            <div class="mt-2 flex items-center justify-center gap-2 text-mustard"><span class="h-px w-10 bg-mustard"></span>★<span class="h-px w-10 bg-mustard"></span></div>
            <p class="mt-3 text-ink/70">Chọn hành trình vintage của riêng bạn qua từng góc phố Sài Gòn.</p>
        </div>

        <!-- Search -->
        <div class="mx-auto mt-6 max-w-md">
            <div class="relative">
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ink/40">🔎</span>
                <input v-model="search" type="text" placeholder="Tìm tour…" class="w-full rounded-full border border-line bg-cream-soft py-2.5 pl-10 pr-4 text-sm text-ink placeholder:text-ink/40 focus:border-teal focus:outline-none" />
            </div>
        </div>

        <!-- Grid -->
        <div v-if="loading" class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <div v-for="i in 6" :key="i" class="h-80 animate-pulse rounded-2xl bg-cream-soft"></div>
        </div>
        <p v-else-if="error" class="mt-10 text-center text-rust">{{ error }}</p>
        <p v-else-if="!filtered.length" class="mt-10 text-center text-ink/60">Không tìm thấy tour phù hợp.</p>

        <div v-else class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            <RouterLink
                v-for="tour in filtered"
                :key="tour.id"
                :to="`/tours/${tour.slug}`"
                class="group overflow-hidden rounded-2xl border border-line bg-cream-soft shadow-sm transition hover:-translate-y-1 hover:shadow-lg"
            >
                <div class="relative h-48 overflow-hidden">
                    <img v-if="tour.image_url" :src="tour.image_url" :alt="tour.name" :loading="imgLoading" decoding="async" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" />
                    <div v-else class="flex h-full items-center justify-center" :style="{ background: placeholder(tour).bg }">
                        <span style="font-size:72px">{{ placeholder(tour).emoji }}</span>
                    </div>
                    <span class="absolute right-3 top-3 rounded-full bg-cream-soft/90 px-3 py-1 text-xs font-bold text-teal-ink shadow">{{ tour.duration_days }} ngày</span>
                </div>
                <div class="p-5">
                    <h2 class="font-display text-xl font-bold text-teal-ink transition group-hover:text-rust">{{ tour.name }}</h2>
                    <p class="mt-2 line-clamp-2 text-sm text-ink/70">{{ stripHtml(tour.description) || 'Một hành trình vintage đáng nhớ qua Sài Gòn.' }}</p>
                    <div class="mt-4 flex items-center justify-between">
                        <span class="font-display text-lg font-bold text-rust">{{ tour.price_formatted }}</span>
                        <span class="inline-flex items-center gap-1 text-xs font-bold tracking-widest text-teal-ink">VIEW TOUR <span class="transition group-hover:translate-x-1">→</span></span>
                    </div>
                </div>
            </RouterLink>
        </div>
    </div>
</template>
