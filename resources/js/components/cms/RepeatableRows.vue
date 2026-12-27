<script setup>
import { reactive, ref } from 'vue';
import AppIcon from '../AppIcon.vue';
import IconDisplay from '../IconDisplay.vue';
import IconPicker from './IconPicker.vue';

/**
 * Generic repeatable-rows editor for structured tour content (facts,
 * highlights, itinerary, inclusions…). Each row is an object keyed by the
 * given `fields`. Supports add / remove / reorder, and an `icon` field type
 * that accepts either an emoji or an uploaded image.
 */
const props = defineProps({
    modelValue: { type: Array, required: true },
    // [{ key, label, placeholder, type: 'text'|'textarea'|'icon', cols: 1-12 }]
    fields: { type: Array, required: true },
    addLabel: { type: String, default: 'Add row' },
    emptyLabel: { type: String, default: 'No items yet.' },
    // async (file) => url — enables image upload on `icon` fields.
    uploader: { type: Function, default: null },
    // Disable upload (e.g. before the tour is saved) with a hint.
    uploadDisabled: { type: Boolean, default: false },
    uploadHint: { type: String, default: '' },
});
const emit = defineEmits(['update:modelValue']);

const isImg = (v) => typeof v === 'string' && /^(https?:\/\/|\/)/.test(v);
const isTabler = (v) => typeof v === 'string' && v.startsWith('tabler:');

// ---- Tabler icon picker ----
const iconPicker = reactive({ open: false, i: null, key: null });
function openIconPicker(i, key) {
    iconPicker.i = i;
    iconPicker.key = key;
    iconPicker.open = true;
}
function onIconPicked(value) {
    if (iconPicker.i !== null && iconPicker.key !== null) {
        setField(iconPicker.i, iconPicker.key, value);
    }
}

function blankRow() {
    const o = {};
    props.fields.forEach((f) => { o[f.key] = ''; });
    return o;
}
function add() {
    emit('update:modelValue', [...props.modelValue, blankRow()]);
}
function remove(i) {
    const a = [...props.modelValue];
    a.splice(i, 1);
    emit('update:modelValue', a);
}
function move(i, dir) {
    const j = i + dir;
    if (j < 0 || j >= props.modelValue.length) return;
    const a = [...props.modelValue];
    [a[i], a[j]] = [a[j], a[i]];
    emit('update:modelValue', a);
}
function setField(i, key, val) {
    emit('update:modelValue', props.modelValue.map((r, idx) => (idx === i ? { ...r, [key]: val } : r)));
}

// ---- icon image upload ----
const fileInput = ref(null);
const target = ref(null);
const uploading = reactive({});
function pickIcon(i, key) {
    if (!props.uploader || props.uploadDisabled) return;
    target.value = { i, key };
    fileInput.value?.click();
}
async function onFile(e) {
    const file = e.target.files?.[0];
    e.target.value = '';
    if (!file || !target.value || !props.uploader) return;
    const { i, key } = target.value;
    const k = `${i}-${key}`;
    uploading[k] = true;
    try {
        const url = await props.uploader(file);
        if (url) setField(i, key, url);
    } finally {
        uploading[k] = false;
    }
}
</script>

