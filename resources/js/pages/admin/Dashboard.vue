<script setup>
import { computed, onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { storeToRefs } from 'pinia';
import { useAuthStore } from '../../stores/auth';
import { useI18n } from '../../i18n';
import reportApi from '../../services/reportApi';
import bookingApi from '../../services/bookingApi';
import postApi from '../../services/postApi';
import contactApi from '../../services/contactApi';
import AppIcon from '../../components/AppIcon.vue';
import StatCard from '../../components/ui/StatCard.vue';

const auth = useAuthStore();
const { user } = storeToRefs(auth);
const { t } = useI18n();

const loading = ref(true);
const report = ref(null);
const recentBookings = ref([]);
const bookingCounts = ref({ all: 0, pending: 0, confirmed: 0, completed: 0, cancelled: 0 });
const postCount = ref(0);
const unreadContacts = ref(0);

// Period selector — days back from today.
const PERIODS = [
    { key: '30d', days: 30 },
    { key: '6m', days: 182 },
    { key: '12m', days: 365 },
];
const period = ref('6m');

const usd = (n) => '$' + Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 0 });
const num = (n) => Number(n || 0).toLocaleString('en-US');

function rangeFor(key) {
    const def = PERIODS.find((p) => p.key === key) ?? PERIODS[1];
    const to = new Date();
    const from = new Date();
    from.setDate(from.getDate() - def.days);
    const iso = (d) => d.toISOString().slice(0, 10);
    return { from: iso(from), to: iso(to) };
}

async function loadReport() {
    loading.value = true;
    try {
        const { from, to } = rangeFor(period.value);
        const [rep, bk] = await Promise.all([
            reportApi.tours({ from, to }),
            bookingApi.list({ per_page: 6 }),
        ]);
        report.value = rep;
        recentBookings.value = bk.data ?? [];
        if (bk.counts) bookingCounts.value = bk.counts;
    } finally {
        loading.value = false;
    }
}

async function setPeriod(key) {
    if (period.value === key) return;
    period.value = key;
    await loadReport();
}

onMounted(async () => {
    await loadReport();
    // Secondary counts (best-effort, non-blocking for the main view).
    try {
        const posts = await postApi.list({ all: 1, per_page: 1 });
        postCount.value = posts.meta?.total ?? 0;
    } catch { /* ignore */ }
    try {
        const c = await contactApi.list({ per_page: 1 });
        unreadContacts.value = c.counts?.unread ?? 0;
    } catch { /* ignore */ }
});

// ---- Derived ----
const summary = computed(() => report.value?.summary ?? { revenue: 0, total_bookings: 0, guests: 0, avg_order_value: 0, total_tours: 0 });
const series = computed(() => report.value?.series ?? []);
const maxRevenue = computed(() => Math.max(1, ...series.value.map((s) => s.revenue)));

// Revenue trend: last bucket vs the previous one (period-over-period %).
const revenueTrend = computed(() => {
    const s = series.value;
    if (s.length < 2) return null;
    const cur = s[s.length - 1].revenue;
    const prev = s[s.length - 2].revenue;
    if (!prev) return cur > 0 ? 100 : null;
    return Math.round(((cur - prev) / prev) * 100);
});

const STATUS_META = {
    pending: { color: '#f59e0b', label: () => t('bookings.st_pending') },
    confirmed: { color: '#10b981', label: () => t('bookings.st_confirmed') },
    completed: { color: '#6366f1', label: () => t('bookings.st_completed') },
    cancelled: { color: '#f43f5e', label: () => t('bookings.st_cancelled') },
};
const statusRows = computed(() => {
    const bs = report.value?.by_status ?? {};
    return Object.keys(STATUS_META).map((k) => ({
        key: k,
        color: STATUS_META[k].color,
        label: STATUS_META[k].label(),
        count: bs[k]?.count ?? 0,
    }));
});
const statusTotal = computed(() => statusRows.value.reduce((s, r) => s + r.count, 0));
// Donut background via conic-gradient segments.
const donutGradient = computed(() => {
    const total = statusTotal.value;
    if (!total) return 'conic-gradient(#e2e8f0 0 100%)';
    let acc = 0;
    const parts = statusRows.value
        .filter((r) => r.count > 0)
        .map((r) => {
            const start = (acc / total) * 100;
            acc += r.count;
            const end = (acc / total) * 100;
            return `${r.color} ${start}% ${end}%`;
        });
    return `conic-gradient(${parts.join(', ')})`;
});

