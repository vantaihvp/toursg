<script setup>
import { RouterLink } from 'vue-router';
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-gray-50 px-6">
        <div class="w-full max-w-md">
            <RouterLink to="/" class="mb-6 block text-center text-xl font-bold text-indigo-600">
                Tour SG
            </RouterLink>
            <div class="rounded-2xl border border-gray-200 bg-white p-8 shadow-sm">
                <RouterView />
            </div>
        </div>
    </div>
</template>