<template>
    <div class="space-y-2.5">
        <input ref="fileInput" type="file" accept="image/*" class="hidden" @change="onFile" />

        <p v-if="!modelValue.length" class="rounded-lg border border-dashed border-slate-300 px-4 py-5 text-center text-xs text-slate-400">{{ emptyLabel }}</p>

        <div v-for="(row, i) in modelValue" :key="i" class="rounded-lg border border-slate-200 bg-slate-50/60 p-2.5">
            <div class="flex items-start gap-2">
                <!-- reorder -->
                <div class="flex flex-col pt-1">
                    <button type="button" class="text-slate-300 transition hover:text-indigo-600 disabled:opacity-30" :disabled="i === 0" @click="move(i, -1)"><AppIcon name="chevron" class="h-3.5 w-3.5 -rotate-90" /></button>
                    <button type="button" class="text-slate-300 transition hover:text-indigo-600 disabled:opacity-30" :disabled="i === modelValue.length - 1" @click="move(i, 1)"><AppIcon name="chevron" class="h-3.5 w-3.5 rotate-90" /></button>
                </div>

                <!-- fields -->
                <div class="grid flex-1 grid-cols-12 gap-2">
                    <div v-for="f in fields" :key="f.key" :style="{ gridColumn: `span ${f.cols || 12} / span ${f.cols || 12}` }">
                        <!-- icon: Tabler icon, emoji, or uploaded image -->
                        <div v-if="f.type === 'icon'" class="flex items-center gap-1.5">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-md border border-slate-200 bg-white text-lg leading-none">
                                <IconDisplay :value="row[f.key]" fallback="★" />
                            </span>

                            <!-- Tabler icon chosen: show name (read-only) -->
                            <template v-if="isTabler(row[f.key])">
                                <span class="min-w-0 flex-1 truncate font-mono text-[11px] text-slate-500">{{ row[f.key].slice(7).split('|')[0] }}</span>
                            </template>
                            <!-- Uploaded image -->
                            <span v-else-if="isImg(row[f.key])" class="min-w-0 flex-1 truncate text-[11px] text-slate-400">Uploaded image</span>
                            <!-- Emoji / text input -->
                            <input
                                v-else
                                :value="row[f.key]"
                                type="text"
                                :placeholder="f.placeholder || '⭐'"
                                class="w-full min-w-0 rounded-md border border-slate-300 px-2 py-1.5 text-center text-sm focus:border-indigo-500 focus:outline-none"
                                @input="setField(i, f.key, $event.target.value)"
                            />

                            <!-- pick a Tabler icon -->
                            <button
                                type="button"
                                title="Pick a Tabler icon"
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-slate-300 text-slate-500 transition hover:bg-white"
                                @click="openIconPicker(i, f.key)"
                            >
                                <i class="ti ti-mood-smile text-base"></i>
                            </button>
                            <!-- upload image (only when not a Tabler icon) -->
                            <button
                                v-if="uploader && !isTabler(row[f.key]) && !isImg(row[f.key])"
                                type="button"
                                :disabled="uploadDisabled || uploading[`${i}-${f.key}`]"
                                :title="uploadDisabled ? uploadHint : 'Upload image'"
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-slate-300 text-sm text-slate-500 transition hover:bg-white disabled:opacity-40"
                                @click="pickIcon(i, f.key)"
                            >
                                <span v-if="uploading[`${i}-${f.key}`]" class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-slate-300 border-t-indigo-500"></span>
                                <span v-else>🖼</span>
                            </button>
                            <!-- clear (Tabler icon or uploaded image) -->
                            <button
                                v-if="isTabler(row[f.key]) || isImg(row[f.key])"
                                type="button"
                                title="Clear"
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                @click="setField(i, f.key, '')"
                            >
                                <AppIcon name="close" class="h-4 w-4" />
                            </button>
                        </div>

                        <textarea
                            v-else-if="f.type === 'textarea'"
                            :value="row[f.key]"
                            rows="2"
                            :placeholder="f.placeholder || f.label"
                            class="w-full rounded-md border border-slate-300 px-2.5 py-1.5 text-sm focus:border-indigo-500 focus:outline-none"
                            @input="setField(i, f.key, $event.target.value)"
                        ></textarea>
                        <select
                            v-else-if="f.type === 'select'"
                            :value="row[f.key]"
                            class="w-full rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-sm focus:border-indigo-500 focus:outline-none"
                            @change="setField(i, f.key, $event.target.value)"
                        >
                            <option value="">{{ f.placeholder || '—' }}</option>
                            <option v-for="opt in (f.options || [])" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                        </select>
                        <div v-else-if="f.type === 'number'" class="flex items-stretch overflow-hidden rounded-md border border-slate-300 focus-within:border-indigo-500">
                            <span v-if="f.prefix" class="flex items-center bg-slate-100 px-2 text-xs font-semibold text-slate-500">{{ f.prefix }}</span>
                            <input
                                :value="row[f.key]"
                                type="number"
                                min="0"
                                step="1"
                                :placeholder="f.placeholder || f.label"
                                class="w-full min-w-0 px-2.5 py-1.5 text-sm focus:outline-none"
                                @input="setField(i, f.key, $event.target.value)"
                            />
                        </div>
                        <input
                            v-else
                            :value="row[f.key]"
                            type="text"
                            :placeholder="f.placeholder || f.label"
                            class="w-full rounded-md border border-slate-300 px-2.5 py-1.5 text-sm focus:border-indigo-500 focus:outline-none"
                            @input="setField(i, f.key, $event.target.value)"
                        />
                    </div>
                </div>

                <!-- remove row -->
                <button type="button" class="mt-1 flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" @click="remove(i)">
                    <AppIcon name="trash" class="h-4 w-4" />
                </button>
            </div>
        </div>

        <button type="button" class="inline-flex items-center gap-1.5 rounded-lg border border-dashed border-indigo-300 px-3 py-1.5 text-xs font-semibold text-indigo-600 transition hover:bg-indigo-50" @click="add">
            <AppIcon name="plus" class="h-3.5 w-3.5" /> {{ addLabel }}
        </button>

        <IconPicker
            v-if="iconPicker.open"
            :model-value="iconPicker.i !== null ? (modelValue[iconPicker.i]?.[iconPicker.key] || '') : ''"
            @update:model-value="onIconPicked"
            @close="iconPicker.open = false"
        />
    </div>
</template>