const topTours = computed(() => report.value?.top_tours ?? []);
const maxTourRevenue = computed(() => Math.max(1, ...topTours.value.map((t) => t.revenue)));

const payment = computed(() => report.value?.payment ?? { cash: { count: 0, revenue: 0 }, bank: { count: 0, revenue: 0 } });

const STATUS_BADGE = {
    pending: 'bg-amber-100 text-amber-700',
    confirmed: 'bg-emerald-100 text-emerald-700',
    completed: 'bg-indigo-100 text-indigo-700',
    cancelled: 'bg-rose-100 text-rose-700',
};

// Content overview quick links.
const contentCards = computed(() => [
    { key: 'tours', to: '/admin/tours', icon: 'map', tone: 'bg-indigo-50 text-indigo-600', label: t('nav.tours'), value: summary.value.total_tours },
    { key: 'pending', to: '/admin/bookings', icon: 'tag', tone: 'bg-amber-50 text-amber-600', label: t('dashboard.pendingBookings'), value: bookingCounts.value.pending },
    { key: 'contacts', to: '/admin/contacts', icon: 'mail', tone: 'bg-rose-50 text-rose-600', label: t('dashboard.unreadMessages'), value: unreadContacts.value },
    { key: 'posts', to: '/admin/posts', icon: 'info', tone: 'bg-sky-50 text-sky-600', label: t('nav.posts'), value: postCount.value },
]);
</script>

