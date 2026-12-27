<script setup>
import { reactive, ref } from 'vue';
import { storeToRefs } from 'pinia';
import { useAuthStore } from '../../stores/auth';
import { useToast } from '../../composables/useToast';
import { useI18n } from '../../i18n';

const { t } = useI18n();
const auth = useAuthStore();
const { user } = storeToRefs(auth);
const toast = useToast();

const saving = ref(false);
const errors = ref({});

const form = reactive({
    name: user.value?.name ?? '',
    email: user.value?.email ?? '',
    current_password: '',
    password: '',
    password_confirmation: '',
});

const initials = () =>
    (form.name || '?').split(' ').map((w) => w[0]).slice(0, 2).join('').toUpperCase();

async function save() {
    errors.value = {};
    if (form.password && form.password !== form.password_confirmation) {
        errors.value.password = [t('profile.pwMismatch')];
        return;
    }
    saving.value = true;
    try {
        const payload = { name: form.name, email: form.email };
        if (form.password) {
            payload.current_password = form.current_password;
            payload.password = form.password;
            payload.password_confirmation = form.password_confirmation;
        }
        await auth.updateProfile(payload);
        form.current_password = '';
        form.password = '';
        form.password_confirmation = '';
        toast.success(t('profile.saved'));
    } catch (e) {
        if (e.response?.status === 422) {
            errors.value = e.response.data.errors ?? {};
            toast.error(t('profile.checkFields'));
        } else {
            toast.error(e.response?.data?.message ?? t('common.saveFailed'));
        }
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <div class="mx-auto max-w-2xl space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ t('profile.title') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ t('profile.subtitle') }}</p>
        </div>

        <!-- Identity card -->
        <div class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-linear-to-br from-indigo-500 to-violet-500 text-lg font-bold text-white">
                {{ initials() }}
            </div>
            <div>
                <p class="font-semibold text-slate-900">{{ user?.name }}</p>
                <p class="text-sm text-slate-500">{{ user?.email }}</p>
                <span class="mt-1 inline-block rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-600">{{ user?.role_label }}</span>
            </div>
        </div>

        <form class="space-y-6" @submit.prevent="save">
            <!-- Account details -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ t('profile.account') }}</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">{{ t('profile.name') }}</label>
                        <input v-model="form.name" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none" />
                        <p v-if="errors.name" class="mt-1 text-xs text-rose-600">{{ errors.name[0] }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">{{ t('profile.email') }}</label>
                        <input v-model="form.email" type="email" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none" />
                        <p v-if="errors.email" class="mt-1 text-xs text-rose-600">{{ errors.email[0] }}</p>
                    </div>
                </div>
            </div>

            <!-- Password -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ t('profile.changePw') }}</h2>
                <p class="mt-1 text-xs text-slate-400">{{ t('profile.pwHint') }}</p>
                <div class="mt-4 space-y-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">{{ t('profile.currentPw') }}</label>
                        <input v-model="form.current_password" type="password" autocomplete="current-password" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none" />
                        <p v-if="errors.current_password" class="mt-1 text-xs text-rose-600">{{ errors.current_password[0] }}</p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">{{ t('profile.newPw') }}</label>
                            <input v-model="form.password" type="password" autocomplete="new-password" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none" />
                            <p v-if="errors.password" class="mt-1 text-xs text-rose-600">{{ errors.password[0] }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">{{ t('profile.confirmPw') }}</label>
                            <input v-model="form.password_confirmation" type="password" autocomplete="new-password" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" :disabled="saving" class="flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-500 disabled:opacity-60">
                    <span v-if="saving" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                    {{ saving ? t('common.saving') : t('profile.save') }}
                </button>
            </div>
        </form>
    </div>
</template>
