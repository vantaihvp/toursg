<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { useToursStore } from '../../stores/tours';
import { useToast } from '../../composables/useToast';
import { useI18n } from '../../i18n';
import tourApi from '../../services/tourApi';
import AppIcon from '../../components/AppIcon.vue';
import MetaBox from '../../components/cms/MetaBox.vue';
import FeaturedImageBox from '../../components/cms/FeaturedImageBox.vue';
import SeoMetaBox from '../../components/cms/SeoMetaBox.vue';
import RepeatableRows from '../../components/cms/RepeatableRows.vue';
import RichTextEditor from '../../components/RichTextEditor.vue';
import { stripHtml } from '../../utils/html';

const props = defineProps({ id: { type: [String, Number], default: null } });
const store = useToursStore();
const router = useRouter();
const toast = useToast();
const { t } = useI18n();

const isEdit = computed(() => props.id != null);
const loading = ref(false);
const saving = ref(false);
const errors = ref({});
const slugEdited = ref(false);
const editingSlug = ref(false);

const form = reactive({
    name: '', slug: '', description: '', tagline: '', badge: '', duration_days: 1,
    price_adult_usd: 0, price_child_usd: 0,
    discount_percent: 0, discount_label: '', discount_starts_at: '', discount_ends_at: '',
    group_discounts: [{ min: 2, percent: 10 }, { min: 3, percent: 25 }, { min: 5, percent: 50 }],
    add_ons: [],
    time_slots: [],
    facts: [], highlights: [], itinerary: [], inclusions: [], good_to_know: [],
    price_notes: [
        { text: 'Prices are in USD, per person.' },
        { text: 'Free hotel pick-up & drop-off in District 1.' },
        { text: 'Instant confirmation by email.' },
    ],
    meta_title: '', meta_description: '', focus_keyword: '', noindex: false,
});

// The description is rich text now; the SEO analyser must score the words,
// not the tags.
const descriptionText = computed(() => stripHtml(form.description));

// Field configs for the repeatable section editors.
// icon fields (type: 'icon') accept an emoji OR an uploaded image.
const factFields = [
    { key: 'icon', type: 'icon', cols: 4 },
    { key: 'label', placeholder: t('tourForm.factLabelPh'), cols: 4 },
    { key: 'value', placeholder: t('tourForm.factValuePh'), cols: 4 },
];
const highlightFields = [
    { key: 'icon', type: 'icon', cols: 4 },
    { key: 'title', placeholder: t('tourForm.hlTitlePh'), cols: 8 },
    { key: 'text', type: 'textarea', placeholder: t('tourForm.hlTextPh'), cols: 12 },
];
const itineraryFields = [
    { key: 'time', placeholder: t('tourForm.itTimePh'), cols: 4 },
    { key: 'icon', type: 'icon', cols: 3 },
    { key: 'title', placeholder: t('tourForm.itTitlePh'), cols: 5 },
    { key: 'text', type: 'textarea', placeholder: t('tourForm.itTextPh'), cols: 12 },
];
const inclusionFields = [
    { key: 'icon', type: 'icon', cols: 4 },
    { key: 'title', placeholder: t('tourForm.incTitlePh'), cols: 4 },
    { key: 'text', placeholder: t('tourForm.incTextPh'), cols: 4 },
];
const gtkFields = [{ key: 'text', placeholder: t('tourForm.gtkPh'), cols: 12 }];
const priceNoteFields = [{ key: 'text', placeholder: t('tourForm.priceNotePh'), cols: 12 }];
const addOnFields = [
    { key: 'icon', type: 'icon', cols: 3 },
    { key: 'name', placeholder: t('tourForm.addonNamePh'), cols: 5 },
    { key: 'price', type: 'number', prefix: 'USD', placeholder: '0', cols: 4 },
    { key: 'description', type: 'textarea', placeholder: t('tourForm.addonDescPh'), cols: 12 },
];
const timeSlotFields = [
    { key: 'icon', type: 'select', placeholder: t('tourForm.tsIconPh'), cols: 4, options: [
        { value: 'morning', label: '☀️ Morning' },
        { value: 'afternoon', label: '🌤️ Afternoon' },
        { value: 'night', label: '🌙 Night' },
    ] },
    { key: 'label', placeholder: t('tourForm.tsLabelPh'), cols: 4 },
    { key: 'time', placeholder: t('tourForm.tsTimePh'), cols: 4 },
];

