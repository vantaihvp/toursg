<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useToast } from '../../composables/useToast';
import settingsApi from '../../services/settingsApi';
import AppIcon from '../../components/AppIcon.vue';
import MetaBox from '../../components/cms/MetaBox.vue';

const toast = useToast();
const loading = ref(true);
const saving = ref(false);
const testing = ref(false);
const tab = ref('general');
const testTo = ref('');

const form = reactive({
    general: { site_name: '', tagline: '', contact_email: '', contact_phone: '', address: '', social: { whatsapp: '', instagram: '', tripadvisor: '', facebook: '' } },
    mail: { mailer: 'log', host: '', port: 587, username: '', password: '', encryption: 'tls', from_address: '', from_name: '', admin_address: '' },
    booking: { price_per_person: 185, currency: 'USD' },
});

onMounted(async () => {
    try {
        const data = await settingsApi.get();
        Object.assign(form.general, data.general, { social: { ...form.general.social, ...(data.general.social ?? {}) } });
        Object.assign(form.mail, data.mail);
        Object.assign(form.booking, data.booking);
        testTo.value = form.mail.admin_address;
    } catch {
        toast.error('Không tải được cài đặt.');
    } finally {
        loading.value = false;
    }
});

async function save() {
    saving.value = true;
    try {
        await settingsApi.update({ general: form.general, mail: form.mail, booking: form.booking });
        toast.success('Đã lưu cài đặt.');
    } catch (e) {
        if (e.response?.status === 422) toast.error(Object.values(e.response.data.errors ?? {})[0]?.[0] ?? 'Dữ liệu không hợp lệ.');
        else toast.error(e.response?.data?.message ?? 'Lưu thất bại.');
    } finally {
        saving.value = false;
    }
}

async function sendTest() {
    if (!testTo.value) return toast.error('Nhập địa chỉ email để thử.');
    testing.value = true;
    try {
        // Save mail settings first so the test uses the latest config.
        await settingsApi.update({ mail: form.mail });
        const res = await settingsApi.testEmail(testTo.value);
        toast.success(res.message);
    } catch (e) {
        toast.error(e.response?.data?.message ?? 'Gửi email thử thất bại.');
    } finally {
        testing.value = false;
    }
}

const tabs = [
    { id: 'general', label: 'Tổng quan', icon: 'settings' },
    { id: 'mail', label: 'Email (SMTP)', icon: 'mail' },
    { id: 'booking', label: 'Đặt tour', icon: 'tag' },
];
const input = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none';
</script>

