<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useToast } from '../../composables/useToast';
import { useI18n } from '../../i18n';
import settingsApi from '../../services/settingsApi';
import AppIcon from '../../components/AppIcon.vue';
import MetaBox from '../../components/cms/MetaBox.vue';

const toast = useToast();
const { t } = useI18n();
const loading = ref(true);
const saving = ref(false);
const testing = ref(false);
const clearingCache = ref(false);

async function clearCache() {
    clearingCache.value = true;
    try {
        const res = await settingsApi.clearCache();
        toast.success(res.message ?? t('settings.cacheCleared'));
    } catch (e) {
        toast.error(e.response?.data?.message ?? t('settings.cacheFailed'));
    } finally {
        clearingCache.value = false;
    }
}
const tab = ref('general');
const testTo = ref('');

const form = reactive({
    general: { site_name: '', tagline: '', contact_email: '', contact_phone: '', address: '', lazy_load: true, ga_id: '', social: { whatsapp: '', instagram: '', tripadvisor: '', facebook: '', youtube: '' } },
    mail: { mailer: 'log', host: '', port: 587, username: '', password: '', encryption: 'tls', from_address: '', from_name: '', admin_address: '' },
    booking: {
        price_per_person: 185, currency: 'USD', vnd_rate: 25000, tour_time: '', pickup: '',
        bank_name: '', bank_account_name: '', bank_account_number: '', bank_note: '',
    },
    seo: { title: '', description: '', keywords: '', image: '' },
    email: {
        confirm_subject: '', admin_subject: '', confirm_html: '', admin_html: '',
        status_emails: true,
        confirmed_subject: '', confirmed_html: '',
        completed_subject: '', completed_html: '',
        cancelled_subject: '', cancelled_html: '',
    },
    recaptcha: { enabled: false, site_key: '', secret_key: '', min_score: 0.5 },
});

// Email template live preview.
const preview = ref(null); // { html, subject, type }
const previewing = ref(false);
// Maps a preview type to the template field that holds its HTML.
const TPL_FIELD = {
    confirm: 'confirm_html', admin: 'admin_html',
    confirmed: 'confirmed_html', completed: 'completed_html', cancelled: 'cancelled_html',
};
async function openPreview(type) {
    previewing.value = true;
    try {
        const tpl = form.email[TPL_FIELD[type]] ?? '';
        const res = await settingsApi.emailPreview(type, tpl);
        preview.value = { ...res, type };
    } catch (e) {
        toast.error(e.response?.data?.message ?? t('settings.saveFailed'));
    } finally {
        previewing.value = false;
    }
}

// The three customer status-change templates rendered in a loop.
const statusTpls = computed(() => [
    { type: 'confirmed', title: t('settings.emConfirmedBox'), subject: 'confirmed_subject', html: 'confirmed_html' },
    { type: 'completed', title: t('settings.emCompletedBox'), subject: 'completed_subject', html: 'completed_html' },
    { type: 'cancelled', title: t('settings.emCancelledBox'), subject: 'cancelled_subject', html: 'cancelled_html' },
]);

const emailVars = '{{reference}} {{customer_name}} {{customer_email}} {{phone}} {{nationality}} {{tour_date}} {{tour_time}} {{adults}} {{children}} {{guests}} {{tours_list}} {{tour_names}} {{price_table}} {{guests_label}} {{subtotal}} {{discount}} {{discount_rate}} {{total}} {{total_vnd}} {{pay_option}} {{payment_method}} {{bank_details}} {{notes}} {{created_at}} {{app_name}} {{app_url}} {{logo_url}}';
function copyVar(v) {
    navigator.clipboard?.writeText(v);
    toast.success(v);
}

