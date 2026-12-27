<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import reportApi from '../../services/reportApi';
import { useI18n } from '../../i18n';
import StatCard from '../../components/ui/StatCard.vue';
import AppIcon from '../../components/AppIcon.vue';

const { t } = useI18n();

const loading = ref(true);
const report = ref(null);
const activePreset = ref('this_month');
const custom = reactive({ from: '', to: '' });

const usd = (n) => 'USD ' + Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 0 });
const usd2 = (n) => 'USD ' + Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
// Compact currency for the coloured KPI tiles (keeps them from truncating).
const usdTile = (n) => '$' + Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 0 });
const num = (n) => Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 0 });

const ymd = (d) => {
    const p = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
};
const startOfDay = (d) => new Date(d.getFullYear(), d.getMonth(), d.getDate());

const presets = computed(() => [
    { id: 'today', label: t('reports.preset_today') },
    { id: 'yesterday', label: t('reports.preset_yesterday') },
    { id: 'this_week', label: t('reports.preset_this_week') },
    { id: 'last_week', label: t('reports.preset_last_week') },
    { id: 'this_month', label: t('reports.preset_this_month') },
    { id: 'last_month', label: t('reports.preset_last_month') },
    { id: 'this_year', label: t('reports.preset_this_year') },
    { id: 'last_year', label: t('reports.preset_last_year') },
]);

function rangeFor(id) {
    const t = startOfDay(new Date());
    const monOffset = (t.getDay() + 6) % 7;
    const mk = (a, b) => ({ from: ymd(a), to: ymd(b) });
    switch (id) {
        case 'today': return mk(t, t);
        case 'yesterday': { const y = new Date(t); y.setDate(t.getDate() - 1); return mk(y, y); }
        case 'this_week': { const s = new Date(t); s.setDate(t.getDate() - monOffset); const e = new Date(s); e.setDate(s.getDate() + 6); return mk(s, e); }
        case 'last_week': { const s = new Date(t); s.setDate(t.getDate() - monOffset - 7); const e = new Date(s); e.setDate(s.getDate() + 6); return mk(s, e); }
        case 'this_month': return mk(new Date(t.getFullYear(), t.getMonth(), 1), new Date(t.getFullYear(), t.getMonth() + 1, 0));
        case 'last_month': return mk(new Date(t.getFullYear(), t.getMonth() - 1, 1), new Date(t.getFullYear(), t.getMonth(), 0));
        case 'this_year': return mk(new Date(t.getFullYear(), 0, 1), new Date(t.getFullYear(), 11, 31));
        case 'last_year': return mk(new Date(t.getFullYear() - 1, 0, 1), new Date(t.getFullYear() - 1, 11, 31));
        default: return { from: custom.from || null, to: custom.to || null };
    }
}

async function load() {
    loading.value = true;
    try {
        report.value = await reportApi.tours(rangeFor(activePreset.value));
    } finally {
        loading.value = false;
    }
}
function pick(id) {
    activePreset.value = id;
    if (id !== 'custom') load();
}
function applyCustom() {
    if (custom.from && custom.to) { activePreset.value = 'custom'; load(); }
}
onMounted(load);

// ---- chart helpers ----
const series = computed(() => report.value?.series ?? []);
const maxSeries = computed(() => Math.max(1, ...series.value.map((s) => s.revenue)));
const labelEvery = computed(() => Math.ceil(series.value.length / 13) || 1);
const showBarValues = computed(() => series.value.length <= 13);
const granularityLabel = computed(() => ({ hour: t('reports.gran_hour'), day: t('reports.gran_day'), month: t('reports.gran_month') }[report.value?.granularity] ?? ''));
const rangeLabel = computed(() => {
    const r = report.value?.range;
    if (!r) return '';
    const f = (s) => s.split('-').reverse().join('/');
    return r.from === r.to ? f(r.from) : `${f(r.from)} – ${f(r.to)}`;
});

const topTours = computed(() => report.value?.top_tours ?? []);
const maxTour = computed(() => Math.max(1, ...topTours.value.map((t) => t.revenue)));

