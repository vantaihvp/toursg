<script setup>
import { computed, onMounted, reactive, ref, watch } from "vue";
import { useRouter } from "vue-router";
import { useToast } from "../composables/useToast";
import IconDisplay from "../components/IconDisplay.vue";
import bookingApi from "../services/bookingApi";
import tourApi from "../services/tourApi";
import settingsApi from "../services/settingsApi";
import { countries, flag } from "../data/countries";
import { imgLoading } from "../siteConfig";
import { setBooking } from "../stores/bookingHandoff";
import { stripHtml } from "../utils/html";

const router = useRouter();
// Booking config from the CMS (Settings → Bookings).
const bookingCfg = ref({
    tour_time: "6:30 PM – 10:00 PM",
    pickup: "District 1",
    vnd_rate: 0,
    bank: { name: "", account_name: "", account_number: "", note: "" },
});

// Google reCAPTCHA v3 (anti-spam), configured in the CMS.
const recaptcha = ref({ enabled: false, site_key: "" });
function loadRecaptcha(siteKey) {
    if (document.getElementById("recaptcha-v3")) return;
    const s = document.createElement("script");
    s.id = "recaptcha-v3";
    s.src = `https://www.google.com/recaptcha/api.js?render=${siteKey}`;
    s.async = true;
    document.head.appendChild(s);
}
async function recaptchaToken() {
    if (
        !recaptcha.value.enabled ||
        !recaptcha.value.site_key ||
        !window.grecaptcha
    )
        return "";
    try {
        await new Promise((resolve) => window.grecaptcha.ready(resolve));
        return await window.grecaptcha.execute(recaptcha.value.site_key, {
            action: "booking",
        });
    } catch {
        return "";
    }
}

const toast = useToast();
const submitting = ref(false);

// Tours loaded from the database via the API.
const tours = ref([]);
const loadingTours = ref(true);
const PALETTE = [
    { emoji: "🚌", bg: "linear-gradient(160deg,#bcd9d3,#e7d9b4)" },
    { emoji: "🚗", bg: "linear-gradient(160deg,#e8c39a,#e7d1a6)" },
    { emoji: "🚙", bg: "linear-gradient(160deg,#c7dbe4,#dfe7d2)" },
    { emoji: "🚐", bg: "linear-gradient(160deg,#f0c27b,#e9a05a)" },
];
const placeholder = (i) => PALETTE[i % PALETTE.length];

// Selection. Guest counts are now PER TOUR (see tourGuests below).
const selectedIds = ref([]);

onMounted(async () => {
    try {
        const res = await tourApi.list({ per_page: 12 });
        tours.value = res.data ?? [];
        // No tour is selected by default — the customer picks explicitly.
    } finally {
        loadingTours.value = false;
        // Restore any in-progress booking saved before an F5 refresh.
        loadDraft();
    }

    try {
        const s = await settingsApi.publicSettings();
        if (s.booking) bookingCfg.value = { ...bookingCfg.value, ...s.booking };
        if (s.recaptcha?.enabled && s.recaptcha.site_key) {
            recaptcha.value = { enabled: true, site_key: s.recaptcha.site_key };
            loadRecaptcha(s.recaptcha.site_key);
        }
    } catch {
        // Booking still works without anti-spam configured.
    }
});

// Date — default a week out so the calendar shows a picked date.
const defaultDate = new Date();
defaultDate.setDate(defaultDate.getDate() + 7);
defaultDate.setHours(0, 0, 0, 0);

// Each selected tour has its OWN date + add-ons + guest counts (tours are independent).
const tourDates = reactive({}); // { [tourId]: Date }
const tourAddons = reactive({}); // { [tourId]: string[] } chosen add-on names
const tourGuests = reactive({}); // { [tourId]: { adults, children, infants } }
const tourBackups = reactive({}); // { [tourId]: Date|null } per-tour backup date
const tourTimes = reactive({}); // { [tourId]: slotLabel } chosen tour-time slot
function ensureTourState(id) {
    if (!tourDates[id]) tourDates[id] = new Date(defaultDate);
    if (!tourAddons[id]) tourAddons[id] = [];
    if (!tourGuests[id])
        tourGuests[id] = { adults: 1, children: 0, infants: 0 };
    if (!(id in tourBackups)) tourBackups[id] = null;
    if (!(id in tourTimes)) tourTimes[id] = "";
}
const gOf = (id) => tourGuests[id] || { adults: 1, children: 0, infants: 0 };

// Tour-time slots: use the tour's CMS-defined slots, or sensible defaults.
const DEFAULT_SLOTS = [
    { label: "Morning", time: "08:00 – 12:00", icon: "morning" },
    { label: "Afternoon", time: "13:00 – 17:00", icon: "afternoon" },
    { label: "Night", time: "18:00 – 22:00", icon: "night" },
];
const slotsFor = (t) =>
    t.time_slots && t.time_slots.length ? t.time_slots : DEFAULT_SLOTS;
const slotGlyph = (icon) =>
    ({ morning: "☀️", afternoon: "🌤️", night: "🌙" })[icon] || "🕐";
const isImgIcon = (v) => typeof v === "string" && /^(https?:\/\/|\/)/.test(v);
// Human string for the chosen slot (for payload/summary): "Morning · 08:00 – 12:00".
const timeLabelFor = (t) => {
    const label = tourTimes[t.id];
    if (!label) return "";
    const s = slotsFor(t).find((x) => x.label === label);
    return s ? (s.time ? `${s.label} · ${s.time}` : s.label) : label;
};
function stepGuest(id, key, d) {
    const g =
        tourGuests[id] ||
        (tourGuests[id] = { adults: 1, children: 0, infants: 0 });
    g[key] = Math.max(key === "adults" ? 1 : 0, g[key] + d);
}
function toggleAddon(tourId, name) {
    const list = tourAddons[tourId] || (tourAddons[tourId] = []);
    const i = list.indexOf(name);
    if (i === -1) list.push(name);
    else list.splice(i, 1);
}

const form = reactive({
    title: "Mr",
    name: "",
    email: "",
    phoneCode: "+84",
    phone: "",
    nationality: "",
    hotel: "",
    notes: "",
});
// How to Pay: 'deposit' (deposit online + cash balance) | 'full' (fully prepay).
const payOption = ref("deposit");
// Payment Method: 'paypal' (card, 5% fee) | 'wise' (international bank transfer).
const payment = ref("paypal");

// ---- Draft persistence: keep the in-progress booking across an F5 refresh ----
const DRAFT_KEY = "rp_booking_draft_v1";
let draftReady = false; // don't save until the draft has been restored on mount

function saveDraft() {
    if (!draftReady) return;
    try {
        const mapIso = (m) =>
            Object.fromEntries(
                Object.entries(m).map(([k, v]) => [k, v ? isoDate(v) : null]),
            );
        localStorage.setItem(
            DRAFT_KEY,
            JSON.stringify({
                selectedIds: selectedIds.value,
                tourDates: mapIso(tourDates),
                tourBackups: mapIso(tourBackups),
                tourAddons: { ...tourAddons },
                tourGuests: JSON.parse(JSON.stringify(tourGuests)),
                tourTimes: { ...tourTimes },
                form: { ...form },
                payOption: payOption.value,
                payment: payment.value,
            }),
        );
    } catch {
        /* storage full / unavailable — ignore */
    }
}

