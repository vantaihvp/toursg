<script setup>
import AppIcon from '../AppIcon.vue';

defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], required: true },
    icon: { type: String, default: 'chart' },
    tone: { type: String, default: 'indigo' }, // indigo | emerald | amber | sky
    hint: { type: String, default: '' },
    loading: { type: Boolean, default: false },
});

const tones = {
    indigo: 'bg-indigo-50 text-indigo-600',
    emerald: 'bg-emerald-50 text-emerald-600',
    amber: 'bg-amber-50 text-amber-600',
    sky: 'bg-sky-50 text-sky-600',
};
</script>

<template>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-md">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">{{ label }}</p>
                <p v-if="loading" class="mt-2 h-8 w-20 animate-pulse rounded bg-slate-100"></p>
                <p v-else class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ value }}</p>
                <p v-if="hint && !loading" class="mt-1 text-xs text-slate-400">{{ hint }}</p>
            </div>
            <div :class="['flex h-11 w-11 items-center justify-center rounded-xl', tones[tone]]">
                <AppIcon :name="icon" class="h-6 w-6" />
            </div>
        </div>
    </div>
</template>
