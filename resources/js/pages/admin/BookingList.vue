<script setup>
import { computed, onMounted, ref } from 'vue';
import { storeToRefs } from 'pinia';
import { useAuthStore } from '../../stores/auth';
import { useToast } from '../../composables/useToast';
import bookingApi from '../../services/bookingApi';
import AppIcon from '../../components/AppIcon.vue';

const auth = useAuthStore();
const { isAdmin } = storeToRefs(auth);
const toast = useToast();

const bookings = ref([]);
const loading = ref(true);
const search = ref('');
const tab = ref('all');
const selected = ref(null);
const updating = ref(false);
const confirmDelete = ref(null);

const STATUS = {
    pending: { label: 'Chờ xác nhận', color: 'bg-amber-100 text-amber-700' },
    confirmed: { label: 'Đã xác nhận', color: 'bg-emerald-100 text-emerald-700' },
    completed: { label: 'Hoàn thành', color: 'bg-indigo-100 text-indigo-700' },
    cancelled: { label: 'Đã huỷ', color: 'bg-rose-100 text-rose-700' },
};
const statusOptions = Object.keys(STATUS);

async function load() {
    loading.value = true;
    try {
        const res = await bookingApi.list({ per_page: 100 });
        bookings.value = res.data ?? [];
    } finally {
        loading.value = false;
    }
}
onMounted(load);

const counts = computed(() => {
    const c = { all: bookings.value.length };
    for (const s of statusOptions) c[s] = bookings.value.filter((b) => b.status === s).length;
    return c;
});
const filtered = computed(() => {
    let list = bookings.value;
    if (tab.value !== 'all') list = list.filter((b) => b.status === tab.value);
    const q = search.value.trim().toLowerCase();
    if (q) list = list.filter((b) => b.reference.toLowerCase().includes(q) || b.customer_name.toLowerCase().includes(q) || b.customer_email.toLowerCase().includes(q));
    return list;
});

async function changeStatus(booking, status) {
    updating.value = true;
    try {
        const updated = await bookingApi.updateStatus(booking.id, status);
        Object.assign(booking, updated);
        if (selected.value?.id === booking.id) selected.value = updated;
        toast.success('Đã cập nhật trạng thái.');
    } catch (e) {
        toast.error(e.response?.data?.message ?? 'Cập nhật thất bại.');
    } finally {
        updating.value = false;
    }
}

async function doDelete() {
    const b = confirmDelete.value;
    try {
        await bookingApi.remove(b.id);
        bookings.value = bookings.value.filter((x) => x.id !== b.id);
        if (selected.value?.id === b.id) selected.value = null;
        toast.success('Đã xoá đơn.');
    } catch (e) {
        toast.error(e.response?.data?.message ?? 'Không xoá được.');
    } finally {
        confirmDelete.value = null;
    }
}

const tabs = [{ id: 'all', label: 'Tất cả' }, ...statusOptions.map((s) => ({ id: s, label: STATUS[s].label }))];
</script>

