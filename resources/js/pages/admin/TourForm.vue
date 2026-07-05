<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useToursStore } from '../../stores/tours';
import tourApi from '../../services/tourApi';

const props = defineProps({
    id: { type: [String, Number], default: null },
});

const store = useToursStore();
const router = useRouter();

const isEdit = computed(() => props.id != null);
const loading = ref(false);
const submitting = ref(false);
const errors = ref({});
const message = ref(null);

const form = reactive({
    name: '',
    description: '',
    price: 0,
    duration_days: 1,
});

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
    } finally {
        loading.value = false;
    }
});

async function submit() {
    errors.value = {};
    message.value = null;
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
        } else {
            await store.create(payload);
        }
        router.push('/admin/tours');
    } catch (e) {
        if (e.response?.status === 422) {
            errors.value = e.response.data.errors ?? {};
        } else if (e.response?.status === 403) {
            message.value = 'Bạn không có quyền thực hiện thao tác này.';
        } else {
            message.value = e.response?.data?.message ?? 'Lưu thất bại.';
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <div class="max-w-2xl">
        <h1 class="text-2xl font-bold">{{ isEdit ? 'Sửa tour' : 'Thêm tour' }}</h1>

        <p v-if="loading" class="mt-6 text-gray-500">Đang tải…</p>

        <form v-else class="mt-6 space-y-5 rounded-xl border border-gray-200 bg-white p-6" @submit.prevent="submit">
            <div>
                <label class="block text-sm font-medium text-gray-700">Tên tour</label>
                <input
                    v-model="form.name"
                    type="text"
                    class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <p v-if="errors.name" class="mt-1 text-xs text-red-600">{{ errors.name[0] }}</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Mô tả</label>
                <textarea
                    v-model="form.description"
                    rows="4"
                    class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                ></textarea>
                <p v-if="errors.description" class="mt-1 text-xs text-red-600">{{ errors.description[0] }}</p>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Giá (₫)</label>
                    <input
                        v-model.number="form.price"
                        type="number"
                        min="0"
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    />
                    <p v-if="errors.price" class="mt-1 text-xs text-red-600">{{ errors.price[0] }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Số ngày</label>
                    <input
                        v-model.number="form.duration_days"
                        type="number"
                        min="1"
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    />
                    <p v-if="errors.duration_days" class="mt-1 text-xs text-red-600">{{ errors.duration_days[0] }}</p>
                </div>
            </div>

            <p v-if="message" class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-600">{{ message }}</p>

            <div class="flex gap-3">
                <button
                    type="submit"
                    :disabled="submitting"
                    class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 disabled:opacity-60"
                >
                    {{ submitting ? 'Đang lưu…' : 'Lưu' }}
                </button>
                <RouterLink to="/admin/tours" class="rounded-lg px-5 py-2.5 text-sm font-medium text-gray-600 hover:bg-gray-100">
                    Huỷ
                </RouterLink>
            </div>
        </form>
    </div>
</template>
