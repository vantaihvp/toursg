<script setup>
import { reactive, ref } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useAuthStore } from '../../stores/auth';
import { useToast } from '../../composables/useToast';
import AppIcon from '../../components/AppIcon.vue';
import BaseButton from '../../components/ui/BaseButton.vue';

const auth = useAuthStore();
const router = useRouter();
const route = useRoute();
const toast = useToast();

const form = reactive({ email: 'admin@tour.test', password: 'password' });
const error = ref(null);
const showPassword = ref(false);
const submitting = ref(false);

async function submit() {
    error.value = null;
    submitting.value = true;
    try {
        const user = await auth.login({ email: form.email, password: form.password });
        toast.success(`Chào mừng trở lại, ${user.name}!`);
        router.push(route.query.redirect || '/admin');
    } catch (e) {
        error.value =
            e.response?.data?.message ??
            e.response?.data?.errors?.email?.[0] ??
            'Đăng nhập thất bại. Vui lòng thử lại.';
    } finally {
        submitting.value = false;
    }
}

function fill(role) {
    form.email = role === 'admin' ? 'admin@tour.test' : 'editor@tour.test';
    form.password = 'password';
}
</script>

<template>
    <div>
        <!-- Mobile brand -->
        <div class="mb-8 flex items-center gap-3 lg:hidden">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-linear-to-br from-indigo-500 to-violet-500">
                <AppIcon name="pin" class="h-6 w-6 text-white" />
            </div>
            <span class="text-lg font-bold text-slate-900">Tour SG</span>
        </div>

        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Đăng nhập</h1>
        <p class="mt-2 text-sm text-slate-500">Truy cập bảng điều khiển quản trị tour.</p>

        <form class="mt-8 space-y-5" @submit.prevent="submit">
            <div>
                <label class="mb-1.5 block text-sm font-medium text-slate-700">Email</label>
                <div class="relative">
                    <AppIcon name="user" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="form.email"
                        type="email"
                        required
                        autocomplete="username"
                        placeholder="ban@vidu.com"
                        class="w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                    />
                </div>
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-slate-700">Mật khẩu</label>
                <div class="relative">
                    <input
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••"
                        class="w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-3 pr-10 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                    />
                    <button
                        type="button"
                        class="absolute right-2 top-1/2 -translate-y-1/2 rounded p-1 text-xs font-medium text-slate-400 hover:text-slate-600"
                        @click="showPassword = !showPassword"
                    >
                        {{ showPassword ? 'Ẩn' : 'Hiện' }}
                    </button>
                </div>
            </div>

            <Transition
                enter-active-class="transition duration-200"
                enter-from-class="opacity-0 -translate-y-1"
                enter-to-class="opacity-100 translate-y-0"
            >
                <div v-if="error" class="flex items-start gap-2 rounded-lg bg-rose-50 px-3 py-2.5 text-sm text-rose-700 ring-1 ring-rose-200">
                    <AppIcon name="warning" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>{{ error }}</span>
                </div>
            </Transition>

            <BaseButton type="submit" :disabled="submitting" block>
                <span v-if="submitting" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                {{ submitting ? 'Đang đăng nhập…' : 'Đăng nhập' }}
            </BaseButton>
        </form>

        <div class="mt-8 rounded-xl border border-dashed border-slate-300 bg-white p-4">
            <p class="text-xs font-medium text-slate-500">Tài khoản demo — bấm để điền nhanh:</p>
            <div class="mt-2 flex gap-2">
                <button
                    type="button"
                    class="flex-1 rounded-lg border border-slate-200 px-3 py-2 text-left text-xs transition hover:border-indigo-300 hover:bg-indigo-50"
                    @click="fill('admin')"
                >
                    <span class="block font-semibold text-slate-700">Admin</span>
                    <span class="text-slate-400">admin@tour.test</span>
                </button>
                <button
                    type="button"
                    class="flex-1 rounded-lg border border-slate-200 px-3 py-2 text-left text-xs transition hover:border-indigo-300 hover:bg-indigo-50"
                    @click="fill('editor')"
                >
                    <span class="block font-semibold text-slate-700">Editor</span>
                    <span class="text-slate-400">editor@tour.test</span>
                </button>
            </div>
        </div>
    </div>
</template>
