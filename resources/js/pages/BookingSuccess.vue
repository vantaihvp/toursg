<script setup>
import { onMounted, ref } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import bookingApi from '../services/bookingApi';
import settingsApi from '../services/settingsApi';
import { takeBooking } from '../stores/bookingHandoff';

const props = defineProps({ reference: { type: String, default: '' } });
const route = useRoute();

const confirmation = ref(null);
const loading = ref(true);
const notFound = ref(false);

const siteInfo = ref({ site_name: 'The Retro Paths', contact_email: '', contact_phone: '' });
const bank = ref({ name: '', account_name: '', account_number: '', note: '' });
// Decorative illustration for the thank-you block (hidden gracefully if absent).
const illustrationOk = ref(true);

async function load() {
    const reference = props.reference || route.params.reference;
    if (!reference) { loading.value = false; notFound.value = true; return; }
    loading.value = true;
    notFound.value = false;

    const handed = takeBooking(reference);
    try {
        confirmation.value = handed || (await bookingApi.getByReference(reference));
    } catch (e) {
        if (e.response?.status === 404) notFound.value = true;
    } finally {
        loading.value = false;
    }

    try {
        const s = await settingsApi.publicSettings();
        siteInfo.value = {
            site_name: s.site_name || siteInfo.value.site_name,
            contact_email: s.contact_email || '',
            contact_phone: s.contact_phone || '',
        };
        if (s.booking?.bank) bank.value = { ...bank.value, ...s.booking.bank };
    } catch {
        // Postcard still renders without company info.
    }
}

onMounted(load);