<template>
    <div class="space-y-6">
        <!-- Greeting + period + CTA -->
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ t('dashboard.greeting', { name: user?.name }) }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ t('dashboard.intro') }}</p>
            </div>
            <div class="flex items-center gap-3">
                <div class="flex rounded-lg border border-slate-200 bg-white p-0.5 text-sm">
                    <button
                        v-for="p in PERIODS"
                        :key="p.key"
                        class="rounded-md px-3 py-1.5 font-medium transition"
                        :class="period === p.key ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                        @click="setPeriod(p.key)"
                    >
                        {{ t('dashboard.period_' + p.key) }}
                    </button>
                </div>
                <RouterLink to="/admin/tours/create" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-600/20 transition hover:bg-indigo-500">
                    <AppIcon name="plus" class="h-4 w-4" /> {{ t('dashboard.addTour') }}
                </RouterLink>
            </div>
        </div>

        <!-- KPI cards -->
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard variant="gradient" :label="t('dashboard.kpiRevenue')" :value="usd(summary.revenue)" icon="money" tone="emerald" :loading="loading" :trend="revenueTrend" :hint="t('dashboard.vsPrev')" />
            <StatCard variant="gradient" :label="t('dashboard.kpiBookings')" :value="num(summary.total_bookings)" icon="tag" tone="indigo" :loading="loading" :hint="t('dashboard.inPeriod')" />
            <StatCard variant="gradient" :label="t('dashboard.kpiGuests')" :value="num(summary.guests)" icon="user" tone="sky" :loading="loading" :hint="t('dashboard.inPeriod')" />
            <StatCard variant="gradient" :label="t('dashboard.kpiAvg')" :value="usd(summary.avg_order_value)" icon="chart" tone="amber" :loading="loading" :hint="t('dashboard.perOrder')" />
        </div>

        <!-- Revenue trend + status donut -->
        <div class="grid gap-6 lg:grid-cols-5">
            <!-- Revenue trend -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold text-slate-900">{{ t('dashboard.revenueTrend') }}</h2>
                    <AppIcon name="chart" class="h-5 w-5 text-slate-400" />
                </div>
                <div v-if="loading" class="mt-8 h-44 animate-pulse rounded-lg bg-slate-100"></div>
                <div v-else-if="series.length" class="mt-6">
                    <div class="flex h-44 items-end gap-1.5">
                        <div v-for="(s, i) in series" :key="i" class="group relative flex flex-1 flex-col items-center justify-end">
                            <span class="mb-1 hidden text-[10px] font-semibold text-slate-500 group-hover:block">{{ usd(s.revenue) }}</span>
                            <div
                                class="w-full rounded-t bg-linear-to-t from-indigo-500 to-violet-400 transition-all duration-500 hover:from-indigo-600 hover:to-violet-500"
                                :style="{ height: Math.max(2, Math.round((s.revenue / maxRevenue) * 160)) + 'px' }"
                                :title="`${s.label}: ${usd(s.revenue)} · ${s.bookings} ${t('dashboard.bookingsWord')}`"
                            ></div>
                        </div>
                    </div>
                    <div class="mt-2 flex gap-1.5">
                        <span v-for="(s, i) in series" :key="i" class="flex-1 truncate text-center text-[10px] text-slate-400">{{ s.label }}</span>
                    </div>
                </div>
                <p v-else class="mt-10 text-center text-sm text-slate-400">{{ t('dashboard.noData') }}</p>
            </div>

            <!-- Bookings by status (donut) -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
                <h2 class="font-semibold text-slate-900">{{ t('dashboard.byStatus') }}</h2>
                <div v-if="loading" class="mt-6 h-40 animate-pulse rounded-lg bg-slate-100"></div>
                <div v-else class="mt-4 flex items-center gap-5">
                    <div class="relative h-32 w-32 shrink-0 rounded-full" :style="{ background: donutGradient }">
                        <div class="absolute inset-[18%] flex flex-col items-center justify-center rounded-full bg-white">
                            <span class="text-2xl font-bold text-slate-900">{{ statusTotal }}</span>
                            <span class="text-[10px] uppercase tracking-wide text-slate-400">{{ t('dashboard.total') }}</span>
                        </div>
                    </div>
                    <ul class="flex-1 space-y-2">
                        <li v-for="r in statusRows" :key="r.key" class="flex items-center gap-2 text-sm">
                            <span class="h-2.5 w-2.5 rounded-full" :style="{ background: r.color }"></span>
                            <span class="flex-1 text-slate-600">{{ r.label }}</span>
                            <span class="font-semibold text-slate-900">{{ r.count }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Top tours + recent bookings -->
        <div class="grid gap-6 lg:grid-cols-5">
            <!-- Top tours -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold text-slate-900">{{ t('dashboard.topTours') }}</h2>
                    <RouterLink to="/admin/reports" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">{{ t('dashboard.viewAll') }}</RouterLink>
                </div>
                <div v-if="loading" class="mt-6 space-y-4">
                    <div v-for="i in 4" :key="i" class="h-8 animate-pulse rounded bg-slate-100"></div>
                </div>
                <ul v-else-if="topTours.length" class="mt-5 space-y-4">
                    <li v-for="(tr, i) in topTours" :key="i">
                        <div class="mb-1 flex items-center justify-between text-sm">
                            <span class="truncate pr-2 text-slate-700">{{ i + 1 }}. {{ tr.name }}</span>
                            <span class="shrink-0 font-semibold text-slate-900">{{ usd(tr.revenue) }}</span>
                        </div>
                        <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-linear-to-r from-emerald-500 to-teal-400" :style="{ width: Math.round((tr.revenue / maxTourRevenue) * 100) + '%' }"></div>
                        </div>
                    </li>
                </ul>
                <p v-else class="mt-10 text-center text-sm text-slate-400">{{ t('dashboard.noData') }}</p>
            </div>

            <!-- Recent bookings -->
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-3">
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <h2 class="font-semibold text-slate-900">{{ t('dashboard.recentBookings') }}</h2>
                    <RouterLink to="/admin/bookings" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">{{ t('dashboard.viewAll') }}</RouterLink>
                </div>
                <ul class="divide-y divide-slate-100">
                    <template v-if="loading">
                        <li v-for="i in 5" :key="'s' + i" class="flex items-center gap-3 px-6 py-3.5">
                            <div class="h-9 w-9 animate-pulse rounded-lg bg-slate-100"></div>
                            <div class="flex-1 space-y-2"><div class="h-3 w-1/2 animate-pulse rounded bg-slate-100"></div><div class="h-2.5 w-1/4 animate-pulse rounded bg-slate-100"></div></div>
                        </li>
                    </template>
                    <template v-else-if="recentBookings.length">
                        <li v-for="b in recentBookings" :key="b.id" class="flex items-center gap-3 px-6 py-3.5 transition hover:bg-slate-50">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-xs font-bold text-indigo-600">
                                {{ (b.customer_name || '?').charAt(0).toUpperCase() }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-slate-900">{{ b.customer_name }}</p>
                                <p class="truncate text-xs text-slate-400">{{ b.reference }} · {{ b.tour_date_label }}</p>
                            </div>
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-semibold" :class="STATUS_BADGE[b.status]">{{ t('bookings.st_' + b.status) }}</span>
                            <span class="hidden shrink-0 text-sm font-bold text-slate-900 sm:block">{{ b.total_formatted }}</span>
                        </li>
                    </template>
                    <li v-else class="px-6 py-12 text-center text-sm text-slate-400">{{ t('dashboard.noBookings') }}</li>
                </ul>
            </div>
        </div>

        <!-- Content overview + payment split -->
        <div class="grid gap-6 lg:grid-cols-5">
            <!-- Quick links -->
            <div class="grid grid-cols-2 gap-4 lg:col-span-3">
                <RouterLink
                    v-for="c in contentCards"
                    :key="c.key"
                    :to="c.to"
                    class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:shadow-md"
                >
                    <div :class="['flex h-11 w-11 shrink-0 items-center justify-center rounded-xl', c.tone]">
                        <AppIcon :name="c.icon" class="h-6 w-6" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-2xl font-bold leading-none text-slate-900">{{ loading ? '—' : c.value }}</p>
                        <p class="mt-1 truncate text-xs text-slate-500">{{ c.label }}</p>
                    </div>
                </RouterLink>
            </div>

            <!-- Payment split -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
                <h2 class="font-semibold text-slate-900">{{ t('dashboard.paymentSplit') }}</h2>
                <div v-if="loading" class="mt-6 h-24 animate-pulse rounded-lg bg-slate-100"></div>
                <div v-else class="mt-5 space-y-4">
                    <div>
                        <div class="mb-1 flex items-center justify-between text-sm">
                            <span class="flex items-center gap-2 text-slate-600">💵 {{ t('bookings.paymentCash') }}</span>
                            <span class="font-semibold text-slate-900">{{ usd(payment.cash.revenue) }} <span class="text-xs font-normal text-slate-400">({{ payment.cash.count }})</span></span>
                        </div>
                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-emerald-500" :style="{ width: (payment.cash.revenue + payment.bank.revenue > 0 ? Math.round(payment.cash.revenue / (payment.cash.revenue + payment.bank.revenue) * 100) : 0) + '%' }"></div>
                        </div>
                    </div>
                    <div>
                        <div class="mb-1 flex items-center justify-between text-sm">
                            <span class="flex items-center gap-2 text-slate-600">🏦 {{ t('bookings.paymentBank') }}</span>
                            <span class="font-semibold text-slate-900">{{ usd(payment.bank.revenue) }} <span class="text-xs font-normal text-slate-400">({{ payment.bank.count }})</span></span>
                        </div>
                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-sky-500" :style="{ width: (payment.cash.revenue + payment.bank.revenue > 0 ? Math.round(payment.bank.revenue / (payment.cash.revenue + payment.bank.revenue) * 100) : 0) + '%' }"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
