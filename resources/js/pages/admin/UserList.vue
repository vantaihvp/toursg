<script setup>
import { onMounted, reactive, ref, watch } from 'vue';
import { storeToRefs } from 'pinia';
import { useAuthStore } from '../../stores/auth';
import { useToast } from '../../composables/useToast';
import { useI18n } from '../../i18n';
import userApi from '../../services/userApi';
import AppIcon from '../../components/AppIcon.vue';
import Badge from '../../components/ui/Badge.vue';
import Pagination from '../../components/ui/Pagination.vue';

const PER_PAGE = 15;
const toast = useToast();
const { t } = useI18n();
const auth = useAuthStore();
const { user: me } = storeToRefs(auth);

const users = ref([]);
const meta = ref(null);
const loading = ref(true);
const search = ref('');
const page = ref(1);
let searchTimer = null;

const editing = ref(null); // null = closed, {} = new, {id,...} = edit
const saving = ref(false);
const errors = ref({});
const form = reactive({ name: '', email: '', password: '', role: 'editor' });
const confirmDel = ref(null);
const deleting = ref(false);

const roleColor = (r) => ({ admin: 'indigo', editor: 'emerald', user: 'amber' })[r] ?? 'slate';
const roleLabel = (r) => t('users.role_' + r);

async function load() {
    loading.value = true;
    try {
        const res = await userApi.list({ per_page: PER_PAGE, page: page.value, search: search.value.trim() || undefined });
        users.value = res.data ?? [];
        meta.value = res.meta ?? null;
    } finally {
        loading.value = false;
    }
}
onMounted(load);
watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => { page.value = 1; load(); }, 350);
});
function changePage(p) { page.value = p; load(); }

function openNew() {
    errors.value = {};
    Object.assign(form, { name: '', email: '', password: '', role: 'editor' });
    editing.value = {};
}
function openEdit(u) {
    errors.value = {};
    Object.assign(form, { name: u.name, email: u.email, password: '', role: u.role });
    editing.value = u;
}

async function save() {
    saving.value = true;
    errors.value = {};
    try {
        const payload = { name: form.name, email: form.email, role: form.role };
        if (form.password) payload.password = form.password;
        if (editing.value.id) {
            await userApi.update(editing.value.id, payload);
            toast.success(t('users.updated'));
        } else {
            payload.password = form.password;
            await userApi.create(payload);
            toast.success(t('users.created'));
        }
        editing.value = null;
        load();
    } catch (e) {
        if (e.response?.status === 422) { errors.value = e.response.data.errors ?? {}; toast.error(Object.values(errors.value)[0]?.[0] ?? t('users.saveFailed')); }
        else toast.error(e.response?.data?.message ?? t('users.saveFailed'));
    } finally {
        saving.value = false;
    }
}

async function doDelete() {
    const u = confirmDel.value;
    deleting.value = true;
    try {
        await userApi.remove(u.id);
        toast.success(t('users.deleted'));
        if (users.value.length === 1 && page.value > 1) page.value -= 1;
        load();
    } catch (e) {
        toast.error(e.response?.data?.message ?? t('users.deleteFailed'));
    } finally {
        deleting.value = false;
        confirmDel.value = null;
    }
}
</script>

