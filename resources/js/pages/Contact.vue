<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useToast } from '../composables/useToast';
import contactApi from '../services/contactApi';
import settingsApi from '../services/settingsApi';
import SocialLinks from '../components/SocialLinks.vue';

const toast = useToast();
const submitting = ref(false);
const sent = ref(false);

// Contact details + social from the CMS (Settings → General).
const info = ref({ contact_email: '', contact_phone: '', address: '', social: {} });

// Google reCAPTCHA v3 (anti-spam), configured in the CMS.
const recaptcha = ref({ enabled: false, site_key: '' });
function loadRecaptcha(siteKey) {
    if (document.getElementById('recaptcha-v3')) return;
    const s = document.createElement('script');
    s.id = 'recaptcha-v3';
    s.src = `https://www.google.com/recaptcha/api.js?render=${siteKey}`;
    s.async = true;
    document.head.appendChild(s);
}
async function recaptchaToken() {
    if (!recaptcha.value.enabled || !recaptcha.value.site_key || !window.grecaptcha) return '';
    try {
        await new Promise((resolve) => window.grecaptcha.ready(resolve));
        return await window.grecaptcha.execute(recaptcha.value.site_key, { action: 'contact' });
    } catch {
        return '';
    }
}

const form = reactive({ name: '', email: '', phone: '', subject: '', message: '' });

onMounted(async () => {
    try {
        const s = await settingsApi.publicSettings();
        info.value = {
            contact_email: s.contact_email ?? '',
            contact_phone: s.contact_phone ?? '',
            address: s.address ?? '',
            social: s.social ?? {},
        };
        if (s.recaptcha?.enabled && s.recaptcha.site_key) {
            recaptcha.value = { enabled: true, site_key: s.recaptcha.site_key };
            loadRecaptcha(s.recaptcha.site_key);
        }
    } catch {
        // Form still works without settings loaded.
    }
});

