<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import MiniCalendar from '../components/MiniCalendar.vue';
import { useToast } from '../composables/useToast';
import bookingApi from '../services/bookingApi';
import tourApi from '../services/tourApi';

const toast = useToast();
const submitting = ref(false);
const confirmation = ref(null);

// Tours loaded from the database via the API.
const tours = ref([]);
const loadingTours = ref(true);
const PALETTE = [
    { emoji: '🚌', bg: 'linear-gradient(160deg,#bcd9d3,#e7d9b4)' },
    { emoji: '🚗', bg: 'linear-gradient(160deg,#e8c39a,#e7d1a6)' },
    { emoji: '🚙', bg: 'linear-gradient(160deg,#c7dbe4,#dfe7d2)' },
    { emoji: '🚐', bg: 'linear-gradient(160deg,#f0c27b,#e9a05a)' },
];
const placeholder = (i) => PALETTE[i % PALETTE.length];

// Selection & guests.
const selectedIds = ref([]);
const adults = ref(2);
const children = ref(0);

onMounted(async () => {
    try {
        const res = await tourApi.list({ per_page: 12 });
        tours.value = res.data ?? [];
        // Pre-select the first two tours by default.
        selectedIds.value = tours.value.slice(0, 2).map((t) => t.id);
    } finally {
        loadingTours.value = false;
    }
});

// Date — default a week out so the calendar shows a picked date.
const defaultDate = new Date();
defaultDate.setDate(defaultDate.getDate() + 7);
defaultDate.setHours(0, 0, 0, 0);
const date = ref(defaultDate);

const form = reactive({
    name: '', email: '', phoneCode: '+84', phone: '', nationality: '', notes: '',
});
const payment = ref('cash');

// ---- Derived state ----
const guests = computed(() => adults.value + children.value);
const selectedTours = computed(() => tours.value.filter((t) => selectedIds.value.includes(t.id)));

const discountRate = computed(() => {
    const g = guests.value;
    if (g >= 5) return 0.5;
    if (g >= 3) return 0.25;
    if (g >= 2) return 0.1;
    return 0;
});

// Per-tour pricing from each tour's real USD prices (adult/child).
const perTour = (t) => adults.value * (t.price_adult_usd ?? 0) + children.value * (t.price_child_usd ?? 0);
const perTourPay = (t) => perTour(t) * (1 - discountRate.value);
const subtotal = computed(() => selectedTours.value.reduce((s, t) => s + perTour(t), 0));
const discountAmount = computed(() => subtotal.value * discountRate.value);
const total = computed(() => subtotal.value - discountAmount.value);

const usd = (n) => 'USD ' + Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const usdShort = (n) => 'USD ' + Number(n || 0).toLocaleString('en-US');

const dateLabel = computed(() =>
    date.value
        ? date.value.toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' })
        : '—',
);
const guestsLabel = computed(
    () => `${adults.value} Adult${adults.value !== 1 ? 's' : ''}, ${children.value} Child${children.value !== 1 ? 'ren' : ''} (Under 12)`,
);

function toggleTour(id) {
    const i = selectedIds.value.indexOf(id);
    if (i === -1) selectedIds.value.push(id);
    else selectedIds.value.splice(i, 1);
}
function removeTour(id) {
    selectedIds.value = selectedIds.value.filter((x) => x !== id);
}
function stepAdults(d) { adults.value = Math.max(1, adults.value + d); }
function stepChildren(d) { children.value = Math.max(0, children.value + d); }

const nationalities = ['Vietnam', 'United States', 'United Kingdom', 'Australia', 'Canada', 'France', 'Germany', 'Japan', 'South Korea', 'Singapore', 'Other'];
const phoneCodes = ['+84', '+1', '+44', '+61', '+65', '+81', '+82', '+33', '+49'];

function isoDate(d) {
    const p = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
}