<template>
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ t('users.title') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ t('users.count', { n: meta?.total ?? 0 }) }}</p>
            </div>
            <button class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500" @click="openNew">
                <AppIcon name="plus" class="h-4 w-4" /> {{ t('users.add') }}
            </button>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 p-4">
                <div class="relative max-w-xs">
                    <AppIcon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input v-model="search" type="text" :placeholder="t('users.searchPh')" class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2 pl-9 pr-3 text-sm focus:border-indigo-500 focus:bg-white focus:outline-none" />
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <th class="px-6 py-3">{{ t('users.colName') }}</th>
                            <th class="px-6 py-3">{{ t('users.colEmail') }}</th>
                            <th class="px-6 py-3">{{ t('users.colRole') }}</th>
                            <th class="px-6 py-3">{{ t('users.colCreated') }}</th>
                            <th class="px-6 py-3 text-right">{{ t('users.colActions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template v-if="loading">
                            <tr v-for="i in 4" :key="i"><td colspan="5" class="px-6 py-4"><div class="h-4 w-full animate-pulse rounded bg-slate-100"></div></td></tr>
                        </template>
                        <template v-else-if="users.length">
                            <tr v-for="u in users" :key="u.id" class="hover:bg-slate-50">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-9 w-9 items-center justify-center rounded-full bg-linear-to-br from-indigo-500 to-violet-500 text-xs font-bold text-white">{{ (u.name || '?').slice(0, 2).toUpperCase() }}</div>
                                        <div>
                                            <p class="font-semibold text-slate-900">{{ u.name }} <span v-if="u.id === me?.id" class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">{{ t('users.you') }}</span></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-slate-600">{{ u.email }}</td>
                                <td class="px-6 py-4"><Badge :color="roleColor(u.role)">{{ roleLabel(u.role) }}</Badge></td>
                                <td class="px-6 py-4 text-slate-500">{{ u.created_label || '—' }}</td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-1">
                                        <button class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-indigo-50 hover:text-indigo-600" @click="openEdit(u)"><AppIcon name="pencil" class="h-4 w-4" /> {{ t('common.edit') }}</button>
                                        <button v-if="u.id !== me?.id" class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-rose-50 hover:text-rose-600" @click="confirmDel = u"><AppIcon name="trash" class="h-4 w-4" /> {{ t('common.delete') }}</button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <tr v-else><td colspan="5" class="px-6 py-16 text-center text-sm text-slate-400">{{ t('users.empty') }}</td></tr>
                    </tbody>
                </table>
            </div>

            <Pagination v-if="!loading" :meta="meta" @change="changePage" />
        </div>

        <!-- Create / edit modal -->
        <div v-if="editing" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @click.self="editing = null">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-slate-900">{{ editing.id ? t('users.editTitle') : t('users.newTitle') }}</h3>
                <div class="mt-4 space-y-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">{{ t('users.name') }}</label>
                        <input v-model="form.name" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" :class="errors.name && 'border-rose-400'" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">{{ t('users.email') }}</label>
                        <input v-model="form.email" type="email" autocomplete="off" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" :class="errors.email && 'border-rose-400'" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">{{ t('users.password') }}</label>
                        <input v-model="form.password" type="password" autocomplete="new-password" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" :class="errors.password && 'border-rose-400'" />
                        <p v-if="editing.id" class="mt-1 text-xs text-slate-400">{{ t('users.passwordEditHint') }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">{{ t('users.role') }}</label>
                        <select v-model="form.role" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                            <option value="admin">{{ t('users.role_admin') }}</option>
                            <option value="editor">{{ t('users.role_editor') }}</option>
                            <option value="user">{{ t('users.role_user') }}</option>
                        </select>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-3">
                    <button class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100" @click="editing = null">{{ t('common.cancel') }}</button>
                    <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 disabled:opacity-60" :disabled="saving" @click="save">
                        {{ editing.id ? t('users.saveChanges') : t('users.create') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Delete confirm -->
        <div v-if="confirmDel" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @click.self="confirmDel = null">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-slate-900">{{ t('users.confirmTitle') }}</h3>
                <p class="mt-1 text-sm text-slate-500">{{ t('users.confirmBody', { name: confirmDel.name }) }}</p>
                <div class="mt-6 flex justify-end gap-3">
                    <button class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100" @click="confirmDel = null">{{ t('common.cancel') }}</button>
                    <button class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500 disabled:opacity-60" :disabled="deleting" @click="doDelete">{{ t('common.delete') }}</button>
                </div>
            </div>
        </div>
    </div>
</template>
