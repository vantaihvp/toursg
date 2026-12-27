<script setup>
import { computed, onActivated, onMounted, ref } from "vue";
import { RouterLink, useRoute } from "vue-router";
import tourApi from "../services/tourApi";
import IconDisplay from "../components/IconDisplay.vue";
import { useHead } from "../composables/useHead";
import { imgLoading } from "../siteConfig";
import { isHtml, stripHtml } from "../utils/html";

const route = useRoute();
const tour = ref(null);
const loading = ref(true);
const notFound = ref(false);
const lightbox = ref(null);

// Descriptions written before the rich-text editor are plain text with real
// newlines; newer ones are HTML. Render each the way it was authored.
const descriptionIsHtml = computed(() => isHtml(tour.value?.description));
// Plain-text projection for the hero line and meta description, which must
// never show markup.
const descriptionText = computed(() => stripHtml(tour.value?.description));

const usd = (n) =>
    "USD " +
    Number(n || 0).toLocaleString("en-US", { maximumFractionDigits: 0 });

const gallery = computed(() => tour.value?.images ?? []);
// The hero's overlapping polaroids use the first 2 album (gallery) photos.
const heroPolaroids = computed(() => gallery.value.slice(0, 2));

const adultBase = computed(() => tour.value?.price_adult_usd ?? 0);
const adultFinal = computed(
    () => tour.value?.price_adult_usd_final ?? tour.value?.price_adult_usd ?? 0,
);
const childFinal = computed(
    () => tour.value?.price_child_usd_final ?? tour.value?.price_child_usd ?? 0,
);

// This tour's group-size discount rate (%) for n guests (mirrors the backend):
// the tier with the largest `min` threshold not exceeding the guest count.
const groupRate = (g) => {
    let best = 0,
        bestMin = 0;
    for (const tier of tour.value?.group_discounts ?? []) {
        const min = Number(tier.min) || 0,
            pct = Number(tier.percent) || 0;
        if (min > 0 && g >= min && min >= bestMin) {
            best = pct;
            bestMin = min;
        }
    }
    return best;
};

// Prices & savings table for 1–5 guests (original → discount → you pay).
const priceRows = computed(() =>
    [1, 2, 3, 4, 5].map((g) => {
        const original = g * adultBase.value;
        const rate = groupRate(g);
        const pay = Math.round(g * adultFinal.value * (1 - rate / 100));
        const pct = original > 0 ? Math.round((1 - pay / original) * 100) : 0;
        return { g, original, pct, pay, each: g ? Math.round(pay / g) : 0 };
    }),
);

// Quick facts: use the tour's own, else a sensible fallback.
const facts = computed(() => {
    const f = tour.value?.facts ?? [];
    if (f.length) return f;
    const d = tour.value?.duration_days ?? 1;
    return [
        { icon: "⏱", label: "Duration", value: `${d} day${d > 1 ? "s" : ""}` },
    ];
});

// An icon field is an uploaded image when it looks like a URL/path; else emoji.
const isImg = (v) => typeof v === "string" && /^(https?:\/\/|\/)/.test(v);

const highlights = computed(() => tour.value?.highlights ?? []);
const itinerary = computed(() => tour.value?.itinerary ?? []);
const inclusions = computed(() => tour.value?.inclusions ?? []);
const goodToKnow = computed(() => tour.value?.good_to_know ?? []);
const priceNotes = computed(() => tour.value?.price_notes ?? []);

useHead(() => ({
    title: tour.value
        ? tour.value.meta_title || `${tour.value.name} — The Retro Paths`
        : "Tour",
    description: tour.value
        ? tour.value.meta_description ||
          tour.value.tagline ||
          descriptionText.value ||
          ""
        : "",
    image: tour.value?.image_url || undefined,
    url: tour.value?.url,
    noindex: tour.value?.noindex,
}));

