<script setup>
import { RouterLink, RouterView } from 'vue-router';
</script>

<template>
    <div class="min-h-screen bg-gray-50 text-gray-900">
        <header class="border-b border-gray-200 bg-white">
            <nav class="mx-auto flex max-w-5xl items-center justify-between px-6 py-4">
                <RouterLink to="/" class="text-lg font-semibold text-indigo-600">
                    Tour SG
                </RouterLink>
                <div class="flex gap-6 text-sm font-medium">
                    <RouterLink to="/" class="hover:text-indigo-600" active-class="text-indigo-600">
                        Trang chủ
                    </RouterLink>
                    <RouterLink to="/tours" class="hover:text-indigo-600" active-class="text-indigo-600">
                        Tours
                    </RouterLink>
                    <RouterLink to="/about" class="hover:text-indigo-600" active-class="text-indigo-600">
                        Giới thiệu
                    </RouterLink>
                </div>
            </nav>
        </header>

        <main class="mx-auto max-w-5xl px-6 py-10">
            <RouterView />
        </main>
    </div>
</template>