function loadDraft() {
    let data = null;
    try {
        data = JSON.parse(localStorage.getItem(DRAFT_KEY) || "null");
    } catch {
        data = null;
    }
    if (data) {
        if (data.form) Object.assign(form, data.form);
        if (data.payOption) payOption.value = data.payOption;
        if (data.payment) payment.value = data.payment;

        const valid = new Set(tours.value.map((t) => t.id));
        const ids = (data.selectedIds || []).filter((id) => valid.has(id));
        ids.forEach((id) => {
            ensureTourState(id);
            if (data.tourGuests?.[id])
                tourGuests[id] = {
                    adults: 1,
                    children: 0,
                    infants: 0,
                    ...data.tourGuests[id],
                };
            if (data.tourAddons?.[id])
                tourAddons[id] = [...data.tourAddons[id]];
            if (data.tourTimes?.[id]) tourTimes[id] = data.tourTimes[id];
            if (data.tourDates?.[id])
                tourDates[id] = new Date(data.tourDates[id] + "T00:00:00");
            if (data.tourBackups?.[id])
                tourBackups[id] = new Date(data.tourBackups[id] + "T00:00:00");
        });
        selectedIds.value = ids;
    }
    draftReady = true;
}

function clearDraft() {
    draftReady = false;
    try {
        localStorage.removeItem(DRAFT_KEY);
    } catch {
        /* ignore */
    }
}

// Persist on any change (guarded by draftReady so we don't overwrite before restore).
// Registered synchronously in setup so it binds to this component instance.
watch(
    [
        selectedIds,
        tourDates,
        tourAddons,
        tourGuests,
        tourBackups,
        tourTimes,
        form,
        payOption,
        payment,
    ],
    saveDraft,
    { deep: true },
);

// ---- Derived state ----
// Per-tour guest helpers (infants are free, excluded from paying).
const payingOf = (t) => gOf(t.id).adults + gOf(t.id).children;
const totalOf = (t) =>
    gOf(t.id).adults + gOf(t.id).children + gOf(t.id).infants;
const selectedTours = computed(() =>
    tours.value.filter((t) => selectedIds.value.includes(t.id)),
);
// Aggregates across all selected tours (for totals + the top-level payload).
const totalAdults = computed(() =>
    selectedTours.value.reduce((s, t) => s + gOf(t.id).adults, 0),
);
const totalChildren = computed(() =>
    selectedTours.value.reduce((s, t) => s + gOf(t.id).children, 0),
);
const totalInfants = computed(() =>
    selectedTours.value.reduce((s, t) => s + gOf(t.id).infants, 0),
);
const guests = computed(() =>
    selectedTours.value.reduce((s, t) => s + totalOf(t), 0),
); // total headcount

// Each tour's own group-size discount tiers: [{min, percent}] — apply the tier
// with the largest `min` threshold not exceeding the guest count.
const groupTier = (t, g) => {
    let best = 0,
        bestMin = 0;
    for (const tier of t.group_discounts ?? []) {
        const min = Number(tier.min) || 0,
            pct = Number(tier.percent) || 0;
        if (min > 0 && g >= min && min >= bestMin) {
            best = pct;
            bestMin = min;
        }
    }
    return best;
};
const groupRate = (t) => groupTier(t, payingOf(t)) / 100;

// Selected add-ons total for a tour (flat prices, not per-guest, not discounted).
const addonPrice = (t, name) => {
    const a = (t.add_ons || []).find((x) => x.name === name);
    return a ? Number(a.price) || 0 : 0;
};
const addonsFor = (t) =>
    (tourAddons[t.id] || []).reduce((s, name) => s + addonPrice(t, name), 0);

// Effective USD prices (honour each tour's discount program).
const adultUsd = (t) => t.price_adult_usd_final ?? t.price_adult_usd ?? 0;
const childUsd = (t) => t.price_child_usd_final ?? t.price_child_usd ?? 0;

// Original (pre-discount) prices — before any per-tour promo.
const adultUsdBase = (t) => t.price_adult_usd ?? 0;
const childUsdBase = (t) => t.price_child_usd ?? 0;
const perTourOriginal = (t) =>
    gOf(t.id).adults * adultUsdBase(t) + gOf(t.id).children * childUsdBase(t);

// Effective per-tour price (after the tour's own promo).
const perTour = (t) =>
    gOf(t.id).adults * adultUsd(t) + gOf(t.id).children * childUsd(t);
// Per-tour tour price after promo + group discount (before add-ons).
const perTourDiscounted = (t) => perTour(t) * (1 - groupRate(t));
// Final per-tour price the customer pays (incl. this tour's add-ons).
const perTourPay = (t) => perTourDiscounted(t) + addonsFor(t);
// Savings on this tour (promo + group discount, add-ons excluded).
const savingsFor = (t) => perTourOriginal(t) - perTourDiscounted(t);

const originalSubtotal = computed(() =>
    selectedTours.value.reduce((s, t) => s + perTourOriginal(t), 0),
);
const subtotal = computed(() =>
    selectedTours.value.reduce((s, t) => s + perTour(t), 0),
);
const tourPromoSavings = computed(
    () => originalSubtotal.value - subtotal.value,
); // from per-tour promos
const discountAmount = computed(() =>
    selectedTours.value.reduce((s, t) => s + perTour(t) * groupRate(t), 0),
); // group discount (per tour)
const addonsTotal = computed(() =>
    selectedTours.value.reduce((s, t) => s + addonsFor(t), 0),
);
const total = computed(
    () => subtotal.value - discountAmount.value + addonsTotal.value,
);
const totalSavings = computed(
    () => tourPromoSavings.value + discountAmount.value,
); // promo + group combined

// Combined effective discount % for a single tour line (add-ons excluded).
const effectiveTourPct = (t) => {
    const orig = perTourOriginal(t);
    return orig > 0 ? Math.round((1 - perTourDiscounted(t) / orig) * 100) : 0;
};
const overallPct = computed(() =>
    originalSubtotal.value > 0
        ? Math.round((totalSavings.value / originalSubtotal.value) * 100)
        : 0,
);

