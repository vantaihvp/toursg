<script setup>
import { onMounted, ref } from 'vue';
import { useToast } from '../../composables/useToast';
import { useI18n } from '../../i18n';
import momentApi from '../../services/momentApi';
import AppIcon from '../../components/AppIcon.vue';

const toast = useToast();
const { t } = useI18n();

const moments = ref([]);
const loading = ref(true);
const saving = ref(null);
const confirm = ref(null);
const deleting = ref(false);

// Add form
const addFile = ref(null);
const addPreview = ref(null);
const addCaption = ref('');
const addSort = ref(0);
const creating = ref(false);
const fileInput = ref(null);

async function load() {
    loading.value = true;
    try {
        const res = await momentApi.list({ all: 1 });
        moments.value = res.data ?? [];
    } finally {
        loading.value = false;
    }
}
onMounted(load);

function pickFile(e) {
    const f = e.target.files?.[0];
    if (!f) return;
    addFile.value = f;
    addPreview.value = URL.createObjectURL(f);
    // Suggest the next sort order.
    addSort.value = moments.value.length ? Math.max(...moments.value.map((m) => m.sort_order)) + 1 : 0;
}

async function create() {
    if (!addFile.value) {
        toast.error(t('common.pickImage'));
        return;
    }
    creating.value = true;
    try {
        await momentApi.create({
            file: addFile.value,
            caption: addCaption.value,
            sort_order: addSort.value,
            is_active: true,
        });
        toast.success(t('moments.added'));
        addFile.value = null;
        addPreview.value = null;
        addCaption.value = '';
        if (fileInput.value) fileInput.value.value = '';
        load();
    } catch (e) {
        toast.error(e.response?.data?.message ?? t('common.addFailed'));
    } finally {
        creating.value = false;
    }
}

async function save(m) {
    saving.value = m.id;
    try {
        const updated = await momentApi.update(m.id, {
            caption: m.caption,
            sort_order: m.sort_order,
            is_active: m.is_active,
        });
        Object.assign(m, updated);
        toast.success(t('common.saved'));
    } catch (e) {
        toast.error(e.response?.data?.message ?? t('common.saveFailed'));
    } finally {
        saving.value = null;
    }
}

async function toggleActive(m) {
    m.is_active = !m.is_active;
    await save(m);
}

async function replaceImage(m, e) {
    const f = e.target.files?.[0];
    if (!f) return;
    saving.value = m.id;
    try {
        const updated = await momentApi.update(m.id, {
            file: f,
            caption: m.caption,
            sort_order: m.sort_order,
            is_active: m.is_active,
        });
        Object.assign(m, updated);
        toast.success(t('moments.imageReplaced'));
    } catch (err) {
        toast.error(err.response?.data?.message ?? t('moments.replaceFailed'));
    } finally {
        saving.value = null;
        e.target.value = '';
    }
}

async function doDelete() {
    const m = confirm.value;
    deleting.value = true;
    try {
        await momentApi.remove(m.id);
        toast.success(t('moments.deleted'));
        moments.value = moments.value.filter((x) => x.id !== m.id);
    } catch (e) {
        toast.error(e.response?.data?.message ?? t('common.deleteFailed'));
    } finally {
        deleting.value = false;
        confirm.value = null;
    }
}
</script>

