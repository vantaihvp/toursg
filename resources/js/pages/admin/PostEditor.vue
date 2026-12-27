<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { useToast } from '../../composables/useToast';
import { useI18n } from '../../i18n';
import postApi from '../../services/postApi';
import AppIcon from '../../components/AppIcon.vue';
import RichTextEditor from '../../components/RichTextEditor.vue';
import MetaBox from '../../components/cms/MetaBox.vue';
import FeaturedImageBox from '../../components/cms/FeaturedImageBox.vue';
import SeoMetaBox from '../../components/cms/SeoMetaBox.vue';

const props = defineProps({ id: { type: [String, Number], default: null } });
const router = useRouter();
const toast = useToast();
const { t } = useI18n();

const isEdit = computed(() => props.id != null);
const loading = ref(false);
const saving = ref(false);
const errors = ref({});
const slugEdited = ref(false);
const editingSlug = ref(false);
const tagInput = ref('');
const featuredUrl = ref(null);
const uploading = ref(false);

const form = reactive({
    title: '', slug: '', excerpt: '', content: '', category: '', tags: [],
    status: 'draft', published_at: '',
    meta_title: '', meta_description: '', focus_keyword: '', noindex: false,
});

function slugify(s) {
    return (s || '').toString().toLowerCase().normalize('NFD')
        .replace(/[̀-ͯ]/g, '').replace(/đ/g, 'd')
        .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
}
watch(() => form.title, (v) => { if (!slugEdited.value) form.slug = slugify(v); });

onMounted(async () => {
    if (!isEdit.value) return;
    loading.value = true;
    try {
        const p = await postApi.get(props.id);
        Object.assign(form, {
            title: p.title, slug: p.slug, excerpt: p.excerpt ?? '', content: p.content ?? '',
            category: p.category ?? '', tags: p.tags ?? [], status: p.status,
            published_at: p.published_at ? p.published_at.slice(0, 10) : '',
            meta_title: p.meta_title ?? '', meta_description: p.meta_description ?? '',
            focus_keyword: p.focus_keyword ?? '', noindex: !!p.noindex,
        });
        slugEdited.value = true;
        featuredUrl.value = p.image_url;
    } catch {
        toast.error(t('postEditor.loadFailed'));
        router.push('/admin/posts');
    } finally {
        loading.value = false;
    }
});

function addTag() {
    const v = tagInput.value.trim().replace(/,$/, '');
    if (v && !form.tags.includes(v)) form.tags.push(v);
    tagInput.value = '';
}
function removeTag(tag) { form.tags = form.tags.filter((x) => x !== tag); }

const statusMeta = computed(() =>
    form.status === 'published'
        ? { label: t('postEditor.statusPublished'), cls: 'bg-emerald-100 text-emerald-700' }
        : { label: t('postEditor.statusDraft'), cls: 'bg-amber-100 text-amber-700' },
);

async function save(status) {
    errors.value = {};
    saving.value = true;
    form.status = status;
    const payload = {
        title: form.title, slug: form.slug || null, excerpt: form.excerpt || null,
        content: form.content || null, category: form.category || null, tags: form.tags,
        status, published_at: form.published_at || null,
        meta_title: form.meta_title || null, meta_description: form.meta_description || null,
        focus_keyword: form.focus_keyword || null, noindex: form.noindex,
    };
    try {
        if (isEdit.value) {
            await postApi.update(props.id, payload);
            toast.success(status === 'published' ? t('postEditor.publishedToast') : t('postEditor.draftToast'));
        } else {
            const created = await postApi.create(payload);
            toast.success(t('postEditor.createdImages'));
            router.push(`/admin/posts/${created.id}/edit`);
        }
    } catch (e) {
        if (e.response?.status === 422) { errors.value = e.response.data.errors ?? {}; toast.error(t('postEditor.checkInfo')); }
        else toast.error(e.response?.data?.message ?? t('postEditor.saveFailed'));
    } finally {
        saving.value = false;
    }
}

async function onUpload(file) {
    uploading.value = true;
    try {
        const p = await postApi.uploadImage(props.id, file);
        featuredUrl.value = p.image_url;
        toast.success(t('postEditor.featuredUpdated'));
    } catch (e) { toast.error(e.response?.data?.message ?? t('postEditor.uploadFailed')); }
    finally { uploading.value = false; }
}
async function onRemoveImage() {
    try { await postApi.deleteImage(props.id); featuredUrl.value = null; } catch { toast.error(t('postEditor.imgDeleteFailed')); }
}
</script>

