import { computed, ref } from 'vue';

/**
 * Public site config loaded once from /api/settings/public.
 * `imgLoading` drives the native lazy-loading of storefront images and is
 * toggled from the CMS (Settings → General → Lazy-load images).
 */
export const lazyImages = ref(true); // default on until settings load

export const imgLoading = computed(() => (lazyImages.value ? 'lazy' : 'eager'));

export function setLazyImages(value) {
    lazyImages.value = value !== false;
}

/**
 * Unread contact messages — drives the CMS sidebar badge. Kept here so the
 * inbox page and the layout stay in sync without a full store.
 */
export const unreadContacts = ref(0);

export function setUnreadContacts(value) {
    unreadContacts.value = Math.max(0, Number(value) || 0);
}
