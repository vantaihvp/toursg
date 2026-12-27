<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useToast } from '../../composables/useToast';
import { useI18n } from '../../i18n';
import contactApi from '../../services/contactApi';
import { setUnreadContacts } from '../../siteConfig';
import AppIcon from '../../components/AppIcon.vue';
import Pagination from '../../components/ui/Pagination.vue';

const { t } = useI18n();
const PER_PAGE = 15;
const toast = useToast();

const items = ref([]);
const meta = ref(null);
const counts = ref({ all: 0, unread: 0 });
const loading = ref(true);
const search = ref('');
const tab = ref('all'); // all | unread
const page = ref(1);
const selected = ref(null);
const confirmDelete = ref(null);
let searchTimer = null;

async function load() {
    loading.value = true;
    try {
        const res = await contactApi.list({
            per_page: PER_PAGE,
            page: page.value,
            filter: tab.value === 'unread' ? 'unread' : undefined,
            search: search.value.trim() || undefined,
        });
        items.value = res.data ?? [];
        meta.value = res.meta ?? null;
        if (res.counts) {
            counts.value = res.counts;
            setUnreadContacts(res.counts.unread);
        }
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

async function open(item) {
    selected.value = item;
    if (!item.is_read) {
        // Opening marks it read (server-side too via show()).
        try {
            const updated = await contactApi.get(item.id);
            Object.assign(item, updated);
            selected.value = item;
            counts.value.unread = Math.max(0, counts.value.unread - 1);
            setUnreadContacts(counts.value.unread);
        } catch {
            // Non-fatal: still show what we have.
        }
    }
}

async function toggleRead(item) {
    try {
        const updated = await contactApi.setRead(item.id, !item.is_read);
        Object.assign(item, updated);
        counts.value.unread += updated.is_read ? -1 : 1;
        counts.value.unread = Math.max(0, counts.value.unread);
        setUnreadContacts(counts.value.unread);
    } catch (e) {
        toast.error(e.response?.data?.message ?? t('common.saveFailed'));
    }
}

async function doDelete() {
    const c = confirmDelete.value;
    try {
        await contactApi.remove(c.id);
        if (selected.value?.id === c.id) selected.value = null;
        toast.success(t('contacts.deleted'));
        if (items.value.length === 1 && page.value > 1) page.value -= 1;
        load();
    } catch (e) {
        toast.error(e.response?.data?.message ?? t('common.deleteFailed'));
    } finally {
        confirmDelete.value = null;
    }
}

const tabs = computed(() => [
    { id: 'all', label: t('common.all'), n: counts.value.all },
    { id: 'unread', label: t('contacts.unread'), n: counts.value.unread },
]);
</script>

<template>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ t('contacts.title') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ t('contacts.count', { n: meta?.total ?? 0 }) }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap gap-4 text-sm">
                    <button v-for="tb in tabs" :key="tb.id" class="font-medium transition" :class="tab === tb.id ? 'text-indigo-600' : 'text-slate-400 hover:text-slate-600'" @click="pickTab(tb.id)">
                        {{ tb.label }} <span class="text-slate-400">({{ tb.n }})</span>
                    </button>
                </div>
                <div class="relative max-w-xs">
                    <AppIcon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input v-model="search" type="text" :placeholder="t('contacts.searchPh')" class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2 pl-9 pr-3 text-sm focus:border-indigo-500 focus:bg-white focus:outline-none" />
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <th class="px-6 py-3">{{ t('contacts.colFrom') }}</th>
                            <th class="px-6 py-3">{{ t('contacts.colSubject') }}</th>
                            <th class="px-6 py-3">{{ t('contacts.colDate') }}</th>
                            <th class="px-6 py-3 text-right">{{ t('common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template v-if="loading">
                            <tr v-for="i in 4" :key="i"><td colspan="4" class="px-6 py-4"><div class="h-4 w-full animate-pulse rounded bg-slate-100"></div></td></tr>
                        </template>
                        <template v-else-if="items.length">
                            <tr v-for="c in items" :key="c.id" class="cursor-pointer hover:bg-slate-50" :class="!c.is_read && 'bg-indigo-50/40'" @click="open(c)">
                                <td class="px-6 py-4">
                                    <p class="flex items-center gap-2 font-medium text-slate-900">
                                        <span v-if="!c.is_read" class="h-2 w-2 shrink-0 rounded-full bg-indigo-500" :title="t('contacts.unread')"></span>
                                        {{ c.name }}
                                    </p>
                                    <p class="text-xs text-slate-400">{{ c.email }}</p>
                                </td>
                                <td class="px-6 py-4 text-slate-600">
                                    <p :class="!c.is_read ? 'font-semibold text-slate-800' : ''">{{ c.subject || t('contacts.noSubject') }}</p>
                                    <p class="max-w-xs truncate text-xs text-slate-400">{{ c.message }}</p>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-slate-500">{{ c.created_label }}</td>
                                <td class="px-6 py-4 text-right" @click.stop>
                                    <button class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-100" @click="open(c)">{{ t('common.view') }}</button>
                                    <button class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-rose-50 hover:text-rose-600" @click="confirmDelete = c">{{ t('common.delete') }}</button>
                                </td>
                            </tr>
                        </template>
                        <tr v-else><td colspan="4" class="px-6 py-16 text-center text-sm text-slate-400">{{ t('contacts.empty') }}</td></tr>
                    </tbody>
                </table>
            </div>

            <Pagination v-if="!loading" :meta="meta" @change="changePage" />
        </div>

        <!-- Detail drawer -->
        <Transition enter-active-class="transition" enter-from-class="opacity-0" leave-active-class="transition" leave-to-class="opacity-0">
            <div v-if="selected" class="fixed inset-0 z-50 flex justify-end bg-slate-900/40" @click.self="selected = null">
                <div class="h-full w-full max-w-md overflow-y-auto bg-white shadow-2xl">
                    <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                        <div>
                            <p class="font-semibold text-slate-900">{{ selected.name }}</p>
                            <p class="text-xs text-slate-400">{{ selected.created_label }}</p>
                        </div>
                        <button class="rounded-lg p-2 text-slate-400 hover:bg-slate-100" @click="selected = null"><AppIcon name="close" class="h-5 w-5" /></button>
                    </div>
                    <div class="space-y-5 p-6 text-sm">
                        <div class="rounded-xl bg-slate-50 p-4">
                            <dl class="space-y-1.5">
                                <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ t('contacts.email') }}</dt><dd><a :href="`mailto:${selected.email}`" class="font-medium text-indigo-600 hover:underline">{{ selected.email }}</a></dd></div>
                                <div v-if="selected.phone" class="flex justify-between gap-3"><dt class="text-slate-500">{{ t('contacts.phone') }}</dt><dd class="font-medium text-slate-800">{{ selected.phone }}</dd></div>
                                <div v-if="selected.subject" class="flex justify-between gap-3"><dt class="text-slate-500">{{ t('contacts.subject') }}</dt><dd class="font-medium text-slate-800">{{ selected.subject }}</dd></div>
                            </dl>
                        </div>
                        <div>
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-400">{{ t('contacts.message') }}</p>
                            <p class="whitespace-pre-wrap leading-relaxed text-slate-700">{{ selected.message }}</p>
                        </div>
                        <div class="flex flex-wrap gap-3 border-t border-slate-100 pt-4">
                            <a :href="`mailto:${selected.email}?subject=${encodeURIComponent('Re: ' + (selected.subject || 'Your message'))}`" class="flex-1 rounded-lg bg-indigo-600 px-4 py-2.5 text-center text-sm font-semibold text-white transition hover:bg-indigo-500">{{ t('contacts.reply') }}</a>
                            <button class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50" @click="toggleRead(selected)">
                                {{ selected.is_read ? t('contacts.markUnread') : t('contacts.markRead') }}
                            </button>
                            <button class="rounded-lg px-4 py-2.5 text-sm font-medium text-rose-600 transition hover:bg-rose-50" @click="confirmDelete = selected">{{ t('common.delete') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </Transition>

        <!-- delete confirm -->
        <div v-if="confirmDelete" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @click.self="confirmDelete = null">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-slate-900">{{ t('contacts.confirmTitle') }}</h3>
                <p class="mt-1 text-sm text-slate-500">{{ t('contacts.confirmBody', { name: confirmDelete.name }) }}</p>
                <div class="mt-6 flex justify-end gap-3">
                    <button class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100" @click="confirmDelete = null">{{ t('common.cancel') }}</button>
                    <button class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500" @click="doDelete">{{ t('common.delete') }}</button>
                </div>
            </div>
        </div>
    </div>
</template>