<template>
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ t('moments.title') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ t('moments.subtitle', { n: moments.length }) }}</p>
            </div>
        </div>

        <!-- Add new -->
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-700">{{ t('moments.addTitle') }}</h2>
            <div class="mt-3 flex flex-col gap-4 sm:flex-row sm:items-end">
                <div class="shrink-0">
                    <div class="flex h-24 w-24 items-center justify-center overflow-hidden rounded-lg border-2 border-dashed border-slate-300 bg-slate-50">
                        <img v-if="addPreview" :src="addPreview" class="h-full w-full object-cover" alt="" />
                        <AppIcon v-else name="info" class="h-6 w-6 text-slate-300" />
                    </div>
                    <input ref="fileInput" type="file" accept="image/*" class="mt-2 block w-24 text-xs text-slate-500 file:mr-2 file:rounded file:border-0 file:bg-indigo-50 file:px-2 file:py-1 file:text-indigo-600" @change="pickFile" />
                </div>
                <div class="flex-1">
                    <label class="mb-1 block text-xs font-medium text-slate-500">{{ t('common.caption') }}</label>
                    <input v-model="addCaption" type="text" :placeholder="t('moments.captionPh')" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm focus:border-indigo-500 focus:bg-white focus:outline-none" />
                </div>
                <div class="w-28">
                    <label class="mb-1 block text-xs font-medium text-slate-500">{{ t('common.order') }}</label>
                    <input v-model.number="addSort" type="number" min="0" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm focus:border-indigo-500 focus:bg-white focus:outline-none" />
                </div>
                <button
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 disabled:opacity-60"
                    :disabled="creating"
                    @click="create"
                >
                    <AppIcon name="plus" class="h-4 w-4" /> {{ creating ? t('common.adding') : t('common.add') }}
                </button>
            </div>
        </div>

        <!-- Grid -->
        <div v-if="loading" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div v-for="i in 6" :key="i" class="h-64 animate-pulse rounded-2xl bg-slate-100"></div>
        </div>
        <div v-else-if="moments.length" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div
                v-for="m in moments"
                :key="m.id"
                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
                :class="{ 'opacity-60': !m.is_active }"
            >
                <div class="relative aspect-square bg-slate-100">
                    <img v-if="m.image_url" :src="m.image_url" loading="lazy" decoding="async" class="h-full w-full object-cover" alt="" />
                    <label class="absolute bottom-2 right-2 cursor-pointer rounded-md bg-black/55 px-2 py-1 text-xs font-medium text-white transition hover:bg-black/75">
                        {{ t('common.replaceImage') }}
                        <input type="file" accept="image/*" class="hidden" @change="(e) => replaceImage(m, e)" />
                    </label>
                    <span v-if="!m.is_active" class="absolute left-2 top-2 rounded bg-slate-800/80 px-2 py-0.5 text-[11px] font-semibold text-white">{{ t('common.hidden') }}</span>
                </div>
                <div class="space-y-3 p-4">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">{{ t('common.caption') }}</label>
                        <input v-model="m.caption" type="text" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm focus:border-indigo-500 focus:bg-white focus:outline-none" />
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="w-24">
                            <label class="mb-1 block text-xs font-medium text-slate-500">{{ t('common.order') }}</label>
                            <input v-model.number="m.sort_order" type="number" min="0" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm focus:border-indigo-500 focus:bg-white focus:outline-none" />
                        </div>
                        <label class="mt-5 inline-flex cursor-pointer items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" :checked="m.is_active" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" @change="toggleActive(m)" />
                            {{ t('common.visible') }}
                        </label>
                    </div>
                    <div class="flex items-center justify-between gap-2 pt-1">
                        <button
                            class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-700 disabled:opacity-60"
                            :disabled="saving === m.id"
                            @click="save(m)"
                        >
                            {{ saving === m.id ? t('common.saving') : t('common.save') }}
                        </button>
                        <button
                            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-xs font-medium text-slate-600 transition hover:bg-rose-50 hover:text-rose-600"
                            @click="confirm = m"
                        >
                            <AppIcon name="trash" class="h-4 w-4" /> {{ t('common.delete') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div v-else class="rounded-2xl border border-slate-200 bg-white py-16 text-center text-sm text-slate-400">
            {{ t('moments.empty') }}
        </div>

        <!-- delete confirm -->
        <div v-if="confirm" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @click.self="confirm = null">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-slate-900">{{ t('moments.confirmTitle') }}</h3>
                <p class="mt-1 text-sm text-slate-500">{{ t('moments.confirmBody') }}</p>
                <div class="mt-6 flex justify-end gap-3">
                    <button class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100" @click="confirm = null">{{ t('common.cancel') }}</button>
                    <button class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500 disabled:opacity-60" :disabled="deleting" @click="doDelete">{{ t('common.delete') }}</button>
                </div>
            </div>
        </div>
    </div>
</template>
