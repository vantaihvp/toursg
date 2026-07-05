<script setup>
import { RouterLink } from 'vue-router';
</script>

<template>
    <section class="text-center">
        <p class="text-6xl font-bold text-indigo-600">404</p>
        <h1 class="mt-4 text-2xl font-semibold">Không tìm thấy trang</h1>
        <RouterLink to="/" class="mt-6 inline-flex text-indigo-600 hover:underline">
            ← Về trang chủ
        </RouterLink>
    </section>
</template>