onMounted(async () => {
    try {
        const data = await settingsApi.get();
        Object.assign(form.general, data.general, { social: { ...form.general.social, ...(data.general.social ?? {}) } });
        Object.assign(form.mail, data.mail);
        Object.assign(form.booking, data.booking);
        if (data.seo) Object.assign(form.seo, data.seo);
        if (data.email) Object.assign(form.email, data.email);
        if (data.recaptcha) Object.assign(form.recaptcha, data.recaptcha);
        testTo.value = form.mail.admin_address;
    } catch {
        toast.error(t('settings.loadFailed'));
    } finally {
        loading.value = false;
    }
});

async function save() {
    saving.value = true;
    try {
        await settingsApi.update({ general: form.general, mail: form.mail, booking: form.booking, seo: form.seo, email: form.email, recaptcha: form.recaptcha });
        toast.success(t('settings.saved'));
    } catch (e) {
        if (e.response?.status === 422) toast.error(Object.values(e.response.data.errors ?? {})[0]?.[0] ?? t('settings.invalid'));
        else toast.error(e.response?.data?.message ?? t('settings.saveFailed'));
    } finally {
        saving.value = false;
    }
}

async function sendTest() {
    if (!testTo.value) return toast.error(t('settings.enterTestEmail'));
    testing.value = true;
    try {
        // Save mail settings first so the test uses the latest config.
        await settingsApi.update({ mail: form.mail });
        const res = await settingsApi.testEmail(testTo.value);
        toast.success(res.message);
    } catch (e) {
        toast.error(e.response?.data?.message ?? t('settings.testFailed'));
    } finally {
        testing.value = false;
    }
}

const tabs = computed(() => [
    { id: 'general', label: t('settings.tabGeneral'), icon: 'settings' },
    { id: 'seo', label: t('settings.tabSeo'), icon: 'chart' },
    { id: 'emailtpl', label: t('settings.tabEmailTpl'), icon: 'mail' },
    { id: 'antispam', label: t('settings.tabAntispam'), icon: 'warning' },
    { id: 'mail', label: t('settings.tabMail'), icon: 'mail' },
    { id: 'booking', label: t('settings.tabBooking'), icon: 'tag' },
]);
const input = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none';
</script>