// Upload an icon image for a detail row (edit mode only — needs a tour id).
const uploadIcon = (file) => tourApi.uploadIcon(props.id, file);
const featuredUrl = ref(null);
const album = ref([]);
const uploadingFeatured = ref(false);
const uploadingAlbum = ref(false);

function slugify(s) {
    return (s || '').toString().toLowerCase().normalize('NFD')
        .replace(/[̀-ͯ]/g, '').replace(/đ/g, 'd')
        .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
}
watch(() => form.name, (n) => { if (!slugEdited.value) form.slug = slugify(n); });

onMounted(async () => {
    if (!isEdit.value) return;
    loading.value = true;
    try {
        const t = await tourApi.get(props.id);
        Object.assign(form, {
            name: t.name, slug: t.slug, description: t.description ?? '',
            tagline: t.tagline ?? '', badge: t.badge ?? '',
            duration_days: t.duration_days,
            price_adult_usd: t.price_adult_usd, price_child_usd: t.price_child_usd,
            discount_percent: t.discount_percent ?? 0, discount_label: t.discount_label ?? '',
            discount_starts_at: t.discount_starts_at ?? '', discount_ends_at: t.discount_ends_at ?? '',
            group_discounts: (t.group_discounts ?? []).map((r) => ({ min: r.min ?? '', percent: r.percent ?? 0 })),
            facts: (t.facts ?? []).map((r) => ({ icon: r.icon ?? '', label: r.label ?? '', value: r.value ?? '' })),
            highlights: (t.highlights ?? []).map((r) => ({ icon: r.icon ?? '', title: r.title ?? '', text: r.text ?? '' })),
            itinerary: (t.itinerary ?? []).map((r) => ({ time: r.time ?? '', icon: r.icon ?? '', title: r.title ?? '', text: r.text ?? '' })),
            inclusions: (t.inclusions ?? []).map((r) => ({ icon: r.icon ?? '', title: r.title ?? '', text: r.text ?? '' })),
            good_to_know: (t.good_to_know ?? []).map((s) => ({ text: s })),
            price_notes: (t.price_notes ?? []).map((s) => ({ text: s })),
            add_ons: (t.add_ons ?? []).map((r) => ({ icon: r.icon ?? '', name: r.name ?? '', price: r.price ?? 0, description: r.description ?? '' })),
            time_slots: (t.time_slots ?? []).map((r) => ({ icon: r.icon ?? '', label: r.label ?? '', time: r.time ?? '' })),
            meta_title: t.meta_title ?? '', meta_description: t.meta_description ?? '',
            focus_keyword: t.focus_keyword ?? '', noindex: !!t.noindex,
        });
        slugEdited.value = true;
        featuredUrl.value = t.image_url;
        album.value = t.images ?? [];
    } catch {
        toast.error(t('tourForm.loadFailed'));
        router.push('/admin/tours');
    } finally {
        loading.value = false;
    }
});

