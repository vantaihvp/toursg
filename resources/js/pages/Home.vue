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

// Tạm thời dùng chung 1 ảnh cho tất cả moments.
const moments = Array.from({ length: 6 }, () => '/storage/tours/9/gmpSXiOTeTR9U9Fhl37TJT4puhRIWoaTK9xKOIkJ.webp');
const rotations = [-4, 3, -3, 4, -2, 3]; // độ nghiêng kiểu ảnh dán
</script>

<template>
    <div>
        <!-- ============ HERO ============ -->
        <section class="pb-2 pt-2 -mt-[95px]">
            <div class="grid items-center gap-8 lg:grid-cols-12">
                <!-- Left copy -->
                <div class="relative lg:col-span-4 pl-4">
                    
                    <div>
                        <img class="" style="margin: auto; width: 320px;" src="/images/home/explore.webp" alt="">
                        <div style="text-align: center;
                            font-size: 22px;
                            color: #000;
                            line-height: normal;
                            margin-top: 16px;"><p>Timeless rides.</p><p>Unforgettable memories.</p></div>
                    </div>

                    <div class="mt-7 flex flex-wrap items-center gap-4 justify-items-center">
                        <RouterLink
                            to="/booking"
                            class="inline-flex items-center gap-2 rounded-md bg-teal px-3 py-2 text-sm font-bold tracking-wide text-cream-soft shadow-md transition hover:bg-teal-ink"
                        >
                            BOOK A TOUR
                            <span class="text-lg">→</span>
                        </RouterLink>
                        <a
                            href="#site-footer"
                            class="inline-flex items-center gap-2 rounded-md border-2 border-rust px-3 py-2.5 text-sm font-bold tracking-wide text-rust transition hover:bg-rust hover:text-cream-soft"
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
        <section class="features relative py-4 px-4">
            <div class="grid grid-cols-8 gap-4">
                <div class="col-span-8 lg:col-span-7 lg:col-start-2">
                    <div class="rounded-3xl border border-line bg-paper-grain px-2 py-8 shadow-sm sm:px-8">
                <div class="grid grid-cols-5 gap-x-1 gap-y-8">
                    <!-- Vintage rides -->
                    <div class="flex flex-col items-center px-1 text-center sm:px-3 lg:border-r lg:border-dashed lg:border-line">
                        <img src="/images/home/icon1.webp" alt="Vintage Rides" class="w-12 object-contain sm:w-20 lg:w-30" />
                        <h3 class="mt-3 font-display text-[11px] font-bold uppercase leading-tight tracking-wide text-ink sm:text-sm">Vintage Rides</h3>
                        <p class="mt-1 hidden text-[10px] leading-tight text-ink/60 sm:block sm:text-xs">Classic cars, timeless vibes</p>
                    </div>
                    <!-- Local flavors -->
                    <div class="flex flex-col items-center px-1 text-center sm:px-3 lg:border-r lg:border-dashed lg:border-line">
                        <img src="/images/home/icon2.webp" alt="Local Flavors" class="w-12 object-contain sm:w-20 lg:w-30" />
                        <h3 class="mt-3 font-display text-[11px] font-bold uppercase leading-tight tracking-wide text-ink sm:text-sm">Local Flavors</h3>
                        <p class="mt-1 hidden text-[10px] leading-tight text-ink/60 sm:block sm:text-xs">Authentic tastes, local favorites</p>
                    </div>
                    <!-- Hidden gems -->
                    <div class="flex flex-col items-center px-1 text-center sm:px-3 lg:border-r lg:border-dashed lg:border-line">
                        <img src="/images/home/icon3.webp" alt="Hidden Gems" class="w-12 object-contain sm:w-20 lg:w-30" />
                        <h3 class="mt-3 font-display text-[11px] font-bold uppercase leading-tight tracking-wide text-ink sm:text-sm">Hidden Gems</h3>
                        <p class="mt-1 hidden text-[10px] leading-tight text-ink/60 sm:block sm:text-xs">Explore offbeat and unique spots</p>
                    </div>
                    <!-- Local stories -->
                    <div class="flex flex-col items-center px-1 text-center sm:px-3 lg:border-r lg:border-dashed lg:border-line">
                        <img src="/images/home/icon4.webp" alt="Local Stories" class="w-12 object-contain sm:w-20 lg:w-30" />
                        <h3 class="mt-3 font-display text-[11px] font-bold uppercase leading-tight tracking-wide text-ink sm:text-sm">Local Stories</h3>
                        <p class="mt-1 hidden text-[10px] leading-tight text-ink/60 sm:block sm:text-xs">Fun, friendly &amp; knowledgeable guides</p>
                    </div>
                    <!-- Made with love -->
                    <div class="flex flex-col items-center px-1 text-center sm:px-3">
                        <img src="/images/home/icon5.webp" alt="Made with Love" class="w-12 object-contain sm:w-20 lg:w-30" />
                        <h3 class="mt-3 font-display text-[11px] font-bold uppercase leading-tight tracking-wide text-ink sm:text-sm">Made with Love</h3>
                        <p class="mt-1 hidden text-[10px] leading-tight text-ink/60 sm:block sm:text-xs">Proudly LGBTQ+ owned &amp; operated</p>
                    </div>
                </div>
            </div>
                </div>
            </div>
            
        </section>

        <!-- ============ POPULAR TOURS ============ -->
        <section id="popular" class="py-10 px-4">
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
                        class="group flex overflow-hidden rounded-2xl border border-line bg-[#fbeed9] shadow-sm transition hover:-translate-y-1 hover:shadow-lg sm:block"
                    >
                        <div class="aspect-square w-32 shrink-0 self-center overflow-hidden p-2 sm:w-auto sm:self-auto">
                            <img v-if="tour.image_url" :src="tour.image_url" :alt="tour.name" class="h-full w-full rounded-xl object-cover transition duration-500 group-hover:scale-105" />
                            <div v-else class="flex h-full items-center justify-center rounded-xl" :style="{ background: PALETTE[i % 4].bg }">
                                <span class="transition duration-500 group-hover:scale-110 text-5xl sm:text-7xl">{{ PALETTE[i % 4].emoji }}</span>
                            </div>
                        </div>
                        <div class="flex flex-1 flex-col justify-center p-4 text-left sm:block sm:p-5 sm:text-center">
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

            <!-- <div v-if="popular.length" class="mt-8 text-center">
                <RouterLink to="/tours" class="inline-flex items-center gap-2 rounded-md border-2 border-teal px-6 py-2.5 text-sm font-bold tracking-wide text-teal-ink transition hover:bg-teal hover:text-cream-soft">
                    XEM TẤT CẢ TOUR <span>→</span>
                </RouterLink>
            </div> -->
        </section>

        <!-- ============ CTA BANNER ============ -->
        <section class="py-0">
            <RouterLink to="/tours" class="block overflow-hidden ">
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
        <section id="moments" class="pt-4 -mb-6 bg-[#f9e8cd]">
            <div class="no-scrollbar flex items-center gap-2 overflow-x-auto pb-3 sm:gap-3">
                <!-- Label -->
                <div class="shrink-0 sm:pr-3 p-5 ml-4 mr-10">
                    <h2 class="font-script text-4xl leading-none text-rust sm:text-5xl">Moments</h2>
                    <p class="mt-1 font-display text-[11px] font-bold uppercase leading-tight tracking-[0.25em] text-ink/60">
                        From our<br />journeys
                    </p>
                </div>

                <!-- Tilted, overlapping polaroids -->
                <div
                    v-for="(src, i) in moments"
                    :key="i"
                    class="-ml-3 shrink-0 rounded-sm bg-white p-1.5 pb-2 shadow-lg ring-1 ring-black/5 transition duration-300 first:ml-0 hover:z-20 hover:scale-105 hover:rotate-0"
                    :style="{ transform: `rotate(${rotations[i]}deg)`, zIndex: 10 - i }"
                >
                    <img
                        :src="src"
                        alt="Moment from our journeys"
                        loading="lazy"
                        class="h-32 w-24 rounded-sm object-cover sm:h-40 sm:w-32"
                    />
                </div>
            </div>
        </section>
    </div>
</template>

<style scoped>
/* Con tem trang trí bên trái khối FEATURES (chỉ desktop). */
.features::before {
    content: '';
    position: absolute;
    left: -16px;
    top: -35%;
    height: 10rem;
    background: url('/images/home/tem-features.webp') center / contain no-repeat;
    filter: drop-shadow(0 4px 6px rgba(0, 0, 0, 0.15));
    z-index: 10;
    pointer-events: none;
}

@media (min-width: 1280px) {
    .features::before {
        width: 20rem;
    }
}

@media (max-width: 1023px) {
    .features::before {
        display: none;
    }
}
</style>