// ---- Formatters / labels ----
const usd = (n) => 'USD ' + Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const fmtDate = (d) => (d ? d.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' }) : '—');
const fmtIso = (s) => (s ? fmtDate(new Date(s + 'T00:00:00')) : '—');

const confLineGuests = (tr) => {
    const parts = [`${tr.adults} Adult${tr.adults !== 1 ? 's' : ''}`];
    if (tr.children) parts.push(`${tr.children} Child${tr.children !== 1 ? 'ren' : ''}`);
    if (tr.infants) parts.push(`${tr.infants} Infant${tr.infants !== 1 ? 's' : ''}`);
    return parts.join(', ');
};

const payOptionLabel = (o) =>
    o === 'full' ? 'Full prepay online' : 'Deposit online + cash balance on tour day';
const paymentLabel = (m) =>
    m === 'wise' ? 'International Bank Transfer (Wise)' : 'PayPal / Card (5% fee)';
const paymentStatus = (b) => {
    if (!b) return { label: '—', cls: 'text-ink/60' };
    if (b.status === 'confirmed') return { label: 'Confirmed', cls: 'text-teal-ink' };
    if (b.status === 'completed') return { label: 'Completed', cls: 'text-teal-ink' };
    if (b.status === 'cancelled') return { label: 'Cancelled', cls: 'text-rust' };
    return { label: 'Awaiting payment', cls: 'text-amber-700' };
};

const hasBank = () => !!(bank.value.account_number || bank.value.name);
function printConfirmation() {
    window.print();
}
</script>

<template>
    <div class="min-h-screen bg-cream px-3 py-6 sm:px-4 sm:py-10">
        <!-- loading -->
        <section v-if="loading" class="py-24 text-center">
            <div class="mx-auto h-8 w-8 animate-spin rounded-full border-4 border-line border-t-rust"></div>
            <p class="mt-3 text-sm text-ink/50">Loading your booking…</p>
        </section>

        <!-- not found -->
        <section v-else-if="notFound || !confirmation" class="py-24 text-center">
            <i class="ti ti-compass text-5xl text-teal/60"></i>
            <h1 class="mt-3 font-display text-2xl font-bold text-teal-ink">Booking not found</h1>
            <p class="mt-1 text-sm text-ink/60">We couldn't find a booking with that reference.</p>
            <RouterLink to="/booking" class="mt-5 inline-block rounded-md bg-rust px-5 py-2.5 text-sm font-bold text-cream-soft transition hover:bg-rust-soft">Make a booking</RouterLink>
        </section>

        <!-- SUCCESS — VINTAGE POSTCARD -->
        <template v-else>
            <div id="ticket" class="postcard mx-auto max-w-4xl">
                <!-- Header — logo on top, greeting centered -->
                <header class="border-b-2 border-dashed border-line/80 px-6 py-6 text-center sm:px-10">
                    <RouterLink to="/" title="Back to home" class="inline-block transition hover:opacity-80">
                        <img src="/images/home/logo.webp" alt="The Retro Paths" class="mx-auto h-16 w-auto sm:h-20" />
                    </RouterLink>
                    <p class="mt-3 font-script text-2xl text-teal sm:text-3xl">Thank you for booking with</p>
                    <h1 class="font-display text-3xl font-black uppercase leading-none tracking-wide text-rust sm:text-4xl">{{ siteInfo.site_name }}!</h1>
                    <p class="mx-auto mt-1.5 max-w-xl text-sm text-ink/70">We're excited to have you on this timeless journey through the heart of Saigon.</p>
                </header>

                <!-- Reference banner -->
                <div class="flex flex-wrap items-center justify-center gap-x-6 gap-y-1 bg-teal/10 px-6 py-3 text-center">
                    <p class="text-sm text-ink/70">Booking reference
                        <span class="ml-1 font-display text-lg font-black tracking-widest text-rust">{{ confirmation.reference }}</span>
                    </p>
                    <span class="hidden text-line sm:inline">•</span>
                    <p class="text-xs text-ink/60">Received {{ confirmation.created_label }}</p>
                </div>

                <!-- Sections: row1 (1 | 4) · row2 (2 full-width) · row3 (3 | thank-you) -->
                <div class="grid gap-5 px-6 py-7 sm:px-10 md:grid-cols-2">
                    <!-- 1. Guest information -->
                    <section class="rp-card">
                        <h2 class="section-title"><span class="num">1</span> Guest Information</h2>
                        <dl class="mt-3 space-y-2.5 text-sm">
                            <div class="info-row"><dt><i class="ti ti-user ico"></i> Full Name</dt><dd>{{ [confirmation.title, confirmation.customer_name].filter(Boolean).join(' ') }}</dd></div>
                            <div class="info-row"><dt><i class="ti ti-mail ico"></i> Email</dt><dd class="break-all">{{ confirmation.customer_email }}</dd></div>
                            <div class="info-row"><dt><i class="ti ti-phone ico"></i> Phone</dt><dd>{{ confirmation.phone }}</dd></div>
                            <div v-if="confirmation.nationality" class="info-row"><dt><i class="ti ti-world ico"></i> Nationality</dt><dd>{{ confirmation.nationality }}</dd></div>
                            <div v-if="confirmation.hotel" class="info-row items-start"><dt><i class="ti ti-building ico"></i> Hotel</dt><dd>{{ confirmation.hotel }}</dd></div>
                        </dl>
                    </section>

                    <!-- 4. Payment method -->
                    <section class="rp-card">
                        <h2 class="section-title"><span class="num">2</span> Payment Method</h2>
                        <dl class="mt-3 space-y-2.5 text-sm">
                            <div v-if="confirmation.pay_option" class="info-row items-start"><dt><i class="ti ti-coin ico"></i> How to Pay</dt><dd>{{ payOptionLabel(confirmation.pay_option) }}</dd></div>
                            <div class="info-row"><dt><i class="ti ti-credit-card ico"></i> Method</dt><dd>{{ paymentLabel(confirmation.payment_method) }}</dd></div>
                            <div class="info-row"><dt><i class="ti ti-circle-check ico"></i> Status</dt><dd :class="paymentStatus(confirmation).cls" class="font-semibold">{{ paymentStatus(confirmation).label }}</dd></div>
                            <div class="info-row"><dt><i class="ti ti-receipt ico"></i> Reference</dt><dd class="font-mono">{{ confirmation.reference }}</dd></div>
                            <div class="info-row"><dt><i class="ti ti-calendar-event ico"></i> Booked On</dt><dd>{{ confirmation.created_label }}</dd></div>
                        </dl>
                        <div v-if="confirmation.payment_method === 'bank' && hasBank()" class="mt-3 rounded-xl border border-line bg-cream-soft p-3 text-xs">
                            <p class="mb-1.5 font-bold uppercase tracking-widest text-teal-ink"><i class="ti ti-building-bank"></i> Transfer to</p>
                            <p v-if="bank.name"><span class="text-ink/60">Bank:</span> <b>{{ bank.name }}</b></p>
                            <p v-if="bank.account_number"><span class="text-ink/60">Account:</span> <b class="font-mono text-rust">{{ bank.account_number }}</b></p>
                            <p v-if="bank.account_name"><span class="text-ink/60">Holder:</span> <b>{{ bank.account_name }}</b></p>
                        </div>
                    </section>

                    <!-- 2. Booking details — full width, one column per tour -->
                    <section class="rp-card md:col-span-2">
                        <h2 class="section-title"><span class="num">3</span> Booking Details</h2>
                        <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <div v-for="(tr, i) in confirmation.tours" :key="i" class="overflow-hidden rounded-xl border border-line/60 bg-white/50">
                                <div class="aspect-4/3 bg-cream-soft">
                                    <img v-if="tr.image_url" :src="tr.image_url" :alt="tr.name" class="h-full w-full object-cover" />
                                    <div v-else class="flex h-full w-full items-center justify-center text-teal/40"><i class="ti ti-photo text-3xl"></i></div>
                                </div>
                                <div class="p-3">
                                    <p class="font-display text-lg font-bold text-ink">{{ tr.name }}</p>
                                    <p v-if="tr.date" class="text-sm text-ink/70">{{ fmtIso(tr.date) }}</p>
                                    <p v-if="tr.tour_time" class="mt-0.5 flex items-center gap-1.5 text-xs text-ink/60"><i class="ti ti-clock text-teal"></i> {{ tr.tour_time }}</p>
                                    <p v-if="tr.backup_date" class="flex items-center gap-1.5 text-xs text-ink/50"><i class="ti ti-flag text-teal"></i> Backup: {{ fmtIso(tr.backup_date) }}</p>
                                    <p v-if="tr.adults != null" class="flex items-center gap-1.5 text-xs text-ink/60"><i class="ti ti-users text-teal"></i> {{ confLineGuests(tr) }}</p>
                                    <p v-for="a in tr.add_ons || []" :key="a.name" class="text-xs font-semibold text-rust">+ {{ a.name }} ({{ usd(a.price) }})</p>
                                </div>
                            </div>
                        </div>
                        <dl class="mt-4 grid gap-2.5 border-t border-dashed border-line pt-3 text-sm sm:grid-cols-2">
                            <div class="info-row"><dt><i class="ti ti-users ico"></i> Guests</dt>
                                <dd>{{ confirmation.adults }} Adult{{ confirmation.adults !== 1 ? 's' : '' }}<span v-if="confirmation.children">, {{ confirmation.children }} {{ confirmation.children !== 1 ? 'Children' : 'Child' }}</span><span v-if="confirmation.infants">, {{ confirmation.infants }} Infant{{ confirmation.infants !== 1 ? 's' : '' }} (free)</span></dd>
                            </div>
                            <div class="info-row items-start"><dt><i class="ti ti-pencil ico"></i> Special Request</dt><dd>{{ confirmation.notes || 'None' }}</dd></div>
                        </dl>
                    </section>

                    <!-- 3. Price summary -->
                    <section class="rp-card">
                        <h2 class="section-title"><span class="num">4</span> Price Summary</h2>
                        <dl class="mt-3 space-y-2 text-sm">
                            <div class="price-row"><dt>Tour Price ({{ confirmation.guests }} guests)</dt><dd>{{ usd(confirmation.original_subtotal) }}</dd></div>
                            <div v-if="confirmation.tour_promo > 0" class="price-row"><dt class="text-teal-ink">Tour promo</dt><dd class="text-teal-ink">− {{ usd(confirmation.tour_promo) }}</dd></div>
                            <div v-if="confirmation.discount > 0" class="price-row"><dt class="text-teal-ink">Group discount</dt><dd class="text-teal-ink">− {{ usd(confirmation.discount) }}</dd></div>
                            <div v-if="confirmation.add_ons_total > 0" class="price-row"><dt>Add-ons</dt><dd>+ {{ usd(confirmation.add_ons_total) }}</dd></div>
                            <div class="mt-2 flex items-end justify-between border-t-2 border-dashed border-line pt-3">
                                <span class="font-display text-sm font-bold uppercase tracking-wide text-teal-ink">Total Amount</span>
                                <span class="text-right">
                                    <span class="block font-display text-2xl font-black text-rust">{{ confirmation.total_formatted }}</span>
                                    <span v-if="confirmation.total_vnd_formatted" class="block text-xs font-bold text-teal-ink">≈ {{ confirmation.total_vnd_formatted }}</span>
                                </span>
                            </div>
                        </dl>
                    </section>

                    <!-- Thank-you / illustration block -->
                    <section class="rp-card overflow-hidden text-center">
                            <img
                                v-show="illustrationOk"
                                src="/images/tours/decor/retro-saigon.webp"
                                alt=""
                                class="mx-auto -mt-2 mb-1 h-auto w-full max-w-md"
                                @error="illustrationOk = false"
                            />
                            <p class="font-script text-xl text-teal sm:text-2xl">We can't wait to show you</p>
                            <p class="font-display text-2xl font-black uppercase tracking-wide text-teal-ink sm:text-3xl">The Retro Way of Saigon!</p>
                            <div class="mx-auto my-3 flex max-w-[16rem] items-center gap-3 text-mustard">
                                <span class="h-px flex-1 bg-line"></span>
                                <i class="ti ti-star-filled text-sm"></i>
                                <span class="h-px flex-1 bg-line"></span>
                            </div>
                            <p class="mx-auto max-w-md text-sm text-ink/70">
                                We will try to reply and confirm your booking soonest. It can take up to 24 hours as we are
                                sometimes busy on the street with other guests. Should you need an instant confirmation,
                                please feel free to reach us at
                            </p>
                            <div class="mt-4 flex flex-wrap items-center justify-center gap-x-6 gap-y-1.5 text-sm font-medium text-ink/80">
                                <a v-if="siteInfo.contact_phone" :href="`tel:${siteInfo.contact_phone}`" class="flex items-center gap-2 hover:text-rust"><i class="ti ti-phone text-rust"></i> {{ siteInfo.contact_phone }}</a>
                                <a v-if="siteInfo.contact_email" :href="`mailto:${siteInfo.contact_email}`" class="flex items-center gap-2 hover:text-rust"><i class="ti ti-mail text-rust"></i> {{ siteInfo.contact_email }}</a>
                            </div>
                        </section>
                </div>
            </div>

            <!-- Actions -->
            <div class="no-print mx-auto mt-6 flex max-w-4xl flex-wrap justify-center gap-3">
                <button type="button" class="flex items-center gap-2 rounded-md border-2 border-ink/20 px-5 py-2.5 text-sm font-bold text-ink transition hover:border-ink/40 hover:bg-cream-soft" @click="printConfirmation"><i class="ti ti-printer"></i> Print / Save PDF</button>
                <RouterLink to="/tours" class="flex items-center gap-2 rounded-md border-2 border-teal px-5 py-2.5 text-sm font-bold text-teal-ink transition hover:bg-teal hover:text-cream-soft"><i class="ti ti-compass"></i> Explore more tours</RouterLink>
                <RouterLink to="/" class="flex items-center gap-2 rounded-md bg-rust px-5 py-2.5 text-sm font-bold text-cream-soft transition hover:bg-rust-soft"><i class="ti ti-home"></i> Back to home</RouterLink>
            </div>
        </template>
    </div>
</template>

<style scoped>
/* ===== Vintage postcard (booking success) ===== */
.postcard {
    position: relative;
    background:
        radial-gradient(circle at 12% 8%, rgba(231, 173, 60, 0.1), transparent 42%),
        radial-gradient(circle at 88% 92%, rgba(58, 139, 129, 0.1), transparent 42%),
        var(--color-cream);
    border: 1px solid var(--color-line);
    border-radius: 20px;
    box-shadow:
        0 1px 0 2px #fbf5e6 inset,
        0 18px 45px -20px rgba(71, 57, 42, 0.45);
    overflow: hidden;
}
.postcard::before {
    content: "";
    position: absolute;
    inset: 8px;
    border: 1px solid rgba(226, 210, 171, 0.9);
    border-radius: 14px;
    pointer-events: none;
    z-index: 0;
}
.postcard > * {
    position: relative;
    z-index: 1;
}
/* section card */
.rp-card {
    border: 1px solid rgba(226, 210, 171, 0.75);
    border-radius: 16px;
    background: rgba(255, 255, 255, 0.35);
    padding: 18px 20px;
}
@media (min-width: 640px) {
    .rp-card {
        padding: 22px 24px;
    }
}
.stamp-corner {
    position: absolute;
    top: 14px;
    right: 16px;
    width: 74px;
    height: 74px;
    border: 2px dashed rgba(58, 139, 129, 0.55);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    transform: rotate(-8deg);
    z-index: 2;
}
.stamp-ink {
    font-family: var(--font-display, inherit);
    font-size: 9px;
    line-height: 1.25;
    font-weight: 800;
    letter-spacing: 1px;
    text-align: center;
    color: rgba(30, 91, 83, 0.75);
    text-transform: uppercase;
}
@media (max-width: 640px) {
    .stamp-corner {
        display: none;
    }
}
.section-title {
    display: flex;
    align-items: center;
    gap: 10px;
    font-family: var(--font-display, inherit);
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    font-size: 1rem;
    color: var(--color-teal-ink);
    padding-bottom: 8px;
    border-bottom: 2px solid rgba(226, 210, 171, 0.7);
}
.section-title .num {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 26px;
    height: 26px;
    border-radius: 7px;
    background: var(--color-teal);
    color: #fff;
    font-size: 0.85rem;
    font-weight: 800;
    box-shadow: 0 2px 0 rgba(30, 91, 83, 0.4);
}
.section-title .num-rust {
    background: var(--color-rust);
    box-shadow: 0 2px 0 rgba(140, 50, 24, 0.4);
}
.info-row {
    display: flex;
    justify-content: space-between;
    gap: 14px;
    align-items: center;
}
.info-row dt {
    display: flex;
    align-items: center;
    gap: 7px;
    color: rgba(71, 57, 42, 0.6);
    white-space: nowrap;
}
.info-row dd {
    text-align: right;
    font-weight: 600;
    color: var(--color-ink);
}
.info-row .ico {
    font-size: 1.05rem;
    color: var(--color-teal);
}
.price-row {
    display: flex;
    justify-content: space-between;
    gap: 14px;
}
.price-row dt {
    color: rgba(71, 57, 42, 0.7);
}
.price-row dd {
    font-weight: 600;
    color: var(--color-ink);
    white-space: nowrap;
}
@media print {
    :global(body) {
        background: #fff;
    }
    .no-print {
        display: none !important;
    }
    .postcard {
        box-shadow: none;
        border-color: #d8c9a3;
        max-width: 100%;
    }
    .stamp-corner {
        opacity: 0.7;
    }
}
</style>
