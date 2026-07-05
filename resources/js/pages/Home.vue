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
                        class="h-auto w-full rounded-2xl object-cover shadow-2xl ring-1 ring-black/5"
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
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" class="h-9 w-9 text-teal">
                            <path d="M3.5 13.5l1.6-4.2A2.2 2.2 0 017.2 8h7.6a2.2 2.2 0 012.1 1.3l1.6 4.2M3 13.5h18M5 13.5v2.2m14-2.2v2.2M9 8V6.2h6V8" />
                            <circle cx="7.5" cy="16" r="1.5" /><circle cx="16.5" cy="16" r="1.5" />
                        </svg>
                        <h3 class="mt-3 font-display text-sm font-bold uppercase tracking-wide text-ink">Vintage Rides</h3>
                        <p class="mt-1 text-xs text-ink/60">Classic cars, timeless vibes</p>
                    </div>
                    <!-- Local flavors -->
                    <div class="flex flex-col items-center px-3 text-center lg:border-r lg:border-dashed lg:border-line">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" class="h-9 w-9 text-mustard">
                            <path d="M4 11h16M5 11a7 7 0 0014 0M9 11V7.5m3 3.5V7m3 4V7.5M8 18.5h8" />
                        </svg>
                        <h3 class="mt-3 font-display text-sm font-bold uppercase tracking-wide text-ink">Local Flavors</h3>
                        <p class="mt-1 text-xs text-ink/60">Authentic tastes, local favorites</p>
                    </div>
                    <!-- Hidden gems -->
                    <div class="flex flex-col items-center px-3 text-center lg:border-r lg:border-dashed lg:border-line">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" class="h-9 w-9 text-teal">
                            <rect x="3.5" y="8" width="17" height="11" rx="2" />
                            <path d="M8.5 8l1.2-2h4.6l1.2 2" /><circle cx="12" cy="13.5" r="3" />
                        </svg>
                        <h3 class="mt-3 font-display text-sm font-bold uppercase tracking-wide text-ink">Hidden Gems</h3>
                        <p class="mt-1 text-xs text-ink/60">Explore offbeat and unique spots</p>
                    </div>
                    <!-- Local stories -->
                    <div class="flex flex-col items-center px-3 text-center lg:border-r lg:border-dashed lg:border-line">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" class="h-9 w-9 text-teal">
                            <path d="M9 4.8L3.7 6.6v12.6L9 17.4l6 1.8 5.3-1.8V5.4L15 6.6 9 4.8zM9 4.8v12.6m6-10.8v12.6" />
                            <circle cx="16.5" cy="8.5" r="1.4" fill="#c34a24" stroke="none" />
                        </svg>
                        <h3 class="mt-3 font-display text-sm font-bold uppercase tracking-wide text-ink">Local Stories</h3>
                        <p class="mt-1 text-xs text-ink/60">Fun, friendly &amp; knowledgeable guides</p>
                    </div>
                    <!-- Made with love -->
                    <div class="flex flex-col items-center px-3 text-center">
                        <svg viewBox="0 0 24 24" class="h-9 w-9 text-rust-soft">
                            <path fill="currentColor" d="M12 20s-6.5-4.35-8.5-8.2C2 9 3.6 6 6.6 6c1.8 0 2.9 1 3.4 2 .5-1 1.6-2 3.4-2 3 0 4.6 3 3.1 5.8C18.5 15.65 12 20 12 20z" />
                        </svg>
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
            <div class="relative overflow-hidden rounded-3xl bg-teal shadow-lg">
                <div class="grid items-center gap-4 md:grid-cols-2">
                    <div class="relative z-10 p-8 sm:p-10">
                        <h2 class="font-script text-4xl text-cream-soft sm:text-5xl">Hop in. Let's go!</h2>
                        <p class="mt-4 max-w-sm text-sm leading-relaxed text-cream-soft/85">
                            Cruise through Saigon in beautifully restored vintage rides and feel the
                            soul of the city in every turn.
                        </p>
                        <a
                            href="#popular"
                            class="mt-6 inline-flex items-center gap-2 rounded-md bg-mustard px-6 py-3 text-sm font-bold tracking-wide text-ink shadow transition hover:brightness-105"
                        >
                            EXPLORE TOURS <span>→</span>
                        </a>
                    </div>

                    <div class="relative flex h-48 items-end justify-center md:h-full" style="background: linear-gradient(180deg,#e9a05a 0%,#e7c07b 60%,#3a8b81 100%)">
                        <span class="absolute left-4 top-4 text-3xl">🌴</span>
                        <span class="absolute right-8 top-6 text-3xl opacity-90">🌅</span>
                        <div class="flex items-end gap-1 pb-6 text-6xl sm:text-7xl">
                            <span>🚌</span><span>🚙</span><span>🚗</span>
                        </div>
                    </div>
                </div>

                <!-- rainbow heart stamp -->
                <div class="absolute right-5 top-5 z-20 flex h-20 w-20 rotate-6 flex-col items-center justify-center rounded-full border-2 border-dashed border-cream-soft/70 bg-teal-ink/30 text-center">
                    <span class="text-2xl">🏳️‍🌈</span>
                    <span class="text-[7px] font-bold tracking-wider text-cream-soft">SAFE TRAVEL</span>
                    <span class="text-[7px] tracking-wider text-cream-soft/80">HAPPY JOURNEY</span>
                </div>
            </div>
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
