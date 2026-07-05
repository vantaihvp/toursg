<script setup>
defineProps({ title: { type: String, default: '' } });
</script>

<template>
    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50/70 px-4 py-2.5">
            <h3 class="text-sm font-semibold text-slate-700"><slot name="title">{{ title }}</slot></h3>
            <slot name="header-action" />
        </div>
        <div class="p-4">
            <slot />
        </div>
    </div>
</template>
