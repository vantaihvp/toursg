<script setup>
import { ref } from 'vue';
import { RouterLink, RouterView } from 'vue-router';
import { storeToRefs } from 'pinia';
import { useAuthStore } from '../stores/auth';
import BrandBadge from '../components/BrandBadge.vue';
import ToastHost from '../components/ToastHost.vue';

const auth = useAuthStore();
const { canManageContent } = storeToRefs(auth);
const mobileOpen = ref(false);

const nav = [
    { label: 'HOME', to: { name: 'home' } },
    { label: 'TOURS', to: { name: 'tours' } },
    { label: 'GALLERY', to: { name: 'gallery' } },
    { label: 'ABOUT US', to: { name: 'about' } },
    { label: 'BLOG', to: { name: 'blog' } },
    { label: 'CONTACT', to: { path: '/', hash: '#site-footer' } },
];
</script>

<template>
    <div class="min-h-screen bg-[#e8e3d8] font-sans text-ink">
      <!-- Single centered container ("sheet"); outside it stays white. -->
      <div class="mx-auto min-h-screen w-full max-w-6xl bg-paper-grain shadow-sm">
        <!-- Header -->
        <header class="relative z-20">
            <div style="
                position: absolute;
                z-index: -1;
                width: 470px;
            "><img src="/images/home/bgtop.webp"></div>
            <div style="
                position: absolute;
                z-index: -1;
                width: 83px;
                top: 140px;
            "><img src="/images/home/bgtop2.webp" style="width: 83px;"></div>
            <div class="flex items-center justify-between gap-4 px-4 py-4 sm:px-6">
                <BrandBadge />

                <!-- Desktop nav -->
                <nav class="hidden items-center gap-6 text-sm font-semibold tracking-wide lg:flex">
                    <RouterLink
                        v-for="item in nav"
                        :key="item.label"
                        :to="item.to"
                        class="relative py-1 text-ink transition hover:text-rust"
                        active-class="text-rust"
                    >
                        {{ item.label }}
                        <span class="absolute inset-x-0 -bottom-0.5 h-0.5 origin-left scale-x-0 rounded bg-rust transition group-hover:scale-x-100"></span>
                    </RouterLink>
                </nav>

                <div class="flex items-center gap-3">
                    <!-- Social -->
                    <div class="hidden items-center gap-2 sm:flex">
                        <a href="#" title="WhatsApp" class="flex h-8 w-8 items-center justify-center rounded-full text-white shadow-sm" style="background:#25D366">
                            <svg viewBox="0 0 24 24" class="h-4.5 w-4.5"><path fill="currentColor" d="M12 2a10 10 0 00-8.6 15.1L2 22l5.1-1.3A10 10 0 1012 2zm0 2a8 8 0 11-4.1 14.9l-.3-.2-2.6.7.7-2.5-.2-.3A8 8 0 0112 4zm-2.7 3.6c-.2 0-.5.1-.7.4-.3.3-.9.9-.9 2.1s.9 2.4 1 2.6c.1.2 1.7 2.8 4.3 3.8 2.1.8 2.5.7 3 .6.5-.1 1.4-.6 1.6-1.1.2-.5.2-1 .1-1.1-.1-.1-.3-.2-.6-.3-.3-.2-1.4-.7-1.6-.8-.2-.1-.4-.1-.5.1-.2.3-.6.8-.7.9-.1.2-.3.2-.5.1-.3-.1-1-.4-1.9-1.2-.7-.6-1.2-1.4-1.3-1.6-.1-.2 0-.4.1-.5l.4-.4c.1-.2.2-.3.2-.5.1-.2 0-.4 0-.5 0-.1-.5-1.3-.7-1.7-.2-.4-.4-.4-.5-.4z"/></svg>
                        </a>
                        <a href="#" title="Instagram" class="flex h-8 w-8 items-center justify-center rounded-full text-white shadow-sm" style="background:linear-gradient(45deg,#f09433,#e6683c,#dc2743,#cc2366,#bc1888)">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4.5 w-4.5"><rect x="4.5" y="4.5" width="15" height="15" rx="4.5"/><circle cx="12" cy="12" r="3.4"/><circle cx="16.7" cy="7.3" r="1" fill="currentColor" stroke="none"/></svg>
                        </a>
                        <a href="#" title="Tripadvisor" class="flex h-8 w-8 items-center justify-center rounded-full shadow-sm" style="background:#34E0A1">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#0a3d2e" stroke-width="1.5" class="h-4.5 w-4.5"><circle cx="8.6" cy="12.4" r="3"/><circle cx="15.4" cy="12.4" r="3"/><circle cx="8.6" cy="12.4" r="1" fill="#0a3d2e" stroke="none"/><circle cx="15.4" cy="12.4" r="1" fill="#0a3d2e" stroke="none"/><path d="M6 8.8c3.4-1.8 8.6-1.8 12 0"/></svg>
                        </a>
                    </div>

                    <RouterLink
                        v-if="canManageContent"
                        to="/admin"
                        class="hidden rounded-md border border-teal/40 px-3 py-2 text-xs font-bold tracking-wide text-teal-ink transition hover:bg-teal/10 sm:inline-block"
                    >
                        CMS
                    </RouterLink>

                    <RouterLink
                        to="/booking"
                        class="rounded-md bg-rust px-4 py-2.5 text-xs font-bold tracking-wide text-cream-soft shadow-sm transition hover:bg-rust-soft"
                    >
                        BOOK A TOUR
                    </RouterLink>

                    <button class="rounded-md p-2 text-ink lg:hidden" @click="mobileOpen = !mobileOpen">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-6 w-6"><path d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                    </button>
                </div>
            </div>

            <!-- Mobile nav -->
            <div v-if="mobileOpen" class="border-t border-line bg-cream-soft px-6 py-4 lg:hidden">
                <RouterLink
                    v-for="item in nav"
                    :key="item.label"
                    :to="item.to"
                    class="block py-2 text-sm font-semibold tracking-wide text-ink hover:text-rust"
                    @click="mobileOpen = false"
                >
                    {{ item.label }}
                </RouterLink>
            </div>
        </header>

        <main class="">
            <RouterView />
        </main>

        <!-- Footer -->
        <footer id="site-footer" class="relative mt-4">
            <div class="px-6 py-6">
                <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-5">
                    <div class="lg:col-span-1">
                        <!-- <BrandBadge compact /> -->
                    </div>

                    <div>
                        <h4 class="font-display text-sm font-bold uppercase tracking-widest text-rust">Tours</h4>
                        <ul class="mt-3 space-y-2 text-sm text-ink/80">
                            <li><a href="#popular" class="hover:text-rust">City Heritage Tour</a></li>
                            <li><a href="#popular" class="hover:text-rust">Vintage Food Tour</a></li>
                            <li><a href="#popular" class="hover:text-rust">Then &amp; Now Tour</a></li>
                            <li><a href="#popular" class="hover:text-rust">Sunset Escape Tour</a></li>
                            <li><a href="#popular" class="hover:text-rust">Private Tours</a></li>
                        </ul>
                    </div>

                    <div>
                        <h4 class="font-display text-sm font-bold uppercase tracking-widest text-rust">Company</h4>
                        <ul class="mt-3 space-y-2 text-sm text-ink/80">
                            <li><RouterLink to="/about" class="hover:text-rust">About Us</RouterLink></li>
                            <li><a href="#" class="hover:text-rust">Our Story</a></li>
                            <li><a href="#" class="hover:text-rust">Our Fleet</a></li>
                            <li><a href="#" class="hover:text-rust">Blog</a></li>
                            <li><a href="#" class="hover:text-rust">Reviews</a></li>
                        </ul>
                    </div>

                    <div>
                        <h4 class="font-display text-sm font-bold uppercase tracking-widest text-rust">Info</h4>
                        <ul class="mt-3 space-y-2 text-sm text-ink/80">
                            <li><a href="#" class="hover:text-rust">FAQ</a></li>
                            <li><a href="#" class="hover:text-rust">Terms &amp; Conditions</a></li>
                            <li><a href="#" class="hover:text-rust">Privacy Policy</a></li>
                            <li><a href="#site-footer" class="hover:text-rust">Contact Us</a></li>
                        </ul>
                    </div>

                    <div>
                        <h4 class="font-display text-sm font-bold uppercase tracking-widest text-rust">Stay in the loop</h4>
                        <p class="mt-3 text-sm text-ink/70">Subscribe for travel tips, exclusive offers and updates.</p>
                        <form class="mt-3" @submit.prevent>
                            <input
                                type="email"
                                placeholder="Your email address"
                                class="w-full rounded-md border border-line bg-cream-soft px-3 py-2 text-sm placeholder:text-ink/40 focus:border-teal focus:outline-none"
                            />
                            <button class="mt-2 w-full rounded-md bg-rust px-4 py-2 text-xs font-bold tracking-widest text-cream-soft transition hover:bg-rust-soft">
                                SUBSCRIBE
                            </button>
                        </form>
                    </div>
                </div>

                <div class="mt-0 flex items-center justify-between pt-2">
                    <p class="text-xs text-ink/60 text-center m-auto">© 2025 The Retro Paths. All rights reserved.</p>
                </div>
            </div>
        </footer>
      </div>

        <ToastHost />
    </div>
</template>
<style scoped>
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
</style>