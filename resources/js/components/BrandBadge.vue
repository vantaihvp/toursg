<script setup>
import { RouterLink } from 'vue-router';

defineProps({
    compact: { type: Boolean, default: false },
});
</script>

<template>
    <RouterLink to="/" class="inline-block select-none">
        <div
            class="relative rounded-2xl border-2 border-teal/50 bg-cream-soft text-center shadow-sm"
            :class="compact ? 'px-5 py-1.5' : 'px-7 py-2.5'"
        >
            <span class="pointer-events-none absolute inset-1.5 rounded-xl border border-mustard/60"></span>
            <span class="pointer-events-none absolute -left-1 top-1/2 -translate-y-1/2 text-mustard">✦</span>
            <span class="pointer-events-none absolute -right-1 top-1/2 -translate-y-1/2 text-mustard">✦</span>
            <p class="font-script leading-none text-teal" :class="compact ? 'text-base' : 'text-xl'">The</p>
            <p
                class="font-display font-black leading-none tracking-wide text-rust"
                :class="compact ? 'text-2xl' : 'text-3xl'"
            >
                RETRO
            </p>
            <p
                class="font-display font-bold leading-tight tracking-[0.35em] text-teal-ink"
                :class="compact ? 'text-xs' : 'text-sm'"
            >
                PATHS
            </p>
            <p class="mt-0.5 text-[8px] font-semibold tracking-[0.2em] text-ink/60">SAIGON VINTAGE TOURS</p>
        </div>
    </RouterLink>
</template>
