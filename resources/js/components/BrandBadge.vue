<script setup>
import { RouterLink } from 'vue-router';

defineProps({
    compact: { type: Boolean, default: false },
});
</script>

<template>
    <RouterLink to="/" class="inline-block select-none">
        <img
            src="/images/home/logo.webp"
            alt="The Retro Paths — Saigon Vintage Tours"
            class="w-auto object-contain"
            :class="compact ? 'h-14' : 'h-50'"
        />
    </RouterLink>
</template>