async function save() {
    errors.value = {};
    saving.value = true;
    const payload = {
        name: form.name, slug: form.slug || null, description: form.description || null,
        tagline: form.tagline || null, badge: form.badge || null,
        duration_days: Number(form.duration_days),
        price_adult_usd: Number(form.price_adult_usd), price_child_usd: Number(form.price_child_usd),
        discount_percent: Number(form.discount_percent) || 0,
        discount_label: form.discount_label || null,
        discount_starts_at: form.discount_starts_at || null,
        discount_ends_at: form.discount_ends_at || null,
        group_discounts: form.group_discounts
            .filter((g) => String(g.min).trim() !== '')
            .map((g) => ({ min: Number(g.min) || 0, percent: Number(g.percent) || 0 })),
        facts: form.facts,
        highlights: form.highlights,
        itinerary: form.itinerary,
        inclusions: form.inclusions,
        good_to_know: form.good_to_know.map((r) => r.text).filter((s) => (s || '').trim() !== ''),
        price_notes: form.price_notes.map((r) => r.text).filter((s) => (s || '').trim() !== ''),
        add_ons: form.add_ons.filter((r) => (r.name || '').trim() !== '').map((r) => ({ icon: r.icon || '', name: r.name, price: Number(r.price) || 0, description: r.description || '' })),
        time_slots: form.time_slots.filter((r) => (r.label || '').trim() !== '').map((r) => ({ icon: r.icon || '', label: r.label, time: r.time || '' })),
        meta_title: form.meta_title || null, meta_description: form.meta_description || null,
        focus_keyword: form.focus_keyword || null, noindex: form.noindex,
    };
    try {
        if (isEdit.value) {
            await store.update(props.id, payload);
            toast.success(t('tourForm.updated'));
            router.push('/admin/tours');
        } else {
            const created = await store.create(payload);
            toast.success(t('tourForm.createdImages'));
            router.push(`/admin/tours/${created.id}/edit`);
        }
    } catch (e) {
        if (e.response?.status === 422) { errors.value = e.response.data.errors ?? {}; toast.error(t('tourForm.checkInfo')); }
        else if (e.response?.status === 403) toast.error(t('tourForm.forbidden'));
        else toast.error(e.response?.data?.message ?? t('tourForm.saveFailed'));
    } finally {
        saving.value = false;
    }
}

async function onFeatured(file) {
    uploadingFeatured.value = true;
    try { const r = await tourApi.uploadImage(props.id, file, { featured: true, alt: form.focus_keyword }); featuredUrl.value = r.image_url; toast.success(t('tourForm.featuredUpdated')); }
    catch (e) { toast.error(e.response?.data?.message ?? t('tourForm.uploadFailed')); }
    finally { uploadingFeatured.value = false; }
}
async function removeFeatured() {
    try { await tourApi.deleteFeatured(props.id); featuredUrl.value = null; } catch { toast.error(t('tourForm.imgDeleteFailed')); }
}
async function onAlbum(e) {
    const files = [...(e.target.files ?? [])];
    if (!files.length) return;
    uploadingAlbum.value = true;
    try { for (const f of files) album.value.push(await tourApi.uploadImage(props.id, f)); toast.success(t('tourForm.addedImages', { n: files.length })); }
    catch (err) { toast.error(err.response?.data?.message ?? t('tourForm.uploadFailed')); }
    finally { uploadingAlbum.value = false; e.target.value = ''; }
}
async function removeAlbum(img) {
    try { await tourApi.deleteImage(props.id, img.id); album.value = album.value.filter((i) => i.id !== img.id); } catch { toast.error(t('tourForm.imgDeleteFailed')); }
}
</script>

