<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { RouterLink, RouterView, useRoute } from 'vue-router';
import BrandBadge from '../components/BrandBadge.vue';
import SocialLinks from '../components/SocialLinks.vue';
import ToastHost from '../components/ToastHost.vue';
import settingsApi from '../services/settingsApi';
import contactApi from '../services/contactApi';
import tourApi from '../services/tourApi';
import { useToast } from '../composables/useToast';
import { setLazyImages } from '../siteConfig';

const mobileOpen = ref(false);
const toast = useToast();

// Sticky/compact header on scroll — only on PHONE-SIZED screens in PORTRAIT.
// Desktop, tablets and landscape keep the original header (scrolls away normally).
const mobileMode = ref(false); // phone width + portrait orientation
const scrolled = ref(false);
const updateScrolled = () => {
    mobileMode.value =
        window.innerWidth < 1024 && window.matchMedia('(orientation: portrait)').matches;
    scrolled.value = mobileMode.value && window.scrollY > 8;
};
onMounted(() => {
    updateScrolled();
    window.addEventListener('scroll', updateScrolled, { passive: true });
    window.addEventListener('resize', updateScrolled);
    window.addEventListener('orientationchange', updateScrolled);
});
onBeforeUnmount(() => {
    window.removeEventListener('scroll', updateScrolled);
    window.removeEventListener('resize', updateScrolled);
    window.removeEventListener('orientationchange', updateScrolled);
});

// Simple footer contact form → POST /api/contacts.
const contact = reactive({ name: '', email: '', phone: '', subject: '', message: '' });
const sending = ref(false);
const fieldClass =
    'w-full rounded-lg border border-line bg-cream-soft/70 px-3 py-1.5 text-sm placeholder:text-ink/40 focus:border-teal focus:bg-white focus:outline-none';
async function sendContact() {
    if (!contact.name.trim() || !contact.email.trim() || !contact.message.trim()) {
        return toast.error('Please fill in your name, email and message.');
    }
    sending.value = true;
    try {
        await contactApi.send({
            name: contact.name,
            email: contact.email,
            phone: contact.phone || null,
            subject: contact.subject || null,
            message: contact.message,
        });
        toast.success('Thanks! Your message has been sent.');
        contact.name = contact.email = contact.phone = contact.subject = contact.message = '';
    } catch (e) {
        const first = Object.values(e.response?.data?.errors ?? {})[0]?.[0];
        toast.error(first ?? 'Could not send your message. Please try again.');
    } finally {
        sending.value = false;
    }
}

// Social links configured in the CMS (Settings → General → Social).
const social = ref({ whatsapp: '', instagram: '', tripadvisor: '', facebook: '', youtube: '' });
// Hotline for the floating call button (CMS: Settings → General → phone).
const contactPhone = ref('');
// Tours for the main-menu dropdown; the footer shows the first few of the same list.
const menuTours = ref([]);
const footerTours = computed(() => menuTours.value.slice(0, 5));

// TOURS submenu state (desktop dropdown / mobile accordion).
const toursOpen = ref(false);
const mobileToursOpen = ref(false);
// Hover only applies to a real mouse; touch and keyboard use the chevron button.
const hoverTours = (e, open) => {
    if (e.pointerType === 'mouse') toursOpen.value = open;
};
const onToursFocusOut = (e) => {
    if (!e.currentTarget.contains(e.relatedTarget)) toursOpen.value = false;
};

onMounted(async () => {
    try {
        const data = await settingsApi.publicSettings();
        social.value = { ...social.value, ...(data.social ?? {}) };
        contactPhone.value = data.contact_phone ?? '';
        setLazyImages(data.lazy_load); // CMS toggle for image lazy-loading
    } catch {
        // Storefront still works without social links.
    }
    try {
        const res = await tourApi.list({ per_page: 60 });
        menuTours.value = res.data ?? [];
    } catch {
        // Menu and footer still render without the tour list.
    }
});

const nav = [
    { label: 'HOME', to: { name: 'home' } },
    { label: 'TOURS', to: { path: '/', hash: '#popular' }, anchor: true, tours: true },
    { label: 'GALLERY', to: { name: 'gallery' } },
    { label: 'ABOUT US', to: { name: 'about' } },
    { label: 'BLOG', to: { name: 'blog' } },
    { label: 'CONTACT', to: { name: 'contact' } },
];

const route = useRoute();
const isHome = computed(() => route.name === 'home');

