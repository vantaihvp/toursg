<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import tourApi from '../services/tourApi';
import momentApi from '../services/momentApi';
import slideApi from '../services/slideApi';
import settingsApi from '../services/settingsApi';
import { useHead } from '../composables/useHead';
import { imgLoading } from '../siteConfig';
import { stripHtml } from '../utils/html';

// Featured tours pulled live from the API.
const popular = ref([]);
const loadingTours = ref(true);

// Số cột desktop khớp với số tour (tên class viết đầy đủ để Tailwind quét được).
const popularGridClass = computed(() => {
    const n = loadingTours.value ? 4 : popular.value.length;
    return {
        1: 'sm:grid-cols-1 sm:mx-auto sm:max-w-sm',
        2: 'sm:grid-cols-2 lg:mx-auto lg:max-w-3xl',
        3: 'sm:grid-cols-2 lg:grid-cols-3',
    }[n] ?? 'sm:grid-cols-2 lg:grid-cols-4';
});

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

// SEO trang chủ (quản lý trong CMS → Cài đặt → SEO trang chủ).
const site = ref({ site_name: 'The Retro Paths', tagline: 'Saigon Vintage Tours', seo: {} });

const absUrl = (path) => {
    if (!path) return '';
    if (/^https?:\/\//.test(path)) return path;
    const origin = typeof window !== 'undefined' ? window.location.origin : '';
    return origin + (path.startsWith('/') ? path : '/' + path);
};

onMounted(async () => {
    try {
        site.value = await settingsApi.publicSettings();
    } catch {
        // keep defaults
    }
});

useHead(() => {
    const s = site.value || {};
    const seo = s.seo || {};
    const name = s.site_name || 'The Retro Paths';
    const tagline = s.tagline || 'Saigon Vintage Tours';
    return {
        title: seo.title || `${name} — ${tagline}`,
        description:
            seo.description ||
            `${tagline}. ${s.address || ''}`.trim() ||
            'Explore Saigon the retro way — timeless rides, unforgettable memories.',
        keywords: seo.keywords || '',
        image: absUrl(seo.image || '/images/home/logo.webp'),
        url: absUrl('/'),
        noindex: false,
    };
});

// Hero slideshow (quản lý trong CMS).
const heroSlides = ref([]);
const heroIndex = ref(0);
let heroTimer = null;

onMounted(async () => {
    try {
        const res = await slideApi.list();
        heroSlides.value = res.data ?? [];
    } catch {
        heroSlides.value = [];
    }
    if (heroSlides.value.length > 1) {
        heroTimer = setInterval(() => {
            heroIndex.value = (heroIndex.value + 1) % heroSlides.value.length;
        }, 4500);
    }
});
onBeforeUnmount(() => {
    if (heroTimer) clearInterval(heroTimer);
});

// Moments load động từ API (quản lý trong CMS).
const moments = ref([]);
// Số moment tối đa hiển thị ở trang chủ (thêm/bớt trong CMS → tự đủ tới mức này).
const MOMENTS_ON_HOME = 7;
const homeMoments = computed(() => moments.value.slice(0, MOMENTS_ON_HOME));
const rotations = [-4, 3, -3, 4, -2, 3, -3, 2, -4, 3]; // độ nghiêng kiểu ảnh dán (lặp vòng)
const rotate = (i) => rotations[i % rotations.length];

onMounted(async () => {
    try {
        const res = await momentApi.list();
        moments.value = res.data ?? [];
    } catch {
        moments.value = [];
    }
});

// Lightbox (thư viện xem ảnh moments).
const lightboxIndex = ref(null);
const openLightbox = (i) => { lightboxIndex.value = i; };
const closeLightbox = () => { lightboxIndex.value = null; };
const prevMoment = () => { lightboxIndex.value = (lightboxIndex.value - 1 + homeMoments.value.length) % homeMoments.value.length; };
const nextMoment = () => { lightboxIndex.value = (lightboxIndex.value + 1) % homeMoments.value.length; };

const onKey = (e) => {
    if (lightboxIndex.value === null) return;
    if (e.key === 'Escape') closeLightbox();
    else if (e.key === 'ArrowLeft') prevMoment();
    else if (e.key === 'ArrowRight') nextMoment();
};
onMounted(() => window.addEventListener('keydown', onKey));
onBeforeUnmount(() => window.removeEventListener('keydown', onKey));

// Khoá cuộn nền khi mở lightbox.
watch(lightboxIndex, (v) => {
    document.body.style.overflow = v === null ? '' : 'hidden';
});
</script>

<template>
    <div>
        <!-- ============ HERO ============ -->
        <section class="pb-2 pt-2 mt-0 sm:-mt-[95px]">
            <div class="grid items-center gap-8 lg:grid-cols-12">
                <!-- Left copy -->
                <div class="relative lg:col-span-4 sm:pl-4">
                    <!-- Real H1 for SEO/accessibility; the headline image stays as the visual. -->
                    <h1 class="sr-only">Explore Saigon the Retro Way — Vintage Vespa &amp; Classic Car Tours</h1>

                    <div>
                        <img class="" style="margin: auto; width: 320px;" src="/images/home/explore.webp" alt="Explore Saigon the retro way — vintage Vespa and classic car tours" />
                        <div style="text-align: center;
                            font-size: 22px;
                            color: #000;
                            line-height: normal;
                            margin-top: 16px;"><p>Timeless rides.</p><p>Unforgettable memories.</p></div>
                    </div>

                    <div class="mt-7 flex flex-wrap items-center gap-4 justify-center">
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

                <!-- Right framed photo — slideshow (managed in CMS) -->
                <div class="relative w-full lg:col-span-8">
                    <div v-if="heroSlides.length" class="relative w-full overflow-hidden">
                        <Transition name="hero-fade">
                            <img
                                :key="heroSlides[heroIndex].id"
                                :src="heroSlides[heroIndex].image_url"
                                :alt="heroSlides[heroIndex].caption || 'Explore Saigon the retro way'"
                                class="h-auto w-full"
                            />
                        </Transition>
                    </div>
                    <img
                        v-else
                        src="/images/home/sl1.webp"
                        alt="Explore Saigon the retro way"
                        class="h-auto w-full"
                    />
                </div>
            </div>
        </section>

        <!-- ============ FEATURES ============ -->
        <section class="features relative py-4 px-1 sm:px-4 ms:px-4">
            <div class="grid grid-cols-8 gap-4">
                <div class="col-span-8 lg:col-span-7 lg:col-start-2">
                    <div class="rounded-3xl sm:border border-line bg-paper-grain px-2 sm:py-8 sm:shadow-sm sm:px-8">
                <div class="no-scrollbar flex gap-x-2 overflow-x-auto pb-2 sm:grid sm:grid-cols-5 sm:gap-x-1 sm:gap-y-8 sm:overflow-visible sm:pb-0">
                    <!-- Vintage rides -->
                    <div class="feature-item flex w-24 shrink-0 flex-col items-center px-1 text-center sm:w-auto sm:px-3 lg:border-r lg:border-dashed lg:border-line">
                        <img src="/images/home/icon1.webp" alt="Vintage Rides" class="feature-icon w-20 object-contain lg:w-30" />
                        <h3 class="mt-3 font-display text-[11px] font-bold uppercase leading-tight tracking-wide text-ink sm:text-sm">Vintage Rides</h3>
                        <p class="mt-1 hidden text-[10px] leading-tight text-ink/60 sm:block sm:text-xs">Classic cars, timeless vibes</p>
                    </div>
                    <!-- Local flavors -->
                    <div class="feature-item flex w-24 shrink-0 flex-col items-center px-1 text-center sm:w-auto sm:px-3 lg:border-r lg:border-dashed lg:border-line">
                        <img src="/images/home/icon2.webp" alt="Local Flavors" class="feature-icon object-contain w-20 lg:w-30" />
                        <h3 class="mt-3 font-display text-[11px] font-bold uppercase leading-tight tracking-wide text-ink sm:text-sm">Local Flavors</h3>
                        <p class="mt-1 hidden text-[10px] leading-tight text-ink/60 sm:block sm:text-xs">Authentic tastes, local favorites</p>
                    </div>
                    <!-- Hidden gems -->
                    <div class="feature-item flex w-24 shrink-0 flex-col items-center px-1 text-center sm:w-auto sm:px-3 lg:border-r lg:border-dashed lg:border-line">
                        <img src="/images/home/icon3.webp" alt="Hidden Gems" class="feature-icon object-contain w-20 lg:w-30" />
                        <h3 class="mt-3 font-display text-[11px] font-bold uppercase leading-tight tracking-wide text-ink sm:text-sm">Hidden Gems</h3>
                        <p class="mt-1 hidden text-[10px] leading-tight text-ink/60 sm:block sm:text-xs">Explore offbeat and unique spots</p>
                    </div>
                    <!-- Local stories -->
                    <div class="feature-item flex w-24 shrink-0 flex-col items-center px-1 text-center sm:w-auto sm:px-3 lg:border-r lg:border-dashed lg:border-line">
                        <img src="/images/home/icon4.webp" alt="Local Stories" class="feature-icon object-contain w-20 lg:w-30" />
                        <h3 class="mt-3 font-display text-[11px] font-bold uppercase leading-tight tracking-wide text-ink sm:text-sm">Local Stories</h3>
                        <p class="mt-1 hidden text-[10px] leading-tight text-ink/60 sm:block sm:text-xs">Fun, friendly &amp; knowledgeable guides</p>
                    </div>
                    <!-- Made with love -->
                    <div class="feature-item flex w-24 shrink-0 flex-col items-center px-1 text-center sm:w-auto sm:px-3">
                        <img src="/images/home/icon5.webp" alt="Made with Love" class="feature-icon object-contain w-20 lg:w-30" />
                        <h3 class="mt-3 font-display text-[11px] font-bold uppercase leading-tight tracking-wide text-ink sm:text-sm">Made with Love</h3>
                        <p class="mt-1 hidden text-[10px] leading-tight text-ink/60 sm:block sm:text-xs">Proudly LGBTQ+ owned &amp; operated</p>
                    </div>
                </div>
            </div>
                </div>
            </div>
            
        </section>

        <!-- ============ POPULAR TOURS ============ -->
        <section id="popular" class="py-4 sm:py-10 px-2 sm:px-4">
            <div class="mb-2 sm:mb-8 flex items-center justify-center gap-3">
                <span class="text-mustard">〰️</span>
                <h2 class="font-script text-4xl text-teal sm:text-5xl">Our Popular Tours</h2>
                <span class="text-mustard">〰️</span>
            </div>

            <div class="grid gap-6 sm:gap-6" :class="popularGridClass">
                <template v-if="loadingTours">
                    <div v-for="i in 4" :key="i" class="h-80 animate-pulse rounded-2xl bg-cream-soft"></div>
                </template>
                <template v-else-if="popular.length">
                    <RouterLink
                        v-for="(tour, i) in popular"
                        :key="tour.id"
                        :to="`/tours/${tour.slug}`"
                        class="group flex overflow-hidden rounded-2xl border-0 sm:border border-line sm:bg-[#fbeed9] sm:shadow-sm transition hover:-translate-y-1 hover:shadow-lg sm:block"
                    >
                        <div class="aspect-square w-32 shrink-0 self-center overflow-hidden p-0 sm:p-2 sm:w-auto sm:self-auto">
                            <img v-if="tour.image_url" :src="tour.image_url" :alt="tour.name" :loading="imgLoading" decoding="async" class="h-full w-full rounded-xl object-cover transition duration-500 group-hover:scale-105" />
                            <div v-else class="flex h-full items-center justify-center rounded-xl" :style="{ background: PALETTE[i % 4].bg }">
                                <span class="transition duration-500 group-hover:scale-110 text-5xl sm:text-7xl">{{ PALETTE[i % 4].emoji }}</span>
                            </div>
                        </div>
                        <div class="flex flex-1 flex-col justify-center p-1 pl-4 sm:pl-1 text-left sm:block sm:p-5 sm:text-center">
                            <h3 class="font-runavess text-lg sm:text-lg font-bold uppercase tracking-wide" :class="`text-${PALETTE[i % 4].color}`">
                                {{ tour.name }}
                            </h3>
                            <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-ink/70">{{ stripHtml(tour.description) || 'Một hành trình vintage đáng nhớ qua Sài Gòn.' }}</p>
                            <span class="mt-4 inline-flex items-center gap-1.5 text-[10px] sm:text-xs font-bold tracking-widest transition" :class="`text-${PALETTE[i % 4].color}`">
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
        <section v-if="homeMoments.length" id="moments" class="pt-4 -mb-6 bg-[#f9e8cd]">
            <div class="flex flex-col sm:flex-row sm:items-center sm:gap-3">
                <!-- Label -->
                <div class="shrink-0 text-center mb-4 sm:mb-0 items-baseline gap-3 px-5 pt-4 ml-4 mr-10 block sm:pr-3 sm:pt-5 sm:pb-5">
                    <h2 class="font-script text-4xl leading-none text-rust sm:text-5xl">Moments</h2>
                    <p class="font-display text-[11px] font-bold uppercase leading-tight tracking-[0.25em] text-ink/60 sm:mt-1">
                        From our<br class="hidden sm:inline" />journeys
                    </p>
                </div>

                <!-- Tilted, overlapping polaroids -->
                <div class="no-scrollbar flex items-center overflow-x-auto pl-0 sm:pl-3 px-5 pb-3 sm:px-0">
                    <div
                        v-for="(m, i) in homeMoments"
                        :key="m.id"
                        class="-ml-3 shrink-0 cursor-pointer rounded-sm bg-white p-1.5 pb-2 shadow-lg ring-1 ring-black/5 transition duration-300 first:ml-0 hover:z-20 hover:scale-105 hover:rotate-0"
                        :style="{ transform: `rotate(${rotate(i)}deg)`, zIndex: 20 - i }"
                        @click="openLightbox(i)"
                    >
                        <img
                            :src="m.image_url"
                            :alt="m.caption || 'Moment from our journeys'"
                            :loading="imgLoading"
                            decoding="async"
                            class="h-32 w-24 rounded-sm object-cover sm:h-40 sm:w-32"
                        />
                    </div>
                </div>
            </div>
        </section>

        <!-- Lightbox thư viện cho Moments -->
        <Teleport to="body">
            <Transition name="lb-fade">
                <div
                    v-if="lightboxIndex !== null"
                    class="fixed inset-0 z-100 flex items-center justify-center bg-black/85 p-4"
                    @click.self="closeLightbox"
                >
                    <!-- Close -->
                    <button
                        class="absolute right-4 top-4 flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/25"
                        aria-label="Close"
                        @click="closeLightbox"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-6 w-6"><path d="M6 6l12 12M18 6 6 18" /></svg>
                    </button>

                    <!-- Prev (desktop side arrow) -->
                    <button
                        class="absolute left-3 hidden h-11 w-11 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/25 sm:left-6 sm:flex"
                        aria-label="Previous"
                        @click.stop="prevMoment"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-7 w-7"><path d="M15 6l-6 6 6 6" /></svg>
                    </button>

                    <!-- Notebook page with the photo taped on -->
                    <div class="lb-notebook relative w-[min(92vw,460px)] rounded-md px-6 pb-8 pt-9" @click.stop>
                        <!-- Spiral binding -->
                        <div class="lb-spiral">
                            <span v-for="n in 16" :key="n"></span>
                        </div>
                        <!-- Polaroid photo -->
                        <div
                            class="lb-photo mx-auto w-fit bg-white p-3 shadow-xl"
                            :style="{ transform: `rotate(${rotate(lightboxIndex) / 2}deg)` }"
                        >
                            <img
                                :src="homeMoments[lightboxIndex].image_url"
                                :alt="homeMoments[lightboxIndex].caption || 'Moment from our journeys'"
                                class="block max-h-[58vh] max-w-full object-contain"
                            />
                            <p class="mt-3 pb-1 text-center font-script text-2xl leading-none text-rust">{{ homeMoments[lightboxIndex].caption || 'From our journeys' }}</p>
                        </div>
                    </div>

                    <!-- Next (desktop side arrow) -->
                    <button
                        class="absolute right-3 hidden h-11 w-11 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/25 sm:right-6 sm:flex"
                        aria-label="Next"
                        @click.stop="nextMoment"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-7 w-7"><path d="M9 6l6 6-6 6" /></svg>
                    </button>

                    <!-- Counter (desktop) -->
                    <div class="absolute bottom-5 left-1/2 hidden -translate-x-1/2 rounded-full bg-white/10 px-4 py-1.5 text-sm font-semibold text-white sm:block">
                        {{ lightboxIndex + 1 }} / {{ homeMoments.length }}
                    </div>

                    <!-- Controls (mobile) -->
                    <div class="absolute bottom-5 left-1/2 flex -translate-x-1/2 items-center gap-4 sm:hidden">
                        <button
                            class="flex h-11 w-11 items-center justify-center rounded-full bg-white/15 text-white transition active:bg-white/30"
                            aria-label="Previous"
                            @click.stop="prevMoment"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-6 w-6"><path d="M15 6l-6 6 6 6" /></svg>
                        </button>
                        <span class="min-w-14 text-center text-sm font-semibold text-white">{{ lightboxIndex + 1 }} / {{ homeMoments.length }}</span>
                        <button
                            class="flex h-11 w-11 items-center justify-center rounded-full bg-white/15 text-white transition active:bg-white/30"
                            aria-label="Next"
                            @click.stop="nextMoment"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-6 w-6"><path d="M9 6l6 6-6 6" /></svg>
                        </button>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>

<style scoped>
/* Hero slideshow crossfade */
.hero-fade-enter-active,
.hero-fade-leave-active {
    transition: opacity 0.8s ease;
}
.hero-fade-enter-from,
.hero-fade-leave-to {
    opacity: 0;
}
.hero-fade-leave-active {
    position: absolute;
    inset: 0;
}

/* Lightbox fade */
.lb-fade-enter-active,
.lb-fade-leave-active {
    transition: opacity 0.25s ease;
}
.lb-fade-enter-from,
.lb-fade-leave-to {
    opacity: 0;
}

/* Lightbox kiểu quyển vở: giấy kẻ ngang + lề đỏ + gáy lò xo */
.lb-notebook {
    background-color: #fbf3e0;
    background-image: repeating-linear-gradient(
        #fbf3e0 0 27px,
        rgba(58, 139, 129, 0.18) 27px 28px
    );
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.55);
}
.lb-notebook::before {
    content: '';
    position: absolute;
    top: 14px;
    bottom: 14px;
    left: 34px;
    width: 2px;
    background: #d76b5a;
    opacity: 0.65;
}
.lb-spiral {
    position: absolute;
    top: -13px;
    left: 18px;
    right: 18px;
    display: flex;
    justify-content: space-between;
    pointer-events: none;
}
.lb-spiral span {
    width: 9px;
    height: 25px;
    border-radius: 5px;
    background: linear-gradient(180deg, #e2e2e2, #8f8f8f);
    box-shadow:
        inset 0 -1px 2px rgba(0, 0, 0, 0.45),
        0 1px 1px rgba(0, 0, 0, 0.35);
}
.lb-photo {
    max-width: 88%;
}

/* Nhịp đập chạy lần lượt qua từng icon FEATURES rồi lặp lại từ đầu. */
.feature-icon {
    animation: feature-beat 2s ease-in-out infinite;
    transform-origin: center;
    will-change: transform;
}
.feature-item:nth-child(1) .feature-icon { animation-delay: 0s; }
.feature-item:nth-child(2) .feature-icon { animation-delay: 0.2s; }
.feature-item:nth-child(3) .feature-icon { animation-delay: 0.4s; }
.feature-item:nth-child(4) .feature-icon { animation-delay: 0.6s; }
.feature-item:nth-child(5) .feature-icon { animation-delay: 0.8s; }

@keyframes feature-beat {
    0%   { transform: scale(1); }
    8%   { transform: scale(1.2); }
    16%  { transform: scale(0.97); }
    24%  { transform: scale(1.08); }
    32%  { transform: scale(1); }
    100% { transform: scale(1); }
}

@media (prefers-reduced-motion: reduce) {
    .feature-icon { animation: none; }
}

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
