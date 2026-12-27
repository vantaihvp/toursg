<script setup>
// Social icon links; URLs come from CMS settings (general.social).
// Each icon only renders when its URL is configured.
defineProps({
    social: { type: Object, default: () => ({}) },
    size: { type: String, default: 'sm' }, // 'sm' | 'md'
});
</script>

<template>
    <a
        v-if="social.whatsapp"
        :href="social.whatsapp"
        target="_blank"
        rel="noopener"
        title="WhatsApp"
        class="flex items-center justify-center rounded-full text-white shadow-sm transition hover:-translate-y-0.5"
        :class="size === 'md' ? 'h-9 w-9' : 'h-8 w-8'"
        style="background:#25D366"
    >
        <svg viewBox="0 0 24 24" :class="size === 'md' ? 'h-5 w-5' : 'h-4.5 w-4.5'"><path fill="currentColor" d="M12 2a10 10 0 00-8.6 15.1L2 22l5.1-1.3A10 10 0 1012 2zm0 2a8 8 0 11-4.1 14.9l-.3-.2-2.6.7.7-2.5-.2-.3A8 8 0 0112 4zm-2.7 3.6c-.2 0-.5.1-.7.4-.3.3-.9.9-.9 2.1s.9 2.4 1 2.6c.1.2 1.7 2.8 4.3 3.8 2.1.8 2.5.7 3 .6.5-.1 1.4-.6 1.6-1.1.2-.5.2-1 .1-1.1-.1-.1-.3-.2-.6-.3-.3-.2-1.4-.7-1.6-.8-.2-.1-.4-.1-.5.1-.2.3-.6.8-.7.9-.1.2-.3.2-.5.1-.3-.1-1-.4-1.9-1.2-.7-.6-1.2-1.4-1.3-1.6-.1-.2 0-.4.1-.5l.4-.4c.1-.2.2-.3.2-.5.1-.2 0-.4 0-.5 0-.1-.5-1.3-.7-1.7-.2-.4-.4-.4-.5-.4z"/></svg>
    </a>
    <a
        v-if="social.instagram"
        :href="social.instagram"
        target="_blank"
        rel="noopener"
        title="Instagram"
        class="flex items-center justify-center rounded-full text-white shadow-sm transition hover:-translate-y-0.5"
        :class="size === 'md' ? 'h-9 w-9' : 'h-8 w-8'"
        style="background:linear-gradient(45deg,#f09433,#e6683c,#dc2743,#cc2366,#bc1888)"
    >
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" :class="size === 'md' ? 'h-5 w-5' : 'h-4.5 w-4.5'"><rect x="4.5" y="4.5" width="15" height="15" rx="4.5"/><circle cx="12" cy="12" r="3.4"/><circle cx="16.7" cy="7.3" r="1" fill="currentColor" stroke="none"/></svg>
    </a>
    <a
        v-if="social.tripadvisor"
        :href="social.tripadvisor"
        target="_blank"
        rel="noopener"
        title="Tripadvisor"
        class="flex items-center justify-center rounded-full shadow-sm transition hover:-translate-y-0.5"
        :class="size === 'md' ? 'h-9 w-9' : 'h-8 w-8'"
        style="background:#34E0A1"
    >
        <svg viewBox="0 0 24 24" fill="none" stroke="#0a3d2e" stroke-width="1.5" :class="size === 'md' ? 'h-5 w-5' : 'h-4.5 w-4.5'"><circle cx="8.6" cy="12.4" r="3"/><circle cx="15.4" cy="12.4" r="3"/><circle cx="8.6" cy="12.4" r="1" fill="#0a3d2e" stroke="none"/><circle cx="15.4" cy="12.4" r="1" fill="#0a3d2e" stroke="none"/><path d="M6 8.8c3.4-1.8 8.6-1.8 12 0"/></svg>
    </a>
    <a
        v-if="social.facebook"
        :href="social.facebook"
        target="_blank"
        rel="noopener"
        title="Facebook"
        class="flex items-center justify-center rounded-full text-white shadow-sm transition hover:-translate-y-0.5"
        :class="size === 'md' ? 'h-9 w-9' : 'h-8 w-8'"
        style="background:#1877F2"
    >
        <svg viewBox="0 0 24 24" fill="currentColor" :class="size === 'md' ? 'h-5 w-5' : 'h-4.5 w-4.5'"><path d="M13.5 21v-7h2.3l.4-2.7h-2.7V9.5c0-.8.2-1.3 1.3-1.3h1.4V5.8c-.2 0-1.1-.1-2.1-.1-2 0-3.4 1.2-3.4 3.5v2h-2.3V14h2.3v7h2.8z"/></svg>
    </a>
    <a
        v-if="social.youtube"
        :href="social.youtube"
        target="_blank"
        rel="noopener"
        title="YouTube"
        class="flex items-center justify-center rounded-full text-white shadow-sm transition hover:-translate-y-0.5"
        :class="size === 'md' ? 'h-9 w-9' : 'h-8 w-8'"
        style="background:#FF0000"
    >
        <svg viewBox="0 0 24 24" :class="size === 'md' ? 'h-5 w-5' : 'h-4.5 w-4.5'"><path fill="#fff" d="M10 8.6l6 3.4-6 3.4z"/></svg>
    </a>
</template>
