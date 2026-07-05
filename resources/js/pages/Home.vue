<script setup>
import { RouterLink } from 'vue-router';
</script>

<template>
    <section class="text-center">
        <h1 class="text-4xl font-bold tracking-tight sm:text-5xl">
            Khám phá Singapore cùng Tour SG
        </h1>
        <p class="mx-auto mt-4 max-w-2xl text-lg text-gray-600">
            Laravel API + Vue 3 SPA. Bắt đầu xây dựng các tour du lịch của bạn tại đây.
        </p>
        <div class="mt-8">
            <RouterLink
                to="/tours"
                class="inline-flex rounded-lg bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow hover:bg-indigo-500"
            >
                Xem các tour
            </RouterLink>
        </div>
    </section>
</template>