<template>
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Cài đặt</h1>
                <p class="mt-1 text-sm text-slate-500">Cấu hình website, email và đặt tour.</p>
            </div>
            <button type="button" :disabled="saving || loading" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 disabled:opacity-60" @click="save">
                <span v-if="saving" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                <AppIcon v-else name="check" class="h-4 w-4" /> Lưu cài đặt
            </button>
        </div>

        <div v-if="loading" class="rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-400">Đang tải…</div>

        <template v-else>
            <!-- Tabs -->
            <div class="flex gap-1 rounded-xl border border-slate-200 bg-white p-1 shadow-sm">
                <button v-for="t in tabs" :key="t.id" type="button" class="flex flex-1 items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold transition" :class="tab === t.id ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-50'" @click="tab = t.id">
                    <AppIcon :name="t.icon" class="h-4 w-4" /> {{ t.label }}
                </button>
            </div>

            <!-- GENERAL -->
            <div v-show="tab === 'general'" class="space-y-5">
                <MetaBox title="Thông tin website">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">Tên website</label><input v-model="form.general.site_name" type="text" :class="input" /></div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">Slogan</label><input v-model="form.general.tagline" type="text" :class="input" /></div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">Email liên hệ</label><input v-model="form.general.contact_email" type="email" :class="input" /></div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">Điện thoại</label><input v-model="form.general.contact_phone" type="text" :class="input" /></div>
                        <div class="sm:col-span-2"><label class="mb-1 block text-sm font-medium text-slate-700">Địa chỉ</label><input v-model="form.general.address" type="text" :class="input" /></div>
                    </div>
                </MetaBox>
                <MetaBox title="Mạng xã hội">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">WhatsApp</label><input v-model="form.general.social.whatsapp" type="text" placeholder="https://wa.me/…" :class="input" /></div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">Instagram</label><input v-model="form.general.social.instagram" type="text" placeholder="https://instagram.com/…" :class="input" /></div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">Tripadvisor</label><input v-model="form.general.social.tripadvisor" type="text" :class="input" /></div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">Facebook</label><input v-model="form.general.social.facebook" type="text" :class="input" /></div>
                    </div>
                </MetaBox>
            </div>

            <!-- MAIL -->
            <div v-show="tab === 'mail'" class="space-y-5">
                <MetaBox title="Phương thức gửi email">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border-2 p-4 transition" :class="form.mail.mailer === 'log' ? 'border-indigo-500 bg-indigo-50/40' : 'border-slate-200'">
                            <input v-model="form.mail.mailer" type="radio" value="log" class="mt-1" />
                            <span><span class="block text-sm font-bold text-slate-800">Ghi log (mặc định)</span><span class="text-xs text-slate-500">Email ghi vào log, không gửi ra ngoài. Dùng khi phát triển.</span></span>
                        </label>
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border-2 p-4 transition" :class="form.mail.mailer === 'smtp' ? 'border-indigo-500 bg-indigo-50/40' : 'border-slate-200'">
                            <input v-model="form.mail.mailer" type="radio" value="smtp" class="mt-1" />
                            <span><span class="block text-sm font-bold text-slate-800">SMTP</span><span class="text-xs text-slate-500">Gửi email thật qua máy chủ SMTP.</span></span>
                        </label>
                    </div>
                </MetaBox>

                <MetaBox v-show="form.mail.mailer === 'smtp'" title="Máy chủ SMTP">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2"><label class="mb-1 block text-sm font-medium text-slate-700">Host</label><input v-model="form.mail.host" type="text" placeholder="smtp.mailtrap.io / smtp.gmail.com" :class="input" /></div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">Port</label><input v-model.number="form.mail.port" type="number" :class="input" /></div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Mã hoá</label>
                            <select v-model="form.mail.encryption" :class="input"><option value="tls">TLS</option><option value="ssl">SSL</option><option value="none">Không</option></select>
                        </div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">Username</label><input v-model="form.mail.username" type="text" :class="input" autocomplete="off" /></div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">Password</label><input v-model="form.mail.password" type="password" :class="input" autocomplete="new-password" /></div>
                    </div>
                </MetaBox>

                <MetaBox title="Người gửi & Thông báo">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">From — Email</label><input v-model="form.mail.from_address" type="email" :class="input" /></div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">From — Tên</label><input v-model="form.mail.from_name" type="text" :class="input" /></div>
                        <div class="sm:col-span-2"><label class="mb-1 block text-sm font-medium text-slate-700">Email nhận thông báo đơn mới</label><input v-model="form.mail.admin_address" type="email" :class="input" /></div>
                    </div>
                </MetaBox>

                <MetaBox title="Gửi email thử">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <div class="flex-1"><label class="mb-1 block text-sm font-medium text-slate-700">Gửi tới</label><input v-model="testTo" type="email" placeholder="ban@email.com" :class="input" /></div>
                        <button type="button" :disabled="testing" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:opacity-60" @click="sendTest">
                            <span v-if="testing" class="h-4 w-4 animate-spin rounded-full border-2 border-slate-300 border-t-slate-600"></span>
                            <AppIcon v-else name="mail" class="h-4 w-4" /> Gửi thử
                        </button>
                    </div>
                    <p class="mt-2 text-xs text-slate-400">Lưu ý: sẽ lưu cấu hình email hiện tại trước khi gửi.</p>
                </MetaBox>
            </div>

            <!-- BOOKING -->
            <div v-show="tab === 'booking'" class="space-y-5">
                <MetaBox title="Cấu hình đặt tour">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Giá mỗi khách / tour</label>
                            <input v-model.number="form.booking.price_per_person" type="number" min="0" :class="input" />
                            <p class="mt-1 text-xs text-slate-400">Áp dụng cho trang đặt tour public.</p>
                        </div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">Tiền tệ</label><input v-model="form.booking.currency" type="text" :class="input" /></div>
                    </div>
                    <div class="mt-4 rounded-lg bg-slate-50 p-4 text-xs text-slate-500">
                        Giảm giá theo nhóm: 2+ khách −10%, 3+ khách −25%, 5+ khách −50%.
                    </div>
                </MetaBox>
            </div>
        </template>
    </div>
</template>
