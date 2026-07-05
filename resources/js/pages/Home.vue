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
        <section class="mx-auto max-w-6xl px-4 pb-6 pt-2 sm:px-6">
            <div class="grid items-center gap-8 lg:grid-cols-2">
                <!-- Left copy -->
                <div class="relative">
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
                <div class="relative mx-auto w-full max-w-lg">
                    <!-- paperclip -->
                    <svg viewBox="0 0 24 24" class="absolute -top-5 left-16 z-20 h-14 w-14 -rotate-6 text-slate-400/80">
                        <path fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"
                              d="M15 7.5v9a3 3 0 01-6 0V6.5a2 2 0 014 0v9.5a1 1 0 01-2 0V8" />
                    </svg>

                    <div class="rotate-[-1.5deg] rounded-sm bg-white p-3 shadow-2xl ring-1 ring-black/5">
                        <div
                            class="relative flex aspect-[4/3] items-center justify-center overflow-hidden rounded-sm"
                            style="background: linear-gradient(180deg,#a9d2dc 0%,#e6d6b2 55%,#d3bd93 100%)"
                        >
                            <span class="absolute left-6 top-6 text-4xl opacity-70">🏛️</span>
                            <span class="absolute right-6 top-8 text-2xl opacity-60">🌴</span>
                            <span class="drop-shadow-lg" style="font-size:120px">🚙</span>
                            <span class="absolute bottom-6 rounded bg-white/90 px-2 py-0.5 text-[11px] font-bold tracking-widest text-ink shadow">
                                51A-160.66
                            </span>
                        </div>
                    </div>

                    <!-- small polaroid -->
                    <div class="absolute -bottom-8 -right-2 z-10 w-40 rotate-6 rounded-sm bg-white p-2 pb-5 shadow-xl ring-1 ring-black/5 sm:-right-8">
                        <div
                            class="flex aspect-square items-center justify-center overflow-hidden rounded-sm text-4xl"
                            style="background: linear-gradient(160deg,#cfe0d8,#e7d3a8)"
                        >
                            🏙️
                        </div>
                        <p class="mt-1 text-center font-script text-sm text-rust">Saigon, timeless charm</p>
                    </div>

                    <!-- postage stamp -->
                    <div class="absolute -bottom-4 -left-4 hidden -rotate-6 rounded-sm border-2 border-dashed border-teal/40 bg-cream-soft p-1 shadow sm:block">
                        <div class="flex h-16 w-16 flex-col items-center justify-center rounded-sm bg-teal/10 text-center">
                            <span class="text-xl">📮</span>
                            <span class="text-[7px] font-bold tracking-wider text-teal-ink">SAIGON</span>
                            <span class="text-[6px] tracking-wider text-ink/60">VIETNAM</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ============ FEATURES ============ -->
        <section class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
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
        <section id="popular" class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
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
        <section class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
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
        <section id="moments" class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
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
