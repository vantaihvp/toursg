<script setup>
import { computed, onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import tourApi from '../services/tourApi';
import { useHead } from '../composables/useHead';

const loading = ref(true);
const photos = ref([]);
const lightbox = ref(null);

// Decorative retro tiles so the gallery always feels rich (even before uploads).
const decor = [
    { emoji: '🚗', bg: 'linear-gradient(160deg,#dfe7d2,#c7dbe4)', label: 'Vintage rides' },
    { emoji: '🏛️', bg: 'linear-gradient(160deg,#c7dbe4,#e9dcc0)', label: 'Landmarks' },
    { emoji: '🍜', bg: 'linear-gradient(160deg,#e8c39a,#e7d1a6)', label: 'Street food' },
    { emoji: '🏮', bg: 'linear-gradient(160deg,#e9a05a,#e7c07b)', label: 'Lanterns' },
    { emoji: '🚌', bg: 'linear-gradient(160deg,#bcd9d3,#e7d9b4)', label: 'City heritage' },
    { emoji: '🌇', bg: 'linear-gradient(160deg,#f0c27b,#e9a05a)', label: 'Sunsets' },
    { emoji: '🛵', bg: 'linear-gradient(160deg,#cfe0d8,#e7d3a8)', label: 'On the road' },
    { emoji: '👥', bg: 'linear-gradient(160deg,#e7d1a6,#d8c39a)', label: 'Happy travelers' },
];

useHead(() => ({
    title: 'Gallery — The Retro Paths',
    description: 'Thư viện khoảnh khắc từ những hành trình vintage khắp Sài Gòn.',
}));

onMounted(async () => {
    try {
        const res = await tourApi.list({ per_page: 100 });
        const out = [];
        for (const t of res.data ?? []) {
            if (t.image_url) out.push({ url: t.image_url, title: t.name, slug: t.slug });
            for (const img of t.images ?? []) out.push({ url: img.url, title: t.name, slug: t.slug });
        }
        photos.value = out;
    } finally {
        loading.value = false;
    }
});

const hasPhotos = computed(() => photos.value.length > 0);
</script>

<template>
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        <!-- Heading -->
        <div class="text-center">
            <p class="font-script text-4xl text-rust">Moments</p>
            <h1 class="font-display text-4xl font-black tracking-[0.2em] text-teal-ink sm:text-5xl">GALLERY</h1>
            <div class="mt-2 flex items-center justify-center gap-2 text-mustard"><span class="h-px w-10 bg-mustard"></span>★<span class="h-px w-10 bg-mustard"></span></div>
            <p class="mt-3 text-ink/70">Những khoảnh khắc từ các hành trình vintage của chúng tôi.</p>
        </div>

        <!-- Real photos masonry -->
        <div v-if="loading" class="mt-10 columns-2 gap-4 sm:columns-3 lg:columns-4">
            <div v-for="i in 8" :key="i" class="mb-4 h-40 animate-pulse rounded-xl bg-cream-soft"></div>
        </div>

        <div v-else-if="hasPhotos" class="mt-10 columns-2 gap-4 [column-fill:balance] sm:columns-3 lg:columns-4">
            <button
                v-for="(p, i) in photos" :key="i" type="button"
                class="group mb-4 block w-full overflow-hidden rounded-xl border border-line bg-white shadow-sm"
                @click="lightbox = p"
            >
                <div class="relative overflow-hidden">
                    <img :src="p.url" :alt="p.title" class="w-full object-cover transition duration-500 group-hover:scale-105" />
                    <div class="absolute inset-x-0 bottom-0 bg-linear-to-t from-black/60 to-transparent p-3 opacity-0 transition group-hover:opacity-100">
                        <p class="text-sm font-semibold text-white">{{ p.title }}</p>
                    </div>
                </div>
            </button>
        </div>

        <!-- Decorative tiles (always shown, gives the vintage vibe) -->
        <div class="mt-12">
            <p class="mb-4 text-center font-display text-xs font-bold uppercase tracking-[0.3em] text-ink/50">A taste of the journey</p>
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                <div
                    v-for="(d, i) in decor" :key="i"
                    class="group relative flex aspect-square items-center justify-center overflow-hidden rounded-2xl border border-line shadow-sm"
                    :style="{ background: d.bg }"
                >
                    <span class="text-5xl transition duration-500 group-hover:scale-110">{{ d.emoji }}</span>
                    <span class="absolute bottom-2 left-2 rounded-full bg-cream-soft/80 px-2.5 py-0.5 text-[11px] font-semibold text-teal-ink">{{ d.label }}</span>
                </div>
            </div>
        </div>

        <div class="mt-12 text-center">
            <RouterLink to="/tours" class="inline-flex items-center gap-2 rounded-md bg-teal px-6 py-3 text-sm font-bold tracking-wide text-cream-soft shadow transition hover:bg-teal-ink">
                XEM CÁC TOUR <span>→</span>
            </RouterLink>
        </div>

        <!-- Lightbox -->
        <Transition enter-active-class="transition" enter-from-class="opacity-0" leave-active-class="transition" leave-to-class="opacity-0">
            <div v-if="lightbox" class="fixed inset-0 z-50 flex flex-col items-center justify-center bg-black/80 p-6" @click="lightbox = null">
                <img :src="lightbox.url" class="max-h-[85vh] max-w-full rounded-lg shadow-2xl" :alt="lightbox.title" />
                <RouterLink :to="`/tours/${lightbox.slug}`" class="mt-4 rounded-md bg-rust px-5 py-2 text-sm font-bold text-cream-soft" @click.stop>{{ lightbox.title }} →</RouterLink>
            </div>
        </Transition>
    </div>
</template>
