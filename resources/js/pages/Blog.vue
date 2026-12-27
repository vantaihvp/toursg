<script setup>
import { onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import postApi from '../services/postApi';
import { useHead } from '../composables/useHead';
import { imgLoading } from '../siteConfig';

const posts = ref([]);
const loading = ref(true);

const BGS = [
    'linear-gradient(160deg,#bcd9d3,#e7d9b4)',
    'linear-gradient(160deg,#e8c39a,#e7d1a6)',
    'linear-gradient(160deg,#c7dbe4,#dfe7d2)',
    'linear-gradient(160deg,#f0c27b,#e9a05a)',
];

useHead(() => ({ title: 'Blog — The Retro Paths', description: 'Câu chuyện, cẩm nang và cảm hứng du lịch vintage tại Sài Gòn.' }));

onMounted(async () => {
    try {
        const res = await postApi.list({ per_page: 12 });
        posts.value = res.data ?? [];
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <div class="py-8 px-4">
        <div class="text-center">
            <p class="font-script text-3xl text-teal">Stories from</p>
            <h1 class="font-display text-5xl font-black tracking-tight text-rust sm:text-6xl">THE BLOG</h1>
            <div class="mt-2 flex items-center justify-center gap-2 text-mustard"><span class="h-px w-10 bg-mustard"></span>★<span class="h-px w-10 bg-mustard"></span></div>
            <p class="mt-3 text-ink/70">Cẩm nang, ẩm thực và cảm hứng cho hành trình vintage của bạn.</p>
        </div>

        <div v-if="loading" class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <div v-for="i in 6" :key="i" class="h-80 animate-pulse rounded-2xl bg-cream-soft"></div>
        </div>
        <p v-else-if="!posts.length" class="mt-10 text-center text-ink/60">Chưa có bài viết nào.</p>

        <div v-else class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <RouterLink
                v-for="(post, i) in posts" :key="post.id" :to="`/blog/${post.slug}`"
                class="group flex flex-col overflow-hidden rounded-2xl border border-line bg-cream-soft shadow-sm transition hover:-translate-y-1 hover:shadow-lg"
            >
                <div class="relative h-44 overflow-hidden">
                    <img v-if="post.image_url" :src="post.image_url" :alt="post.title" :loading="imgLoading" decoding="async" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" />
                    <div v-else class="flex h-full items-center justify-center" :style="{ background: BGS[i % BGS.length] }"><span style="font-size:56px">📰</span></div>
                    <span v-if="post.category" class="absolute left-3 top-3 rounded-full bg-rust px-3 py-1 text-xs font-bold text-cream-soft shadow">{{ post.category }}</span>
                </div>
                <div class="flex flex-1 flex-col p-5">
                    <h2 class="font-display text-lg font-bold leading-snug text-teal-ink transition group-hover:text-rust">{{ post.title }}</h2>
                    <p class="mt-2 line-clamp-2 flex-1 text-sm text-ink/70">{{ post.excerpt }}</p>
                    <div class="mt-4 flex items-center justify-between text-xs text-ink/50">
                        <span>{{ post.author?.name }} · {{ post.published_label }}</span>
                        <span>{{ post.reading_time }} phút đọc</span>
                    </div>
                </div>
            </RouterLink>
        </div>
    </div>
</template>
