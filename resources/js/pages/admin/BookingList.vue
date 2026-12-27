<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { storeToRefs } from 'pinia';
import { useAuthStore } from '../../stores/auth';
import { useToast } from '../../composables/useToast';
import { useI18n } from '../../i18n';
import bookingApi from '../../services/bookingApi';
import AppIcon from '../../components/AppIcon.vue';
import Pagination from '../../components/ui/Pagination.vue';

const { t } = useI18n();
const PER_PAGE = 15;
const auth = useAuthStore();
const { isAdmin } = storeToRefs(auth);
const toast = useToast();

const bookings = ref([]);
const meta = ref(null);
const counts = ref({ all: 0, pending: 0, confirmed: 0, completed: 0, cancelled: 0 });
const loading = ref(true);
const search = ref('');
const tab = ref('all');
const page = ref(1);
const selected = ref(null);
const updating = ref(false);
const confirmDelete = ref(null);
let searchTimer = null;

const STATUS = {
    pending: { color: 'bg-amber-100 text-amber-700' },
    confirmed: { color: 'bg-emerald-100 text-emerald-700' },
    completed: { color: 'bg-indigo-100 text-indigo-700' },
    cancelled: { color: 'bg-rose-100 text-rose-700' },
};
const statusOptions = Object.keys(STATUS);
const statusLabel = (s) => t('bookings.st_' + s);

// Payment labels (paypal/wise are current; cash/bank are legacy values).
const PAY_METHOD = { paypal: 'PayPal / Card', wise: 'Bank Transfer (Wise)', cash: 'Cash on arrival', bank: 'Bank transfer' };
const PAY_OPTION = { deposit: 'Deposit + cash on tour day', full: 'Full prepay online' };

