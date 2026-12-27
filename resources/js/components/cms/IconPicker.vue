<script setup>
import { computed, onMounted, ref, watch } from 'vue';

/**
 * Tabler-icon picker with colour selection.
 * v-model is the encoded string "tabler:NAME|#RRGGBB" (colour optional).
 */
const props = defineProps({
    modelValue: { type: String, default: '' },
});
const emit = defineEmits(['update:modelValue', 'close']);

// Theme swatches + a custom colour input.
const SWATCHES = ['#1e5b53', '#c34a24', '#d69a3a', '#47392a', '#0e9f6e', '#3b82f6', '#8b5cf6', '#ec4899'];

const allIcons = ref([]);
const loading = ref(true);
const search = ref('');
const name = ref('');
const color = ref('');

// Parse an incoming "tabler:name|color" value to prefill the picker.
function parseValue(v) {
    if (typeof v === 'string' && v.startsWith('tabler:')) {
        const [n, c] = v.slice(7).split('|');
        name.value = (n || '').trim();
        color.value = (c || '').trim();
    } else {
        name.value = '';
        color.value = '';
    }
}
parseValue(props.modelValue);
watch(() => props.modelValue, parseValue);

onMounted(async () => {
    try {
        const mod = await import('../../data/tablerIcons.js');
        allIcons.value = mod.default;
    } finally {
        loading.value = false;
    }
});

// Cap the rendered grid for performance; searching narrows it down.
const MAX = 240;
const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    const src = q ? allIcons.value.filter((n) => n.includes(q)) : allIcons.value;
    return { list: src.slice(0, MAX), total: src.length };
});

function apply() {
    if (!name.value) { emit('close'); return; }
    emit('update:modelValue', `tabler:${name.value}${color.value ? '|' + color.value : ''}`);
    emit('close');
}
</script>

<template>
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @click.self="emit('close')">
        <div class="flex max-h-[85vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-xl">
            <!-- header -->
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
                <h3 class="text-base font-bold text-slate-800">Choose an icon</h3>
                <button type="button" class="rounded-md p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" @click="emit('close')">✕</button>
            </div>

            <!-- controls -->
            <div class="border-b border-slate-100 px-5 py-3">
                <input v-model="search" type="text" placeholder="Search 5,000+ icons (e.g. camera, map, star)…" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" />
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-slate-500">Color</span>
                    <button
                        v-for="s in SWATCHES"
                        :key="s"
                        type="button"
                        class="h-6 w-6 rounded-full border-2 transition"
                        :class="color === s ? 'border-slate-800 scale-110' : 'border-white ring-1 ring-slate-200'"
                        :style="{ background: s }"
                        @click="color = s"
                    ></button>
                    <label class="flex items-center gap-1 text-xs text-slate-500">
                        <input type="color" :value="color || '#1e5b53'" class="h-6 w-8 cursor-pointer rounded border border-slate-200 bg-white" @input="color = $event.target.value" />
                    </label>
                    <button type="button" class="rounded-md border border-slate-200 px-2 py-1 text-xs text-slate-500 transition hover:bg-slate-50" @click="color = ''">Default</button>
                </div>
            </div>

            <!-- grid -->
            <div class="min-h-0 flex-1 overflow-y-auto px-5 py-4">
                <p v-if="loading" class="py-8 text-center text-sm text-slate-400">Loading icons…</p>
                <template v-else>
                    <div class="grid grid-cols-8 gap-2 sm:grid-cols-10">
                        <button
                            v-for="ic in filtered.list"
                            :key="ic"
                            type="button"
                            :title="ic"
                            class="flex aspect-square items-center justify-center rounded-lg border text-xl transition"
                            :class="name === ic ? 'border-indigo-500 bg-indigo-50' : 'border-slate-200 hover:border-indigo-300 hover:bg-slate-50'"
                            :style="name === ic && color ? { color } : {}"
                            @click="name = ic"
                        >
                            <i :class="`ti ti-${ic}`"></i>
                        </button>
                    </div>
                    <p v-if="filtered.total > filtered.list.length" class="mt-3 text-center text-xs text-slate-400">
                        Showing {{ filtered.list.length }} of {{ filtered.total }} — refine your search to see more.
                    </p>
                    <p v-else-if="!filtered.total" class="py-8 text-center text-sm text-slate-400">No icons match “{{ search }}”.</p>
                </template>
            </div>

            <!-- footer -->
            <div class="flex items-center justify-between gap-3 border-t border-slate-200 px-5 py-3">
                <div class="flex items-center gap-2 text-sm text-slate-500">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-2xl" :style="color ? { color } : {}">
                        <i v-if="name" :class="`ti ti-${name}`"></i>
                        <span v-else class="text-slate-300">—</span>
                    </span>
                    <span v-if="name" class="font-mono text-xs">ti-{{ name }}</span>
                </div>
                <div class="flex gap-2">
                    <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50" @click="emit('close')">Cancel</button>
                    <button type="button" :disabled="!name" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500 disabled:opacity-40" @click="apply">Use icon</button>
                </div>
            </div>
        </div>
    </div>
</template>
