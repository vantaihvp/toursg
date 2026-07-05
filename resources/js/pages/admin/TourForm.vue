<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { useToursStore } from '../../stores/tours';
import { useToast } from '../../composables/useToast';
import tourApi from '../../services/tourApi';
import AppIcon from '../../components/AppIcon.vue';

const props = defineProps({
    id: { type: [String, Number], default: null },
});

const store = useToursStore();
const router = useRouter();
const toast = useToast();

const isEdit = computed(() => props.id != null);
const loading = ref(false);
const submitting = ref(false);
const errors = ref({});

const form = reactive({
    name: '',
    description: '',
    price: 0,
    duration_days: 1,
});

const pricePreview = computed(() =>
    new Intl.NumberFormat('vi-VN').format(Number(form.price) || 0) + ' ₫',
);

onMounted(async () => {
    if (!isEdit.value) return;
    loading.value = true;
    try {
        const tour = await tourApi.get(props.id);
        Object.assign(form, {
            name: tour.name,
            description: tour.description ?? '',
            price: tour.price,
            duration_days: tour.duration_days,
        });
    } catch {
        toast.error('Không tải được tour.');
        router.push('/admin/tours');
    } finally {
        loading.value = false;
    }
});

async function submit() {
    errors.value = {};
    submitting.value = true;
    const payload = {
        name: form.name,
        description: form.description || null,
        price: Number(form.price),
        duration_days: Number(form.duration_days),
    };
    try {
        if (isEdit.value) {
            await store.update(props.id, payload);
            toast.success('Đã cập nhật tour.');
        } else {
            await store.create(payload);
            toast.success('Đã tạo tour mới.');
        }
        router.push('/admin/tours');
    } catch (e) {
        if (e.response?.status === 422) {
            errors.value = e.response.data.errors ?? {};
            toast.error('Vui lòng kiểm tra lại thông tin.');
        } else if (e.response?.status === 403) {
            toast.error('Bạn không có quyền thực hiện thao tác này.');
        } else {
            toast.error(e.response?.data?.message ?? 'Lưu thất bại.');
        }
    } finally {
        submitting.value = false;
    }
}

const inputClass =
    'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none';
</script>

<template>
    <div class="mx-auto max-w-3xl space-y-6">
        <!-- Header -->
        <div class="flex items-center gap-3">
            <RouterLink
                to="/admin/tours"
                class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50"
            >
                <AppIcon name="chevron" class="h-4 w-4 rotate-180" />
            </RouterLink>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    {{ isEdit ? 'Chỉnh sửa tour' : 'Thêm tour mới' }}
                </h1>
                <p class="text-sm text-slate-500">
                    {{ isEdit ? 'Cập nhật thông tin tour hiện có.' : 'Điền thông tin để tạo tour.' }}
                </p>
            </div>
        </div>

        <div v-if="loading" class="rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-400">
            Đang tải…
        </div>

        <form v-else class="space-y-6" @submit.prevent="submit">
            <!-- Section: basic info -->
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-6 py-4">
                    <h2 class="flex items-center gap-2 font-semibold text-slate-900">
                        <AppIcon name="info" class="h-5 w-5 text-slate-400" /> Thông tin cơ bản
                    </h2>
                </div>
                <div class="space-y-5 p-6">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">
                            Tên tour <span class="text-rose-500">*</span>
                        </label>
                        <input v-model="form.name" type="text" placeholder="VD: Sentosa Beach Escape" :class="[inputClass, errors.name && 'border-rose-400 ring-rose-500/20']" />
                        <p v-if="errors.name" class="mt-1 flex items-center gap-1 text-xs text-rose-600">
                            <AppIcon name="warning" class="h-3.5 w-3.5" /> {{ errors.name[0] }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Mô tả</label>
                        <textarea v-model="form.description" rows="4" placeholder="Mô tả ngắn về hành trình, điểm đến…" :class="[inputClass, errors.description && 'border-rose-400 ring-rose-500/20']"></textarea>
                        <p v-if="errors.description" class="mt-1 text-xs text-rose-600">{{ errors.description[0] }}</p>
                    </div>
                </div>
            </div>

            <!-- Section: pricing -->
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-6 py-4">
                    <h2 class="flex items-center gap-2 font-semibold text-slate-900">
                        <AppIcon name="tag" class="h-5 w-5 text-slate-400" /> Giá & thời lượng
                    </h2>
                </div>
                <div class="grid gap-5 p-6 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">
                            Giá (₫) <span class="text-rose-500">*</span>
                        </label>
                        <input v-model.number="form.price" type="number" min="0" step="100000" :class="[inputClass, errors.price && 'border-rose-400 ring-rose-500/20']" />
                        <p class="mt-1 text-xs text-slate-400">≈ {{ pricePreview }}</p>
                        <p v-if="errors.price" class="mt-1 text-xs text-rose-600">{{ errors.price[0] }}</p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">
                            Số ngày <span class="text-rose-500">*</span>
                        </label>
                        <input v-model.number="form.duration_days" type="number" min="1" max="365" :class="[inputClass, errors.duration_days && 'border-rose-400 ring-rose-500/20']" />
                        <p v-if="errors.duration_days" class="mt-1 text-xs text-rose-600">{{ errors.duration_days[0] }}</p>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="flex items-center justify-end gap-3">
                <RouterLink
                    to="/admin/tours"
                    class="rounded-lg px-5 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100"
                >
                    Huỷ
                </RouterLink>
                <button
                    type="submit"
                    :disabled="submitting"
                    class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-600/20 transition hover:bg-indigo-500 disabled:opacity-60"
                >
                    <span v-if="submitting" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                    <AppIcon v-else name="check" class="h-4 w-4" />
                    {{ submitting ? 'Đang lưu…' : isEdit ? 'Lưu thay đổi' : 'Tạo tour' }}
                </button>
            </div>
        </form>
    </div>
</template>
