import { reactive } from 'vue';

// Shared, app-wide toast state (module singleton).
const state = reactive({ items: [] });
let seq = 0;

function push(type, message, timeout = 4000) {
    const id = ++seq;
    state.items.push({ id, type, message });
    if (timeout) setTimeout(() => remove(id), timeout);
    return id;
}

function remove(id) {
    const i = state.items.findIndex((t) => t.id === id);
    if (i !== -1) state.items.splice(i, 1);
}

export function useToast() {
    return {
        items: state.items,
        remove,
        success: (m) => push('success', m),
        error: (m) => push('error', m),
        info: (m) => push('info', m),
    };
}
