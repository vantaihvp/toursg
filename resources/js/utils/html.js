/**
 * Helpers for fields that may hold EITHER legacy plain text or the HTML that
 * RichTextEditor produces. Tour/post descriptions were plain textareas before
 * the editor existed, so both shapes live in the database at the same time.
 */

/** True when the value carries markup, i.e. it came from the rich-text editor. */
export function isHtml(value) {
    return /<[a-z][^>]*>/i.test(value ?? '');
}

/**
 * Plain-text projection, for meta descriptions, SEO word counts and anywhere
 * markup must not leak into the UI. Regex-based on purpose: assigning to
 * innerHTML just to read textContent would fire loaders such as <img onerror>.
 */
export function stripHtml(value) {
    return (value ?? '')
        .toString()
        .replace(/<(script|style)[\s\S]*?<\/\1>/gi, ' ')
        .replace(/<br\s*\/?>/gi, ' ')
        .replace(/<\/(p|div|h[1-6]|li|blockquote|td|th|tr|caption)>/gi, ' ')
        .replace(/<[^>]*>/g, '')
        .replace(/&nbsp;/gi, ' ')
        .replace(/&lt;/gi, '<')
        .replace(/&gt;/gi, '>')
        .replace(/&quot;/gi, '"')
        .replace(/&#39;/gi, "'")
        .replace(/&amp;/gi, '&')
        .replace(/\s+/g, ' ')
        .trim();
}
