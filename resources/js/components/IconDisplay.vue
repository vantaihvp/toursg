<script setup>
import { computed } from 'vue';

/**
 * Renders an "icon" value that can be one of:
 *  - a Tabler icon:  "tabler:NAME"  or  "tabler:NAME|#RRGGBB"  (optional colour)
 *  - an uploaded image: a URL/path ("https://…" or "/storage/…")
 *  - a plain emoji / text
 * Size is inherited from the parent's font-size (use text-* utilities on the wrapper).
 */
const props = defineProps({
    value: { type: String, default: '' },
    fallback: { type: String, default: '' },
});

const isImg = (v) => typeof v === 'string' && /^(https?:\/\/|\/)/.test(v);

const parsed = computed(() => {
    const v = (props.value || '').trim();
    if (v.startsWith('tabler:')) {
        const [name, color] = v.slice(7).split('|');
        return { type: 'tabler', name: (name || '').trim(), color: (color || '').trim() };
    }
    if (isImg(v)) return { type: 'img', src: v };
    return { type: 'text', text: v || props.fallback };
});
</script>

<template>
    <img v-if="parsed.type === 'img'" :src="parsed.src" alt="" class="h-full w-full object-contain" />
    <i
        v-else-if="parsed.type === 'tabler'"
        :class="`ti ti-${parsed.name}`"
        :style="{ fontSize: '1em', lineHeight: 1, ...(parsed.color ? { color: parsed.color } : {}) }"
    ></i>
    <span v-else>{{ parsed.text }}</span>
</template>