const STATUS = [
    { key: 'pending', bar: 'bg-amber-400', dot: 'bg-amber-400' },
    { key: 'confirmed', bar: 'bg-emerald-500', dot: 'bg-emerald-500' },
    { key: 'completed', bar: 'bg-sky-500', dot: 'bg-sky-500' },
    { key: 'cancelled', bar: 'bg-rose-500', dot: 'bg-rose-500' },
];
const statusList = computed(() => STATUS.map((s) => ({ ...s, label: t('bookings.st_' + s.key), count: report.value?.by_status?.[s.key]?.count ?? 0 })));
const statusTotal = computed(() => statusList.value.reduce((a, s) => a + s.count, 0));

const payment = computed(() => {
    const p = report.value?.payment ?? {};
    const items = [
        { key: 'cash', label: t('reports.cash'), bar: 'bg-violet-500', ...(p.cash ?? { count: 0, revenue: 0 }) },
        { key: 'bank', label: t('reports.bank'), bar: 'bg-sky-500', ...(p.bank ?? { count: 0, revenue: 0 }) },
    ];
    const total = items.reduce((a, i) => a + i.count, 0) || 1;
    return items.map((i) => ({ ...i, pct: Math.round((i.count / total) * 100) }));
});
</script>

<template>
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ t('reports.title') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ t('reports.period') }} <span class="font-medium text-slate-700">{{ rangeLabel }}</span></p>
            </div>
        </div>

        <!-- Range presets -->
        <div class="flex flex-wrap items-center gap-2">
            <button v-for="p in presets" :key="p.id" type="button" class="rounded-full px-3.5 py-1.5 text-sm font-medium transition" :class="activePreset === p.id ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50'" @click="pick(p.id)">
                {{ p.label }}
            </button>
            <div class="flex items-center gap-2 rounded-full bg-white px-2 py-1 ring-1 ring-slate-200" :class="activePreset === 'custom' ? 'ring-indigo-400' : ''">
                <input v-model="custom.from" type="date" class="rounded-md border-0 px-1 py-0.5 text-xs text-slate-600 focus:outline-none" />
                <span class="text-xs text-slate-400">→</span>
                <input v-model="custom.to" type="date" class="rounded-md border-0 px-1 py-0.5 text-xs text-slate-600 focus:outline-none" />
                <button type="button" class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-200" @click="applyCustom">{{ t('reports.apply') }}</button>
            </div>
        </div>

        <!-- Stat tiles -->
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard variant="gradient" :label="t('reports.revenue')" :value="usdTile(report?.summary.revenue)" icon="money" tone="emerald" :loading="loading" :hint="t('reports.revenueHint')" />
            <StatCard variant="gradient" :label="t('reports.totalBookings')" :value="num(report?.summary.total_bookings)" icon="tag" tone="indigo" :loading="loading" />
            <StatCard variant="gradient" :label="t('reports.totalGuests')" :value="num(report?.summary.guests)" icon="chart" tone="sky" :loading="loading" />
            <StatCard variant="gradient" :label="t('reports.avgOrder')" :value="usdTile(report?.summary.avg_order_value)" icon="clock" tone="amber" :loading="loading" />
        </div>

        <div v-if="loading" class="rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-400">{{ t('reports.loading') }}</div>

        <template v-else>
            <div class="grid gap-6 lg:grid-cols-5">
                <!-- Time series -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-3">
                    <div class="mb-6 flex items-center justify-between">
                        <h2 class="font-semibold text-slate-900">{{ t('reports.revenueChart') }} <span class="text-sm font-normal text-slate-400">({{ granularityLabel }})</span></h2>
                        <AppIcon name="chart" class="h-5 w-5 text-slate-400" />
                    </div>
                    <div v-if="!series.length" class="py-10 text-center text-sm text-slate-400">{{ t('reports.noData') }}</div>
                    <div v-else class="flex h-56 items-end gap-1 overflow-hidden">
                        <div v-for="(m, i) in series" :key="i" class="group flex min-w-0 flex-1 flex-col items-center justify-end" :title="`${m.label}: ${usd(m.revenue)} · ${t('reports.ordersCount', { n: m.bookings })}`">
                            <span v-if="showBarValues && m.revenue" class="mb-1.5 w-full truncate text-center text-[10px] font-semibold text-slate-500">{{ num(m.revenue) }}</span>
                            <div class="w-full rounded-t bg-indigo-500 transition-all duration-300 group-hover:bg-indigo-600" :style="{ height: Math.max(2, (m.revenue / maxSeries) * 180) + 'px' }"></div>
                            <span class="mt-2 h-3 w-full truncate text-center text-[10px] text-slate-400" :class="{ 'opacity-0': i % labelEvery !== 0 }">{{ m.label }}</span>
                        </div>
                    </div>
                </div>

                <!-- Status breakdown -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
                    <h2 class="mb-6 font-semibold text-slate-900">{{ t('reports.byStatus') }}</h2>
                    <div v-if="!statusTotal" class="py-6 text-center text-sm text-slate-400">{{ t('reports.noBookingsPeriod') }}</div>
                    <template v-else>
                        <div class="flex h-4 gap-0.5 overflow-hidden rounded-full">
                            <div v-for="s in statusList" :key="s.key" :class="s.bar" :style="{ width: (s.count / statusTotal) * 100 + '%' }" :title="`${s.label}: ${s.count}`"></div>
                        </div>
                        <ul class="mt-5 space-y-2.5">
                            <li v-for="s in statusList" :key="s.key" class="flex items-center justify-between text-sm">
                                <span class="flex items-center gap-2 text-slate-600"><span class="h-2.5 w-2.5 rounded-full" :class="s.dot"></span> {{ s.label }}</span>
                                <span class="font-semibold text-slate-900">{{ s.count }}<span class="ml-1 text-xs font-normal text-slate-400">({{ Math.round((s.count / statusTotal) * 100) }}%)</span></span>
                            </li>
                        </ul>
                    </template>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-5">
                <!-- Top tours -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-3">
                    <h2 class="mb-6 font-semibold text-slate-900">{{ t('reports.topTours') }}</h2>
                    <div v-if="!topTours.length" class="py-8 text-center text-sm text-slate-400">{{ t('reports.noDataPeriod') }}</div>
                    <div v-else class="space-y-4">
                        <div v-for="tt in topTours" :key="tt.name">
                            <div class="mb-1 flex items-center justify-between text-sm">
                                <span class="font-medium text-slate-700">{{ tt.name }}</span>
                                <span class="font-semibold text-slate-900">{{ usd(tt.revenue) }}</span>
                            </div>
                            <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-indigo-500 transition-all duration-500" :style="{ width: (tt.revenue / maxTour) * 100 + '%' }" :title="usd(tt.revenue)"></div>
                            </div>
                            <p class="mt-1 text-xs text-slate-400">{{ t('reports.tourStat', { b: tt.bookings, g: tt.guests }) }}</p>
                        </div>
                    </div>
                </div>

                <!-- Payment split -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
                    <h2 class="mb-6 font-semibold text-slate-900">{{ t('reports.paymentMethod') }}</h2>
                    <div class="space-y-5">
                        <div v-for="p in payment" :key="p.key">
                            <div class="mb-1 flex items-center justify-between text-sm">
                                <span class="flex items-center gap-2 text-slate-600"><span class="h-2.5 w-2.5 rounded-full" :class="p.bar"></span> {{ p.label }}</span>
                                <span class="font-semibold text-slate-900">{{ t('reports.ordersCount', { n: p.count }) }}</span>
                            </div>
                            <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full transition-all duration-500" :class="p.bar" :style="{ width: p.pct + '%' }"></div>
                            </div>
                            <p class="mt-1 text-xs text-slate-400">{{ usd(p.revenue) }} · {{ p.pct }}%</p>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>