// In-page anchors (TOURS/CONTACT) must never light up as the active route —
// only real route items highlight, and only when that route is current.
const isActive = (item) => !item.anchor && route.name === item.to.name;
</script>

<template>
    <div class="min-h-screen bg-paper-grain font-sans text-ink">
      <!-- Single centered container ("sheet"); outside it stays white. -->
      <div class="mx-auto min-h-screen w-full max-w-7xl bg-paper-grain">
        <!-- Header -->
        <header
            id="header"
            class="transition-colors duration-300"
            :class="[
                mobileMode ? 'sticky top-0 z-30' : 'relative z-20',
                scrolled ? 'is-scrolled bg-cream-soft/95 shadow-md backdrop-blur-sm' : '',
            ]"
        >
            <div class="absolute z-[-1] w-60 sm:w-85 lg:w-117.5"><img src="/images/home/bgtop.webp" class="w-full"></div>
            <div
                v-if="isHome"
                class="header-stamp transition-opacity duration-300"
                :class="scrolled ? 'opacity-0' : 'opacity-100'"
            ><img src="/images/home/bgtop2.webp" alt=""></div>
            <div
                class="flex items-center justify-between gap-4 px-4 transition-all duration-300 sm:px-6"
                :class="scrolled ? 'py-1.5' : 'py-4'"
            >
                <div class="origin-left transition-transform duration-300" :class="scrolled ? 'scale-[0.8]' : ''">
                    <BrandBadge />
                </div>

                <!-- Desktop nav -->
                <nav class="hidden items-center gap-6 text-lg font-semibold tracking-wide lg:flex">
                    <template v-for="item in nav" :key="item.label">
                        <!-- TOURS: link + dropdown listing every tour -->
                        <div
                            v-if="item.tours && menuTours.length"
                            class="relative flex items-center gap-1"
                            @pointerenter="hoverTours($event, true)"
                            @pointerleave="hoverTours($event, false)"
                            @focusout="onToursFocusOut"
                            @keydown.esc="toursOpen = false"
                        >
                            <RouterLink
                                :to="item.to"
                                class="py-1 transition hover:text-rust"
                                :class="toursOpen ? 'text-rust' : 'text-ink'"
                                @click="toursOpen = false"
                            >
                                {{ item.label }}
                            </RouterLink>
                            <button
                                type="button"
                                class="py-1 transition hover:text-rust"
                                aria-label="Show tour list"
                                aria-controls="tours-menu"
                                :aria-expanded="toursOpen"
                                @click="toursOpen = !toursOpen"
                            >
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="h-4 w-4 transition-transform" :class="toursOpen ? 'rotate-180' : ''"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <Transition name="fade">
                                <!-- pt-3 bridges the gap so the menu stays open while the mouse moves down -->
                                <div v-show="toursOpen" id="tours-menu" class="absolute left-1/2 top-full z-30 w-80 -translate-x-1/2 pt-3">
                                    <ul class="max-h-[70vh] overflow-y-auto rounded-xl border border-line bg-cream-soft p-2 shadow-xl">
                                        <li v-for="t in menuTours" :key="t.id">
                                            <RouterLink
                                                :to="`/tours/${t.slug}`"
                                                class="flex items-center gap-3 rounded-lg px-2 py-2 text-sm leading-tight tracking-normal text-ink transition hover:bg-line/40 hover:text-rust"
                                                active-class="bg-line/50 !text-rust"
                                                @click="toursOpen = false"
                                            >
                                                <span class="h-10 w-14 shrink-0 overflow-hidden rounded-md bg-line/40 ring-1 ring-line/60">
                                                    <img v-if="t.image_url" :src="t.image_url" alt="" loading="lazy" decoding="async" class="h-full w-full object-cover" />
                                                </span>
                                                <span class="line-clamp-2">{{ t.name }}</span>
                                            </RouterLink>
                                        </li>
                                    </ul>
                                </div>
                            </Transition>
                        </div>
                        <RouterLink
                            v-else
                            :to="item.to"
                            class="relative py-1 transition hover:text-rust"
                            :class="isActive(item) ? 'text-rust' : 'text-ink'"
                        >
                            {{ item.label }}
                            <span class="absolute inset-x-0 -bottom-0.5 h-0.5 origin-left scale-x-0 rounded bg-rust transition group-hover:scale-x-100"></span>
                        </RouterLink>
                    </template>
                </nav>

                <div class="flex items-center gap-3">
                    <RouterLink
                        to="/booking"
                        class="btn-attention inline-block rounded-md bg-rust px-3 py-2 text-[11px] font-bold tracking-wide text-cream-soft shadow-sm transition hover:bg-rust-soft sm:px-4 sm:py-2.5 sm:text-xs"
                    >
                        BOOK A TOUR
                    </RouterLink>

                    <button class="rounded-md p-2 text-ink lg:hidden" @click="mobileOpen = !mobileOpen">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-6 w-6"><path d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                    </button>
                </div>
            </div>

        </header>

        <!-- Mobile drawer (overlay; doesn't shift the page layout) -->
        <Transition name="fade">
            <div
                v-if="mobileOpen"
                class="fixed inset-0 z-40 bg-ink/40 backdrop-blur-sm lg:hidden"
                @click="mobileOpen = false"
            ></div>
        </Transition>
        <Transition name="slide">
            <aside
                v-if="mobileOpen"
                class="fixed right-0 top-0 z-50 flex h-full w-72 max-w-[82%] flex-col overflow-y-auto overscroll-contain bg-cream-soft shadow-2xl lg:hidden"
            >
                <!-- top bar stays pinned while the rest of the menu scrolls -->
                <div class="sticky top-0 z-10 flex items-center justify-between border-b border-line bg-cream-soft px-5 py-4">
                    <RouterLink
                        to="/booking"
                        class="btn-attention rounded-md bg-rust px-4 py-2.5 text-xs font-bold tracking-wide text-cream-soft shadow-sm transition hover:bg-rust-soft"
                        @click="mobileOpen = false"
                    >
                        BOOK A TOUR
                    </RouterLink>
                    <button
                        class="rounded-md p-1.5 text-ink transition hover:bg-line/50"
                        aria-label="Close menu"
                        @click="mobileOpen = false"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-6 w-6"><path d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>
                </div>

                <nav class="flex flex-col gap-1 px-3 py-4">
                    <template v-for="item in nav" :key="item.label">
                        <div class="flex items-center">
                            <RouterLink
                                :to="item.to"
                                class="flex-1 rounded-lg px-4 py-3 font-display text-sm font-bold uppercase tracking-wide transition hover:bg-line/40 hover:text-rust"
                                :class="isActive(item) ? 'bg-line/50 text-rust' : 'text-ink'"
                                @click="mobileOpen = false"
                            >
                                {{ item.label }}
                            </RouterLink>
                            <button
                                v-if="item.tours && menuTours.length"
                                type="button"
                                class="rounded-lg p-3 text-ink transition hover:bg-line/40 hover:text-rust"
                                aria-label="Show tour list"
                                :aria-expanded="mobileToursOpen"
                                @click="mobileToursOpen = !mobileToursOpen"
                            >
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="h-5 w-5 transition-transform" :class="mobileToursOpen ? 'rotate-180' : ''"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                        </div>
                        <ul v-if="item.tours && mobileToursOpen && menuTours.length" class="mb-1 ml-4 border-l border-line pl-2">
                            <li v-for="t in menuTours" :key="t.id">
                                <RouterLink
                                    :to="`/tours/${t.slug}`"
                                    class="flex items-center gap-2.5 rounded-lg px-2 py-2 text-sm leading-tight text-ink transition hover:bg-line/40 hover:text-rust"
                                    active-class="bg-line/50 !text-rust"
                                    @click="mobileOpen = false"
                                >
                                    <span class="h-9 w-12 shrink-0 overflow-hidden rounded-md bg-line/40 ring-1 ring-line/60">
                                        <img v-if="t.image_url" :src="t.image_url" alt="" loading="lazy" decoding="async" class="h-full w-full object-cover" />
                                    </span>
                                    <span class="line-clamp-2">{{ t.name }}</span>
                                </RouterLink>
                            </li>
                        </ul>
                    </template>
                </nav>

                <div class="mt-auto border-t border-line px-5 py-4">
                    <div class="flex items-center justify-center gap-3">
                        <SocialLinks :social="social" size="md" />
                    </div>
                </div>
            </aside>
        </Transition>

        <main class="">
            <!-- KeepAlive caches public pages so navigating (e.g. Home ↔ tour detail)
                 doesn't re-fetch/re-render. TourDetail re-fetches itself on onActivated
                 when the slug changes, so a cached instance never shows a stale tour. -->
            <RouterView v-slot="{ Component }">
                <KeepAlive :max="12">
                    <component :is="Component" />
                </KeepAlive>
            </RouterView>
        </main>

        <!-- Footer -->
        <footer id="site-footer" class="relative mt-4">
            <div class="px-6 py-6">
                <div class="mb-3 flex sm:hidden items-center justify-center gap-3">
                    <SocialLinks :social="social" size="md" />
                </div>
                <div class="flex flex-col gap-8 sm:flex-row sm:flex-wrap sm:items-start sm:justify-center sm:gap-10 lg:flex-nowrap lg:justify-between lg:gap-8">
                    <!-- logo spacer: reserves the left area the decorative logo (::before) sits in -->
                    <div class="hidden shrink-0 lg:block lg:w-56"></div>
                    <!-- first two menus share one row on mobile; dissolve into the flex row on sm+ -->
                    <div class="flex gap-8 sm:contents">
                    <div class="flex-1 sm:w-56 sm:flex-none sm:shrink-0">
                        <h4 class="font-display text-xl font-bold uppercase tracking-widest text-rust">Tours</h4>
                        <ul class="mt-3 space-y-4 text-sm text-ink/80 sm:text-sm">
                            <template v-if="footerTours.length">
                                <li v-for="t in footerTours" :key="t.id">
                                    <RouterLink :to="`/tours/${t.slug}`" class="group flex items-center gap-2.5">
                                        <span class="h-9 w-12 shrink-0 overflow-hidden rounded-md bg-cream-soft ring-1 ring-line/60">
                                            <img v-if="t.image_url" :src="t.image_url" :alt="t.name" loading="lazy" decoding="async" class="h-full w-full object-cover transition duration-300 group-hover:scale-105" />
                                        </span>
                                        <span class="line-clamp-2 leading-tight transition group-hover:text-rust">{{ t.name }}</span>
                                    </RouterLink>
                                </li>
                            </template>
                            <template v-else>
                                <li><a href="#popular" class="hover:text-rust">City Heritage Tour</a></li>
                                <li><a href="#popular" class="hover:text-rust">Vintage Food Tour</a></li>
                                <li><a href="#popular" class="hover:text-rust">Then &amp; Now Tour</a></li>
                                <li><a href="#popular" class="hover:text-rust">Sunset Escape Tour</a></li>
                            </template>
                        </ul>
                    </div>

                    <div class="hidden sm:block sm:w-40 sm:flex-none sm:shrink-0">
                        <h4 class="font-display text-xl font-bold uppercase tracking-widest text-rust">Follow us</h4>
                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            <SocialLinks :social="social" size="md" />
                        </div>
                    </div>
                    </div>

                    <div class="w-full sm:min-w-72 sm:max-w-sm sm:flex-1 lg:flex-none lg:w-96">
                        <h4 class="font-display text-xl font-bold uppercase tracking-widest text-rust">Get in touch</h4>
                        <p class="mt-1.5 text-xs text-ink/70">Have a question? Send us a quick message.</p>
                        <form class="mt-3 space-y-2 border-line/80" @submit.prevent="sendContact">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <input v-model="contact.name" type="text" placeholder="Name" :class="fieldClass" />
                                <input v-model="contact.phone" type="tel" placeholder="Phone" :class="fieldClass" />
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <input v-model="contact.email" type="email" placeholder="Email" :class="fieldClass" />
                                <input v-model="contact.subject" type="text" placeholder="Subject" :class="fieldClass" />
                            </div>
                            <textarea v-model="contact.message" rows="2" placeholder="Your message…" :class="fieldClass"></textarea>
                            <button
                                type="submit"
                                :disabled="sending"
                                class="group flex w-full items-center justify-center gap-2 rounded-lg bg-rust px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-cream-soft shadow-sm transition hover:bg-rust-soft disabled:opacity-60"
                            >
                                <span v-if="sending" class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-cream-soft/40 border-t-cream-soft"></span>
                                {{ sending ? 'Sending…' : 'Send message' }}
                                <span v-if="!sending" class="transition group-hover:translate-x-0.5">→</span>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="mt-4 flex items-center justify-between pt-2">
                    <p class="text-xs text-ink/60 text-center m-auto">© 2025 The Retro Paths. All rights reserved.</p>
                </div>
            </div>
        </footer>
      </div>

        <!-- Floating contact buttons (mobile only, stick to bottom-right while scrolling) -->
        <div class="fixed bottom-5 right-5 z-40 flex flex-col items-center gap-3 lg:hidden">
            <a
                v-if="contactPhone"
                :href="`tel:${contactPhone.replace(/[^+\d]/g, '')}`"
                :title="`Call: ${contactPhone}`"
                aria-label="Call us"
                class="fab-wiggle flex h-14 w-14 items-center justify-center rounded-full bg-rust text-white shadow-lg ring-4 ring-rust/20 transition hover:bg-rust-soft"
            >
                <i class="ti ti-phone-call text-3xl"></i>
            </a>
            <a
                v-if="social.whatsapp"
                :href="social.whatsapp"
                target="_blank"
                rel="noopener"
                title="WhatsApp"
                aria-label="Contact us on WhatsApp"
                class="fab-wiggle flex h-14 w-14 items-center justify-center rounded-full bg-[#25d366] text-white shadow-lg ring-4 ring-[#25d366]/20 transition hover:bg-[#1da851]"
                style="animation-delay: 0.18s"
            >
                <i class="ti ti-brand-whatsapp text-3xl"></i>
            </a>
        </div>

        <ToastHost />
    </div>
</template>
<style scoped>
/* Periodic wiggle for the floating contact buttons (a quick shake every ~5s). */
.fab-wiggle {
    animation: fab-wiggle 5s ease-in-out infinite;
    transform-origin: center;
}
@keyframes fab-wiggle {
    0%, 88%, 100% { transform: rotate(0); }
    90% { transform: rotate(-14deg); }
    92% { transform: rotate(12deg); }
    94% { transform: rotate(-9deg); }
    96% { transform: rotate(6deg); }
    98% { transform: rotate(-3deg); }
}
@media (prefers-reduced-motion: reduce) {
    .fab-wiggle { animation: none; }
}

/* Attention pulse for the BOOK A TOUR button (scale + expanding rust ring). */
.btn-attention {
    animation: btn-attention 1.8s ease-in-out infinite;
    will-change: transform, box-shadow;
}
.btn-attention:hover {
    animation-play-state: paused;
}
@keyframes btn-attention {
    0%, 100% {
        transform: scale(1);
        box-shadow: 0 0 0 0 rgba(195, 74, 36, 0.5);
    }
    50% {
        transform: scale(1.06);
        box-shadow: 0 0 0 8px rgba(195, 74, 36, 0);
    }
}
@media (prefers-reduced-motion: reduce) {
    .btn-attention {
        animation: none;
    }
}

/* Mobile drawer transitions */
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.25s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
.slide-enter-active,
.slide-leave-active {
    transition: transform 0.3s ease;
}
.slide-enter-from,
.slide-leave-to {
    transform: translateX(100%);
}

/* Decorative stamp in the header (home page; behind content) */
.header-stamp,
.header-stamp img {
    width: 45px; /* mobile */
}
.header-stamp {
    position: absolute;
    z-index: -1;
    top: 140px;
}
@media (min-width: 768px) {
    .header-stamp,
    .header-stamp img {
        width: 83px; /* desktop */
    }
}

#site-footer{
    background: #f9e8cd;
}
#site-footer::before{
    content: '';
    background: url(/images/tours/bgb1.webp) center / contain no-repeat;
    width: 240px;
    height: 240px;
    position: absolute;
    bottom: 0;
}
/* #site-footer::after{
    content: '';
    background: url(/images/tours/bgb2.webp) center / contain no-repeat;
    width: 240px;
    height: 240px;
    position: absolute;
    bottom: 0;
    right: -8px;
} */
#header::after{
    content: '';
    background: url(/images/tours/bgt2.webp) center / contain no-repeat;
    width: 359px;
    height: 95px;
    position: absolute;
    top: 0;
    right: 0;
    transition: opacity 0.3s ease;
}
/* Hide the header decoration once scrolled (compact sticky header). */
#header.is-scrolled::after {
    opacity: 0;
}
@media (max-width: 768px) {
    #header::after {
        content: '';
        background: url(/images/home/bgtop2.webp) center / contain no-repeat;
        width: 65px;
        height: 97px;
        position: absolute;
        top: 100px;
        right: 0;
        transform: rotate(180deg);
    }
    #site-footer::before{
        display: none;
    }
    /* #site-footer::after{
        content: '';
        background: url(/images/tours/bgb2.webp) center / contain no-repeat;
        width: 126px;
        height: 122px;
        position: absolute;
        bottom: 45px;
        right: 0;
    } */
}

</style>