<template>
    <div class="w-full space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ t('settings.title') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ t('settings.intro') }}</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" :disabled="clearingCache" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-60" @click="clearCache">
                    <span v-if="clearingCache" class="h-4 w-4 animate-spin rounded-full border-2 border-slate-300 border-t-slate-600"></span>
                    <AppIcon v-else name="trash" class="h-4 w-4" /> {{ clearingCache ? t('settings.clearingCache') : t('settings.clearCache') }}
                </button>
                <button type="button" :disabled="saving || loading" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 disabled:opacity-60" @click="save">
                    <span v-if="saving" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                    <AppIcon v-else name="check" class="h-4 w-4" /> {{ t('settings.save') }}
                </button>
            </div>
        </div>

        <div v-if="loading" class="rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-400">{{ t('settings.loading') }}</div>

        <template v-else>
            <!-- Tabs -->
            <div class="flex gap-1 rounded-xl border border-slate-200 bg-white p-1 shadow-sm">
                <button v-for="tb in tabs" :key="tb.id" type="button" class="flex flex-1 items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold transition" :class="tab === tb.id ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-50'" @click="tab = tb.id">
                    <AppIcon :name="tb.icon" class="h-4 w-4" /> {{ tb.label }}
                </button>
            </div>

            <!-- GENERAL -->
            <div v-show="tab === 'general'" class="space-y-5">
                <MetaBox :title="t('settings.siteInfo')">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.siteName') }}</label><input v-model="form.general.site_name" type="text" :class="input" /></div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.tagline') }}</label><input v-model="form.general.tagline" type="text" :class="input" /></div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.contactEmail') }}</label><input v-model="form.general.contact_email" type="email" :class="input" /></div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.phone') }}</label><input v-model="form.general.contact_phone" type="text" :class="input" /></div>
                        <div class="sm:col-span-2"><label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.address') }}</label><input v-model="form.general.address" type="text" :class="input" /></div>
                    </div>
                </MetaBox>
                <MetaBox :title="t('settings.performance')">
                    <label class="flex cursor-pointer items-start justify-between gap-4">
                        <span>
                            <span class="block text-sm font-medium text-slate-700">{{ t('settings.lazyLoad') }}</span>
                            <span class="mt-0.5 block text-xs text-slate-400">{{ t('settings.lazyLoadHint') }}</span>
                        </span>
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="form.general.lazy_load"
                            class="relative mt-0.5 inline-flex h-6 w-11 shrink-0 items-center rounded-full transition"
                            :class="form.general.lazy_load ? 'bg-indigo-600' : 'bg-slate-300'"
                            @click="form.general.lazy_load = !form.general.lazy_load"
                        >
                            <span class="inline-block h-4 w-4 transform rounded-full bg-white transition" :class="form.general.lazy_load ? 'translate-x-6' : 'translate-x-1'"></span>
                        </button>
                    </label>
                    <div class="mt-4 border-t border-slate-100 pt-4">
                        <label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.gaId') }}</label>
                        <input v-model="form.general.ga_id" type="text" placeholder="G-XXXXXXXXXX" :class="input" />
                        <p class="mt-1 text-xs text-slate-400">{{ t('settings.gaHint') }}</p>
                    </div>
                </MetaBox>

                <MetaBox :title="t('settings.social')">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">WhatsApp</label><input v-model="form.general.social.whatsapp" type="text" placeholder="https://wa.me/…" :class="input" /></div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">Instagram</label><input v-model="form.general.social.instagram" type="text" placeholder="https://instagram.com/…" :class="input" /></div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">Tripadvisor</label><input v-model="form.general.social.tripadvisor" type="text" :class="input" /></div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">Facebook</label><input v-model="form.general.social.facebook" type="text" :class="input" /></div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">YouTube</label><input v-model="form.general.social.youtube" type="text" placeholder="https://youtube.com/@…" :class="input" /></div>
                    </div>
                </MetaBox>
            </div>

            <!-- SEO -->
            <div v-show="tab === 'seo'" class="space-y-5">
                <MetaBox :title="t('settings.seoTitleBox')">
                    <div class="space-y-4">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.seoTitle') }}</label>
                            <input v-model="form.seo.title" type="text" maxlength="255" placeholder="The Retro Paths — Saigon Vintage Tours" :class="input" />
                            <p class="mt-1 text-xs" :class="form.seo.title.length > 60 ? 'text-rose-500' : 'text-slate-400'">{{ t('settings.seoTitleHint', { n: form.seo.title.length }) }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.seoDesc') }}</label>
                            <textarea v-model="form.seo.description" rows="3" maxlength="320" :placeholder="t('settings.seoDescPh')" :class="input"></textarea>
                            <p class="mt-1 text-xs" :class="form.seo.description.length > 160 ? 'text-rose-500' : 'text-slate-400'">{{ t('settings.seoDescHint', { n: form.seo.description.length }) }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.seoKeywords') }}</label>
                            <input v-model="form.seo.keywords" type="text" placeholder="saigon tours, vintage vespa, city heritage…" :class="input" />
                            <p class="mt-1 text-xs text-slate-400">{{ t('settings.seoKeywordsHint') }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.seoImage') }}</label>
                            <input v-model="form.seo.image" type="text" placeholder="/images/home/sl1.webp" :class="input" />
                            <p class="mt-1 text-xs text-slate-400">{{ t('settings.seoImageHint') }}</p>
                            <div v-if="form.seo.image" class="mt-3 overflow-hidden rounded-lg border border-slate-200">
                                <img :src="form.seo.image" alt="OG preview" class="max-h-40 w-full object-cover" />
                            </div>
                        </div>
                    </div>
                </MetaBox>
            </div>

            <!-- EMAIL TEMPLATES (HTML) -->
            <div v-show="tab === 'emailtpl'" class="space-y-5">
                <p class="rounded-lg bg-amber-50 p-3 text-xs text-amber-700">{{ t('settings.emNote') }}</p>

                <!-- Confirmation -->
                <MetaBox :title="t('settings.emailConfirmBox')">
                    <div class="space-y-3">
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.emSubject') }}</label><input v-model="form.email.confirm_subject" type="text" :class="input" /></div>
                        <div class="flex items-center justify-between">
                            <label class="text-sm font-medium text-slate-700">{{ t('settings.emHtml') }}</label>
                            <div class="flex gap-2">
                                <button type="button" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50" @click="form.email.confirm_html = ''">{{ t('settings.emReset') }}</button>
                                <button type="button" :disabled="previewing" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700 disabled:opacity-60" @click="openPreview('confirm')">
                                    <AppIcon name="search" class="h-3.5 w-3.5" /> {{ previewing ? t('settings.emPreviewing') : t('settings.emPreview') }}
                                </button>
                            </div>
                        </div>
                        <textarea v-model="form.email.confirm_html" rows="14" spellcheck="false" class="w-full rounded-lg border border-slate-300 bg-slate-900 px-3 py-2.5 font-mono text-xs text-slate-100 focus:border-indigo-500 focus:outline-none" :placeholder="t('settings.emHtml')"></textarea>
                    </div>
                </MetaBox>

                <!-- Admin -->
                <MetaBox :title="t('settings.emailAdminBox')">
                    <div class="space-y-3">
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.emSubject') }}</label><input v-model="form.email.admin_subject" type="text" :class="input" /></div>
                        <div class="flex items-center justify-between">
                            <label class="text-sm font-medium text-slate-700">{{ t('settings.emHtml') }}</label>
                            <div class="flex gap-2">
                                <button type="button" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50" @click="form.email.admin_html = ''">{{ t('settings.emReset') }}</button>
                                <button type="button" :disabled="previewing" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700 disabled:opacity-60" @click="openPreview('admin')">
                                    <AppIcon name="search" class="h-3.5 w-3.5" /> {{ previewing ? t('settings.emPreviewing') : t('settings.emPreview') }}
                                </button>
                            </div>
                        </div>
                        <textarea v-model="form.email.admin_html" rows="14" spellcheck="false" class="w-full rounded-lg border border-slate-300 bg-slate-900 px-3 py-2.5 font-mono text-xs text-slate-100 focus:border-indigo-500 focus:outline-none" :placeholder="t('settings.emHtml')"></textarea>
                    </div>
                </MetaBox>

                <!-- Status-change emails -->
                <MetaBox :title="t('settings.emStatusBox')">
                    <label class="flex cursor-pointer items-start justify-between gap-4">
                        <span>
                            <span class="block text-sm font-medium text-slate-700">{{ t('settings.emStatusEnable') }}</span>
                            <span class="mt-0.5 block text-xs text-slate-400">{{ t('settings.emStatusHint') }}</span>
                        </span>
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="form.email.status_emails"
                            class="relative mt-0.5 inline-flex h-6 w-11 shrink-0 items-center rounded-full transition"
                            :class="form.email.status_emails ? 'bg-indigo-600' : 'bg-slate-300'"
                            @click="form.email.status_emails = !form.email.status_emails"
                        >
                            <span class="inline-block h-4 w-4 transform rounded-full bg-white transition" :class="form.email.status_emails ? 'translate-x-6' : 'translate-x-1'"></span>
                        </button>
                    </label>
                </MetaBox>

                <!-- One editable template per status -->
                <MetaBox v-for="st in statusTpls" :key="st.type" :title="st.title">
                    <div class="space-y-3" :class="!form.email.status_emails && 'pointer-events-none opacity-50'">
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.emSubject') }}</label><input v-model="form.email[st.subject]" type="text" :class="input" /></div>
                        <div class="flex items-center justify-between">
                            <label class="text-sm font-medium text-slate-700">{{ t('settings.emHtml') }}</label>
                            <div class="flex gap-2">
                                <button type="button" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50" @click="form.email[st.html] = ''">{{ t('settings.emReset') }}</button>
                                <button type="button" :disabled="previewing" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700 disabled:opacity-60" @click="openPreview(st.type)">
                                    <AppIcon name="search" class="h-3.5 w-3.5" /> {{ previewing ? t('settings.emPreviewing') : t('settings.emPreview') }}
                                </button>
                            </div>
                        </div>
                        <textarea v-model="form.email[st.html]" rows="14" spellcheck="false" class="w-full rounded-lg border border-slate-300 bg-slate-900 px-3 py-2.5 font-mono text-xs text-slate-100 focus:border-indigo-500 focus:outline-none" :placeholder="t('settings.emHtml')"></textarea>
                    </div>
                </MetaBox>

                <!-- Placeholders -->
                <MetaBox :title="t('settings.emVars')">
                    <div class="flex flex-wrap gap-1.5">
                        <code v-for="v in emailVars.split(' ')" :key="v" class="cursor-pointer rounded bg-slate-100 px-2 py-1 text-xs text-indigo-700 hover:bg-indigo-50" @click="copyVar(v)">{{ v }}</code>
                    </div>
                </MetaBox>
            </div>

            <!-- Email preview modal -->
            <div v-if="preview" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4" @click.self="preview = null">
                <div class="flex h-[85vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-xl">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-900">{{ t('settings.emPreviewTitle') }}</p>
                            <p class="truncate text-xs text-slate-400">{{ preview.subject }}</p>
                        </div>
                        <button class="rounded-lg p-2 text-slate-400 hover:bg-slate-100" @click="preview = null"><AppIcon name="close" class="h-5 w-5" /></button>
                    </div>
                    <iframe :srcdoc="preview.html" class="flex-1 border-0 bg-white" sandbox=""></iframe>
                </div>
            </div>

            <!-- ANTI-SPAM (reCAPTCHA) -->
            <div v-show="tab === 'antispam'" class="space-y-5">
                <MetaBox :title="t('settings.antispamBox')">
                    <div class="space-y-4">
                        <label class="flex cursor-pointer items-start justify-between gap-4">
                            <span>
                                <span class="block text-sm font-medium text-slate-700">{{ t('settings.recaptchaEnabled') }}</span>
                                <span class="mt-0.5 block text-xs text-slate-400">{{ t('settings.recaptchaEnabledHint') }}</span>
                            </span>
                            <button
                                type="button"
                                role="switch"
                                :aria-checked="form.recaptcha.enabled"
                                class="relative mt-0.5 inline-flex h-6 w-11 shrink-0 items-center rounded-full transition"
                                :class="form.recaptcha.enabled ? 'bg-indigo-600' : 'bg-slate-300'"
                                @click="form.recaptcha.enabled = !form.recaptcha.enabled"
                            >
                                <span class="inline-block h-4 w-4 transform rounded-full bg-white transition" :class="form.recaptcha.enabled ? 'translate-x-6' : 'translate-x-1'"></span>
                            </button>
                        </label>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div><label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.siteKey') }}</label><input v-model="form.recaptcha.site_key" type="text" autocomplete="off" placeholder="6Lc…" :class="input" /></div>
                            <div><label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.secretKey') }}</label><input v-model="form.recaptcha.secret_key" type="password" autocomplete="new-password" placeholder="6Lc…" :class="input" /></div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.minScore') }}</label>
                                <input v-model.number="form.recaptcha.min_score" type="number" min="0" max="1" step="0.1" :class="input" />
                                <p class="mt-1 text-xs text-slate-400">{{ t('settings.minScoreHint') }}</p>
                            </div>
                        </div>

                        <p class="rounded-lg bg-slate-50 p-3 text-xs text-slate-500">
                            {{ t('settings.recaptchaHelp') }}
                            <a href="https://www.google.com/recaptcha/admin/create" target="_blank" rel="noopener" class="font-semibold text-indigo-600 hover:underline">google.com/recaptcha/admin ↗</a>
                        </p>
                    </div>
                </MetaBox>
            </div>

            <!-- MAIL -->
            <div v-show="tab === 'mail'" class="space-y-5">
                <MetaBox :title="t('settings.mailMethod')">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border-2 p-4 transition" :class="form.mail.mailer === 'log' ? 'border-indigo-500 bg-indigo-50/40' : 'border-slate-200'">
                            <input v-model="form.mail.mailer" type="radio" value="log" class="mt-1" />
                            <span><span class="block text-sm font-bold text-slate-800">{{ t('settings.mailLog') }}</span><span class="text-xs text-slate-500">{{ t('settings.mailLogHint') }}</span></span>
                        </label>
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border-2 p-4 transition" :class="form.mail.mailer === 'smtp' ? 'border-indigo-500 bg-indigo-50/40' : 'border-slate-200'">
                            <input v-model="form.mail.mailer" type="radio" value="smtp" class="mt-1" />
                            <span><span class="block text-sm font-bold text-slate-800">SMTP</span><span class="text-xs text-slate-500">{{ t('settings.mailSmtpHint') }}</span></span>
                        </label>
                    </div>
                </MetaBox>

                <MetaBox v-show="form.mail.mailer === 'smtp'" :title="t('settings.smtpServer')">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2"><label class="mb-1 block text-sm font-medium text-slate-700">Host</label><input v-model="form.mail.host" type="text" placeholder="smtp.mailtrap.io / smtp.gmail.com" :class="input" /></div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">Port</label><input v-model.number="form.mail.port" type="number" :class="input" /></div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.encryption') }}</label>
                            <select v-model="form.mail.encryption" :class="input"><option value="tls">TLS</option><option value="ssl">SSL</option><option value="none">{{ t('settings.encNone') }}</option></select>
                        </div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">Username</label><input v-model="form.mail.username" type="text" :class="input" autocomplete="off" /></div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">Password</label><input v-model="form.mail.password" type="password" :class="input" autocomplete="new-password" /></div>
                    </div>
                </MetaBox>

                <MetaBox :title="t('settings.senderNotif')">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.fromEmail') }}</label><input v-model="form.mail.from_address" type="email" :class="input" /></div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.fromName') }}</label><input v-model="form.mail.from_name" type="text" :class="input" /></div>
                        <div class="sm:col-span-2"><label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.adminEmail') }}</label><input v-model="form.mail.admin_address" type="email" :class="input" /></div>
                    </div>
                </MetaBox>

                <MetaBox :title="t('settings.sendTest')">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <div class="flex-1"><label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.sendTo') }}</label><input v-model="testTo" type="email" placeholder="ban@email.com" :class="input" /></div>
                        <button type="button" :disabled="testing" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:opacity-60" @click="sendTest">
                            <span v-if="testing" class="h-4 w-4 animate-spin rounded-full border-2 border-slate-300 border-t-slate-600"></span>
                            <AppIcon v-else name="mail" class="h-4 w-4" /> {{ t('settings.sendTestBtn') }}
                        </button>
                    </div>
                    <p class="mt-2 text-xs text-slate-400">{{ t('settings.testNote') }}</p>
                </MetaBox>
            </div>

            <!-- BOOKING -->
            <div v-show="tab === 'booking'" class="space-y-5">
                <MetaBox :title="t('settings.bookingConfig')">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.vndRate') }}</label>
                            <input v-model.number="form.booking.vnd_rate" type="number" min="0" step="100" placeholder="25000" :class="input" />
                            <p class="mt-1 text-xs text-slate-400">{{ t('settings.vndRateHint') }}</p>
                        </div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.tourTime') }}</label><input v-model="form.booking.tour_time" type="text" placeholder="6:30 PM – 10:00 PM" :class="input" /></div>
                        <div><label class="mb-1 block text-sm font-medium text-slate-700">{{ t('settings.pickup') }}</label><input v-model="form.booking.pickup" type="text" placeholder="District 1" :class="input" /></div>
                    </div>
                </MetaBox>
            </div>
        </template>
    </div>
</template>
