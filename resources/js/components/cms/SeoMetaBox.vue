<script setup>
import { computed } from 'vue';
import MetaBox from './MetaBox.vue';
import { analyzeSeo, analyzeReadability, ratingMeta } from '../../composables/useSeo';
import { useI18n } from '../../i18n';

const { t } = useI18n();
const ratingLabel = (rating) => t('seoBox.rating' + rating.charAt(0).toUpperCase() + rating.slice(1));

const keyword = defineModel('keyword', { default: '' });
const metaTitle = defineModel('metaTitle', { default: '' });
const metaDescription = defineModel('metaDescription', { default: '' });
const noindex = defineModel('noindex', { default: false });

const props = defineProps({
    title: { type: String, default: '' }, // fallback title
    slug: { type: String, default: '' },
    content: { type: String, default: '' },
    urlBase: { type: String, default: '/' }, // e.g. /tours/ or /blog/
});

const seo = computed(() => analyzeSeo({
    keyword: keyword.value,
    seoTitle: metaTitle.value || props.title,
    slug: props.slug,
    metaDescription: metaDescription.value,
    content: `${props.title} ${props.content}`,
}));
const readability = computed(() => analyzeReadability({ content: props.content, metaDescription: metaDescription.value }));

const snippetTitle = computed(() => metaTitle.value || props.title || t('seoBox.yourTitle'));
const snippetUrl = computed(() => `${location.origin}${props.urlBase}${props.slug || 'slug'}`);
const snippetDesc = computed(() => (metaDescription.value || t('seoBox.addDesc')).slice(0, 160));
const seoTitleLen = computed(() => (metaTitle.value || props.title).length);
</script>

<template>
    <MetaBox :title="t('seoBox.title')">
        <template #header-action>
            <span class="flex items-center gap-1.5 text-xs font-semibold" :class="ratingMeta[seo.rating].text">
                <span class="h-2.5 w-2.5 rounded-full" :class="ratingMeta[seo.rating].dot"></span> {{ seo.score }}/100
            </span>
        </template>

        <div class="space-y-4">
            <!-- Score rings -->
            <div class="grid grid-cols-2 gap-3">
                <div v-for="r in [{ k: seo, l: t('seoBox.seoLabel') }, { k: readability, l: t('seoBox.readability') }]" :key="r.l" class="flex items-center gap-3 rounded-lg border border-slate-200 p-3">
                    <div class="relative flex h-12 w-12 items-center justify-center">
                        <svg viewBox="0 0 36 36" class="h-12 w-12 -rotate-90">
                            <circle cx="18" cy="18" r="15.5" fill="none" class="stroke-slate-100" stroke-width="4" />
                            <circle cx="18" cy="18" r="15.5" fill="none" stroke-width="4" stroke-linecap="round" :class="ratingMeta[r.k.rating].stroke" :stroke-dasharray="`${(r.k.score / 100) * 97.4} 97.4`" />
                        </svg>
                        <span class="absolute text-xs font-bold text-slate-800">{{ r.k.score }}</span>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400">{{ r.l }}</p>
                        <p class="text-sm font-bold" :class="ratingMeta[r.k.rating].text">{{ ratingLabel(r.k.rating) }}</p>
                    </div>
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">{{ t('seoBox.focusKeyword') }}</label>
                <input v-model="keyword" type="text" placeholder="VD: tour saigon vintage" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" />
            </div>

            <!-- Snippet -->
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                <p class="mb-1 text-[11px] font-semibold uppercase tracking-wide text-slate-400">{{ t('seoBox.googlePreview') }}</p>
                <p class="truncate text-xs text-emerald-700">{{ snippetUrl }}</p>
                <p class="mt-0.5 truncate text-base text-[#1a0dab]">{{ snippetTitle }}</p>
                <p class="mt-0.5 line-clamp-2 text-xs text-slate-600">{{ snippetDesc }}</p>
            </div>

            <div>
                <div class="mb-1 flex items-center justify-between"><label class="text-xs font-semibold text-slate-600">{{ t('seoBox.seoTitle') }}</label><span class="text-xs" :class="seoTitleLen > 60 ? 'text-rose-500' : 'text-slate-400'">{{ seoTitleLen }}/60</span></div>
                <input v-model="metaTitle" type="text" :placeholder="title || t('seoBox.titlePh')" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" />
                <div class="mt-1 h-1 overflow-hidden rounded bg-slate-100"><div class="h-full transition-all" :class="seoTitleLen > 60 ? 'bg-rose-500' : seoTitleLen >= 40 ? 'bg-emerald-500' : 'bg-amber-500'" :style="{ width: Math.min(100, (seoTitleLen / 60) * 100) + '%' }"></div></div>
            </div>

            <div>
                <div class="mb-1 flex items-center justify-between"><label class="text-xs font-semibold text-slate-600">Meta description</label><span class="text-xs" :class="metaDescription.length > 156 ? 'text-rose-500' : 'text-slate-400'">{{ metaDescription.length }}/156</span></div>
                <textarea v-model="metaDescription" rows="3" :placeholder="t('seoBox.descPh')" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"></textarea>
                <div class="mt-1 h-1 overflow-hidden rounded bg-slate-100"><div class="h-full transition-all" :class="metaDescription.length > 156 ? 'bg-rose-500' : metaDescription.length >= 120 ? 'bg-emerald-500' : 'bg-amber-500'" :style="{ width: Math.min(100, (metaDescription.length / 156) * 100) + '%' }"></div></div>
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input v-model="noindex" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-indigo-600" /> {{ t('seoBox.noindex') }}
            </label>

            <!-- Analysis -->
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <p class="mb-2 flex items-center gap-1.5 text-xs font-bold text-slate-700"><span class="h-2 w-2 rounded-full" :class="ratingMeta[seo.rating].dot"></span> {{ t('seoBox.seoAnalysis') }}</p>
                    <ul class="space-y-1.5">
                        <li v-for="(c, i) in seo.checks" :key="i" class="flex items-start gap-1.5 text-xs"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full" :class="ratingMeta[c.status].dot"></span><span class="text-slate-600">{{ c.text }}</span></li>
                    </ul>
                </div>
                <div>
                    <p class="mb-2 flex items-center gap-1.5 text-xs font-bold text-slate-700"><span class="h-2 w-2 rounded-full" :class="ratingMeta[readability.rating].dot"></span> {{ t('seoBox.readabilityAnalysis') }}</p>
                    <ul class="space-y-1.5">
                        <li v-for="(c, i) in readability.checks" :key="i" class="flex items-start gap-1.5 text-xs"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full" :class="ratingMeta[c.status].dot"></span><span class="text-slate-600">{{ c.text }}</span></li>
                    </ul>
                </div>
            </div>
        </div>
    </MetaBox>
</template>
