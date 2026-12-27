import { ref } from 'vue';
import messages from './messages';

// Lightweight CMS i18n (no dependency). Locale is a module-level ref shared
// reactively across all admin components. Default English, persisted.
const STORAGE_KEY = 'cms_locale';
const SUPPORTED = ['en', 'vi'];

let initial = 'en';
try {
    const saved = localStorage.getItem(STORAGE_KEY);
    if (saved && SUPPORTED.includes(saved)) initial = saved;
} catch {
    // localStorage unavailable — stick with default.
}

const locale = ref(initial);

function setLocale(l) {
    if (!SUPPORTED.includes(l)) return;
    locale.value = l;
    try {
        localStorage.setItem(STORAGE_KEY, l);
    } catch {
        // ignore
    }
}

function lookup(dict, key) {
    return key.split('.').reduce((o, k) => (o != null && o[k] != null ? o[k] : null), dict);
}

// Reads locale.value so templates re-render on language change.
function t(key, params) {
    let val = lookup(messages[locale.value] ?? {}, key);
    if (val == null) val = lookup(messages.en, key); // fall back to English
    if (val == null) return key; // last resort: show the key
    if (params) {
        for (const [k, v] of Object.entries(params)) {
            val = val.replaceAll(`{${k}}`, v);
        }
    }
    return val;
}

export const availableLocales = [
    { code: 'en', label: 'English', short: 'EN' },
    { code: 'vi', label: 'Tiếng Việt', short: 'VI' },
];

export function useI18n() {
    return { locale, setLocale, t };
}
