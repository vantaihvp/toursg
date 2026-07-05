<script setup>
import { computed, onMounted, ref } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import tourApi from '../services/tourApi';
import { useHead } from '../composables/useHead';

const route = useRoute();
const tour = ref(null);
const loading = ref(true);
const notFound = ref(false);
const lightbox = ref(null);

const gallery = computed(() => {
    if (!tour.value) return [];
    const imgs = [...(tour.value.images ?? [])];
    if (tour.value.image_url) imgs.unshift({ id: 'featured', url: tour.value.image_url, caption: tour.value.name });
    return imgs;
});

useHead(() => ({
    title: tour.value ? (tour.value.meta_title || `${tour.value.name} — The Retro Paths`) : 'Tour',
    description: tour.value ? (tour.value.meta_description || tour.value.description || '') : '',
    image: tour.value?.image_url || undefined,
    url: tour.value?.url,
    noindex: tour.value?.noindex,
}));

onMounted(async () => {
    try {
        tour.value = await tourApi.getBySlug(route.params.slug);
    } catch (e) {
        if (e.response?.status === 404) notFound.value = true;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
        <div v-if="loading" class="h-96 animate-pulse rounded-3xl bg-cream-soft"></div>

        <div v-else-if="notFound" class="py-20 text-center">
            <p class="font-display text-6xl font-black text-rust">404</p>
            <p class="mt-2 text-ink/70">Không tìm thấy tour này.</p>
            <RouterLink to="/tours" class="mt-6 inline-block font-bold text-teal-ink hover:text-rust">← Xem tất cả tour</RouterLink>
        </div>

        <template v-else-if="tour">
            <RouterLink to="/tours" class="text-sm font-semibold text-teal-ink hover:text-rust">← Tất cả tour</RouterLink>

            <!-- Hero -->
            <div class="mt-4 overflow-hidden rounded-3xl border border-line bg-white shadow-sm">
                <div class="relative h-72 sm:h-96">
                    <img v-if="tour.image_url" :src="tour.image_url" :alt="tour.name" class="h-full w-full object-cover" />
                    <div v-else class="flex h-full items-center justify-center" style="background:linear-gradient(160deg,#bcd9d3,#e7d9b4)"><span style="font-size:120px">🚙</span></div>
                    <div class="absolute inset-0 bg-linear-to-t from-black/60 to-transparent"></div>
                    <div class="absolute bottom-0 left-0 p-6 sm:p-8">
                        <span class="rounded-full bg-mustard px-3 py-1 text-xs font-bold text-ink">{{ tour.duration_days }} ngày</span>
                        <h1 class="mt-3 font-display text-4xl font-black text-white drop-shadow sm:text-5xl">{{ tour.name }}</h1>
                    </div>
                </div>

                <div class="flex flex-col gap-4 p-6 sm:flex-row sm:items-center sm:justify-between sm:p-8">
                    <div>
                        <p class="text-xs uppercase tracking-widest text-ink/50">Giá từ</p>
                        <p class="font-display text-3xl font-black text-rust">{{ tour.price_formatted }}<span class="text-sm font-normal text-ink/50"> / khách</span></p>
                    </div>
                    <RouterLink to="/booking" class="inline-flex items-center justify-center gap-2 rounded-md bg-rust px-6 py-3 text-sm font-bold tracking-wide text-cream-soft shadow transition hover:bg-rust-soft">
                        BOOK THIS TOUR <span>→</span>
                    </RouterLink>
                </div>
            </div>

            <!-- Description -->
            <div class="mt-8 grid gap-8 lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <h2 class="font-script text-3xl text-teal">About this tour</h2>
                    <p class="mt-3 whitespace-pre-line leading-relaxed text-ink/80">{{ tour.description || 'Một hành trình vintage đáng nhớ qua những con phố Sài Gòn — xe cổ, ẩm thực địa phương và những câu chuyện thú vị.' }}</p>
                </div>
                <aside class="rounded-2xl border border-line bg-cream-soft/70 p-5">
                    <h3 class="font-display text-sm font-bold uppercase tracking-widest text-rust">Thông tin nhanh</h3>
                    <dl class="mt-3 space-y-2 text-sm">
                        <div class="flex justify-between"><dt class="text-ink/60">⏱ Thời lượng</dt><dd class="font-medium text-ink">{{ tour.duration_days }} ngày</dd></div>
                        <div class="flex justify-between"><dt class="text-ink/60">🕡 Giờ khởi hành</dt><dd class="font-medium text-ink">18:30</dd></div>
                        <div class="flex justify-between"><dt class="text-ink/60">📍 Điểm đón</dt><dd class="font-medium text-ink">Quận 1</dd></div>
                    </dl>

                    <div class="mt-4 border-t border-line pt-3">
                        <p class="text-xs font-bold uppercase tracking-widest text-rust">Bảng giá</p>
                        <table class="mt-2 w-full text-sm">
                            <thead>
                                <tr class="text-xs text-ink/50"><th class="text-left font-medium"></th><th class="text-right font-medium">VND</th><th class="text-right font-medium">USD</th></tr>
                            </thead>
                            <tbody>
                                <tr><td class="py-1 text-ink/60">Người lớn</td><td class="py-1 text-right font-semibold text-ink">{{ tour.prices_formatted.adult_vnd }}</td><td class="py-1 text-right font-semibold text-teal-ink">{{ tour.prices_formatted.adult_usd }}</td></tr>
                                <tr><td class="py-1 text-ink/60">Trẻ em</td><td class="py-1 text-right font-medium text-ink">{{ tour.prices_formatted.child_vnd }}</td><td class="py-1 text-right font-medium text-teal-ink">{{ tour.prices_formatted.child_usd }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                </aside>
            </div>

            <!-- Gallery -->
            <div v-if="gallery.length" class="mt-10">
                <h2 class="font-script text-3xl text-rust">Gallery</h2>
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                    <button
                        v-for="img in gallery" :key="img.id" type="button"
                        class="group aspect-square overflow-hidden rounded-xl border border-line bg-white shadow-sm"
                        @click="lightbox = img.url"
                    >
                        <img :src="img.url" :alt="img.caption || tour.name" class="h-full w-full object-cover transition duration-500 group-hover:scale-110" />
                    </button>
                </div>
            </div>
        </template>

        <!-- Lightbox -->
        <Transition enter-active-class="transition" enter-from-class="opacity-0" leave-active-class="transition" leave-to-class="opacity-0">
            <div v-if="lightbox" class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-6" @click="lightbox = null">
                <img :src="lightbox" class="max-h-[90vh] max-w-full rounded-lg shadow-2xl" alt="preview" />
            </div>
        </Transition>
    </div>
</template>
