<script setup>
import { computed, onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import tourApi from '../../services/tourApi';
import { useAuthStore } from '../../stores/auth';
import { storeToRefs } from 'pinia';
import AppIcon from '../../components/AppIcon.vue';
import StatCard from '../../components/ui/StatCard.vue';
import Badge from '../../components/ui/Badge.vue';

const auth = useAuthStore();
const { user } = storeToRefs(auth);

const loading = ref(true);
const total = ref(0);
const items = ref([]);

const vnd = (n) => new Intl.NumberFormat('vi-VN').format(n) + ' ₫';

const avgPrice = computed(() =>
    items.value.length ? Math.round(items.value.reduce((s, t) => s + t.price, 0) / items.value.length) : 0,
);
const maxDays = computed(() =>
    items.value.length ? Math.max(...items.value.map((t) => t.duration_days)) : 0,
);
const totalValue = computed(() => items.value.reduce((s, t) => s + t.price, 0));

const recent = computed(() => items.value.slice(0, 5));

// Distribution of tours by duration bucket for the mini chart.
const buckets = computed(() => {
    const defs = [
        { label: '1–2 ngày', min: 1, max: 2 },
        { label: '3–4 ngày', min: 3, max: 4 },
        { label: '5–7 ngày', min: 5, max: 7 },
        { label: '8+ ngày', min: 8, max: Infinity },
    ];
    const rows = defs.map((d) => ({
        label: d.label,
        count: items.value.filter((t) => t.duration_days >= d.min && t.duration_days <= d.max).length,
    }));
    const max = Math.max(1, ...rows.map((r) => r.count));
    return rows.map((r) => ({ ...r, pct: Math.round((r.count / max) * 100) }));
});

onMounted(async () => {
    try {
        const res = await tourApi.list({ per_page: 100 });
        items.value = res.data ?? [];
        total.value = res.meta?.total ?? items.value.length;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <div class="space-y-6">
        <!-- Greeting -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Xin chào, {{ user?.name }} 👋
                </h1>
                <p class="mt-1 text-sm text-slate-500">Đây là tổng quan hoạt động tour của bạn.</p>
            </div>
            <RouterLink
                to="/admin/tours/create"
                class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-600/20 transition hover:bg-indigo-500"
            >
                <AppIcon name="plus" class="h-4 w-4" /> Thêm tour mới
            </RouterLink>
        </div>

        <!-- Stats -->
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Tổng số tour" :value="total" icon="map" tone="indigo" :loading="loading" hint="Đang hoạt động" />
            <StatCard label="Giá trung bình" :value="vnd(avgPrice)" icon="tag" tone="emerald" :loading="loading" />
            <StatCard label="Tour dài nhất" :value="maxDays + ' ngày'" icon="clock" tone="amber" :loading="loading" />
            <StatCard label="Tổng giá trị" :value="vnd(totalValue)" icon="money" tone="sky" :loading="loading" />
        </div>

        <div class="grid gap-6 lg:grid-cols-5">
            <!-- Chart -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold text-slate-900">Tour theo thời lượng</h2>
                    <AppIcon name="chart" class="h-5 w-5 text-slate-400" />
                </div>
                <div class="mt-6 space-y-4">
                    <div v-for="b in buckets" :key="b.label">
                        <div class="mb-1 flex items-center justify-between text-sm">
                            <span class="text-slate-600">{{ b.label }}</span>
                            <span class="font-semibold text-slate-900">{{ b.count }}</span>
                        </div>
                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                            <div
                                class="h-full rounded-full bg-linear-to-r from-indigo-500 to-violet-500 transition-all duration-500"
                                :style="{ width: (loading ? 0 : b.pct) + '%' }"
                            ></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent tours -->
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-3">
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <h2 class="font-semibold text-slate-900">Tour gần đây</h2>
                    <RouterLink to="/admin/tours" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">
                        Xem tất cả →
                    </RouterLink>
                </div>
                <ul class="divide-y divide-slate-100">
                    <template v-if="loading">
                        <li v-for="i in 4" :key="'s' + i" class="flex items-center gap-3 px-6 py-3.5">
                            <div class="h-9 w-9 animate-pulse rounded-lg bg-slate-100"></div>
                            <div class="flex-1 space-y-2">
                                <div class="h-3 w-1/2 animate-pulse rounded bg-slate-100"></div>
                                <div class="h-2.5 w-1/4 animate-pulse rounded bg-slate-100"></div>
                            </div>
                        </li>
                    </template>
                    <template v-else-if="recent.length">
                        <li
                            v-for="tour in recent"
                            :key="tour.id"
                            class="flex items-center gap-3 px-6 py-3.5 transition hover:bg-slate-50"
                        >
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                                <AppIcon name="map" class="h-5 w-5" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-slate-900">{{ tour.name }}</p>
                                <p class="text-xs text-slate-400">{{ tour.duration_days }} ngày</p>
                            </div>
                            <Badge color="emerald">{{ tour.price_formatted }}</Badge>
                            <RouterLink
                                :to="`/admin/tours/${tour.id}/edit`"
                                class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-indigo-600"
                            >
                                <AppIcon name="pencil" class="h-4 w-4" />
                            </RouterLink>
                        </li>
                    </template>
                    <li v-else class="px-6 py-10 text-center text-sm text-slate-400">
                        Chưa có tour nào.
                    </li>
                </ul>
            </div>
        </div>
    </div>
</template>