async function confirm() {
    if (!selectedTours.value.length) return toast.error('Vui lòng chọn ít nhất một tour.');
    if (!form.name.trim()) return toast.error('Vui lòng nhập họ tên.');
    if (!form.email.trim()) return toast.error('Vui lòng nhập email.');
    if (!form.phone.trim()) return toast.error('Vui lòng nhập số điện thoại.');

    submitting.value = true;
    try {
        const booking = await bookingApi.create({
            customer_name: form.name,
            customer_email: form.email,
            phone_code: form.phoneCode,
            customer_phone: form.phone,
            nationality: form.nationality || null,
            tour_date: isoDate(date.value),
            tour_time: '6:30 PM – 10:00 PM',
            adults: adults.value,
            children: children.value,
            tours: selectedTours.value.map((t) => ({ id: t.id, name: t.name })),
            payment_method: payment.value,
            notes: form.notes || null,
        });
        confirmation.value = booking;
        toast.success('Đặt tour thành công! Kiểm tra email xác nhận của bạn.');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (e) {
        if (e.response?.status === 422) {
            const first = Object.values(e.response.data.errors ?? {})[0]?.[0];
            toast.error(first ?? 'Vui lòng kiểm tra lại thông tin.');
        } else {
            toast.error(e.response?.data?.message ?? 'Đặt tour thất bại. Vui lòng thử lại.');
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <div>
        <!-- ============ BOOKING HERO ============ -->
        <section class="pb-4 pt-2">
            <div class="grid items-center gap-6 lg:grid-cols-[1fr_auto_1fr]">
                <div class="flex items-end justify-center gap-2 lg:justify-start">
                    <span style="font-size:96px" class="drop-shadow-lg">🚐</span>
                    <span class="mb-2 text-4xl">🧳</span>
                </div>

                <div class="text-center">
                    <p class="font-display text-4xl font-black tracking-wide text-teal-ink sm:text-5xl">
                        <span class="text-mustard">›</span> BOOK YOUR <span class="text-mustard">‹</span>
                    </p>
                    <p class="-mt-1 font-script text-5xl text-rust sm:text-6xl">Saigon Adventure</p>
                    <p class="mt-2 font-display text-sm font-bold tracking-[0.15em] text-teal-ink">
                        VINTAGE RIDES. TIMELESS MEMORIES.
                    </p>
                    <div class="mt-1 flex items-center justify-center gap-2 text-mustard"><span class="h-px w-8 bg-mustard"></span>★<span class="h-px w-8 bg-mustard"></span></div>
                </div>

                <div class="relative mx-auto hidden w-full max-w-xs lg:block">
                    <div class="rotate-[1.5deg] rounded-sm bg-white p-2.5 shadow-xl ring-1 ring-black/5">
                        <div class="flex aspect-[4/3] items-center justify-center overflow-hidden rounded-sm" style="background:linear-gradient(180deg,#a9d2dc,#e6d6b2 55%,#d3bd93)">
                            <span style="font-size:84px">🚙</span>
                        </div>
                    </div>
                    <div class="absolute -left-3 -top-3 flex h-16 w-16 rotate-[-8deg] flex-col items-center justify-center rounded-full border-2 border-dashed border-teal/40 bg-cream-soft/90 text-center shadow">
                        <span class="text-[7px] font-bold tracking-wider text-teal-ink">SAIGON</span>
                        <span class="text-lg">📮</span>
                        <span class="text-[6px] tracking-wider text-ink/60">VIETNAM</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- ============ SUCCESS ============ -->
        <section v-if="confirmation" class="pb-16">
            <div class="mx-auto max-w-2xl overflow-hidden rounded-3xl border border-line bg-cream-soft text-center shadow-lg">
                <div class="bg-teal px-6 py-8">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-cream-soft text-3xl">✓</div>
                    <h2 class="mt-4 font-script text-4xl text-cream-soft">Cảm ơn bạn!</h2>
                    <p class="mt-1 text-sm text-cream-soft/85">Yêu cầu đặt tour đã được gửi thành công.</p>
                </div>
                <div class="p-6 sm:p-8">
                    <p class="text-sm text-ink/60">Mã đặt chỗ của bạn</p>
                    <p class="font-display text-3xl font-black tracking-wide text-rust">{{ confirmation.reference }}</p>
                    <div class="mx-auto mt-5 max-w-sm space-y-2 rounded-xl border border-line bg-white p-5 text-left text-sm">
                        <div class="flex justify-between"><span class="text-ink/60">Ngày tour</span><span class="font-medium text-ink">{{ confirmation.tour_date_label }}</span></div>
                        <div class="flex justify-between"><span class="text-ink/60">Số khách</span><span class="font-medium text-ink">{{ confirmation.guests }} khách</span></div>
                        <div class="flex justify-between border-t border-line pt-2"><span class="text-ink/60">Tổng thanh toán</span><span class="font-display text-lg font-black text-rust">{{ confirmation.total_formatted }}</span></div>
                    </div>
                    <p class="mt-5 flex items-center justify-center gap-2 text-sm text-teal-ink">
                        <span>📧</span> Email xác nhận đã được gửi tới <b>{{ confirmation.customer_email }}</b>
                    </p>
                    <p class="mt-1 text-xs text-ink/50">Chúng tôi sẽ liên hệ để xác nhận trong thời gian sớm nhất.</p>
                    <div class="mt-6 flex justify-center gap-3">
                        <RouterLink to="/tours" class="rounded-md border-2 border-teal px-5 py-2.5 text-sm font-bold text-teal-ink transition hover:bg-teal hover:text-cream-soft">Xem thêm tour</RouterLink>
                        <RouterLink to="/" class="rounded-md bg-rust px-5 py-2.5 text-sm font-bold text-cream-soft transition hover:bg-rust-soft">Về trang chủ</RouterLink>
                    </div>
                </div>
            </div>
        </section>

        <!-- ============ MAIN GRID ============ -->
        <section v-else class="pb-12">
            <div class="grid gap-6 lg:grid-cols-3">
                <!-- ===== FORM (left, 2 cols) ===== -->
                <div class="space-y-6 lg:col-span-2">
                    <!-- Step 1: tours -->
                    <div class="rounded-2xl border border-line bg-cream-soft/80 p-5 shadow-sm sm:p-6">
                        <div class="flex items-center gap-3">
                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-teal text-sm font-bold text-cream-soft">1</span>
                            <h2 class="font-display text-xl font-bold uppercase tracking-wide text-teal-ink">Choose your tour(s)</h2>
                        </div>
                        <p class="mt-1 pl-10 text-sm text-ink/60">Select one or more tours you'd like to book.</p>

                        <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                            <template v-if="loadingTours">
                                <div v-for="i in 4" :key="i" class="h-48 animate-pulse rounded-xl bg-cream-soft"></div>
                            </template>
                            <button
                                v-for="(tour, i) in tours"
                                v-else
                                :key="tour.id"
                                type="button"
                                class="overflow-hidden rounded-xl border-2 bg-white text-left transition"
                                :class="selectedIds.includes(tour.id) ? 'border-rust shadow-md' : 'border-line hover:border-teal/40'"
                                @click="toggleTour(tour.id)"
                            >
                                <div class="relative h-24 overflow-hidden">
                                    <img v-if="tour.image_url" :src="tour.image_url" :alt="tour.name" class="h-full w-full object-cover" />
                                    <div v-else class="flex h-full items-center justify-center" :style="{ background: placeholder(i).bg }">
                                        <span style="font-size:44px">{{ placeholder(i).emoji }}</span>
                                    </div>
                                    <span
                                        class="absolute left-2 top-2 flex h-5 w-5 items-center justify-center rounded border-2"
                                        :class="selectedIds.includes(tour.id) ? 'border-rust bg-rust text-white' : 'border-ink/30 bg-white/80'"
                                    >
                                        <svg v-if="selectedIds.includes(tour.id)" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3 w-3"><path d="M5 13l4 4L19 7" /></svg>
                                    </span>
                                </div>
                                <div class="p-3">
                                    <p class="text-sm font-bold text-ink">{{ tour.name }}</p>
                                    <p class="mt-1 line-clamp-2 text-xs leading-snug text-ink/60">{{ tour.description }}</p>
                                    <p class="mt-2 text-sm font-bold text-rust">{{ usdShort(tour.price_adult_usd) }} <span class="text-xs font-normal text-ink/50">/ người lớn</span></p>
                                </div>
                            </button>
                            <p v-if="!loadingTours && !tours.length" class="col-span-full py-6 text-center text-sm text-ink/50">Chưa có tour nào.</p>
                        </div>

                        <p class="mt-4 flex items-center gap-2 rounded-lg bg-mustard/15 px-4 py-2.5 text-sm text-ink/80">
                            <span class="text-mustard">★</span> Mix &amp; match tours to create your perfect experience!
                        </p>
                    </div>

                    <!-- Step 2: guests -->
                    <div class="rounded-2xl border border-line bg-cream-soft/80 p-5 shadow-sm sm:p-6">
                        <div class="flex items-center gap-3">
                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-teal text-sm font-bold text-cream-soft">2</span>
                            <h2 class="font-display text-xl font-bold uppercase tracking-wide text-teal-ink">How many guests?</h2>
                        </div>
                        <p class="mt-1 pl-10 text-sm text-ink/60">The more guests, the more you save!</p>

                        <div class="mt-4 grid gap-4 sm:grid-cols-3">
                            <div class="rounded-xl border border-line bg-white p-4">
                                <p class="text-sm font-semibold text-ink">Adults <span class="text-xs font-normal text-ink/50">(12+ years)</span></p>
                                <div class="mt-3 flex items-center justify-between">
                                    <button type="button" class="flex h-9 w-9 items-center justify-center rounded-lg border border-line text-lg text-teal-ink transition hover:bg-teal/10" @click="stepAdults(-1)">−</button>
                                    <span class="text-2xl font-bold text-ink">{{ adults }}</span>
                                    <button type="button" class="flex h-9 w-9 items-center justify-center rounded-lg border border-line text-lg text-teal-ink transition hover:bg-teal/10" @click="stepAdults(1)">+</button>
                                </div>
                            </div>
                            <div class="rounded-xl border border-line bg-white p-4">
                                <p class="text-sm font-semibold text-ink">Children <span class="text-xs font-normal text-ink/50">(Under 12)</span></p>
                                <div class="mt-3 flex items-center justify-between">
                                    <button type="button" class="flex h-9 w-9 items-center justify-center rounded-lg border border-line text-lg text-teal-ink transition hover:bg-teal/10" @click="stepChildren(-1)">−</button>
                                    <span class="text-2xl font-bold text-ink">{{ children }}</span>
                                    <button type="button" class="flex h-9 w-9 items-center justify-center rounded-lg border border-line text-lg text-teal-ink transition hover:bg-teal/10" @click="stepChildren(1)">+</button>
                                </div>
                            </div>
                            <div class="flex flex-col justify-center rounded-xl border border-teal/30 bg-teal/5 p-4 text-center">
                                <p class="text-sm font-semibold text-teal-ink">Total Guests</p>
                                <p class="mt-1 text-3xl font-black text-teal">{{ guests }}</p>
                                <p class="text-xs text-ink/50">Guests</p>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: date -->
                    <div class="rounded-2xl border border-line bg-cream-soft/80 p-5 shadow-sm sm:p-6">
                        <div class="flex items-center gap-3">
                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-teal text-sm font-bold text-cream-soft">3</span>
                            <h2 class="font-display text-xl font-bold uppercase tracking-wide text-teal-ink">Choose your tour date</h2>
                        </div>

                        <div class="mt-4 grid gap-5 md:grid-cols-2">
                            <div class="rounded-xl border border-line bg-white p-4">
                                <MiniCalendar v-model="date" />
                            </div>
                            <div class="space-y-3">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-ink/50">📅 Selected Date</p>
                                    <p class="mt-0.5 font-display text-lg font-bold text-teal-ink">{{ dateLabel }}</p>
                                </div>
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-ink/50">🕡 Tour Time</p>
                                    <p class="mt-0.5 font-semibold text-ink">6:30 PM – 10:00 PM</p>
                                </div>
                                <div class="rounded-lg bg-teal/5 px-3 py-2">
                                    <p class="flex items-center gap-1.5 text-sm font-bold text-teal"><span>✓</span> GOOD TO GO!</p>
                                    <p class="text-xs text-ink/60">Spots are available for the selected date.</p>
                                </div>
                                <p class="rounded-lg bg-mustard/15 px-3 py-2 text-xs text-ink/70">
                                    <span class="text-mustard">★</span> Our tours operate daily from 6:30 PM to 10:00 PM. Hotel pick-up included in District 1.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Step 4: details -->
                    <div class="rounded-2xl border border-line bg-cream-soft/80 p-5 shadow-sm sm:p-6">
                        <div class="flex items-center gap-3">
                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-teal text-sm font-bold text-cream-soft">4</span>
                            <h2 class="font-display text-xl font-bold uppercase tracking-wide text-teal-ink">Tell us about you</h2>
                        </div>

                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-ink">Full Name <span class="text-xs text-ink/50">(as on passport)</span> <span class="text-rust">*</span></label>
                                <input v-model="form.name" type="text" placeholder="Enter your full name" class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm placeholder:text-ink/40 focus:border-teal focus:outline-none" />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-ink">Email Address <span class="text-rust">*</span></label>
                                <input v-model="form.email" type="email" placeholder="Enter your email" class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm placeholder:text-ink/40 focus:border-teal focus:outline-none" />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-ink">Phone / WhatsApp <span class="text-rust">*</span></label>
                                <div class="flex gap-2">
                                    <select v-model="form.phoneCode" class="rounded-lg border border-line bg-white px-2 py-2.5 text-sm focus:border-teal focus:outline-none">
                                        <option v-for="c in phoneCodes" :key="c">{{ c }}</option>
                                    </select>
                                    <input v-model="form.phone" type="tel" placeholder="Enter your phone number" class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm placeholder:text-ink/40 focus:border-teal focus:outline-none" />
                                </div>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-ink">Nationality <span class="text-rust">*</span></label>
                                <select v-model="form.nationality" class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm focus:border-teal focus:outline-none" :class="!form.nationality && 'text-ink/40'">
                                    <option value="" disabled>Select your nationality</option>
                                    <option v-for="n in nationalities" :key="n">{{ n }}</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-sm font-medium text-ink">Special Requests / Notes <span class="text-xs text-ink/50">(Optional)</span></label>
                                <div class="relative">
                                    <textarea v-model="form.notes" rows="3" placeholder="Let us know if you have any special requests, dietary needs, or other notes…" class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm placeholder:text-ink/40 focus:border-teal focus:outline-none"></textarea>
                                    <span class="absolute bottom-2 right-3 text-rust-soft">♥</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 5: payment -->
                    <div class="rounded-2xl border border-line bg-cream-soft/80 p-5 shadow-sm sm:p-6">
                        <div class="flex items-center gap-3">
                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-teal text-sm font-bold text-cream-soft">5</span>
                            <h2 class="font-display text-xl font-bold uppercase tracking-wide text-teal-ink">Payment method</h2>
                        </div>

                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <button type="button" class="flex items-start gap-3 rounded-xl border-2 p-4 text-left transition" :class="payment === 'cash' ? 'border-rust bg-rust/5' : 'border-line hover:border-teal/40'" @click="payment = 'cash'">
                                <span class="mt-0.5 flex h-4 w-4 items-center justify-center rounded-full border-2" :class="payment === 'cash' ? 'border-rust' : 'border-ink/30'"><span v-if="payment === 'cash'" class="h-2 w-2 rounded-full bg-rust"></span></span>
                                <span class="flex-1">
                                    <span class="flex items-center gap-2 text-sm font-bold text-ink">Pay on Arrival (Cash) <span class="text-lg">💵</span></span>
                                    <span class="mt-0.5 block text-xs text-ink/60">Pay in cash (USD or VND) on the day of the tour.</span>
                                </span>
                            </button>
                            <button type="button" class="flex items-start gap-3 rounded-xl border-2 p-4 text-left transition" :class="payment === 'bank' ? 'border-rust bg-rust/5' : 'border-line hover:border-teal/40'" @click="payment = 'bank'">
                                <span class="mt-0.5 flex h-4 w-4 items-center justify-center rounded-full border-2" :class="payment === 'bank' ? 'border-rust' : 'border-ink/30'"><span v-if="payment === 'bank'" class="h-2 w-2 rounded-full bg-rust"></span></span>
                                <span class="flex-1">
                                    <span class="flex items-center gap-2 text-sm font-bold text-ink">Bank Transfer (In Advance) <span class="text-lg">🏦</span></span>
                                    <span class="mt-0.5 block text-xs text-ink/60">Secure your booking with a bank transfer.</span>
                                </span>
                            </button>
                        </div>

                        <div class="mt-4 flex items-center justify-between gap-4">
                            <p class="flex items-center gap-2 rounded-lg bg-mustard/15 px-4 py-2.5 text-sm text-ink/80">
                                <span class="text-mustard">★</span> No deposit required. Pay in cash on the day of the tour. Easy, flexible &amp; hassle-free!
                            </p>
                            <span class="hidden text-4xl sm:block">🛵</span>
                        </div>
                    </div>

                    <button type="button" :disabled="submitting" class="flex w-full items-center justify-center gap-2 rounded-lg bg-rust py-4 font-display text-lg font-bold tracking-wide text-cream-soft shadow-md transition hover:bg-rust-soft disabled:opacity-70" @click="confirm">
                        <span v-if="submitting" class="h-5 w-5 animate-spin rounded-full border-2 border-cream-soft/40 border-t-cream-soft"></span>
                        {{ submitting ? 'ĐANG GỬI…' : 'REVIEW & CONFIRM BOOKING' }} <span v-if="!submitting">→</span>
                    </button>
                </div>

                <!-- ===== SUMMARY (right, sticky) ===== -->
                <aside class="lg:col-span-1">
                    <div class="space-y-4 lg:sticky lg:top-6">
                        <div class="overflow-hidden rounded-2xl border border-line bg-cream-soft shadow-sm">
                            <div class="bg-teal px-5 py-3 text-center">
                                <h2 class="font-display text-lg font-bold uppercase tracking-wide text-cream-soft">Your Booking Summary</h2>
                            </div>

                            <div class="p-5">
                                <p class="text-xs font-bold uppercase tracking-widest text-teal-ink">Selected Tour(s)</p>

                                <div v-if="!selectedTours.length" class="mt-3 rounded-lg border border-dashed border-line px-4 py-6 text-center text-sm text-ink/50">
                                    Chưa chọn tour nào.
                                </div>

                                <div v-for="(tour, i) in selectedTours" :key="tour.id" class="mt-3 flex gap-3 border-b border-line pb-3">
                                    <div class="h-14 w-14 shrink-0 overflow-hidden rounded-lg">
                                        <img v-if="tour.image_url" :src="tour.image_url" :alt="tour.name" class="h-full w-full object-cover" />
                                        <div v-else class="flex h-full w-full items-center justify-center text-2xl" :style="{ background: placeholder(i).bg }">{{ placeholder(i).emoji }}</div>
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex items-start justify-between">
                                            <p class="text-sm font-bold text-ink">{{ tour.name }}</p>
                                            <button type="button" class="flex h-5 w-5 items-center justify-center rounded-full bg-rust text-xs text-white transition hover:bg-rust-soft" @click="removeTour(tour.id)">✕</button>
                                        </div>
                                        <p class="text-xs text-ink/60">{{ usdShort(tour.price_adult_usd) }} × {{ adults }} người lớn</p>
                                        <p v-if="children" class="text-xs text-ink/60">{{ usdShort(tour.price_child_usd) }} × {{ children }} trẻ em</p>
                                        <p class="mt-0.5 text-sm font-bold text-rust">{{ usdShort(perTour(tour)) }}</p>
                                    </div>
                                </div>

                                <!-- booking details -->
                                <p class="mt-5 text-xs font-bold uppercase tracking-widest text-teal-ink">Your Booking Details</p>
                                <dl class="mt-2 space-y-1.5 text-sm">
                                    <div class="flex justify-between gap-3"><dt class="text-ink/60">📅 Tour Date</dt><dd class="text-right font-medium text-ink">{{ dateLabel }}</dd></div>
                                    <div class="flex justify-between gap-3"><dt class="text-ink/60">🕡 Tour Time</dt><dd class="font-medium text-ink">6:30 PM – 10:00 PM</dd></div>
                                    <div class="flex justify-between gap-3"><dt class="text-ink/60">👥 Guests</dt><dd class="text-right font-medium text-ink">{{ guestsLabel }}</dd></div>
                                </dl>

                                <!-- price breakdown -->
                                <template v-if="selectedTours.length">
                                    <p class="mt-5 text-xs font-bold uppercase tracking-widest text-teal-ink">Price Breakdown</p>
                                    <div class="mt-2 overflow-hidden rounded-lg border border-line text-xs">
                                        <table class="w-full">
                                            <thead class="bg-paper text-[10px] uppercase tracking-wide text-ink/60">
                                                <tr><th class="p-2 text-left font-semibold">Tour</th><th class="p-2 text-right font-semibold">Original</th><th class="p-2 text-right font-semibold">Disc.</th><th class="p-2 text-right font-semibold">You Pay</th></tr>
                                            </thead>
                                            <tbody>
                                                <tr v-for="tour in selectedTours" :key="tour.id" class="border-t border-line">
                                                    <td class="p-2 text-ink">{{ tour.name }}<br /><span class="text-[10px] text-ink/50">({{ guests }} khách)</span></td>
                                                    <td class="p-2 text-right text-ink/50 line-through">{{ usdShort(perTour(tour)) }}</td>
                                                    <td class="p-2 text-right font-semibold text-teal">{{ Math.round(discountRate * 100) }}%</td>
                                                    <td class="p-2 text-right font-bold text-ink">{{ usd(perTourPay(tour)) }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>

                                    <div v-if="discountRate" class="mt-3 flex items-center justify-between rounded-lg bg-mustard/20 px-3 py-2">
                                        <span class="text-sm font-bold text-rust">YOU SAVE ({{ Math.round(discountRate * 100) }}% OFF)</span>
                                        <span class="font-display text-lg font-black text-rust">{{ usdShort(discountAmount) }}</span>
                                    </div>

                                    <dl class="mt-3 space-y-1.5 border-t border-line pt-3 text-sm">
                                        <div class="flex justify-between"><dt class="text-ink/60">Subtotal</dt><dd class="font-medium text-teal-ink">{{ usd(subtotal) }}</dd></div>
                                        <div v-if="discountRate" class="flex justify-between"><dt class="text-ink/60">Discount (Group of {{ guests }})</dt><dd class="font-medium text-teal">− {{ usd(discountAmount) }}</dd></div>
                                    </dl>

                                    <p class="mt-4 text-xs font-bold uppercase tracking-widest text-teal-ink">Total Payment</p>
                                    <p class="font-display text-4xl font-black text-rust">{{ usd(total) }}</p>

                                    <div v-if="guests >= 5" class="mt-4 flex items-start gap-2 rounded-lg bg-teal/5 px-3 py-3 text-xs text-ink/70">
                                        <span class="text-base">👥</span>
                                        <span>You're booking for {{ guests }} guests, so you get <b class="text-teal">50% OFF</b> for each tour! The more guests, the more you save!</span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- safe travel card -->
                        <div class="relative rounded-2xl border border-line bg-cream-soft/80 p-5 shadow-sm">
                            <h3 class="font-display text-sm font-bold uppercase tracking-wide text-teal-ink">Safe Travel, Happy Journey</h3>
                            <ul class="mt-3 space-y-2 text-sm text-ink/80">
                                <li class="flex items-center gap-2"><span class="text-teal">✓</span> Local, LGBTQ+ owned &amp; operated</li>
                                <li class="flex items-center gap-2"><span class="text-teal">✓</span> Trusted by travelers worldwide</li>
                                <li class="flex items-center gap-2"><span class="text-teal">✓</span> Best price &amp; experience guaranteed</li>
                                <li class="flex items-center gap-2"><span class="text-teal">✓</span> Support local, travel responsible</li>
                            </ul>
                            <div class="absolute right-4 top-4 flex h-14 w-14 rotate-6 flex-col items-center justify-center rounded-full border-2 border-dashed border-teal/40 text-center">
                                <span class="text-xl">🏳️‍🌈</span>
                                <span class="text-[6px] font-bold tracking-wider text-teal-ink">HAPPY JOURNEY</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-center gap-3 opacity-90">
                            <div class="rotate-[-4deg] rounded border-2 border-dashed border-teal/30 bg-cream-soft px-3 py-2 text-center">
                                <span class="text-2xl">🏛️</span>
                                <p class="text-[7px] font-bold tracking-wider text-teal-ink">SAIGON</p>
                            </div>
                            <div class="rotate-3 rounded border-2 border-double border-rust/40 bg-cream-soft px-4 py-3 text-center">
                                <p class="font-display text-sm font-black uppercase tracking-wide text-rust">Adventure<br />Awaits</p>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </section>
    </div>
</template>