async function submit() {
    if (!form.name.trim()) return toast.error('Please enter your name.');
    if (!form.email.trim()) return toast.error('Please enter your email.');
    if (!form.message.trim()) return toast.error('Please enter your message.');

    submitting.value = true;
    try {
        const token = await recaptchaToken();
        await contactApi.send({
            name: form.name,
            email: form.email,
            phone: form.phone || null,
            subject: form.subject || null,
            message: form.message,
            recaptcha_token: token,
        });
        sent.value = true;
        toast.success('Thank you! Your message has been sent.');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (e) {
        if (e.response?.status === 422) {
            const first = Object.values(e.response.data.errors ?? {})[0]?.[0];
            toast.error(first ?? e.response.data.message ?? 'Please check your information.');
        } else {
            toast.error('Could not send your message. Please try again.');
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <div class="px-2 py-8 sm:px-4">
        <div class="mx-auto max-w-5xl">
            <!-- Heading -->
            <div class="text-center">
                <p class="font-script text-3xl text-rust">Say hello</p>
                <h1 class="mt-1 font-display text-3xl font-black uppercase tracking-wide text-teal-ink sm:text-4xl">Get in touch</h1>
                <p class="mx-auto mt-2 max-w-xl text-sm text-ink/70">
                    Questions about a tour, a private group, or anything else? Send us a message and we'll reply within 24 hours.
                </p>
            </div>

            <div class="mt-8 grid gap-6 lg:grid-cols-5">
                <!-- Contact info card -->
                <aside class="lg:col-span-2">
                    <div class="rounded-2xl border border-line bg-cream-soft/80 p-6 shadow-sm">
                        <h2 class="font-display text-lg font-bold uppercase tracking-wide text-teal-ink">Contact details</h2>
                        <ul class="mt-4 space-y-4 text-sm">
                            <li v-if="info.address" class="flex gap-3">
                                <span class="text-xl">📍</span>
                                <div><p class="font-semibold text-ink">Address</p><p class="text-ink/70">{{ info.address }}</p></div>
                            </li>
                            <li v-if="info.contact_phone" class="flex gap-3">
                                <span class="text-xl">📞</span>
                                <div>
                                    <p class="font-semibold text-ink">Phone / WhatsApp</p>
                                    <a :href="`tel:${info.contact_phone}`" class="text-ink/70 hover:text-rust">{{ info.contact_phone }}</a>
                                </div>
                            </li>
                            <li v-if="info.contact_email" class="flex gap-3">
                                <span class="text-xl">✉️</span>
                                <div>
                                    <p class="font-semibold text-ink">Email</p>
                                    <a :href="`mailto:${info.contact_email}`" class="text-ink/70 hover:text-rust">{{ info.contact_email }}</a>
                                </div>
                            </li>
                        </ul>

                        <div class="mt-6 border-t border-line pt-5">
                            <p class="mb-3 text-xs font-bold uppercase tracking-widest text-teal-ink">Follow us</p>
                            <div class="flex gap-2">
                                <SocialLinks :social="info.social" size="md" />
                            </div>
                        </div>

                        <div class="mt-6 rounded-xl bg-mustard/15 px-4 py-3 text-sm text-ink/80">
                            <span class="text-mustard">★</span> Ready to book? <RouterLink to="/booking" class="font-bold text-rust hover:underline">Reserve your tour →</RouterLink>
                        </div>
                    </div>
                </aside>

                <!-- Form / success -->
                <div class="lg:col-span-3">
                    <div v-if="sent" class="flex h-full flex-col items-center justify-center rounded-2xl border border-line bg-cream-soft p-10 text-center shadow-sm">
                        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-teal text-3xl text-cream-soft">✓</div>
                        <h2 class="mt-4 font-script text-4xl text-teal-ink">Thank you!</h2>
                        <p class="mt-2 text-sm text-ink/70">Your message has been sent. We'll get back to you shortly.</p>
                        <button type="button" class="mt-6 rounded-md border-2 border-teal px-5 py-2.5 text-sm font-bold text-teal-ink transition hover:bg-teal hover:text-cream-soft" @click="sent = false; Object.assign(form, { name: '', email: '', phone: '', subject: '', message: '' })">
                            Send another message
                        </button>
                    </div>

                    <form v-else class="rounded-2xl border border-line bg-cream-soft/80 p-6 shadow-sm" @submit.prevent="submit">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-ink">Your Name <span class="text-rust">*</span></label>
                                <input v-model="form.name" type="text" placeholder="Enter your name" class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm placeholder:text-ink/40 focus:border-teal focus:outline-none" />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-ink">Email <span class="text-rust">*</span></label>
                                <input v-model="form.email" type="email" placeholder="Enter your email" class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm placeholder:text-ink/40 focus:border-teal focus:outline-none" />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-ink">Phone <span class="text-xs text-ink/50">(Optional)</span></label>
                                <input v-model="form.phone" type="tel" placeholder="Enter your phone number" class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm placeholder:text-ink/40 focus:border-teal focus:outline-none" />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-ink">Subject <span class="text-xs text-ink/50">(Optional)</span></label>
                                <input v-model="form.subject" type="text" placeholder="What's this about?" class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm placeholder:text-ink/40 focus:border-teal focus:outline-none" />
                            </div>
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-sm font-medium text-ink">Message <span class="text-rust">*</span></label>
                                <textarea v-model="form.message" rows="5" placeholder="Tell us how we can help…" class="w-full rounded-lg border border-line bg-white px-3 py-2.5 text-sm placeholder:text-ink/40 focus:border-teal focus:outline-none"></textarea>
                            </div>
                        </div>

                        <button type="submit" :disabled="submitting" class="mt-5 flex w-full items-center justify-center gap-2 rounded-lg bg-rust py-3.5 font-display text-base font-bold tracking-wide text-cream-soft shadow-md transition hover:bg-rust-soft disabled:opacity-70">
                            <span v-if="submitting" class="h-5 w-5 animate-spin rounded-full border-2 border-cream-soft/40 border-t-cream-soft"></span>
                            {{ submitting ? 'SENDING…' : 'SEND MESSAGE' }} <span v-if="!submitting">→</span>
                        </button>
                        <p v-if="recaptcha.enabled" class="mt-3 text-center text-[11px] text-ink/40">Protected by reCAPTCHA.</p>
                    </form>
                </div>
            </div>
        </div>
    </div>
</template>
