<script setup>
import { onMounted, ref } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import postApi from '../services/postApi';
import { useHead } from '../composables/useHead';

const route = useRoute();
const post = ref(null);
const loading = ref(true);
const notFound = ref(false);

useHead(() => ({
    title: post.value ? (post.value.meta_title || `${post.value.title} — The Retro Paths`) : 'Blog',
    description: post.value ? (post.value.meta_description || post.value.excerpt || '') : '',
    image: post.value?.image_url || undefined,
    url: post.value?.url,
    noindex: post.value?.noindex,
}));

onMounted(async () => {
    try {
        post.value = await postApi.getBySlug(route.params.slug);
    } catch (e) {
        if (e.response?.status === 404) notFound.value = true;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6">
        <div v-if="loading" class="h-96 animate-pulse rounded-3xl bg-cream-soft"></div>

        <div v-else-if="notFound" class="py-20 text-center">
            <p class="font-display text-6xl font-black text-rust">404</p>
            <p class="mt-2 text-ink/70">Không tìm thấy bài viết.</p>
            <RouterLink to="/blog" class="mt-6 inline-block font-bold text-teal-ink hover:text-rust">← Về trang Blog</RouterLink>
        </div>

        <article v-else-if="post">
            <RouterLink to="/blog" class="text-sm font-semibold text-teal-ink hover:text-rust">← Tất cả bài viết</RouterLink>

            <div class="mt-4 text-center">
                <span v-if="post.category" class="inline-block rounded-full bg-rust/10 px-3 py-1 text-xs font-bold uppercase tracking-wide text-rust">{{ post.category }}</span>
                <h1 class="mt-3 font-display text-4xl font-black leading-tight text-teal-ink sm:text-5xl">{{ post.title }}</h1>
                <p class="mt-3 text-sm text-ink/50">{{ post.author?.name }} · {{ post.published_label }} · {{ post.reading_time }} phút đọc</p>
            </div>

            <div v-if="post.image_url" class="mt-6 overflow-hidden rounded-2xl border border-line shadow-sm">
                <img :src="post.image_url" :alt="post.title" class="max-h-[420px] w-full object-cover" />
            </div>

            <div class="blog-content mt-8" v-html="post.content"></div>

            <div v-if="post.tags?.length" class="mt-8 flex flex-wrap gap-2 border-t border-line pt-6">
                <span v-for="t in post.tags" :key="t" class="rounded-full bg-cream-soft px-3 py-1 text-xs font-medium text-teal-ink ring-1 ring-line">#{{ t }}</span>
            </div>

            <div class="mt-10 rounded-2xl bg-teal p-6 text-center text-cream-soft">
                <p class="font-script text-2xl">Ready to roll?</p>
                <RouterLink to="/booking" class="mt-3 inline-flex items-center gap-2 rounded-md bg-mustard px-6 py-2.5 text-sm font-bold text-ink transition hover:brightness-105">ĐẶT TOUR NGAY →</RouterLink>
            </div>
        </article>
    </div>
</template>

<style scoped>
.blog-content :deep(h2) { font-family: 'Playfair Display', serif; font-size: 1.6rem; font-weight: 800; color: #1e5b53; margin: 1.2em 0 0.5em; }
.blog-content :deep(h3) { font-weight: 700; font-size: 1.25rem; color: #47392a; margin: 1em 0 0.4em; }
.blog-content :deep(p) { margin: 0.8em 0; line-height: 1.8; color: #47392a; }
.blog-content :deep(ul) { list-style: disc; padding-left: 1.5em; margin: 0.8em 0; }
.blog-content :deep(ol) { list-style: decimal; padding-left: 1.5em; margin: 0.8em 0; }
.blog-content :deep(blockquote) { border-left: 4px solid #3a8b81; padding-left: 1em; font-style: italic; color: #6b5d4a; margin: 1em 0; }
.blog-content :deep(a) { color: #c34a24; text-decoration: underline; }
</style>
