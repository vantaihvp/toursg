<script setup>
import { computed } from 'vue';

const props = defineProps({
    meta: { type: Object, default: null }, // Laravel paginator meta
});
const emit = defineEmits(['change']);

const current = computed(() => props.meta?.current_page ?? 1);
const last = computed(() => props.meta?.last_page ?? 1);

// Windowed page numbers: 1 … c-1 c c+1 … last
const pages = computed(() => {
    const c = current.value;
    const l = last.value;
    if (l <= 7) return Array.from({ length: l }, (_, i) => i + 1);
    const out = new Set([1, l, c, c - 1, c + 1, 2, l - 1]);
    const sorted = [...out].filter((n) => n >= 1 && n <= l).sort((a, b) => a - b);
    const res = [];
    let prev = 0;
    for (const n of sorted) {
        if (n - prev > 1) res.push('…');
        res.push(n);
        prev = n;
    }
    return res;
});

function go(p) {
    if (typeof p === 'number' && p !== current.value && p >= 1 && p <= last.value) emit('change', p);
}
</script>

<template>
    <div v-if="meta && meta.total > 0" class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-6 py-4 sm:flex-row">
        <p class="text-xs text-slate-500">
            Hiển thị <span class="font-semibold text-slate-700">{{ meta.from }}</span>–<span class="font-semibold text-slate-700">{{ meta.to }}</span>
            trong <span class="font-semibold text-slate-700">{{ meta.total }}</span>
        </p>
        <nav v-if="last > 1" class="flex items-center gap-1">
            <button
                class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                :disabled="current <= 1"
                @click="go(current - 1)"
            >‹</button>
            <template v-for="(p, i) in pages" :key="i">
                <span v-if="p === '…'" class="px-1.5 text-slate-400">…</span>
                <button
                    v-else
                    class="flex h-8 min-w-8 items-center justify-center rounded-lg px-2 text-sm font-medium transition"
                    :class="p === current ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'"
                    @click="go(p)"
                >{{ p }}</button>
            </template>
            <button
                class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                :disabled="current >= last"
                @click="go(current + 1)"
            >›</button>
        </nav>
    </div>
</template>