async function load() {
    loading.value = true;
    try {
        const res = await bookingApi.list({
            per_page: PER_PAGE,
            page: page.value,
            status: tab.value !== 'all' ? tab.value : undefined,
            search: search.value.trim() || undefined,
        });
        bookings.value = res.data ?? [];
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

// Statuses that trigger a customer-facing email — changing to one of these
// asks for confirmation first so we never notify a customer by accident.
const EMAIL_STATUSES = ['confirmed', 'completed', 'cancelled'];
const pendingStatus = ref(null); // { booking, status }
const revertKey = ref(0); // bump to snap un-applied <select>s back to real status

function requestStatus(booking, status) {
    if (status === booking.status) return;
    if (EMAIL_STATUSES.includes(status)) {
        pendingStatus.value = { booking, status };
    } else {
        changeStatus(booking, status);
    }
}
function cancelStatus() {
    pendingStatus.value = null;
    revertKey.value++; // re-render selects to their real (unchanged) value
}
async function confirmStatus() {
    const { booking, status } = pendingStatus.value;
    pendingStatus.value = null;
    await changeStatus(booking, status);
}

async function changeStatus(booking, status) {
    updating.value = true;
    try {
        const updated = await bookingApi.updateStatus(booking.id, status);
        Object.assign(booking, updated);
        if (selected.value?.id === booking.id) selected.value = updated;
        toast.success(EMAIL_STATUSES.includes(status) ? t('bookings.statusUpdatedEmail') : t('bookings.statusUpdated'));
        load(); // refresh counts + current filter
    } catch (e) {
        toast.error(e.response?.data?.message ?? t('bookings.statusFailed'));
    } finally {
        updating.value = false;
    }
}

async function doDelete() {
    const b = confirmDelete.value;
    try {
        await bookingApi.remove(b.id);
        if (selected.value?.id === b.id) selected.value = null;
        toast.success(t('bookings.deleted'));
        if (bookings.value.length === 1 && page.value > 1) page.value -= 1;
        load();
    } catch (e) {
        toast.error(e.response?.data?.message ?? t('common.deleteFailed'));
    } finally {
        confirmDelete.value = null;
    }
}

const tabs = computed(() => [
    { id: 'all', label: t('common.all') },
    ...statusOptions.map((s) => ({ id: s, label: statusLabel(s) })),
]);
</script>

<template>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ t('bookings.title') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ t('bookings.count', { n: meta?.total ?? 0 }) }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap gap-3 text-sm">
                    <button v-for="tb in tabs" :key="tb.id" class="font-medium transition" :class="tab === tb.id ? 'text-indigo-600' : 'text-slate-400 hover:text-slate-600'" @click="pickTab(tb.id)">
                        {{ tb.label }} <span class="text-slate-400">({{ counts[tb.id] }})</span>
                    </button>
                </div>
                <div class="relative max-w-xs">
                    <AppIcon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input v-model="search" type="text" :placeholder="t('bookings.searchPh')" class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2 pl-9 pr-3 text-sm focus:border-indigo-500 focus:bg-white focus:outline-none" />
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <th class="px-6 py-3">{{ t('bookings.colRef') }}</th>
                            <th class="px-6 py-3">{{ t('bookings.colCustomer') }}</th>
                            <th class="px-6 py-3">{{ t('bookings.colDate') }}</th>
                            <th class="px-6 py-3">{{ t('bookings.colGuests') }}</th>
                            <th class="px-6 py-3">{{ t('bookings.colTotal') }}</th>
                            <th class="px-6 py-3">{{ t('bookings.colStatus') }}</th>
                            <th class="px-6 py-3 text-right">{{ t('bookings.colActions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template v-if="loading">
                            <tr v-for="i in 4" :key="i"><td colspan="7" class="px-6 py-4"><div class="h-4 w-full animate-pulse rounded bg-slate-100"></div></td></tr>
                        </template>
                        <template v-else-if="bookings.length">
                            <tr v-for="b in bookings" :key="b.id" class="cursor-pointer hover:bg-slate-50" @click="selected = b">
                                <td class="px-6 py-4 font-mono text-xs font-bold text-indigo-600">{{ b.reference }}</td>
                                <td class="px-6 py-4">
                                    <p class="font-medium text-slate-900">{{ b.customer_name }}</p>
                                    <p class="text-xs text-slate-400">{{ b.customer_email }}</p>
                                </td>
                                <td class="px-6 py-4 text-slate-600">{{ b.tour_date_label }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ b.guests }}</td>
                                <td class="px-6 py-4 font-semibold text-slate-900">{{ b.total_formatted }}</td>
                                <td class="px-6 py-4" @click.stop>
                                    <select :key="`st-${b.id}-${revertKey}`" :value="b.status" class="rounded-full border-0 px-2.5 py-1 text-xs font-semibold focus:ring-2 focus:ring-indigo-500/30" :class="STATUS[b.status].color" @change="(e) => requestStatus(b, e.target.value)">
                                        <option v-for="s in statusOptions" :key="s" :value="s">{{ statusLabel(s) }}</option>
                                    </select>
                                </td>
                                <td class="px-6 py-4 text-right" @click.stop>
                                    <button class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-100" @click="selected = b">{{ t('common.view') }}</button>
                                    <button v-if="isAdmin" class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-rose-50 hover:text-rose-600" @click="confirmDelete = b">{{ t('common.delete') }}</button>
                                </td>
                            </tr>
                        </template>
                        <tr v-else><td colspan="7" class="px-6 py-16 text-center text-sm text-slate-400">{{ t('bookings.empty') }}</td></tr>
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
                            <p class="font-mono text-sm font-bold text-indigo-600">{{ selected.reference }}</p>
                            <p class="text-xs text-slate-400">{{ selected.created_label }}</p>
                        </div>
                        <button class="rounded-lg p-2 text-slate-400 hover:bg-slate-100" @click="selected = null"><AppIcon name="close" class="h-5 w-5" /></button>
                    </div>
                    <div class="space-y-5 p-6 text-sm">
                        <div>
                            <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-slate-400">{{ t('bookings.status') }}</p>
                            <select :key="`dst-${selected.id}-${revertKey}`" :value="selected.status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium focus:border-indigo-500 focus:outline-none" :disabled="updating" @change="(e) => requestStatus(selected, e.target.value)">
                                <option v-for="s in statusOptions" :key="s" :value="s">{{ statusLabel(s) }}</option>
                            </select>
                            <p class="mt-1.5 flex items-center gap-1 text-xs text-slate-400"><AppIcon name="mail" class="h-3.5 w-3.5" /> {{ t('bookings.statusEmailInfo') }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-4">
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-400">{{ t('bookings.customer') }}</p>
                            <p class="font-semibold text-slate-900">{{ [selected.title, selected.customer_name].filter(Boolean).join(' ') }}</p>
                            <p class="text-slate-600">{{ selected.customer_email }}</p>
                            <p class="text-slate-600">{{ selected.phone }}</p>
                            <p v-if="selected.nationality" class="text-slate-500">{{ t('bookings.nationality') }}: {{ selected.nationality }}</p>
                            <p v-if="selected.hotel" class="mt-1 text-slate-600">🏨 {{ selected.hotel }}</p>
                        </div>
                        <div>
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-400">{{ t('bookings.trip') }}</p>
                            <dl class="space-y-1.5">
                                <div class="flex justify-between"><dt class="text-slate-500">{{ t('bookings.date') }}</dt><dd class="font-medium text-slate-800">{{ selected.tour_date_label }}</dd></div>
                                <div v-if="selected.backup_date_label" class="flex justify-between"><dt class="text-slate-500">🗓 Backup</dt><dd class="font-medium text-slate-800">{{ selected.backup_date_label }}</dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">{{ t('bookings.time') }}</dt><dd class="font-medium text-slate-800">{{ selected.tour_time }}</dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">{{ t('bookings.colGuests') }}</dt><dd class="font-medium text-slate-800">{{ t('bookings.guestsBreak', { a: selected.adults, c: selected.children }) }}<span v-if="selected.infants">, {{ selected.infants }} infant{{ selected.infants !== 1 ? 's' : '' }}</span></dd></div>
                            </dl>
                        </div>
                        <div>
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-400">{{ t('bookings.selectedTours') }}</p>
                            <ul class="space-y-1.5">
                                <li v-for="(tr, i) in selected.tours" :key="i" class="text-slate-700">
                                    <span class="flex items-center gap-2"><span class="text-indigo-400">•</span> {{ tr.name }}<span v-if="tr.date" class="text-xs text-slate-400">— {{ tr.date }}</span></span>
                                    <span v-if="tr.adults != null" class="ml-4 block text-xs text-slate-400">👥 {{ tr.adults }}A<span v-if="tr.children">, {{ tr.children }}C</span><span v-if="tr.infants">, {{ tr.infants }}I</span></span>
                                    <span v-if="tr.tour_time" class="ml-4 block text-xs text-slate-400">🕐 {{ tr.tour_time }}</span>
                                    <span v-if="tr.backup_date" class="ml-4 block text-xs text-slate-400">🗓 Backup: {{ tr.backup_date }}</span>
                                    <span v-for="a in (tr.add_ons || [])" :key="a.name" class="ml-4 block text-xs text-rust">+ {{ a.name }} (USD {{ Number(a.price).toFixed(2) }})</span>
                                </li>
                            </ul>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-4">
                            <dl class="space-y-1.5">
                                <div class="flex justify-between"><dt class="text-slate-500">{{ t('bookings.subtotal') }}</dt><dd class="text-slate-800">USD {{ (selected.original_subtotal ?? selected.subtotal).toFixed(2) }}</dd></div>
                                <div v-if="selected.tour_promo > 0" class="flex justify-between"><dt class="text-slate-500">{{ t('bookings.tourPromo') }}</dt><dd class="text-emerald-600">− USD {{ selected.tour_promo.toFixed(2) }}</dd></div>
                                <div v-if="selected.discount > 0" class="flex justify-between"><dt class="text-slate-500">{{ t('bookings.groupDiscount', { r: selected.discount_rate }) }}</dt><dd class="text-emerald-600">− USD {{ selected.discount.toFixed(2) }}</dd></div>
                                <div v-if="selected.add_ons_total > 0" class="flex justify-between"><dt class="text-slate-500">Add-ons</dt><dd class="text-slate-800">+ USD {{ selected.add_ons_total.toFixed(2) }}</dd></div>
                                <div class="flex justify-between border-t border-slate-100 pt-1.5 text-base"><dt class="font-semibold text-slate-700">{{ t('bookings.total') }}</dt><dd class="text-right"><span class="font-bold text-rust">{{ selected.total_formatted }}</span><span v-if="selected.total_vnd_formatted" class="block text-xs font-normal text-slate-500">≈ {{ selected.total_vnd_formatted }}</span></dd></div>
                            </dl>
                            <p class="mt-2 flex flex-wrap gap-x-2 text-xs text-slate-500">
                                <span v-if="selected.pay_option">💰 {{ PAY_OPTION[selected.pay_option] || selected.pay_option }}</span>
                                <span>💳 {{ PAY_METHOD[selected.payment_method] || selected.payment_method }}</span>
                            </p>
                        </div>
                        <div v-if="selected.notes" class="rounded-xl bg-amber-50 p-4 text-slate-700">
                            <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-amber-600">{{ t('bookings.notes') }}</p>
                            {{ selected.notes }}
                        </div>
                        <a :href="`mailto:${selected.customer_email}`" class="block rounded-lg bg-indigo-600 px-4 py-2.5 text-center text-sm font-semibold text-white transition hover:bg-indigo-500">{{ t('bookings.emailCustomer') }}</a>
                    </div>
                </div>
            </div>
        </Transition>

        <!-- status change confirm (sends a customer email) -->
        <div v-if="pendingStatus" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @click.self="cancelStatus">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-slate-900">{{ t('bookings.statusConfirmTitle', { status: statusLabel(pendingStatus.status) }) }}</h3>
                <p class="mt-1 text-sm text-slate-500">{{ t('bookings.statusConfirmBody', { ref: pendingStatus.booking.reference }) }}</p>
                <p class="mt-3 flex items-start gap-2 rounded-lg bg-indigo-50 px-3 py-2.5 text-sm text-indigo-700">
                    <AppIcon name="mail" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>{{ t('bookings.statusConfirmEmail', { email: pendingStatus.booking.customer_email }) }}</span>
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <button class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100" @click="cancelStatus">{{ t('common.cancel') }}</button>
                    <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 disabled:opacity-60" :disabled="updating" @click="confirmStatus">{{ t('bookings.statusConfirmBtn') }}</button>
                </div>
            </div>
        </div>

        <!-- delete confirm -->
        <div v-if="confirmDelete" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @click.self="confirmDelete = null">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-slate-900">{{ t('bookings.confirmTitle') }}</h3>
                <p class="mt-1 text-sm text-slate-500">{{ t('bookings.confirmBody', { ref: confirmDelete.reference, name: confirmDelete.customer_name }) }}</p>
                <div class="mt-6 flex justify-end gap-3">
                    <button class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100" @click="confirmDelete = null">{{ t('common.cancel') }}</button>
                    <button class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500" @click="doDelete">{{ t('common.delete') }}</button>
                </div>
            </div>
        </div>
    </div>
</template>