<template>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Đơn đặt tour</h1>
            <p class="mt-1 text-sm text-slate-500">{{ filtered.length }} đơn</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap gap-3 text-sm">
                    <button v-for="t in tabs" :key="t.id" class="font-medium transition" :class="tab === t.id ? 'text-indigo-600' : 'text-slate-400 hover:text-slate-600'" @click="tab = t.id">
                        {{ t.label }} <span class="text-slate-400">({{ counts[t.id] }})</span>
                    </button>
                </div>
                <div class="relative max-w-xs">
                    <AppIcon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input v-model="search" type="text" placeholder="Mã, tên, email…" class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2 pl-9 pr-3 text-sm focus:border-indigo-500 focus:bg-white focus:outline-none" />
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <th class="px-6 py-3">Mã</th>
                            <th class="px-6 py-3">Khách hàng</th>
                            <th class="px-6 py-3">Ngày tour</th>
                            <th class="px-6 py-3">Khách</th>
                            <th class="px-6 py-3">Tổng</th>
                            <th class="px-6 py-3">Trạng thái</th>
                            <th class="px-6 py-3 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template v-if="loading">
                            <tr v-for="i in 4" :key="i"><td colspan="7" class="px-6 py-4"><div class="h-4 w-full animate-pulse rounded bg-slate-100"></div></td></tr>
                        </template>
                        <template v-else-if="filtered.length">
                            <tr v-for="b in filtered" :key="b.id" class="cursor-pointer hover:bg-slate-50" @click="selected = b">
                                <td class="px-6 py-4 font-mono text-xs font-bold text-indigo-600">{{ b.reference }}</td>
                                <td class="px-6 py-4">
                                    <p class="font-medium text-slate-900">{{ b.customer_name }}</p>
                                    <p class="text-xs text-slate-400">{{ b.customer_email }}</p>
                                </td>
                                <td class="px-6 py-4 text-slate-600">{{ b.tour_date_label }}</td>
                                <td class="px-6 py-4 text-slate-600">{{ b.guests }}</td>
                                <td class="px-6 py-4 font-semibold text-slate-900">{{ b.total_formatted }}</td>
                                <td class="px-6 py-4" @click.stop>
                                    <select :value="b.status" class="rounded-full border-0 px-2.5 py-1 text-xs font-semibold focus:ring-2 focus:ring-indigo-500/30" :class="STATUS[b.status].color" @change="(e) => changeStatus(b, e.target.value)">
                                        <option v-for="s in statusOptions" :key="s" :value="s">{{ STATUS[s].label }}</option>
                                    </select>
                                </td>
                                <td class="px-6 py-4 text-right" @click.stop>
                                    <button class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-100" @click="selected = b">Xem</button>
                                    <button v-if="isAdmin" class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-rose-50 hover:text-rose-600" @click="confirmDelete = b">Xoá</button>
                                </td>
                            </tr>
                        </template>
                        <tr v-else><td colspan="7" class="px-6 py-16 text-center text-sm text-slate-400">Chưa có đơn đặt tour nào.</td></tr>
                    </tbody>
                </table>
            </div>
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
                            <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-slate-400">Trạng thái</p>
                            <select :value="selected.status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium focus:border-indigo-500 focus:outline-none" :disabled="updating" @change="(e) => changeStatus(selected, e.target.value)">
                                <option v-for="s in statusOptions" :key="s" :value="s">{{ STATUS[s].label }}</option>
                            </select>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-4">
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-400">Khách hàng</p>
                            <p class="font-semibold text-slate-900">{{ selected.customer_name }}</p>
                            <p class="text-slate-600">{{ selected.customer_email }}</p>
                            <p class="text-slate-600">{{ selected.phone }}</p>
                            <p v-if="selected.nationality" class="text-slate-500">Quốc tịch: {{ selected.nationality }}</p>
                        </div>
                        <div>
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-400">Chuyến đi</p>
                            <dl class="space-y-1.5">
                                <div class="flex justify-between"><dt class="text-slate-500">Ngày</dt><dd class="font-medium text-slate-800">{{ selected.tour_date_label }}</dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Giờ</dt><dd class="font-medium text-slate-800">{{ selected.tour_time }}</dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Khách</dt><dd class="font-medium text-slate-800">{{ selected.adults }} người lớn, {{ selected.children }} trẻ em</dd></div>
                            </dl>
                        </div>
                        <div>
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-400">Tour đã chọn</p>
                            <ul class="space-y-1">
                                <li v-for="(t, i) in selected.tours" :key="i" class="flex items-center gap-2 text-slate-700"><span class="text-indigo-400">•</span> {{ t.name }}</li>
                            </ul>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-4">
                            <dl class="space-y-1.5">
                                <div class="flex justify-between"><dt class="text-slate-500">Tạm tính</dt><dd class="text-slate-800">USD {{ selected.subtotal.toFixed(2) }}</dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Giảm giá ({{ selected.discount_rate }}%)</dt><dd class="text-emerald-600">− USD {{ selected.discount.toFixed(2) }}</dd></div>
                                <div class="flex justify-between border-t border-slate-100 pt-1.5 text-base"><dt class="font-semibold text-slate-700">Tổng</dt><dd class="font-bold text-rust">{{ selected.total_formatted }}</dd></div>
                            </dl>
                            <p class="mt-2 text-xs text-slate-500">Thanh toán: {{ selected.payment_method === 'cash' ? 'Tiền mặt khi tham gia' : 'Chuyển khoản' }}</p>
                        </div>
                        <div v-if="selected.notes" class="rounded-xl bg-amber-50 p-4 text-slate-700">
                            <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-amber-600">Ghi chú</p>
                            {{ selected.notes }}
                        </div>
                        <a :href="`mailto:${selected.customer_email}`" class="block rounded-lg bg-indigo-600 px-4 py-2.5 text-center text-sm font-semibold text-white transition hover:bg-indigo-500">Gửi email cho khách</a>
                    </div>
                </div>
            </div>
        </Transition>

        <!-- delete confirm -->
        <div v-if="confirmDelete" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @click.self="confirmDelete = null">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-slate-900">Xoá đơn đặt tour?</h3>
                <p class="mt-1 text-sm text-slate-500">Xoá đơn {{ confirmDelete.reference }} của {{ confirmDelete.customer_name }}. Không thể hoàn tác.</p>
                <div class="mt-6 flex justify-end gap-3">
                    <button class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100" @click="confirmDelete = null">Huỷ</button>
                    <button class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500" @click="doDelete">Xoá</button>
                </div>
            </div>
        </div>
    </div>
</template>
