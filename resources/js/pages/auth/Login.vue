<script setup>
import { reactive, ref } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useAuthStore } from '../../stores/auth';

const auth = useAuthStore();
const router = useRouter();
const route = useRoute();

const form = reactive({ email: 'admin@tour.test', password: 'password' });
const error = ref(null);
const submitting = ref(false);

async function submit() {
    error.value = null;
    submitting.value = true;
    try {
        await auth.login({ email: form.email, password: form.password });
        router.push(route.query.redirect || '/admin');
    } catch (e) {
        error.value =
            e.response?.data?.message ??
            e.response?.data?.errors?.email?.[0] ??
            'Đăng nhập thất bại.';
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <div>
        <h1 class="text-xl font-bold">Đăng nhập CMS</h1>
        <p class="mt-1 text-sm text-gray-500">Dùng tài khoản quản trị/biên tập.</p>

        <form class="mt-6 space-y-4" @submit.prevent="submit">
            <div>
                <label class="block text-sm font-medium text-gray-700">Email</label>
                <input
                    v-model="form.email"
                    type="email"
                    required
                    class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Mật khẩu</label>
                <input
                    v-model="form.password"
                    type="password"
                    required
                    class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
            </div>

            <p v-if="error" class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-600">{{ error }}</p>

            <button
                type="submit"
                :disabled="submitting"
                class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 disabled:opacity-60"
            >
                {{ submitting ? 'Đang đăng nhập…' : 'Đăng nhập' }}
            </button>
        </form>

        <p class="mt-4 text-center text-xs text-gray-400">
            admin@tour.test / editor@tour.test — mật khẩu: password
        </p>
    </div>
</template>