<template>
    <div class="space-y-5">
        <div class="flex items-center gap-3">
            <RouterLink to="/admin/tours" class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50"><AppIcon name="chevron" class="h-4 w-4 rotate-180" /></RouterLink>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ isEdit ? t('tourForm.editTitle') : t('tourForm.newTitle') }}</h1>
        </div>

        <div v-if="loading" class="rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-400">{{ t('common.loading') }}</div>

        <div v-else class="grid gap-5 lg:grid-cols-3">
            <!-- MAIN -->
            <div class="space-y-5 lg:col-span-2">
                <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <input v-model="form.name" type="text" :placeholder="t('tourForm.namePh')" class="w-full border-0 px-1 py-2 text-2xl font-bold text-slate-900 placeholder:text-slate-300 focus:outline-none" />
                    <p v-if="errors.name" class="px-1 text-xs text-rose-600">{{ errors.name[0] }}</p>
                    <div class="mt-2 flex items-center gap-2 px-1 text-sm text-slate-500">
                        <span>{{ t('tourForm.slugLabel') }}</span><span class="text-slate-400">/tours/</span>
                        <template v-if="editingSlug">
                            <input v-model="form.slug" type="text" class="rounded border border-slate-300 px-2 py-0.5 text-sm focus:border-indigo-500 focus:outline-none" @input="slugEdited = true" />
                            <button type="button" class="text-xs font-semibold text-indigo-600" @click="editingSlug = false">OK</button>
                        </template>
                        <template v-else>
                            <span class="font-medium text-indigo-600">{{ form.slug || t('tourForm.slugAuto') }}</span>
                            <button type="button" class="text-xs font-semibold text-indigo-600 hover:underline" @click="editingSlug = true">{{ t('common.edit') }}</button>
                        </template>
                    </div>
                    <p v-if="errors.slug" class="px-1 text-xs text-rose-600">{{ errors.slug[0] }}</p>
                </div>

                <MetaBox :title="t('tourForm.descBox')">
                    <div class="space-y-3">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-500">{{ t('tourForm.badge') }}</label>
                                <input v-model="form.badge" type="text" :placeholder="t('tourForm.badgePh')" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-500">{{ t('tourForm.tagline') }}</label>
                                <input v-model="form.tagline" type="text" :placeholder="t('tourForm.taglinePh')" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" />
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-500">{{ t('tourForm.descLabel') }}</label>
                            <RichTextEditor v-model="form.description" :placeholder="t('tourForm.descPh')" />
                        </div>
                    </div>
                </MetaBox>

                <MetaBox :title="t('tourForm.factsBox')">
                    <p class="mb-2.5 text-xs text-slate-400">{{ t('tourForm.factsHint') }}</p>
                    <RepeatableRows v-model="form.facts" :fields="factFields" :uploader="uploadIcon" :upload-disabled="!isEdit" :upload-hint="t('tourForm.saveFirst')" :add-label="t('tourForm.addFact')" :empty-label="t('tourForm.factsEmpty')" />
                </MetaBox>

                <MetaBox :title="t('tourForm.highlightsBox')">
                    <RepeatableRows v-model="form.highlights" :fields="highlightFields" :uploader="uploadIcon" :upload-disabled="!isEdit" :upload-hint="t('tourForm.saveFirst')" :add-label="t('tourForm.addHighlight')" :empty-label="t('tourForm.highlightsEmpty')" />
                </MetaBox>

                <MetaBox :title="t('tourForm.itineraryBox')">
                    <RepeatableRows v-model="form.itinerary" :fields="itineraryFields" :uploader="uploadIcon" :upload-disabled="!isEdit" :upload-hint="t('tourForm.saveFirst')" :add-label="t('tourForm.addStop')" :empty-label="t('tourForm.itineraryEmpty')" />
                </MetaBox>

                <MetaBox :title="t('tourForm.inclusionsBox')">
                    <RepeatableRows v-model="form.inclusions" :fields="inclusionFields" :uploader="uploadIcon" :upload-disabled="!isEdit" :upload-hint="t('tourForm.saveFirst')" :add-label="t('tourForm.addInclusion')" :empty-label="t('tourForm.inclusionsEmpty')" />
                </MetaBox>

                <MetaBox :title="t('tourForm.gtkBox')">
                    <RepeatableRows v-model="form.good_to_know" :fields="gtkFields" :add-label="t('tourForm.addGtk')" :empty-label="t('tourForm.gtkEmpty')" />
                </MetaBox>

                <MetaBox :title="t('tourForm.priceNotesBox')">
                    <p class="mb-2.5 text-xs text-slate-400">{{ t('tourForm.priceNotesHint') }}</p>
                    <RepeatableRows v-model="form.price_notes" :fields="priceNoteFields" :add-label="t('tourForm.addPriceNote')" :empty-label="t('tourForm.priceNotesEmpty')" />
                </MetaBox>

                <MetaBox :title="t('tourForm.addonsBox')">
                    <p class="mb-2.5 text-xs text-slate-400">{{ t('tourForm.addonsHint') }}</p>
                    <RepeatableRows v-model="form.add_ons" :fields="addOnFields" :uploader="uploadIcon" :upload-disabled="!isEdit" :upload-hint="t('tourForm.saveFirst')" :add-label="t('tourForm.addAddon')" :empty-label="t('tourForm.addonsEmpty')" />
                </MetaBox>

                <MetaBox :title="t('tourForm.timeSlotsBox')">
                    <p class="mb-2.5 text-xs text-slate-400">{{ t('tourForm.timeSlotsHint') }}</p>
                    <RepeatableRows v-model="form.time_slots" :fields="timeSlotFields" :add-label="t('tourForm.addTimeSlot')" :empty-label="t('tourForm.timeSlotsEmpty')" />
                </MetaBox>

                <!-- Album -->
                <MetaBox :title="t('tourForm.album')">
                    <template #header-action><span class="text-xs text-slate-400">{{ t('tourForm.imagesCount', { n: album.length }) }}</span></template>
                    <div v-if="!isEdit" class="rounded-lg border border-dashed border-slate-300 px-4 py-6 text-center text-xs text-slate-400">{{ t('tourForm.saveFirstAlbum') }}</div>
                    <div v-else class="grid grid-cols-3 gap-3 sm:grid-cols-4">
                        <div v-for="img in album" :key="img.id" class="group relative aspect-square overflow-hidden rounded-lg border border-slate-200">
                            <img :src="img.url" :alt="img.alt || ''" class="h-full w-full object-cover" />
                            <button type="button" class="absolute right-1.5 top-1.5 flex h-7 w-7 items-center justify-center rounded-full bg-rose-600 text-white opacity-0 transition group-hover:opacity-100" @click="removeAlbum(img)"><AppIcon name="trash" class="h-3.5 w-3.5" /></button>
                        </div>
                        <label class="flex aspect-square cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-slate-300 text-center transition hover:border-indigo-400 hover:bg-indigo-50/40">
                            <AppIcon name="plus" class="h-6 w-6 text-slate-400" />
                            <span class="mt-1 text-xs font-medium text-slate-500">{{ uploadingAlbum ? t('common.loading') : t('tourForm.addImage') }}</span>
                            <input type="file" accept="image/*" multiple class="hidden" @change="onAlbum" />
                        </label>
                    </div>
                </MetaBox>

                <SeoMetaBox
                    v-model:keyword="form.focus_keyword"
                    v-model:metaTitle="form.meta_title"
                    v-model:metaDescription="form.meta_description"
                    v-model:noindex="form.noindex"
                    :title="form.name" :slug="form.slug" :content="descriptionText" url-base="/tours/"
                />
            </div>

            <!-- SIDEBAR -->
            <div class="space-y-5">
                <MetaBox :title="t('tourForm.publishBox')">
                    <div class="flex flex-col gap-2">
                        <a v-if="isEdit && form.slug" :href="`/tours/${form.slug}`" target="_blank" class="text-center text-xs font-medium text-indigo-600 hover:underline">{{ t('tourForm.viewPublic') }}</a>
                        <button type="button" :disabled="saving" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 disabled:opacity-60" @click="save">
                            <span v-if="saving" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                            <AppIcon v-else name="check" class="h-4 w-4" />
                            {{ isEdit ? t('tourForm.update') : t('tourForm.create') }}
                        </button>
                    </div>
                </MetaBox>

                <MetaBox :title="t('tourForm.priceBox')">
                    <div class="space-y-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">USD ($)</p>
                        <p class="rounded-md bg-slate-50 px-2.5 py-1.5 text-[11px] text-slate-400">{{ t('tourForm.vndAutoHint') }}</p>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-500">{{ t('tourForm.adult') }}</label>
                                <input v-model.number="form.price_adult_usd" type="number" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" :class="errors.price_adult_usd && 'border-rose-400'" />
                                <p v-if="errors.price_adult_usd" class="mt-1 text-xs text-rose-600">{{ errors.price_adult_usd[0] }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-500">{{ t('tourForm.child') }}</label>
                                <input v-model.number="form.price_child_usd" type="number" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" :class="errors.price_child_usd && 'border-rose-400'" />
                                <p v-if="errors.price_child_usd" class="mt-1 text-xs text-rose-600">{{ errors.price_child_usd[0] }}</p>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 pt-3">
                            <label class="mb-1 block text-xs font-medium text-slate-500">{{ t('tourForm.days') }}</label>
                            <input v-model.number="form.duration_days" type="number" min="1" max="365" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" :class="errors.duration_days && 'border-rose-400'" />
                            <p v-if="errors.duration_days" class="mt-1 text-xs text-rose-600">{{ errors.duration_days[0] }}</p>
                        </div>
                    </div>
                </MetaBox>

                <MetaBox :title="t('tourForm.discountBox')">
                    <div class="space-y-3">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-500">{{ t('tourForm.discountPercent') }}</label>
                                <input v-model.number="form.discount_percent" type="number" min="0" max="100" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" :class="errors.discount_percent && 'border-rose-400'" />
                                <p v-if="errors.discount_percent" class="mt-1 text-xs text-rose-600">{{ errors.discount_percent[0] }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-500">{{ t('tourForm.discountLabel') }}</label>
                                <input v-model="form.discount_label" type="text" :placeholder="t('tourForm.discountLabelPh')" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" />
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-500">{{ t('tourForm.discountStart') }}</label>
                                <input v-model="form.discount_starts_at" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-500">{{ t('tourForm.discountEnd') }}</label>
                                <input v-model="form.discount_ends_at" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" :class="errors.discount_ends_at && 'border-rose-400'" />
                                <p v-if="errors.discount_ends_at" class="mt-1 text-xs text-rose-600">{{ errors.discount_ends_at[0] }}</p>
                            </div>
                        </div>
                        <p class="rounded-lg bg-slate-50 p-3 text-xs text-slate-400">{{ t('tourForm.discountHint') }}</p>
                    </div>
                </MetaBox>

                <MetaBox :title="t('tourForm.groupBox')">
                    <div class="space-y-2">
                        <div v-for="(g, i) in form.group_discounts" :key="i" class="flex items-center gap-1.5">
                            <span class="text-xs text-slate-500">{{ t('tourForm.gdFrom') }}</span>
                            <input v-model="g.min" type="number" min="1" class="w-14 rounded-lg border border-slate-300 px-2 py-1.5 text-sm focus:border-indigo-500 focus:outline-none" />
                            <span class="whitespace-nowrap text-xs text-slate-500">{{ t('tourForm.gdGuests') }}</span>
                            <div class="relative w-20">
                                <input v-model="g.percent" type="number" min="0" max="100" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 pr-6 text-sm focus:border-indigo-500 focus:outline-none" />
                                <span class="pointer-events-none absolute right-2 top-2 text-xs text-slate-400">%</span>
                            </div>
                            <button type="button" class="ml-auto flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" @click="form.group_discounts.splice(i, 1)">
                                <AppIcon name="trash" class="h-4 w-4" />
                            </button>
                        </div>
                        <button type="button" class="inline-flex items-center gap-1.5 rounded-lg border border-dashed border-indigo-300 px-3 py-1.5 text-xs font-semibold text-indigo-600 transition hover:bg-indigo-50" @click="form.group_discounts.push({ min: '', percent: 0 })">
                            <AppIcon name="plus" class="h-3.5 w-3.5" /> {{ t('tourForm.gdAdd') }}
                        </button>
                    </div>
                    <p class="mt-3 rounded-lg bg-slate-50 p-3 text-xs text-slate-400">{{ t('tourForm.groupHint') }}</p>
                </MetaBox>

                <FeaturedImageBox :image-url="featuredUrl" :uploading="uploadingFeatured" :disabled="!isEdit" :hint="t('tourForm.saveFirst')" @upload="onFeatured" @remove="removeFeatured" />
            </div>
        </div>
    </div>
</template>
