<script setup>
import { computed } from 'vue';
import AppIcon from '../AppIcon.vue';

const props = defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], required: true },
    icon: { type: String, default: 'chart' },
    tone: { type: String, default: 'indigo' }, // indigo | emerald | amber | sky | rose
    hint: { type: String, default: '' },
    loading: { type: Boolean, default: false },
    // Optional period-over-period change (%). Positive = up, negative = down.
    trend: { type: Number, default: null },
    // 'plain' = white card w/ tinted icon; 'gradient' = vibrant filled card.
    variant: { type: String, default: 'plain' },
});

// Soft tinted icon chips for the plain variant.
const chipTones = {
    indigo: 'bg-indigo-50 text-indigo-600',
    emerald: 'bg-emerald-50 text-emerald-600',
    amber: 'bg-amber-50 text-amber-600',
    sky: 'bg-sky-50 text-sky-600',
    rose: 'bg-rose-50 text-rose-600',
};

// Vibrant gradients for the filled variant.
const gradientTones = {
    indigo: 'from-indigo-500 to-violet-600 shadow-indigo-500/30',
    emerald: 'from-emerald-500 to-teal-600 shadow-emerald-500/30',
    amber: 'from-amber-500 to-orange-600 shadow-amber-500/30',
    sky: 'from-sky-500 to-blue-600 shadow-sky-500/30',
    rose: 'from-rose-500 to-pink-600 shadow-rose-500/30',
};

const isGradient = computed(() => props.variant === 'gradient');
</script>

<template>
    <!-- Gradient (filled) variant -->
    <div
        v-if="isGradient"
        :class="['relative overflow-hidden rounded-2xl bg-linear-to-br p-5 shadow-lg transition hover:-translate-y-0.5', gradientTones[tone]]"
    >
        <!-- decorative glow -->
        <div class="pointer-events-none absolute -right-6 -top-8 h-24 w-24 rounded-full bg-white/15 blur-xl"></div>
        <div class="relative flex items-start justify-between">
            <div class="min-w-0">
                <p class="text-sm font-medium text-white/85">{{ label }}</p>
                <p v-if="loading" class="mt-2 h-8 w-24 animate-pulse rounded bg-white/25"></p>
                <p v-else class="mt-2 truncate text-3xl font-bold tracking-tight text-white">{{ value }}</p>
                <div v-if="!loading" class="mt-1.5 flex items-center gap-1.5">
                    <span
                        v-if="trend !== null"
                        class="inline-flex items-center gap-0.5 rounded-full bg-white/25 px-1.5 py-0.5 text-[11px] font-bold text-white backdrop-blur"
                    >
                        {{ trend >= 0 ? '▲' : '▼' }} {{ Math.abs(trend) }}%
                    </span>
                    <span v-if="hint" class="text-xs text-white/75">{{ hint }}</span>
                </div>
            </div>
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/20 text-white backdrop-blur">
                <AppIcon :name="icon" class="h-6 w-6" />
            </div>
        </div>
    </div>

    <!-- Plain (white) variant -->
    <div v-else class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-md">
        <div class="flex items-start justify-between">
            <div class="min-w-0">
                <p class="text-sm font-medium text-slate-500">{{ label }}</p>
                <p v-if="loading" class="mt-2 h-8 w-20 animate-pulse rounded bg-slate-100"></p>
                <p v-else class="mt-2 truncate text-3xl font-bold tracking-tight text-slate-900">{{ value }}</p>
                <div v-if="!loading" class="mt-1 flex items-center gap-1.5">
                    <span
                        v-if="trend !== null"
                        class="inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 text-[11px] font-bold"
                        :class="trend >= 0 ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600'"
                    >
                        {{ trend >= 0 ? '▲' : '▼' }} {{ Math.abs(trend) }}%
                    </span>
                    <span v-if="hint" class="text-xs text-slate-400">{{ hint }}</span>
                </div>
            </div>
            <div :class="['flex h-11 w-11 shrink-0 items-center justify-center rounded-xl', chipTones[tone]]">
                <AppIcon :name="icon" class="h-6 w-6" />
            </div>
        </div>
    </div>
</template>