// Track the slug we've loaded so a KeepAlive-cached instance re-fetches
// when the user opens a DIFFERENT tour (same detail, same date otherwise stale).
const loadedSlug = ref(null);

async function load() {
    const slug = route.params.slug;
    if (slug === loadedSlug.value) return; // already showing this tour
    loading.value = true;
    notFound.value = false;
    try {
        tour.value = await tourApi.getBySlug(slug);
        loadedSlug.value = slug;
    } catch (e) {
        if (e.response?.status === 404) notFound.value = true;
    } finally {
        loading.value = false;
    }
}

onMounted(load);
// Fires when a cached instance is shown again — refetch only if the slug changed.
onActivated(load);
</script>

<template>
    <div class="px-3 py-6 sm:px-4 sm:py-4">
        <div v-if="loading" class="mx-auto max-w-6xl space-y-6">
            <div class="grid gap-6 lg:grid-cols-2">
                <div class="h-72 animate-pulse rounded-2xl bg-cream-soft"></div>
                <div class="h-72 animate-pulse rounded-2xl bg-cream-soft"></div>
            </div>
            <div class="h-40 animate-pulse rounded-2xl bg-cream-soft"></div>
        </div>

        <div v-else-if="notFound" class="py-20 text-center">
            <p class="font-display text-6xl font-black text-rust">404</p>
            <p class="mt-2 text-ink/70">This tour could not be found.</p>
            <RouterLink
                to="/tours"
                class="mt-6 inline-block font-bold text-teal-ink hover:text-rust"
                >← Browse all tours</RouterLink
            >
        </div>

        <template v-else-if="tour">
            <div class="mx-auto">
                <!-- Breadcrumb -->
                <nav
                    class="hidden flex items-center gap-1.5 text-xs font-medium text-ink/50"
                >
                    <RouterLink to="/" class="hover:text-rust">Home</RouterLink>
                    <span>/</span>
                    <RouterLink to="/tours" class="hover:text-rust"
                        >Tours</RouterLink
                    >
                    <span>/</span>
                    <span class="truncate text-ink/70">{{ tour.name }}</span>
                </nav>

                <!-- ===== HERO ===== -->
                <section
                    class="hero-detail-tour grid items-center gap-2 lg:grid-cols-10 lg:items-start lg:gap-6"
                >
                    <!-- Left: copy -->
                    <div class="mt-0 sm:mt-0 order-2 lg:order-1 lg:col-span-5 text-center">
                        <div v-if="tour.badge" class="flex items-center justify-center gap-2">
                            <!-- left wing -->
                            <svg viewBox="0 0 48 20" class="h-4 w-8 text-rust" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                                <path d="M46 3C30 3 16 5 4 9" />
                                <path d="M46 10C32 10 20 11 10 14" />
                                <path d="M46 16C34 16 24 17 16 19" />
                            </svg>
                            <span
                                class="inline-flex items-center gap-2 bg-[rgb(9_68_70)] px-8 py-1.5 font-display text-[18px] sm:text-[22px] font-bold uppercase tracking-widest text-cream-soft shadow-sm
                                [clip-path:polygon(0_0,100%_0,96%_50%,100%_100%,0_100%,4%_50%)]"
                            >
                                <span class="text-mustard">✦</span>
                                {{ tour.badge }}
                                <span class="text-mustard">✦</span>
                            </span>
                            <!-- right wing (mirrored) -->
                            <svg viewBox="0 0 48 20" class="h-4 w-8 -scale-x-100 text-rust" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                                <path d="M46 3C30 3 16 5 4 9" />
                                <path d="M46 10C32 10 20 11 10 14" />
                                <path d="M46 16C34 16 24 17 16 19" />
                            </svg>
                        </div>

                        <h1
                            class="text-center font-display block mt-3 text-4xl font-black uppercase leading-[1.35] text-rust sm:text-8xl lg:text-[70px]"
                        >
                            {{ tour.name }}
                        </h1>
                        <!-- diamond divider -->
                        <div class="mx-auto flex max-w-sm items-center gap-3">
                            <span class="h-px flex-1 bg-line"></span>
                            <span class="text-lg text-mustard">✦</span>
                            <span class="h-px flex-1 bg-line"></span>
                        </div>

                        <p
                            v-if="tour.tagline || tour.description"
                            class="text-center block mx-auto max-w-md font-script text-2xl sm:text-3xl leading-tight text-teal-ink"
                        >
                            {{ tour.tagline || descriptionText }}
                        </p>

                        <!-- Facts strip -->
                        <div
                            class="flex flex-wrap items-center justify-center-safe mt-3"
                        >
                            <div
                                v-for="(f, i) in facts"
                                :key="i"
                                class="flex flex-col justify-center text-center items-center gap-1 sm:gap-2.5 py-1 pr-5 not-first:pl-5 not-last:border-r border-rust not-last:border-dotted"
                            >
                                <span class="flex h-8 w-8 sm:h-12 sm:w-12 shrink-0 items-center justify-center text-2xl sm:text-4xl leading-none">
                                    <IconDisplay :value="f.icon" fallback="•" />
                                </span>
                                <div>
                                    <p
                                        class="hidden lg:block text-sm font-bold uppercase tracking-widest text-teal-ink"
                                    >
                                        {{ f.label }}
                                    </p>
                                    <p class="text-xs sm:text-sm uppercase font-bold text-teal-ink">
                                        {{ f.value }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right: image + scrapbook decor -->
                    <div class="px-4 -mt-[20px] sm:-mt-[80px] relative order-1 mb-6 lg:order-2 lg:col-span-5 lg:mb-0">
                        <div
                            style="z-index: 20;"
                            class="overflow-hidden rounded-2xl shadow-xl ring-1 ring-black/5 lg:rotate-[-4deg]"
                        >
                            <img
                                v-if="tour.image_url"
                                :src="tour.image_url"
                                :alt="tour.name"
                                class="w-full object-cover p-2 rounded-2xl"
                            />
                            <div
                                v-else
                                class="flex h-64 items-center justify-center"
                                style="
                                    background: linear-gradient(
                                        160deg,
                                        #bcd9d3,
                                        #e7d9b4
                                    );
                                "
                            >
                                <span style="font-size: 110px">🚙</span>
                            </div>
                        </div>
                        <span
                            v-if="tour.on_sale"
                            class="absolute -right-2 -top-2 rotate-6 rounded-full bg-rust px-3 py-1 font-display text-xs font-black uppercase tracking-wide text-cream-soft shadow-lg"
                            >Save {{ tour.discount_percent }}%</span
                        >

                        <!-- overlapping polaroids (bottom-left) — from the tour album -->
                        <div
                            v-if="heroPolaroids.length"
                            class="hidden absolute -bottom-20 sm:-bottom-30 left-3 sm:flex items-end"
                        >
                            <div
                                v-for="(img, i) in heroPolaroids"
                                :key="img.id"
                                class="rounded-sm bg-white p-1 pb-2.5 shadow-lg"
                                :class="i === 0 ? 'w-24 -rotate-6 sm:w-40' : 'w-30 rotate-6 sm:w-37'"
                            >
                                <img
                                    :src="img.url"
                                    :alt="img.alt || tour.name"
                                    :loading="imgLoading"
                                    decoding="async"
                                    class="block aspect-square w-full rounded-[1px] object-cover"
                                />
                            </div>
                        </div>

                        <!-- postmark stamp (bottom-right) — desktop only -->
                        <img
                            src="/images/tours/temsg.webp"
                            alt=""
                            class="absolute -right-3 -bottom-33 hidden w-20 rotate-6 drop-shadow-md sm:w-50 lg:block"
                        />
                    </div>
                </section>

                <!-- ===== HIGHLIGHTS ===== -->
                <section
                    v-if="highlights.length"
                    class="mt-10 sm:mt-30 rounded-3xl border border-line p-4 sm:p-8"
                >
                    <h2
                        class="flex justify-center gap-2 items-center text-center font-display text-xl sm:text-3xl font-bold uppercase tracking-wide text-teal-ink"
                    >
                        <svg viewBox="0 0 48 20" class="h-4 w-8 text-rust" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                                <path d="M46 3C30 3 16 5 4 9" />
                                <path d="M46 10C32 10 20 11 10 14" />
                                <path d="M46 16C34 16 24 17 16 19" />
                            </svg> Tour Highlights
                        <svg viewBox="0 0 48 20" class="h-4 w-8 text-rust" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                                <path d="M46 3C30 3 16 5 4 9" />
                                <path d="M46 10C32 10 20 11 10 14" />
                                <path d="M46 16C34 16 24 17 16 19" />
                            </svg>
                    </h2>
                    <div
                        class="no-scrollbar mt-6 flex gap-2 sm:gap-4 overflow-x-auto pb-3 lg:grid lg:grid-cols-5 lg:gap-0 lg:overflow-visible lg:pb-0"
                    >
                        <div
                            v-for="(h, i) in highlights"
                            :key="i"
                            class="w-36 shrink-0 px-0 sm:px-4 text-center lg:w-auto lg:not-first:border-l lg:not-first:border-dotted lg:not-first:border-line"
                        >
                            <div
                                class="mx-auto flex h-14 w-14 items-center justify-center overflow-hidden text-4xl leading-none"
                            >
                                <IconDisplay :value="h.icon" fallback="★" />
                            </div>
                            <p
                                class="mt-2 font-display text-xl font-bold text-ink"
                            >
                                {{ h.title }}
                            </p>
                            <p class="mt-1 text-sm leading-relaxed text-ink/60">
                                {{ h.text }}
                            </p>
                        </div>
                    </div>
                </section>

                <!-- ===== ITINERARY + PRICES ===== -->
                <div class="mt-8 grid gap-8 lg:grid-cols-5">
                    <!-- Itinerary -->
                    <section
                        v-if="itinerary.length"
                        class="rounded-3xl border border-line p-4 sm:p-8 lg:col-span-2"
                    >
                        <h2
                            class="text-center font-display text-xl sm:text-2xl font-bold uppercase tracking-wide text-teal-ink"
                        >
                            Itinerary
                        </h2>
                        <ol class="mt-6 grid grid-cols-2 gap-3 lg:block lg:space-y-0">
                            <li
                                v-for="(s, i) in itinerary"
                                :key="i"
                                class="rounded-2xl border border-line bg-cream-soft/40 p-4 text-center max-lg:odd:last:col-span-2 lg:relative lg:flex lg:w-auto lg:gap-4 lg:rounded-none lg:border-0 lg:bg-transparent lg:p-0 lg:pb-6 lg:text-left lg:last:pb-0"
                            >
                                <!-- dashed connector (desktop timeline only) -->
                                <span
                                    v-if="i < itinerary.length - 1"
                                    class="absolute left-[19px] top-10 hidden h-full border-l-2 border-dashed border-rust/30 lg:block"
                                ></span>
                                <span
                                    class="relative z-10 mx-auto flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full border-2 border-dashed border-rust/40 bg-cream-soft text-lg lg:mx-0"
                                >
                                    <IconDisplay :value="s.icon" fallback="📍" />
                                </span>
                                <div class="mt-2 lg:mt-0 lg:pt-0.5">
                                    <p
                                        v-if="s.time"
                                        class="font-display text-lg font-bold text-rust"
                                    >
                                        {{ s.time }}
                                    </p>
                                    <p class="text-lg font-bold text-ink">
                                        {{ s.title }}
                                    </p>
                                    <p
                                        v-if="s.text"
                                        class="mt-0.5 text-sm leading-relaxed text-ink/60"
                                    >
                                        {{ s.text }}
                                    </p>
                                </div>
                            </li>
                        </ol>
                    </section>

                    <!-- Prices & savings -->
                    <section
                        class="rounded-3xl border border-line p-4 sm:p-3"
                        :class="
                            itinerary.length ? 'lg:col-span-3' : 'lg:col-span-5'
                        "
                    >
                        <h2
                            class="text-center font-display text-xl sm:text-2xl font-bold uppercase tracking-wide text-teal-ink"
                        >
                            Prices &amp; Savings
                        </h2>

                        <div
                            class="mt-4 flex items-center justify-between gap-3 rounded-xl bg-mustard/15 px-4 py-2.5"
                        >
                        <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-rust text-lg text-cream-soft shadow-sm"
                                >👥</span>
                            <div
                                class="text-sm font-bold text-ink uppercase text-center "
                            >
                                
                                <div class="flex flex-col text-center uppercase">
                                    <p class="text-teal-ink text-xl font-bold">The more guests in your group,</p>
                                    <p class="text-rust text-xl font-bold">the more you save!</p>
                                </div>
                            </div>
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-rust text-lg text-cream-soft shadow-sm"
                                >👥</span>
                        </div>

                        <div class="mt-4 w-full uppercase">
                            <!-- Tiêu đề cột (Header) -->
                            <div
                                class="grid text-xs sm:text-base grid-cols-[1.2fr_1fr_1fr_1.2fr] items-center pb-2 text-[14px] font-bold tracking-wider text-teal-ink"
                            >
                                <div class="text-center">Guests</div>
                                <div class="text-center text-xs sm:text-base">
                                    Original Price
                                    <span
                                        class="block text-[14px] font-bold normal-case tracking-normal"
                                        >1 guest × N</span
                                    >
                                </div>
                                <div class="text-center">Discount</div>
                                <div class="text-center">You Pay</div>
                            </div>

                            <!-- Danh sách các hàng giá -->
                            <div class="flex flex-col gap-2">
                                <div
                                    v-for="r in priceRows"
                                    :key="r.g"
                                    class="grid grid-cols-[1.2fr_1fr_1fr_1.2fr] items-stretch rounded-xl overflow-hidden"
                                    :class="
                                        {
                                            1: 'bg-rust text-cream-soft',
                                            2: 'bg-[#f9e0ae]',
                                            3: 'bg-[#fce6c0]',
                                            4: 'bg-[#ecdbbf]',
                                        }[r.g] || 'bg-[#eee3d0]'
                                    "
                                >
                                    <!-- Cột 1: Số lượng khách (Thêm border bên phải) -->
                                    <div
                                        class="font-display text-sm sm:text-base font-bold px-2 sm:px-4 py-2.5 flex items-center border-r"
                                        :class="
                                            r.g === 1
                                                ? 'border-cream-soft/20 text-cream-soft'
                                                : r.g === 5
                                                  ? 'border-[#145346]/10 text-[#145346]'
                                                  : 'border-rust/10 text-rust'
                                        "
                                    >
                                        {{ r.g }}
                                        {{ r.g === 1 ? "Guest" : "Guests" }}
                                    </div>

                                    <!-- Cột 2: Giá gốc (Thêm border bên phải) -->
                                    <div
                                        class="text-right text-sm sm:text-base font-display font-bold px-2 sm:px-4  py-2.5 flex items-center justify-center  border-r"
                                        :class="
                                            r.g === 1
                                                ? 'border-cream-soft/20'
                                                : r.g === 5
                                                  ? 'border-[#145346]/10 text-[#145346]'
                                                  : 'border-rust/10 text-rust'
                                        "
                                    >
                                        <span
                                            :class="
                                                r.g > 1 && r.pct > 0
                                                    ? r.g === 5
                                                        ? 'custom-strike-teal'
                                                        : 'custom-strike-red'
                                                    : ''
                                            "
                                        >
                                            {{ usd(r.original) }}
                                        </span>
                                    </div>

                                    <!-- Cột 3: Phần trăm giảm giá (Thêm border bên phải) -->
                                    <div
                                        class="text-center font-display font-black text-sm px-2 sm:px-4  py-2.5 flex items-center justify-center border-r"
                                        :class="
                                            r.g === 1
                                                ? 'border-cream-soft/20 text-cream-soft/70'
                                                : r.g === 5
                                                  ? 'border-[#145346]/10 text-[#145346]'
                                                  : 'border-rust/10 text-rust'
                                        "
                                    >
                                        <span v-if="r.g === 1">–</span>
                                        <span v-else-if="r.pct > 0"
                                            >{{ r.pct }}% OFF</span
                                        >
                                        <span v-else>–</span>
                                    </div>

                                    <!-- Cột 4: Số tiền phải trả -->
                                    <div
                                        class="text-center px-2 sm:px-4  py-2.5 flex flex-col justify-center"
                                    >
                                        <span
                                            class="font-display text-sm sm:text-base font-black block leading-none"
                                            :class="
                                                r.g === 1
                                                    ? 'text-cream-soft'
                                                    : r.g === 5
                                                      ? 'text-[#145346]'
                                                      : 'text-rust'
                                            "
                                        >
                                            {{ usd(r.pay) }}
                                        </span>
                                        <span
                                            v-if="r.g > 1"
                                            class="block text-[9px] font-bold normal-case tracking-tight mt-1.5"
                                            :class="
                                                r.g === 5
                                                    ? 'text-[#145346]/70'
                                                    : 'text-rust/70'
                                            "
                                        >
                                            ({{ usd(r.each) }} each)
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Khung giá cho em bé ở dưới cùng -->
                        <div
                            v-if="childFinal > 0"
                            class="mt-2 flex items-center justify-between gap-3 rounded-xl bg-[#005f54] px-5 py-3 text-cream-soft shadow-md"
                        >
                            <span class="flex items-center gap-2 text-sm font-bold uppercase tracking-wide">
                                <span class="text-lg leading-none">🧒</span>
                                1 Kid
                                <span class="text-[10px] font-normal normal-case tracking-normal text-cream-soft/75">(under 120cm)</span>
                            </span>
                            <span class="font-display text-xl font-black whitespace-nowrap">{{ usd(childFinal) }}</span>
                        </div>

                        <RouterLink
                            to="/booking"
                            class="w-fit mx-auto mt-4 flex items-center justify-center gap-2 rounded-xl bg-rust px-8 py-3 font-display text-base font-bold uppercase tracking-wide text-cream-soft shadow-md transition hover:bg-rust-soft"
                        >
                            Book This Tour <span>→</span>
                        </RouterLink>

                        <div v-if="priceNotes.length" class="mt-4 flex items-end justify-between gap-3">
                            <ul class="space-y-1 text-lg text-ink/60">
                                <li v-for="(note, i) in priceNotes" :key="i" class="flex items-center gap-2">
                                    <span class="text-teal">✓</span> {{ note }}
                                </li>
                            </ul>
                        </div>
                    </section>
                </div>

                <!-- ===== INCLUSIONS ===== -->
                <section
                    v-if="inclusions.length"
                    class="mt-8 rounded-3xl border bg-[#e4e7d6] p-4 sm:p-6 order-teal"
                >
                    <h2
                        class="text-center font-display text-xl sm:text-2xl font-bold uppercase tracking-wide text-teal-ink"
                    >
                        Tour Inclusions
                    </h2>
                    <div
                        class="no-scrollbar mt-3 flex gap-4 overflow-x-auto pb-3 lg:grid lg:grid-cols-5 lg:gap-0 lg:overflow-visible lg:pb-0 lg:max-w-[88%]"
                    >
                        <div
                            v-for="(inc, i) in inclusions"
                            :key="i"
                            class="w-36 shrink-0 px-0 sm:px-4 text-center lg:w-auto lg:not-first:border-l lg:not-first:border-dotted lg:not-first:border-[#c4765e]"
                        >
                            <div
                                class="mx-auto flex h-12 w-12 items-center justify-center overflow-hidden text-4xl leading-none"
                            >
                                <IconDisplay :value="inc.icon" fallback="✓" />
                            </div>
                            <p
                                class="mt-1.5 font-display text-lg font-bold text-ink"
                            >
                                {{ inc.title }}
                            </p>
                            <p class="text-sm text-ink/60">{{ inc.text }}</p>
                        </div>
                    </div>
                </section>

                <!-- ===== GOOD TO KNOW ===== -->
                <section
                    v-if="goodToKnow.length"
                    class="relative mt-4 rounded-3xl border border-teal bg-[#e4e7d6] p-4 sm:p-4 sm:px-8"
                >
                    <h2
                        class="font-display text-xl font-bold uppercase tracking-wide text-teal-ink"
                    >
                        Good to Know
                    </h2>
                    <ul
                        class="mt-4 grid gap-x-8 gap-y-2.5 sm:max-w-3xl sm:grid-cols-2"
                    >
                        <li
                            v-for="(g, i) in goodToKnow"
                            :key="i"
                            class="flex items-start gap-2.5 text-lg text-ink/80"
                        >
                            <span
                                class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-teal/15 text-xs text-teal-ink"
                                >✓</span
                            >
                            {{ g }}
                        </li>
                    </ul>
                    <img
                        src="/images/tours/temsg.webp"
                        alt=""
                        class="pointer-events-none absolute -right-2 bottom-2 hidden w-50 rotate-3 opacity-95 sm:block"
                    />
                </section>

                <!-- ===== ABOUT (description fallback) ===== -->
                <section
                    v-if="tour.description"
                    class="mt-8 rounded-3xl border border-line bg-white p-4 sm:p-8"
                >
                    <h2 class="font-display text-xl sm:text-3xl text-teal">
                        About this tour
                    </h2>
                    <div
                        v-if="descriptionIsHtml"
                        class="tour-description mt-3 leading-relaxed text-ink/80"
                        v-html="tour.description"
                    ></div>
                    <p
                        v-else
                        class="mt-3 whitespace-pre-line leading-relaxed text-ink/80"
                    >
                        {{ tour.description }}
                    </p>
                </section>

                <!-- ===== GALLERY ===== -->
                <section v-if="gallery.length" class="mt-8">
                    <!-- <h2 class="text-center font-runavess text-5xl text-rust">
                        Gallery
                    </h2> -->
                    <div class="mt-4 grid grid-cols-3 gap-3 sm:grid-cols-4">
                        <button
                            v-for="img in gallery"
                            :key="img.id"
                            type="button"
                            class="group aspect-square overflow-hidden rounded-xl border border-line bg-white shadow-sm"
                            @click="lightbox = img.url"
                        >
                            <img
                                :src="img.url"
                                :alt="img.alt || tour.name"
                                :loading="imgLoading"
                                decoding="async"
                                class="h-full w-full object-cover transition duration-500 group-hover:scale-110"
                            />
                        </button>
                    </div>
                </section>

                <!-- CTA footer -->
                <div class="mt-10 text-center">
                    <p class="font-script text-2xl text-teal-ink">
                        We can't wait to show you
                    </p>
                    <p
                        class="font-display text-3xl font-black uppercase tracking-wide text-rust"
                    >
                        The Retro Way of Saigon!
                    </p>
                    <RouterLink
                        to="/booking"
                        class="mt-4 inline-flex items-center gap-2 rounded-xl bg-rust px-8 py-3.5 font-display text-base font-bold uppercase tracking-wide text-cream-soft shadow-md transition hover:bg-rust-soft"
                    >
                        Book This Tour <span>→</span>
                    </RouterLink>
                </div>
            </div>
        </template>

        <!-- Lightbox -->
        <Transition
            enter-active-class="transition"
            enter-from-class="opacity-0"
            leave-active-class="transition"
            leave-to-class="opacity-0"
        >
            <div
                v-if="lightbox"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-6"
                @click="lightbox = null"
            >
                <img
                    :src="lightbox"
                    class="max-h-[90vh] max-w-full rounded-lg shadow-2xl"
                    alt="preview"
                />
            </div>
        </Transition>
    </div>
</template>
<style lang="css" scoped>
/* Đường gạch chéo màu đỏ cho hàng 2, 3, 4 */
.custom-strike-red {
    position: relative;
    display: inline-block;
}
.custom-strike-red::after {
    content: "";
    position: absolute;
    left: -2px;
    right: -2px;
    top: 50%;
    height: 2px;
    background: #e53e3e; /* Màu đỏ tươi line-through */
    transform: rotate(-6deg); /* Tạo độ chéo nhẹ như viết tay */
}

/* Đường gạch chéo màu xanh cho hàng 5 */
.custom-strike-teal {
    position: relative;
    display: inline-block;
}
.custom-strike-teal::after {
    content: "";
    position: absolute;
    left: -2px;
    right: -2px;
    top: 50%;
    height: 2px;
    background: #0f766e; /* Màu xanh gạch ngang cho hàng Teal */
    transform: rotate(-6deg);
}

/* Rich-text tour description. Mirrors .blog-content in BlogPost.vue so an
   editor sees the same result in both places, tuned to the vintage palette. */
.tour-description :deep(h1) { font-family: 'Playfair Display', serif; font-size: 1.9rem; font-weight: 800; color: #1e5b53; margin: 1.1em 0 0.45em; }
.tour-description :deep(h2) { font-family: 'Playfair Display', serif; font-size: 1.6rem; font-weight: 800; color: #1e5b53; margin: 1em 0 0.4em; }
.tour-description :deep(h3) { font-size: 1.25rem; font-weight: 700; color: #47392a; margin: 0.9em 0 0.35em; }
.tour-description :deep(h4) { font-size: 1.05rem; font-weight: 700; color: #47392a; margin: 0.8em 0 0.3em; }
.tour-description :deep(p) { margin: 0.7em 0; line-height: 1.8; }
.tour-description :deep(ul) { list-style: disc; padding-left: 1.5em; margin: 0.7em 0; }
.tour-description :deep(ol) { list-style: decimal; padding-left: 1.5em; margin: 0.7em 0; }
.tour-description :deep(li) { margin: 0.25em 0; }
.tour-description :deep(blockquote) { border-left: 4px solid #3a8b81; padding-left: 1em; font-style: italic; color: #6b5d4a; margin: 0.9em 0; }
.tour-description :deep(a) { color: #c34a24; text-decoration: underline; }
.tour-description :deep(strong) { font-weight: 700; }
.tour-description :deep(img) { max-width: 100%; height: auto; border-radius: 0.75rem; }
/* Tables from the rich-text editor. Full width on desktop; below sm the table
   becomes its own scroll container so a wide table cannot force the whole page
   to scroll sideways. */
.tour-description :deep(table) { width: 100%; border-collapse: collapse; margin: 1em 0; font-size: 0.95em; }
.tour-description :deep(th), .tour-description :deep(td) { border: 1px solid #e2d2ab; padding: 0.55em 0.8em; vertical-align: top; }
.tour-description :deep(th) { background: #fbf5e6; color: #1e5b53; font-weight: 700; text-align: left; }
.tour-description :deep(tbody tr:nth-child(even)) { background: rgba(251, 245, 230, 0.5); }
@media (max-width: 640px) {
    .tour-description :deep(table) { display: block; overflow-x: auto; }
}
</style>
