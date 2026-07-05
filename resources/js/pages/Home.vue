<script setup>
import { onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import tourApi from '../services/tourApi';

// Featured tours pulled live from the API.
const popular = ref([]);
const loadingTours = ref(true);

// Retro placeholders for tours without a featured image.
const PALETTE = [
    { color: 'teal-ink', emoji: '🚌', bg: 'linear-gradient(160deg,#bcd9d3,#e7d9b4)' },
    { color: 'rust', emoji: '🚗', bg: 'linear-gradient(160deg,#e8c39a,#e7d1a6)' },
    { color: 'teal-ink', emoji: '🚙', bg: 'linear-gradient(160deg,#c7dbe4,#dfe7d2)' },
    { color: 'rust', emoji: '🚐', bg: 'linear-gradient(160deg,#f0c27b,#e9a05a)' },
];

onMounted(async () => {
    try {
        const res = await tourApi.list({ per_page: 4 });
        popular.value = res.data ?? [];
    } finally {
        loadingTours.value = false;
    }
});

const moments = [
    { emoji: '🚗', rot: '-4deg', bg: 'linear-gradient(160deg,#dfe7d2,#c7dbe4)' },
    { emoji: '👥', rot: '3deg', bg: 'linear-gradient(160deg,#e8c39a,#e7d1a6)' },
    { emoji: '🚌', rot: '-2deg', bg: 'linear-gradient(160deg,#bcd9d3,#e7d9b4)' },
    { emoji: '🍲', rot: '4deg', bg: 'linear-gradient(160deg,#e7d1a6,#d8c39a)' },
    { emoji: '🏛️', rot: '-3deg', bg: 'linear-gradient(160deg,#c7dbe4,#e9dcc0)' },
    { emoji: '🏮', rot: '2deg', bg: 'linear-gradient(160deg,#e9a05a,#e7c07b)' },
];
</script>

<template>
    <div>
        <!-- ============ HERO ============ -->
        <section class="pb-6 pt-2">
            <div class="grid items-center gap-8 lg:grid-cols-12">
                <!-- Left copy -->
                <div class="relative lg:col-span-4">
                    <p class="font-script text-3xl text-teal sm:text-4xl">
                        <span class="mr-2 text-mustard">✦</span>Explore
                    </p>
                    <h1 class="font-display text-7xl font-black leading-none tracking-tight text-rust sm:text-8xl">
                        SAIGON
                    </h1>
                    <p class="mt-1 font-display text-2xl font-bold tracking-[0.15em] text-teal-ink sm:text-3xl">
                        THE RETRO WAY
                    </p>
                    <div class="mt-2 flex items-center gap-2 text-mustard">
                        <span class="h-px w-10 bg-mustard"></span>★<span class="h-px w-10 bg-mustard"></span>
                    </div>

                    <p class="mt-5 text-lg leading-relaxed text-ink/80">
                        Timeless rides.<br />Unforgettable memories.
                    </p>

                    <div class="mt-7 flex flex-wrap items-center gap-4">
                        <RouterLink
                            to="/booking"
                            class="inline-flex items-center gap-2 rounded-md bg-teal px-6 py-3 text-sm font-bold tracking-wide text-cream-soft shadow-md transition hover:bg-teal-ink"
                        >
                            BOOK A TOUR
                            <span class="text-lg">→</span>
                        </RouterLink>
                        <a
                            href="#site-footer"
                            class="inline-flex items-center gap-2 rounded-md border-2 border-rust px-6 py-2.5 text-sm font-bold tracking-wide text-rust transition hover:bg-rust hover:text-cream-soft"
                        >
                            OUR STORY
                            <span class="flex h-5 w-5 items-center justify-center rounded-full border-2 border-current text-[10px]">▶</span>
                        </a>
                    </div>
                </div>

                <!-- Right framed photo -->
                <div class="relative w-full lg:col-span-8">
                    <img
                        src="/images/home/sl1.webp"
                        alt="Explore Saigon the retro way"
                        class="h-auto w-full"
                    />
                </div>
            </div>
        </section>

        <!-- ============ FEATURES ============ -->
        <section class="py-8">
            <div class="rounded-3xl border border-line bg-cream-soft/80 px-4 py-8 shadow-sm sm:px-8">
                <div class="grid grid-cols-2 gap-y-8 sm:grid-cols-3 lg:grid-cols-5">
                    <!-- Vintage rides -->
                    <div class="flex flex-col items-center px-3 text-center lg:border-r lg:border-dashed lg:border-line">
                        <img src="/images/home/icon1.webp" alt="Vintage Rides" class=" w-30 object-contain" />
                        <h3 class="mt-3 font-display text-sm font-bold uppercase tracking-wide text-ink">Vintage Rides</h3>
                        <p class="mt-1 text-xs text-ink/60">Classic cars, timeless vibes</p>
                    </div>
                    <!-- Local flavors -->
                    <div class="flex flex-col items-center px-3 text-center lg:border-r lg:border-dashed lg:border-line">
                        <img src="/images/home/icon2.webp" alt="Local Flavors" class=" w-30 object-contain" />
                        <h3 class="mt-3 font-display text-sm font-bold uppercase tracking-wide text-ink">Local Flavors</h3>
                        <p class="mt-1 text-xs text-ink/60">Authentic tastes, local favorites</p>
                    </div>
                    <!-- Hidden gems -->
                    <div class="flex flex-col items-center px-3 text-center lg:border-r lg:border-dashed lg:border-line">
                        <img src="/images/home/icon3.webp" alt="Hidden Gems" class=" w-30 object-contain" />
                        <h3 class="mt-3 font-display text-sm font-bold uppercase tracking-wide text-ink">Hidden Gems</h3>
                        <p class="mt-1 text-xs text-ink/60">Explore offbeat and unique spots</p>
                    </div>
                    <!-- Local stories -->
                    <div class="flex flex-col items-center px-3 text-center lg:border-r lg:border-dashed lg:border-line">
                        <img src="/images/home/icon4.webp" alt="Local Stories" class=" w-30 object-contain" />
                        <h3 class="mt-3 font-display text-sm font-bold uppercase tracking-wide text-ink">Local Stories</h3>
                        <p class="mt-1 text-xs text-ink/60">Fun, friendly &amp; knowledgeable guides</p>
                    </div>
                    <!-- Made with love -->
                    <div class="flex flex-col items-center px-3 text-center">
                        <img src="/images/home/icon5.webp" alt="Made with Love" class=" w-30 object-contain" />
                        <h3 class="mt-3 font-display text-sm font-bold uppercase tracking-wide text-ink">Made with Love</h3>
                        <p class="mt-1 text-xs text-ink/60">Proudly LGBTQ+ owned &amp; operated</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ============ POPULAR TOURS ============ -->
        <section id="popular" class="py-10">
            <div class="mb-8 flex items-center justify-center gap-3">
                <span class="text-mustard">〰️</span>
                <h2 class="font-script text-4xl text-teal sm:text-5xl">Our Popular Tours</h2>
                <span class="text-mustard">〰️</span>
            </div>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <template v-if="loadingTours">
                    <div v-for="i in 4" :key="i" class="h-80 animate-pulse rounded-2xl bg-cream-soft"></div>
                </template>
                <template v-else-if="popular.length">
                    <RouterLink
                        v-for="(tour, i) in popular"
                        :key="tour.id"
                        :to="`/tours/${tour.slug}`"
                        class="group block overflow-hidden rounded-2xl border border-line bg-cream-soft shadow-sm transition hover:-translate-y-1 hover:shadow-lg"
                    >
                        <div class="h-44 overflow-hidden">
                            <img v-if="tour.image_url" :src="tour.image_url" :alt="tour.name" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" />
                            <div v-else class="flex h-full items-center justify-center" :style="{ background: PALETTE[i % 4].bg }">
                                <span class="transition duration-500 group-hover:scale-110" style="font-size:76px">{{ PALETTE[i % 4].emoji }}</span>
                            </div>
                        </div>
                        <div class="p-5 text-center">
                            <h3 class="font-display text-lg font-bold uppercase tracking-wide" :class="`text-${PALETTE[i % 4].color}`">
                                {{ tour.name }}
                            </h3>
                            <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-ink/70">{{ tour.description || 'Một hành trình vintage đáng nhớ qua Sài Gòn.' }}</p>
                            <span class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold tracking-widest transition" :class="`text-${PALETTE[i % 4].color}`">
                                LEARN MORE <span class="transition group-hover:translate-x-1">→</span>
                            </span>
                        </div>
                    </RouterLink>
                </template>
                <p v-else class="col-span-full py-10 text-center text-ink/60">Chưa có tour nào.</p>
            </div>

            <div v-if="popular.length" class="mt-8 text-center">
                <RouterLink to="/tours" class="inline-flex items-center gap-2 rounded-md border-2 border-teal px-6 py-2.5 text-sm font-bold tracking-wide text-teal-ink transition hover:bg-teal hover:text-cream-soft">
                    XEM TẤT CẢ TOUR <span>→</span>
                </RouterLink>
            </div>
        </section>

        <!-- ============ CTA BANNER ============ -->
        <section class="py-8">
            <RouterLink to="/tours" class="block overflow-hidden rounded-3xl shadow-lg transition hover:shadow-xl">
                <picture>
                    <source media="(max-width: 767px)" srcset="/images/home/letgo-mobile.webp" />
                    <img
                        src="/images/home/letgo-desktop.webp"
                        alt="Hop in, let's go — khám phá Saigon"
                        class="h-auto w-full"
                    />
                </picture>
            </RouterLink>
        </section>

        <!-- ============ MOMENTS ============ -->
        <section id="moments" class="py-10">
            <div class="mb-6">
                <h2 class="font-script text-4xl text-rust">Moments</h2>
                <p class="font-display text-xs font-bold uppercase tracking-[0.3em] text-ink/60">From our journeys</p>
            </div>

            <div class="flex flex-wrap justify-center gap-3 sm:gap-4">
                <div
                    v-for="(m, i) in moments"
                    :key="i"
                    class="rounded-sm bg-white p-1.5 shadow-md ring-1 ring-black/5 transition hover:z-10 hover:scale-105"
                    :style="{ transform: `rotate(${m.rot})` }"
                >
                    <div
                        class="flex h-24 w-32 items-center justify-center overflow-hidden rounded-sm text-4xl sm:h-28 sm:w-40"
                        :style="{ background: m.bg }"
                    >
                        {{ m.emoji }}
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
