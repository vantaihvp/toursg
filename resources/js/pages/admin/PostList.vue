<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { storeToRefs } from 'pinia';
import { useAuthStore } from '../../stores/auth';
import { useToast } from '../../composables/useToast';
import { useI18n } from '../../i18n';
import postApi from '../../services/postApi';
import AppIcon from '../../components/AppIcon.vue';
import Badge from '../../components/ui/Badge.vue';
import Pagination from '../../components/ui/Pagination.vue';

const { t } = useI18n();
const PER_PAGE = 10;
const auth = useAuthStore();
const { isAdmin } = storeToRefs(auth);
const toast = useToast();

const posts = ref([]);
const meta = ref(null);
const counts = ref({ all: 0, published: 0, draft: 0 });
const loading = ref(true);
const search = ref('');
const tab = ref('all');
const page = ref(1);
const confirm = ref(null);
const deleting = ref(null);
let searchTimer = null;

async function load() {
    loading.value = true;
    try {
        const res = await postApi.list({
            all: 1,
            per_page: PER_PAGE,
            page: page.value,
            status: tab.value !== 'all' ? tab.value : undefined,
            search: search.value.trim() || undefined,
        });
        posts.value = res.data ?? [];
        meta.value = res.meta ?? null;
        if (res.counts) counts.value = res.counts;
    } finally {
        loading.value = false;
    }
}
onMounted(load);

function pickTab(id) {
    tab.value = id;
    page.value = 1;
    load();
}
function changePage(p) {
    page.value = p;
    load();
}
watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => { page.value = 1; load(); }, 350);
});

async function doDelete() {
    const p = confirm.value;
    deleting.value = p.id;
    try {
        await postApi.remove(p.id);
        toast.success(t('posts.deleted'));
        if (posts.value.length === 1 && page.value > 1) page.value -= 1;
        load();
    } catch (e) {
        toast.error(e.response?.data?.message ?? t('common.deleteFailed'));
    } finally {
        deleting.value = null;
        confirm.value = null;
    }
}

const tabs = computed(() => [
    { id: 'all', label: t('posts.tabAll') },
    { id: 'published', label: t('posts.tabPublished') },
    { id: 'draft', label: t('posts.tabDraft') },
]);
</script>

<template>
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ t('posts.title') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ t('posts.count', { n: meta?.total ?? 0 }) }}</p>
            </div>
            <RouterLink to="/admin/posts/create" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                <AppIcon name="plus" class="h-4 w-4" /> {{ t('posts.new') }}
            </RouterLink>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <!-- Toolbar: status tabs + search -->
            <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex gap-4 text-sm">
                    <button v-for="tb in tabs" :key="tb.id" class="font-medium transition" :class="tab === tb.id ? 'text-indigo-600' : 'text-slate-400 hover:text-slate-600'" @click="pickTab(tb.id)">
                        {{ tb.label }} <span class="text-slate-400">({{ counts[tb.id] }})</span>
                    </button>
                </div>
                <div class="relative max-w-xs">
                    <AppIcon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input v-model="search" type="text" :placeholder="t('posts.searchPh')" class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2 pl-9 pr-3 text-sm focus:border-indigo-500 focus:bg-white focus:outline-none" />
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <th class="px-6 py-3">{{ t('posts.colTitle') }}</th>
                            <th class="px-6 py-3">{{ t('posts.colCategory') }}</th>
                            <th class="px-6 py-3">{{ t('posts.colStatus') }}</th>
                            <th class="px-6 py-3">{{ t('posts.colDate') }}</th>
                            <th class="px-6 py-3 text-right">{{ t('posts.colActions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template v-if="loading">
                            <tr v-for="i in 4" :key="i"><td colspan="5" class="px-6 py-4"><div class="h-4 w-full animate-pulse rounded bg-slate-100"></div></td></tr>
                        </template>
                        <template v-else-if="posts.length">
                            <tr v-for="p in posts" :key="p.id" class="group hover:bg-slate-50">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="h-10 w-14 shrink-0 overflow-hidden rounded-md bg-slate-100">
                                            <img v-if="p.image_url" :src="p.image_url" class="h-full w-full object-cover" alt="" />
                                            <div v-else class="flex h-full items-center justify-center text-slate-300"><AppIcon name="info" class="h-4 w-4" /></div>
                                        </div>
                                        <div class="min-w-0">
                                            <RouterLink :to="`/admin/posts/${p.id}/edit`" class="font-semibold text-slate-900 hover:text-indigo-600">{{ p.title }}</RouterLink>
                                            <p class="text-xs text-slate-400">{{ t('posts.by') }} {{ p.author?.name ?? '—' }} · /{{ p.slug }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-slate-600">{{ p.category || '—' }}</td>
                                <td class="px-6 py-4">
                                    <Badge :color="p.status === 'published' ? 'emerald' : 'amber'">{{ p.status === 'published' ? t('posts.statusPublished') : t('posts.statusDraft') }}</Badge>
                                </td>
                                <td class="px-6 py-4 text-slate-500">{{ p.published_label || '—' }}</td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-1">
                                        <a v-if="p.status === 'published'" :href="`/blog/${p.slug}`" target="_blank" class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-100">{{ t('common.view') }}</a>
                                        <RouterLink :to="`/admin/posts/${p.id}/edit`" class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-indigo-50 hover:text-indigo-600"><AppIcon name="pencil" class="h-4 w-4" /> {{ t('common.edit') }}</RouterLink>
                                        <button v-if="isAdmin" class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-rose-50 hover:text-rose-600" @click="confirm = p"><AppIcon name="trash" class="h-4 w-4" /> {{ t('common.delete') }}</button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <tr v-else><td colspan="5" class="px-6 py-16 text-center text-sm text-slate-400">{{ t('posts.empty') }}</td></tr>
                    </tbody>
                </table>
            </div>

            <Pagination v-if="!loading" :meta="meta" @change="changePage" />
        </div>

        <!-- delete confirm -->
        <div v-if="confirm" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @click.self="confirm = null">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-slate-900">{{ t('posts.confirmTitle') }}</h3>
                <p class="mt-1 text-sm text-slate-500">{{ t('posts.confirmBody', { title: confirm.title }) }}</p>
                <div class="mt-6 flex justify-end gap-3">
                    <button class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100" @click="confirm = null">{{ t('common.cancel') }}</button>
                    <button class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500 disabled:opacity-60" :disabled="deleting" @click="doDelete">{{ t('common.delete') }}</button>
                </div>
            </div>
        </div>
    </div>
</template>
