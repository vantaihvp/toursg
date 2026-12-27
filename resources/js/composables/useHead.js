import { onBeforeUnmount, watchEffect } from 'vue';

/**
 * Minimal document-head manager for the SPA: sets <title> and SEO/OG meta tags
 * from a reactive source, and restores defaults on unmount. Good enough for
 * per-page SEO metadata (title/description/og/robots).
 *
 * @param {() => object} source returns { title, description, image, url, noindex }
 */
export function useHead(source) {
    const created = [];

    function setMeta(attr, key, content) {
        let el = document.head.querySelector(`meta[${attr}="${key}"]`);
        if (!el) {
            el = document.createElement('meta');
            el.setAttribute(attr, key);
            document.head.appendChild(el);
            created.push(el);
        }
        el.setAttribute('content', content ?? '');
    }

    const stop = watchEffect(() => {
        const d = source() || {};
        if (d.title) document.title = d.title;
        setMeta('name', 'description', d.description || '');
        if (d.keywords) setMeta('name', 'keywords', d.keywords);
        setMeta('property', 'og:title', d.title || '');
        setMeta('property', 'og:description', d.description || '');
        setMeta('property', 'og:type', 'website');
        if (d.url) setMeta('property', 'og:url', d.url);
        if (d.image) {
            setMeta('property', 'og:image', d.image);
            setMeta('name', 'twitter:image', d.image);
            setMeta('name', 'twitter:card', 'summary_large_image');
        }
        setMeta('name', 'robots', d.noindex ? 'noindex,nofollow' : 'index,follow');
    });

    onBeforeUnmount(() => {
        stop();
        created.forEach((el) => el.remove());
        document.title = 'Tour SG';
    });
}