<template>
    <div class="space-y-5">
        <!-- Header -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <RouterLink to="/admin/posts" class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50"><AppIcon name="chevron" class="h-4 w-4 rotate-180" /></RouterLink>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ isEdit ? t('postEditor.editTitle') : t('postEditor.newTitle') }}</h1>
            </div>
        </div>

        <div v-if="loading" class="rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-400">{{ t('common.loading') }}</div>

        <div v-else class="grid gap-5 lg:grid-cols-3">
            <!-- ===== MAIN ===== -->
            <div class="space-y-5 lg:col-span-2">
                <!-- Title + permalink -->
                <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <input v-model="form.title" type="text" :placeholder="t('postEditor.titlePh')" class="w-full border-0 border-b border-transparent px-1 py-2 text-2xl font-bold text-slate-900 placeholder:text-slate-300 focus:border-indigo-300 focus:outline-none" />
                    <p v-if="errors.title" class="mt-1 text-xs text-rose-600">{{ errors.title[0] }}</p>
                    <div class="mt-2 flex items-center gap-2 px-1 text-sm text-slate-500">
                        <span>{{ t('postEditor.slugLabel') }}</span>
                        <span class="text-slate-400">/blog/</span>
                        <template v-if="editingSlug">
                            <input v-model="form.slug" type="text" class="rounded border border-slate-300 px-2 py-0.5 text-sm focus:border-indigo-500 focus:outline-none" @input="slugEdited = true" />
                            <button type="button" class="text-xs font-semibold text-indigo-600" @click="editingSlug = false">OK</button>
                        </template>
                        <template v-else>
                            <span class="font-medium text-indigo-600">{{ form.slug || t('postEditor.slugAuto') }}</span>
                            <button type="button" class="text-xs font-semibold text-indigo-600 hover:underline" @click="editingSlug = true">{{ t('common.edit') }}</button>
                        </template>
                    </div>
                    <p v-if="errors.slug" class="mt-1 px-1 text-xs text-rose-600">{{ errors.slug[0] }}</p>
                </div>

                <!-- Content -->
                <RichTextEditor v-model="form.content" />

                <!-- Excerpt -->
                <MetaBox :title="t('postEditor.excerptBox')">
                    <textarea v-model="form.excerpt" rows="2" :placeholder="t('postEditor.excerptPh')" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"></textarea>
                </MetaBox>

                <!-- SEO -->
                <SeoMetaBox
                    v-model:keyword="form.focus_keyword"
                    v-model:metaTitle="form.meta_title"
                    v-model:metaDescription="form.meta_description"
                    v-model:noindex="form.noindex"
                    :title="form.title"
                    :slug="form.slug"
                    :content="form.content"
                    url-base="/blog/"
                />
            </div>

            <!-- ===== SIDEBAR ===== -->
            <div class="space-y-5">
                <!-- Publish -->
                <MetaBox :title="t('postEditor.publishBox')">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-500">{{ t('postEditor.status') }}</span>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="statusMeta.cls">{{ statusMeta.label }}</span>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-500">{{ t('postEditor.publishDate') }}</label>
                            <input v-model="form.published_at" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" />
                        </div>
                        <div class="flex flex-col gap-2 border-t border-slate-100 pt-3">
                            <button type="button" :disabled="saving" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-60" @click="save('draft')">{{ t('postEditor.saveDraft') }}</button>
                            <button type="button" :disabled="saving" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 disabled:opacity-60" @click="save('published')">
                                <span v-if="saving" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                                {{ form.status === 'published' && isEdit ? t('postEditor.updateBtn') : t('postEditor.publishBtn') }}
                            </button>
                        </div>
                    </div>
                </MetaBox>

                <!-- Category & Tags -->
                <MetaBox :title="t('postEditor.catTags')">
                    <div class="space-y-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-500">{{ t('postEditor.category') }}</label>
                            <input v-model="form.category" type="text" :placeholder="t('postEditor.categoryPh')" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-500">{{ t('postEditor.tags') }}</label>
                            <input v-model="tagInput" type="text" :placeholder="t('postEditor.tagsPh')" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" @keydown.enter.prevent="addTag" @keydown="(e) => e.key === ',' && (e.preventDefault(), addTag())" />
                            <div v-if="form.tags.length" class="mt-2 flex flex-wrap gap-1.5">
                                <span v-for="tg in form.tags" :key="tg" class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700">
                                    {{ tg }} <button type="button" class="text-indigo-400 hover:text-indigo-600" @click="removeTag(tg)">✕</button>
                                </span>
                            </div>
                        </div>
                    </div>
                </MetaBox>

                <!-- Featured image -->
                <FeaturedImageBox :image-url="featuredUrl" :uploading="uploading" :disabled="!isEdit" :hint="t('postEditor.saveFirst')" @upload="onUpload" @remove="onRemoveImage" />
            </div>
        </div>
    </div>
</template>