const usd = (n) =>
    "USD " +
    Number(n || 0).toLocaleString("en-US", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
const usdShort = (n) => "USD " + Number(n || 0).toLocaleString("en-US");

// VND total from the CMS exchange rate (only shown on the TOTAL line).
const vndRate = computed(() => Number(bookingCfg.value.vnd_rate) || 0);
const totalVnd = computed(() => Math.round(total.value * vndRate.value));
const vnd = (n) => Number(n || 0).toLocaleString("vi-VN") + " ₫";

// ---- Labels ----
const fmtDate = (d) =>
    d
        ? d.toLocaleDateString("en-US", {
              weekday: "short",
              month: "short",
              day: "numeric",
              year: "numeric",
          })
        : "—";
const guestsLabelFor = (t) => {
    const g = gOf(t.id);
    const parts = [`${g.adults} Adult${g.adults !== 1 ? "s" : ""}`];
    if (g.children)
        parts.push(`${g.children} Child${g.children !== 1 ? "ren" : ""}`);
    if (g.infants)
        parts.push(`${g.infants} Infant${g.infants !== 1 ? "s" : ""}`);
    return parts.join(", ");
};

function toggleTour(id) {
    const i = selectedIds.value.indexOf(id);
    if (i === -1) {
        selectedIds.value.push(id);
        ensureTourState(id);
    } else selectedIds.value.splice(i, 1);
}
function removeTour(id) {
    selectedIds.value = selectedIds.value.filter((x) => x !== id);
}

function isoDate(d) {
    const p = (n) => String(n).padStart(2, "0");
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
}
const todayStr = isoDate(new Date());

async function confirm() {
    if (!selectedTours.value.length)
        return toast.error("Please select at least one tour.");
    // Every selected tour must have a tour time chosen.
    const missingTime = selectedTours.value.find((t) => !tourTimes[t.id]);
    if (missingTime)
        return toast.error(`Please choose a tour time for "${missingTime.name}".`);
    if (!form.name.trim()) return toast.error("Please enter your full name.");
    if (!form.email.trim()) return toast.error("Please enter your email.");
    if (!form.phone.trim())
        return toast.error("Please enter your phone number.");

    submitting.value = true;
    try {
        const token = await recaptchaToken();
        const booking = await bookingApi.create({
            title: form.title,
            customer_name: form.name,
            customer_email: form.email,
            phone_code: form.phoneCode,
            customer_phone: form.phone,
            nationality: form.nationality || null,
            hotel: form.hotel || null,
            tour_time: bookingCfg.value.tour_time,
            adults: totalAdults.value,
            children: totalChildren.value,
            infants: totalInfants.value,
            tours: selectedTours.value.map((t) => ({
                id: t.id,
                name: t.name,
                date: isoDate(tourDates[t.id] || defaultDate),
                backup_date: tourBackups[t.id]
                    ? isoDate(tourBackups[t.id])
                    : null,
                tour_time: timeLabelFor(t),
                add_ons: tourAddons[t.id] || [],
                adults: gOf(t.id).adults,
                children: gOf(t.id).children,
                infants: gOf(t.id).infants,
            })),
            pay_option: payOption.value,
            payment_method: payment.value,
            notes: form.notes || null,
            recaptcha_token: token,
        });
        clearDraft(); // booking done — discard the saved draft
        toast.success(
            "Booking successful! Please check your confirmation email.",
        );
        // Go to the standalone success page (its own URL).
        setBooking(booking); // fast path so the success page skips a refetch
        router.push({ name: "booking.success", params: { reference: booking.reference } });
    } catch (e) {
        if (e.response?.status === 422) {
            const first = Object.values(e.response.data.errors ?? {})[0]?.[0];
            toast.error(first ?? "Please check your information.");
        } else {
            toast.error(
                e.response?.data?.message ??
                    "Booking failed. Please try again.",
            );
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <div class="">
        <!-- ============ BOOKING HERO ============ -->
        <section class="pb-4 pt-2 -mt-[30px] sm:-mt-[70px]">
            <picture>
                <source
                    media="(max-width: 767px)"
                    srcset="/images/tours/booking_mobile_bg.webp"
                />
                <img
                    src="/images/tours/book-your-saigon-adventure.webp"
                    alt="Book your Saigon Adventure"
                    class="mx-auto h-auto w-full"
                />
            </picture>
        </section>

        <!-- ============ MAIN GRID ============ -->
        <section class="pb-12 px-2 sm:px-0">
            <div class="grid gap-6 lg:grid-cols-3">
                <!-- ===== FORM (left, 2 cols) ===== -->
                <div class="space-y-6 lg:col-span-2">
                    <!-- Step 1: tours (info left) + guests / date / add-ons (right) -->
                    <div
                        class="rounded-2xl border border-line bg-cream-soft/80 p-5 shadow-sm sm:p-6"
                    >
                        <div class="flex items-center gap-3">
                            <span
                                class="flex h-7 w-7 items-center justify-center rounded-full bg-teal text-sm font-bold text-cream-soft"
                                >1</span
                            >
                            <h2
                                class="font-display text-xl font-bold uppercase tracking-wide text-teal-ink"
                            >
                                Your tours, guests &amp; dates
                            </h2>
                        </div>
                        <p class="mt-1 pl-10 text-sm text-ink/60">
                            Pick tours and set guests, date &amp; add-ons for
                            each — every tour is independent.
                        </p>

                        <div v-if="loadingTours" class="mt-4 space-y-4">
                            <div
                                v-for="i in 3"
                                :key="i"
                                class="h-40 animate-pulse rounded-xl bg-cream-soft"
                            ></div>
                        </div>

                        <div v-else class="mt-4 space-y-4">
                            <div
                                v-for="(tour, i) in tours"
                                :key="tour.id"
                                class="rounded-xl border-2 p-4 transition"
                                :class="
                                    selectedIds.includes(tour.id)
                                        ? 'border-rust shadow-sm'
                                        : 'border-line'
                                "
                            >
                                <!-- TOP: tour info, full row (tap to select) -->
                                <button
                                    type="button"
                                    class="flex w-full items-start gap-3 text-left"
                                    @click="toggleTour(tour.id)"
                                >
                                    <span
                                        class="mt-1 flex h-5 w-5 shrink-0 items-center justify-center rounded border-2"
                                        :class="
                                            selectedIds.includes(tour.id)
                                                ? 'border-rust bg-rust text-white'
                                                : 'border-ink/30 bg-white'
                                        "
                                    >
                                        <svg
                                            v-if="selectedIds.includes(tour.id)"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="3"
                                            class="h-3 w-3"
                                        >
                                            <path d="M5 13l4 4L19 7" />
                                        </svg>
                                    </span>
                                    <div
                                        class="relative w-20 h-20 sm:h-40 sm:w-40 shrink-0 overflow-hidden rounded-lg"
                                    >
                                        <img
                                            v-if="tour.image_url"
                                            :src="tour.image_url"
                                            :alt="tour.name"
                                            :loading="imgLoading"
                                            decoding="async"
                                            class="h-full w-full object-cover"
                                        />
                                        <div
                                            v-else
                                            class="flex h-full items-center justify-center"
                                            :style="{
                                                background: placeholder(i).bg,
                                            }"
                                        >
                                            <span style="font-size: 28px">{{
                                                placeholder(i).emoji
                                            }}</span>
                                        </div>
                                        <span
                                            v-if="tour.on_sale"
                                            class="absolute left-0.5 top-0.5 rounded-full bg-rust px-1.5 py-0.5 text-[9px] font-bold text-cream-soft shadow"
                                            >-{{ tour.discount_percent }}%</span
                                        >
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p
                                            class="font-display text-base sm:text-2xl font-bold uppercase tracking-wide text-teal-ink"
                                        >
                                            {{ tour.name }}
                                        </p>
                                        <span
                                            v-if="tour.badge"
                                            class="mt-2 mb-2 hidden sm:inline-block rounded-full bg-rust/10 px-2 py-0.5 text-[12px] font-bold uppercase tracking-wide text-rust"
                                            >{{ tour.badge }}</span
                                        >
                                        <p
                                            class=" mx-1.5 line-clamp-2 sm:line-clamp-3 text-sm sm:text-base leading-snug"
                                        >
                                            {{ stripHtml(tour.description) }}
                                        </p>
                                        <p
                                            class="mt-1 text-lg font-bold text-rust"
                                        >
                                            {{ usdShort(adultUsd(tour)) }}
                                            <span
                                                class="text-xs font-normal text-ink/50"
                                                >/ adult</span
                                            >
                                            <span
                                                v-if="tour.on_sale"
                                                class="ml-1 text-xl font-normal text-ink/40 line-through"
                                                >{{
                                                    usdShort(
                                                        tour.price_adult_usd,
                                                    )
                                                }}</span
                                            >
                                        </p>
                                    </div>
                                </button>

                                <!-- BELOW: guests, date, time, add-ons & pricing (only once selected) -->
                                <div
                                    v-if="selectedIds.includes(tour.id)"
                                    class="mt-4 space-y-3"
                                >
                                    <!-- GUESTS -->
                                    <section
                                        class="rounded-xl border border-line bg-white/60 p-4"
                                    >
                                        <p
                                            class="flex items-center gap-2 text-sm font-bold uppercase tracking-wide text-teal-ink"
                                        >
                                            <svg
                                                xmlns="http://www.w3.org/2000/svg"
                                                width="24"
                                                height="24"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                class="icon icon-tabler icons-tabler-outline icon-tabler-users"
                                            >
                                                <path
                                                    stroke="none"
                                                    d="M0 0h24v24H0z"
                                                    fill="none"
                                                />
                                                <path
                                                    d="M5 7a4 4 0 1 0 8 0a4 4 0 1 0 -8 0"
                                                />
                                                <path
                                                    d="M3 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2"
                                                />
                                                <path
                                                    d="M16 3.13a4 4 0 0 1 0 7.75"
                                                />
                                                <path
                                                    d="M21 21v-2a4 4 0 0 0 -3 -3.85"
                                                />
                                            </svg>
                                            Guests
                                        </p>
                                        <div
                                            class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-3"
                                        >
                                            <div
                                                v-for="g in [
                                                    {
                                                        k: 'adults',
                                                        label: 'Adults',
                                                        sub: '12+',
                                                    },
                                                    {
                                                        k: 'children',
                                                        label: 'Children',
                                                        sub: '<12',
                                                    },
                                                    {
                                                        k: 'infants',
                                                        label: 'Infant',
                                                        free: true,
                                                    },
                                                ]"
                                                :key="g.k"
                                                class="rounded-lg border border-line bg-white p-3 text-center"
                                            >
                                                <p
                                                    class="text-sm font-semibold"
                                                >
                                                    {{ g.label }}
                                                    <span
                                                        v-if="g.sub"
                                                        class="text-ink/40"
                                                        >{{ g.sub }}</span
                                                    >
                                                    <span
                                                        v-if="g.free"
                                                        class="rounded bg-teal/15 px-1 text-[9px] font-bold text-teal-ink"
                                                        >FREE</span
                                                    >
                                                </p>
                                                <div
                                                    class="mt-2 flex items-center justify-center gap-5"
                                                >
                                                    <button
                                                        type="button"
                                                        class="flex h-8 w-8 items-center justify-center rounded-full border border-line text-teal-ink transition hover:bg-teal/10"
                                                        @click="
                                                            stepGuest(
                                                                tour.id,
                                                                g.k,
                                                                -1,
                                                            )
                                                        "
                                                    >
                                                        −
                                                    </button>
                                                    <span
                                                        class="text-xl font-bold text-ink"
                                                        >{{
                                                            gOf(tour.id)[g.k]
                                                        }}</span
                                                    >
                                                    <button
                                                        type="button"
                                                        class="flex h-8 w-8 items-center justify-center rounded-full border border-line text-teal-ink transition hover:bg-teal/10"
                                                        @click="
                                                            stepGuest(
                                                                tour.id,
                                                                g.k,
                                                                1,
                                                            )
                                                        "
                                                    >
                                                        +
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </section>

                                    <!-- TOUR DATE -->
                                    <section
                                        class="rounded-xl border border-line bg-white/60 p-4"
                                    >
                                        <p
                                            class="flex items-center gap-2 text-sm font-bold uppercase tracking-wide text-teal-ink"
                                        >
                                            <svg
                                                xmlns="http://www.w3.org/2000/svg"
                                                width="24"
                                                height="24"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                class="icon icon-tabler icons-tabler-outline icon-tabler-calendar-clock"
                                            >
                                                <path
                                                    stroke="none"
                                                    d="M0 0h24v24H0z"
                                                    fill="none"
                                                />
                                                <path
                                                    d="M10.5 21h-4.5a2 2 0 0 1 -2 -2v-12a2 2 0 0 1 2 -2h12a2 2 0 0 1 2 2v3"
                                                />
                                                <path d="M16 3v4" />
                                                <path d="M8 3v4" />
                                                <path d="M4 11h10" />
                                                <path
                                                    d="M14 18a4 4 0 1 0 8 0a4 4 0 1 0 -8 0"
                                                />
                                                <path d="M18 16.5v1.5l.5 .5" />
                                            </svg>
                                            Tour date
                                        </p>
                                        <div
                                            class="mt-3 grid gap-4 sm:grid-cols-2"
                                        >
                                            <div class="min-w-0">
                                                <label
                                                    class="block text-xs font-medium text-ink/60"
                                                    >Tour Date</label
                                                >
                                                <input
                                                    type="date"
                                                    :min="todayStr"
                                                    :value="
                                                        tourDates[tour.id]
                                                            ? isoDate(
                                                                  tourDates[
                                                                      tour.id
                                                                  ],
                                                              )
                                                            : ''
                                                    "
                                                    class="mt-1 w-full min-w-0 max-w-full box-border rounded-lg border border-line bg-white px-3 py-2 text-sm focus:border-teal focus:outline-none"
                                                    @change="
                                                        (e) =>
                                                            (tourDates[
                                                                tour.id
                                                            ] = e.target.value
                                                                ? new Date(
                                                                      e.target
                                                                          .value +
                                                                          'T00:00:00',
                                                                  )
                                                                : new Date(
                                                                      defaultDate,
                                                                  ))
                                                    "
                                                />
                                            </div>
                                            <div class="min-w-0">
                                                <label
                                                    class="block text-xs font-medium text-ink/60"
                                                    >Backup
                                                    <span class="text-ink/40"
                                                        >(optional)</span
                                                    ></label
                                                >
                                                <input
                                                    type="date"
                                                    :min="todayStr"
                                                    :value="
                                                        tourBackups[tour.id]
                                                            ? isoDate(
                                                                  tourBackups[
                                                                      tour.id
                                                                  ],
                                                              )
                                                            : ''
                                                    "
                                                    class="mt-1 w-full min-w-0 max-w-full box-border rounded-lg border border-line bg-white px-3 py-2 text-sm focus:border-teal focus:outline-none"
                                                    @change="
                                                        (e) =>
                                                            (tourBackups[
                                                                tour.id
                                                            ] = e.target.value
                                                                ? new Date(
                                                                      e.target
                                                                          .value +
                                                                          'T00:00:00',
                                                                  )
                                                                : null)
                                                    "
                                                />
                                            </div>
                                        </div>
                                    </section>

                                    <!-- TOUR TIME -->
                                    <section
                                        v-if="slotsFor(tour).length"
                                        class="rounded-xl border border-line bg-white/60 p-4"
                                    >
                                        <p
                                            class="flex items-center gap-2 text-sm font-bold uppercase tracking-wide text-teal-ink"
                                        >
                                            <svg
                                                xmlns="http://www.w3.org/2000/svg"
                                                width="24"
                                                height="24"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                class="icon icon-tabler icons-tabler-outline icon-tabler-clock-hour-4"
                                            >
                                                <path
                                                    stroke="none"
                                                    d="M0 0h24v24H0z"
                                                    fill="none"
                                                />
                                                <path
                                                    d="M3 12a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"
                                                />
                                                <path d="M12 12l3 2" />
                                                <path d="M12 7v5" />
                                            </svg>
                                            Tour time <span class="text-rust">*</span>
                                        </p>
                                        <p class="mt-0.5 text-xs" :class="tourTimes[tour.id] ? 'text-ink/50' : 'text-rust'">
                                            {{ tourTimes[tour.id] ? 'Choose your preferred time for the tour.' : 'Please select a tour time (required).' }}
                                        </p>
                                        <div
                                            class="mt-3 grid gap-3 sm:grid-cols-3"
                                        >
                                            <label
                                                v-for="slot in slotsFor(tour)"
                                                :key="slot.label"
                                                class="flex cursor-pointer items-center gap-3 rounded-lg border px-3 py-2.5 transition"
                                                :class="
                                                    tourTimes[tour.id] ===
                                                    slot.label
                                                        ? 'border-teal bg-teal/5'
                                                        : 'border-line hover:border-teal/40'
                                                "
                                            >
                                                <input
                                                    type="radio"
                                                    class="accent-teal"
                                                    :checked="
                                                        tourTimes[tour.id] ===
                                                        slot.label
                                                    "
                                                    @change="
                                                        tourTimes[tour.id] =
                                                            slot.label
                                                    "
                                                />
                                                <span class="text-xl">{{
                                                    slotGlyph(slot.icon)
                                                }}</span>
                                                <span class="min-w-0">
                                                    <span
                                                        class="block text-sm font-bold text-ink"
                                                        >{{ slot.label }}</span
                                                    >
                                                    <span
                                                        v-if="slot.time"
                                                        class="block text-xs text-ink/50"
                                                        >{{ slot.time }}</span
                                                    >
                                                </span>
                                            </label>
                                        </div>
                                    </section>

                                    <!-- ADD-ONS -->
                                    <section
                                        v-if="(tour.add_ons || []).length"
                                        class="rounded-xl border border-line bg-white/60 p-4"
                                    >
                                        <p
                                            class="flex items-center gap-2 text-sm font-bold uppercase tracking-wide text-teal-ink"
                                        >
                                            <svg
                                                xmlns="http://www.w3.org/2000/svg"
                                                width="24"
                                                height="24"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                class="icon icon-tabler icons-tabler-outline icon-tabler-gift"
                                            >
                                                <path
                                                    stroke="none"
                                                    d="M0 0h24v24H0z"
                                                    fill="none"
                                                />
                                                <path
                                                    d="M3 9a1 1 0 0 1 1 -1h16a1 1 0 0 1 1 1v2a1 1 0 0 1 -1 1h-16a1 1 0 0 1 -1 -1l0 -2"
                                                />
                                                <path d="M12 8l0 13" />
                                                <path
                                                    d="M19 12v7a2 2 0 0 1 -2 2h-10a2 2 0 0 1 -2 -2v-7"
                                                />
                                                <path
                                                    d="M7.5 8a2.5 2.5 0 0 1 0 -5a4.8 8 0 0 1 4.5 5a4.8 8 0 0 1 4.5 -5a2.5 2.5 0 0 1 0 5"
                                                />
                                            </svg>
                                            Available add-on options
                                        </p>
                                        <p class="mt-0.5 text-xs text-ink/50">
                                            Enhance your experience with
                                            add-ons.
                                        </p>
                                        <div class="mt-3 space-y-2">
                                            <label
                                                v-for="a in tour.add_ons"
                                                :key="a.name"
                                                class="flex cursor-pointer items-center gap-3 rounded-lg border px-3 py-2.5 transition"
                                                :class="
                                                    (
                                                        tourAddons[tour.id] ||
                                                        []
                                                    ).includes(a.name)
                                                        ? 'border-rust bg-rust/5'
                                                        : 'border-line hover:border-teal/40'
                                                "
                                            >
                                                <input
                                                    type="checkbox"
                                                    class="accent-rust"
                                                    :checked="
                                                        (
                                                            tourAddons[
                                                                tour.id
                                                            ] || []
                                                        ).includes(a.name)
                                                    "
                                                    @change="
                                                        toggleAddon(
                                                            tour.id,
                                                            a.name,
                                                        )
                                                    "
                                                />
                                                <span
                                                    v-if="a.icon"
                                                    class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden text-[2em] leading-none"
                                                >
                                                    <IconDisplay
                                                        :value="a.icon"
                                                    />
                                                </span>
                                                <span class="min-w-0 flex-1">
                                                    <span class="flex items-start justify-between gap-2">
                                                        <span
                                                            class="text-sm font-bold text-ink"
                                                            >{{ a.name }}</span
                                                        >
                                                        <span
                                                            class="shrink-0 font-bold text-rust"
                                                            >+
                                                            {{
                                                                usdShort(a.price)
                                                            }}</span
                                                        >
                                                    </span>
                                                    <span
                                                        v-if="a.description"
                                                        class="mt-0.5 block text-xs text-ink/50"
                                                        >{{
                                                            a.description
                                                        }}</span
                                                    >
                                                </span>
                                            </label>
                                        </div>
                                    </section>

                                    <!-- DISCOUNT / YOU SAVE / YOU PAY -->
                                    <section
                                        class="overflow-hidden rounded-xl border border-line"
                                    >
                                        <div
                                            v-if="effectiveTourPct(tour) > 0"
                                            class="flex items-center justify-between border-b border-line bg-white/60 px-4 py-2.5"
                                        >
                                            <span
                                                class="flex items-center gap-2 text-sm font-bold uppercase tracking-wide text-teal-ink"
                                                ><i
                                                    class="ti ti-tag-starred text-2xl"
                                                ></i>
                                                Discount</span
                                            >
                                            <span class="font-bold text-teal"
                                                >{{
                                                    effectiveTourPct(tour)
                                                }}%</span
                                            >
                                        </div>
                                        <div
                                            v-if="savingsFor(tour) > 0"
                                            class="flex items-center justify-between border-b border-line bg-white/60 px-4 py-2.5"
                                        >
                                            <span
                                                class="flex items-center gap-2 text-sm font-bold uppercase tracking-wide text-rust"
                                                ><i class="ti ti-wallet text-2xl"></i>
                                                You save</span
                                            >
                                            <span class="font-bold text-rust ">{{
                                                usd(savingsFor(tour))
                                            }}</span>
                                        </div>
                                        <div
                                            class="flex items-center justify-between bg-teal/5 px-4 py-3"
                                        >
                                            <span
                                                class="flex items-center content-center gap-2"
                                            >
                                                <span
                                                    class="text-base font-bold uppercase tracking-wide text-teal-ink"
                                                    ><i
                                                        class="ti ti-credit-card-hand text-2xl"
                                                    ></i>
                                                    You pay</span
                                                >
                                                <span
                                                    class="hidden text-xs text-ink/40 sm:inline"
                                                    >Total (for this tour)</span
                                                >
                                            </span>
                                            <span
                                                class="font-display text-2xl font-black text-rust"
                                                >{{
                                                    usd(perTourPay(tour))
                                                }}</span
                                            >
                                        </div>
                                    </section>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: details -->
                    <div
                        class="rounded-2xl border border-line bg-cream-soft/80 p-5 shadow-sm sm:p-6"
                    >
                        <div class="flex items-center gap-3">
                            <span
                                class="flex h-7 w-7 items-center justify-center rounded-full bg-teal text-sm font-bold text-cream-soft"
                                >2</span
                            >
                            <h2
                                class="font-display text-xl font-bold uppercase tracking-wide text-teal-ink"
                            >
                                Tell us about you
                            </h2>
                        </div>

                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div>
                                <label
                                    class="mb-1 block text-sm font-medium text-ink"
                                    >Full Name
                                    <span class="text-xs text-ink/50"
                                        >(as on passport)</span
                                    >
                                    <span class="text-rust">*</span></label
                                >
                                <div class="flex gap-2">
                                    <select
                                        v-model="form.title"
                                        class="w-20 shrink-0 rounded-lg border border-line bg-white px-2 py-2.5 text-sm focus:border-teal focus:outline-none"
                                    >
                                        <option value="Mr">Mr</option>
                                        <option value="Ms">Ms</option>
                                    </select>
                                    <input
                                        v-model="form.name"
                                        type="text"
                                        placeholder="Enter your full name"
                                        class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm placeholder:text-ink/40 focus:border-teal focus:outline-none"
                                    />
                                </div>
                            </div>
                            <div>
                                <label
                                    class="mb-1 block text-sm font-medium text-ink"
                                    >Email Address
                                    <span class="text-rust">*</span></label
                                >
                                <input
                                    v-model="form.email"
                                    type="email"
                                    placeholder="Enter your email"
                                    class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm placeholder:text-ink/40 focus:border-teal focus:outline-none"
                                />
                            </div>
                            <div>
                                <label
                                    class="mb-1 block text-sm font-medium text-ink"
                                    >Phone / WhatsApp
                                    <span class="text-rust">*</span></label
                                >
                                <div class="flex gap-2">
                                    <select
                                        v-model="form.phoneCode"
                                        class="max-w-[7.5rem] rounded-lg border border-line bg-white px-2 py-2.5 text-sm focus:border-teal focus:outline-none"
                                    >
                                        <option
                                            v-for="c in countries"
                                            :key="c.i"
                                            :value="c.d"
                                        >
                                            {{ flag(c.i) }} {{ c.d }}
                                        </option>
                                    </select>
                                    <input
                                        v-model="form.phone"
                                        type="tel"
                                        placeholder="Enter your phone number"
                                        class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm placeholder:text-ink/40 focus:border-teal focus:outline-none"
                                    />
                                </div>
                            </div>
                            <div>
                                <label
                                    class="mb-1 block text-sm font-medium text-ink"
                                    >Nationality
                                    <span class="text-rust">*</span></label
                                >
                                <select
                                    v-model="form.nationality"
                                    class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm focus:border-teal focus:outline-none"
                                    :class="!form.nationality && 'text-ink/40'"
                                >
                                    <option value="" disabled>
                                        Select your nationality
                                    </option>
                                    <option
                                        v-for="c in countries"
                                        :key="c.i"
                                        :value="c.n"
                                    >
                                        {{ flag(c.i) }} {{ c.n }}
                                    </option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label
                                    class="mb-1 block text-sm font-medium text-ink"
                                    >Hotel
                                    <span class="text-xs text-ink/50"
                                        >(name &amp; address for pick-up)</span
                                    ></label
                                >
                                <input
                                    v-model="form.hotel"
                                    type="text"
                                    placeholder="e.g. Rex Hotel, 141 Nguyen Hue, District 1"
                                    class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm placeholder:text-ink/40 focus:border-teal focus:outline-none"
                                />
                            </div>
                            <div class="sm:col-span-2">
                                <label
                                    class="mb-1 block text-sm font-medium text-ink"
                                    >Special Requests / Notes
                                    <span class="text-xs text-ink/50"
                                        >(Optional)</span
                                    ></label
                                >
                                <div class="relative">
                                    <textarea
                                        v-model="form.notes"
                                        rows="3"
                                        placeholder="Let us know if you have any special requests, dietary needs, or other notes…"
                                        class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm placeholder:text-ink/40 focus:border-teal focus:outline-none"
                                    ></textarea>
                                    <span
                                        class="absolute bottom-2 right-3 text-rust-soft"
                                        >♥</span
                                    >
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: payment -->
                    <div
                        class="rounded-2xl border border-line bg-cream-soft/80 p-5 shadow-sm sm:p-6"
                    >
                        <div class="flex items-center gap-3">
                            <span
                                class="flex h-7 w-7 items-center justify-center rounded-full bg-teal text-sm font-bold text-cream-soft"
                                >3</span
                            >
                            <h2
                                class="font-display text-xl font-bold uppercase tracking-wide text-teal-ink"
                            >
                                Payment
                            </h2>
                        </div>

                        <!-- 5a. How to Pay -->
                        <p class="mt-4 text-sm font-bold text-teal-ink">
                            How to Pay
                        </p>
                        <div class="mt-2 grid gap-3 sm:grid-cols-2">
                            <button
                                type="button"
                                class="flex items-start gap-3 rounded-xl border-2 p-4 text-left transition"
                                :class="
                                    payOption === 'deposit'
                                        ? 'border-rust bg-rust/5'
                                        : 'border-line hover:border-teal/40'
                                "
                                @click="payOption = 'deposit'"
                            >
                                <span
                                    class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full border-2"
                                    :class="
                                        payOption === 'deposit'
                                            ? 'border-rust'
                                            : 'border-ink/30'
                                    "
                                    ><span
                                        v-if="payOption === 'deposit'"
                                        class="h-2 w-2 rounded-full bg-rust"
                                    ></span
                                ></span>
                                <span class="flex-1">
                                    <span
                                        class="flex items-center gap-2 text-sm font-bold text-ink"
                                        >Deposit + cash on tour day
                                        <span class="text-lg">💵</span></span
                                    >
                                    <span
                                        class="mt-0.5 block text-xs text-ink/60"
                                        >Pay an online deposit first; pay the
                                        remaining balance in Vietnamese cash on
                                        the tour day.</span
                                    >
                                </span>
                            </button>
                            <button
                                type="button"
                                class="flex items-start gap-3 rounded-xl border-2 p-4 text-left transition"
                                :class="
                                    payOption === 'full'
                                        ? 'border-rust bg-rust/5'
                                        : 'border-line hover:border-teal/40'
                                "
                                @click="payOption = 'full'"
                            >
                                <span
                                    class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full border-2"
                                    :class="
                                        payOption === 'full'
                                            ? 'border-rust'
                                            : 'border-ink/30'
                                    "
                                    ><span
                                        v-if="payOption === 'full'"
                                        class="h-2 w-2 rounded-full bg-rust"
                                    ></span
                                ></span>
                                <span class="flex-1">
                                    <span
                                        class="flex items-center gap-2 text-sm font-bold text-ink"
                                        >Fully prepay online
                                        <span class="text-lg">✅</span></span
                                    >
                                    <span
                                        class="mt-0.5 block text-xs text-ink/60"
                                        >Pay the full amount online now for the
                                        booking.</span
                                    >
                                </span>
                            </button>
                        </div>

                        <!-- 5b. Payment Method -->
                        <p class="mt-5 text-sm font-bold text-teal-ink">
                            Payment Method
                        </p>
                        <div class="mt-2 grid gap-3 sm:grid-cols-2">
                            <button
                                type="button"
                                class="flex items-start gap-3 rounded-xl border-2 p-4 text-left transition"
                                :class="
                                    payment === 'paypal'
                                        ? 'border-rust bg-rust/5'
                                        : 'border-line hover:border-teal/40'
                                "
                                @click="payment = 'paypal'"
                            >
                                <span
                                    class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full border-2"
                                    :class="
                                        payment === 'paypal'
                                            ? 'border-rust'
                                            : 'border-ink/30'
                                    "
                                    ><span
                                        v-if="payment === 'paypal'"
                                        class="h-2 w-2 rounded-full bg-rust"
                                    ></span
                                ></span>
                                <span class="flex-1">
                                    <span
                                        class="flex items-center gap-2 text-sm font-bold text-ink"
                                        >PayPal / Card
                                        <span class="text-lg">💳</span></span
                                    >
                                    <span
                                        class="mt-0.5 block text-xs text-ink/60"
                                        >No PayPal account needed — pay with
                                        debit/credit cards. A 5% transaction fee
                                        applies.</span
                                    >
                                </span>
                            </button>
                            <button
                                type="button"
                                class="flex items-start gap-3 rounded-xl border-2 p-4 text-left transition"
                                :class="
                                    payment === 'wise'
                                        ? 'border-rust bg-rust/5'
                                        : 'border-line hover:border-teal/40'
                                "
                                @click="payment = 'wise'"
                            >
                                <span
                                    class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full border-2"
                                    :class="
                                        payment === 'wise'
                                            ? 'border-rust'
                                            : 'border-ink/30'
                                    "
                                    ><span
                                        v-if="payment === 'wise'"
                                        class="h-2 w-2 rounded-full bg-rust"
                                    ></span
                                ></span>
                                <span class="flex-1">
                                    <span
                                        class="flex items-center gap-2 text-sm font-bold text-ink"
                                        >International Bank Transfer
                                        <span class="text-lg">🏦</span></span
                                    >
                                    <span
                                        class="mt-0.5 block text-xs text-ink/60"
                                        >Transfer via Wise. Payment details will
                                        be sent to your email.</span
                                    >
                                </span>
                            </button>
                        </div>

                        <p
                            class="mt-4 flex items-center gap-2 rounded-lg bg-mustard/15 px-4 py-2.5 text-sm text-ink/80"
                        >
                            <span class="text-mustard">★</span> We'll email you
                            the payment instructions right after you confirm.
                        </p>
                    </div>

                    <button
                        type="button"
                        :disabled="submitting"
                        class="flex w-full items-center justify-center gap-2 rounded-lg bg-rust py-4 font-display text-lg font-bold tracking-wide text-cream-soft shadow-md transition hover:bg-rust-soft disabled:opacity-70"
                        @click="confirm"
                    >
                        <span
                            v-if="submitting"
                            class="h-5 w-5 animate-spin rounded-full border-2 border-cream-soft/40 border-t-cream-soft"
                        ></span>
                        {{
                            submitting
                                ? "SUBMITTING…"
                                : "REVIEW & CONFIRM BOOKING"
                        }}
                        <span v-if="!submitting">→</span>
                    </button>
                </div>

                <!-- ===== SUMMARY (right, sticky) ===== -->
                <aside class="lg:col-span-1">
                    <div class="space-y-4 lg:sticky lg:top-6">
                        <div
                            class="overflow-hidden rounded-2xl border border-line bg-cream-soft shadow-sm"
                        >
                            <div class="bg-teal px-5 py-3 text-center">
                                <h2
                                    class="font-display text-lg font-bold uppercase tracking-wide text-cream-soft"
                                >
                                    Your Booking Summary
                                </h2>
                            </div>

                            <div class="p-5">
                                <div class="flex items-center justify-between">
                                    <p
                                        class="text-xs font-bold uppercase tracking-widest text-teal-ink"
                                    >
                                        Selected Tour(s)
                                    </p>
                                    <span
                                        v-if="selectedTours.length"
                                        class="flex h-5 min-w-5 items-center justify-center rounded-full bg-teal px-1.5 text-[11px] font-bold text-cream-soft"
                                        >{{ selectedTours.length }}</span
                                    >
                                </div>

                                <div
                                    v-if="!selectedTours.length"
                                    class="mt-3 rounded-xl border border-dashed border-line px-4 py-8 text-center"
                                >
                                    <p class="text-2xl">🧳</p>
                                    <p class="mt-1 text-sm text-ink/50">
                                        No tours selected yet.
                                    </p>
                                </div>

                                <div class="mt-3 space-y-3">
                                    <div
                                        v-for="(tour, i) in selectedTours"
                                        :key="tour.id"
                                        class="overflow-hidden rounded-xl border border-line bg-white shadow-sm"
                                    >
                                        <div class="flex gap-3 p-3">
                                            <div
                                                class="h-16 w-16 shrink-0 overflow-hidden rounded-lg"
                                            >
                                                <img
                                                    v-if="tour.image_url"
                                                    :src="tour.image_url"
                                                    :alt="tour.name"
                                                    :loading="imgLoading"
                                                    decoding="async"
                                                    class="h-full w-full object-cover"
                                                />
                                                <div
                                                    v-else
                                                    class="flex h-full w-full items-center justify-center text-2xl"
                                                    :style="{
                                                        background:
                                                            placeholder(i).bg,
                                                    }"
                                                >
                                                    {{ placeholder(i).emoji }}
                                                </div>
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <div
                                                    class="flex items-start justify-between gap-2"
                                                >
                                                    <p
                                                        class="font-display text-base font-bold uppercase leading-tight tracking-wide text-teal-ink"
                                                    >
                                                        {{ tour.name }}
                                                    </p>
                                                    <button
                                                        type="button"
                                                        title="Remove"
                                                        class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-ink/10 text-xs text-ink/50 transition hover:bg-rust hover:text-white"
                                                        @click="
                                                            removeTour(tour.id)
                                                        "
                                                    >
                                                        ✕
                                                    </button>
                                                </div>
                                                <div
                                                    class="mt-1.5 flex flex-wrap gap-1"
                                                >
                                                    <span
                                                        class="inline-flex items-center gap-1 rounded-full bg-teal/10 px-2 py-0.5 text-[13px] font-semibold text-teal-ink"
                                                        ><i
                                                            class="ti ti-users"
                                                        ></i>
                                                        {{
                                                            guestsLabelFor(tour)
                                                        }}</span
                                                    >
                                                    <span
                                                        class="inline-flex items-center gap-1 rounded-full bg-mustard/20 px-2 py-0.5 text-[13px] font-semibold text-ink/70"
                                                        ><i
                                                            class="ti ti-calendar-week"
                                                        ></i>
                                                        {{
                                                            fmtDate(
                                                                tourDates[
                                                                    tour.id
                                                                ],
                                                            )
                                                        }}</span
                                                    >
                                                    <span
                                                        v-if="
                                                            timeLabelFor(tour)
                                                        "
                                                        class="inline-flex items-center gap-1 rounded-full bg-teal/10 px-2 py-0.5 text-[13px] font-semibold text-teal-ink"
                                                        ><i
                                                            class="ti ti-clock-hour-4"
                                                        ></i>
                                                        {{
                                                            timeLabelFor(tour)
                                                        }}</span
                                                    >
                                                    <span
                                                        v-if="
                                                            tourBackups[tour.id]
                                                        "
                                                        class="inline-flex items-center gap-1 rounded-full bg-ink/5 px-2 py-0.5 text-[13px] font-semibold text-ink/60"
                                                        ><i
                                                            class="ti ti-calendar-week"
                                                        ></i>
                                                        {{
                                                            fmtDate(
                                                                tourBackups[
                                                                    tour.id
                                                                ],
                                                            )
                                                        }}</span
                                                    >
                                                </div>
                                                <div
                                                    v-if="
                                                        (
                                                            tourAddons[
                                                                tour.id
                                                            ] || []
                                                        ).length
                                                    "
                                                    class="mt-1 flex flex-wrap gap-1"
                                                >
                                                    <span
                                                        v-for="name in tourAddons[
                                                            tour.id
                                                        ] || []"
                                                        :key="name"
                                                        class="inline-flex items-center rounded-full bg-rust/10 px-2 py-0.5 text-[13px] font-semibold text-rust"
                                                        >+ {{ name }} ·
                                                        {{
                                                            usdShort(
                                                                addonPrice(
                                                                    tour,
                                                                    name,
                                                                ),
                                                            )
                                                        }}</span
                                                    >
                                                </div>
                                            </div>
                                        </div>
                                        <div
                                            class="flex items-center justify-between border-t border-line bg-cream-soft/60 px-3 py-2"
                                        >
                                            <span
                                                class="text-[13px] font-bold uppercase tracking-widest text-ink/40"
                                                >You pay</span
                                            >
                                            <span
                                                class="font-display text-base font-black text-rust"
                                                >{{
                                                    usdShort(perTourPay(tour))
                                                }}</span
                                            >
                                        </div>
                                    </div>
                                </div>

                                <!-- booking details -->
                                <p
                                    class="mt-5 text-xs font-bold uppercase tracking-widest text-teal-ink"
                                >
                                    Your Booking Details
                                </p>
                                <dl class="mt-2 space-y-1.5 text-sm">
                                    <div class="flex justify-between gap-3">
                                        <dt class="text-ink/60">
                                            <i class="ti ti-star"></i> Tours
                                        </dt>
                                        <dd
                                            class="text-right font-medium text-ink"
                                        >
                                            {{ selectedTours.length }}
                                        </dd>
                                    </div>
                                    <div class="flex justify-between gap-3">
                                        <dt class="text-ink/60">
                                            <i class="ti ti-users"></i> Total
                                            guests
                                        </dt>
                                        <dd
                                            class="text-right font-medium text-ink"
                                        >
                                            {{ guests }} people
                                        </dd>
                                    </div>
                                    <div
                                        v-if="addonsTotal > 0"
                                        class="flex justify-between gap-3"
                                    >
                                        <dt class="text-ink/60"><i class="ti ti-shield-plus"></i> Add-ons</dt>
                                        <dd
                                            class="text-right font-medium text-ink"
                                        >
                                            + {{ usd(addonsTotal) }}
                                        </dd>
                                    </div>
                                </dl>

                                <!-- price breakdown -->
                                <template v-if="selectedTours.length">
                                    <p
                                        class="mt-5 text-xs font-bold uppercase tracking-widest text-teal-ink"
                                    >
                                        Price Breakdown
                                    </p>
                                    <div
                                        class="mt-2 overflow-hidden rounded-lg border border-line text-xs"
                                    >
                                        <table class="w-full">
                                            <thead
                                                class="bg-paper text-[10px] uppercase tracking-wide text-ink/60"
                                            >
                                                <tr>
                                                    <th
                                                        class="p-2 text-left font-semibold"
                                                    >
                                                        Tour
                                                    </th>
                                                    <th
                                                        class="p-2 text-right font-semibold"
                                                    >
                                                        Original
                                                    </th>
                                                    <th
                                                        class="p-2 text-right font-semibold"
                                                    >
                                                        Disc.
                                                    </th>
                                                    <th
                                                        class="p-2 text-right font-semibold"
                                                    >
                                                        You Pay
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr
                                                    v-for="tour in selectedTours"
                                                    :key="tour.id"
                                                    class="border-t border-line"
                                                >
                                                    <td class="p-2 text-ink">
                                                        {{ tour.name
                                                        }}<br /><span
                                                            class="text-[10px] text-ink/50"
                                                            >({{
                                                                guestsLabelFor(
                                                                    tour,
                                                                )
                                                            }})</span
                                                        >
                                                    </td>
                                                    <td
                                                        class="p-2 text-right"
                                                        :class="
                                                            effectiveTourPct(
                                                                tour,
                                                            ) > 0
                                                                ? 'text-ink/50 line-through'
                                                                : 'text-ink'
                                                        "
                                                    >
                                                        {{
                                                            usdShort(
                                                                perTourOriginal(
                                                                    tour,
                                                                ),
                                                            )
                                                        }}
                                                    </td>
                                                    <td
                                                        class="p-2 text-right font-semibold text-teal"
                                                    >
                                                        {{
                                                            effectiveTourPct(
                                                                tour,
                                                            )
                                                        }}%
                                                    </td>
                                                    <td
                                                        class="p-2 text-right font-bold text-ink"
                                                    >
                                                        {{
                                                            usd(
                                                                perTourPay(
                                                                    tour,
                                                                ),
                                                            )
                                                        }}
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>

                                    <div
                                        v-if="totalSavings > 0"
                                        class="mt-3 flex items-center justify-between rounded-lg bg-mustard/20 px-3 py-2"
                                    >
                                        <span
                                            class="text-sm font-bold text-rust"
                                            >YOU SAVE ({{ overallPct }}%
                                            OFF)</span
                                        >
                                        <span
                                            class="font-display text-lg font-black text-rust"
                                            >{{ usdShort(totalSavings) }}</span
                                        >
                                    </div>

                                    <dl
                                        class="mt-3 space-y-1.5 border-t border-line pt-3 text-sm"
                                    >
                                        <div class="flex justify-between">
                                            <dt class="text-ink/60">
                                                Subtotal
                                            </dt>
                                            <dd
                                                class="font-medium text-teal-ink"
                                            >
                                                {{ usd(originalSubtotal) }}
                                            </dd>
                                        </div>
                                        <div
                                            v-if="tourPromoSavings > 0"
                                            class="flex justify-between"
                                        >
                                            <dt class="text-ink/60">
                                                Tour promo
                                            </dt>
                                            <dd class="font-medium text-teal">
                                                − {{ usd(tourPromoSavings) }}
                                            </dd>
                                        </div>
                                        <div
                                            v-if="discountAmount > 0"
                                            class="flex justify-between"
                                        >
                                            <dt class="text-ink/60">
                                                Group discount
                                            </dt>
                                            <dd class="font-medium text-teal">
                                                − {{ usd(discountAmount) }}
                                            </dd>
                                        </div>
                                        <div
                                            v-if="addonsTotal > 0"
                                            class="flex justify-between"
                                        >
                                            <dt class="text-ink/60">Add-ons</dt>
                                            <dd class="font-medium text-ink">
                                                + {{ usd(addonsTotal) }}
                                            </dd>
                                        </div>
                                    </dl>

                                    <p
                                        class="mt-4 text-xs font-bold uppercase tracking-widest text-teal-ink"
                                    >
                                        Total Payment
                                    </p>
                                    <p
                                        class="font-display text-4xl font-black text-rust"
                                    >
                                        {{ usd(total) }}
                                    </p>
                                    <p
                                        v-if="vndRate > 0"
                                        class="mt-0.5 text-sm font-bold text-teal-ink"
                                    >
                                        ≈ {{ vnd(totalVnd) }}
                                    </p>

                                    <div
                                        v-if="discountAmount > 0"
                                        class="mt-4 flex items-start gap-2 rounded-lg bg-teal/5 px-3 py-3 text-xs text-ink/70"
                                    >
                                        <span class="text-base"
                                            ><i class="ti ti-users"></i
                                        ></span>
                                        <span
                                            >You're booking for
                                            {{ guests }} guests — group
                                            discounts applied on every tour! The
                                            more guests, the more you
                                            save.</span
                                        >
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- safe travel card -->
                        <div
                            class="relative rounded-2xl border border-line bg-cream-soft/80 p-5 shadow-sm"
                        >
                            <h3
                                class="font-display text-sm font-bold uppercase tracking-wide text-teal-ink"
                            >
                                Safe Travel, Happy Journey
                            </h3>
                            <ul class="mt-3 space-y-2 text-sm text-ink/80">
                                <li class="flex items-center gap-2">
                                    <span class="text-teal">✓</span> Local,
                                    LGBTQ+ owned &amp; operated
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-teal">✓</span> Trusted by
                                    travelers worldwide
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-teal">✓</span> Best price
                                    &amp; experience guaranteed
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-teal">✓</span> Support
                                    local, travel responsible
                                </li>
                            </ul>
                        </div>
                    </div>
                </aside>
            </div>
        </section>
    </div>
</template>

<style scoped>
/* Native date inputs must never overflow their column. */
input[type="date"] {
    min-width: 0;
    max-width: 100%;
    box-sizing: border-box;
}
/* iOS Safari gives <input type="date"> a large intrinsic width and ignores
   width:100% until the native appearance is removed. Scope to iOS so desktop
   browsers keep their calendar picker. */
@supports (-webkit-touch-callout: none) {
    input[type="date"] {
        -webkit-appearance: none;
        appearance: none;
        display: block;
        width: 100%;
    }
}
</style>

