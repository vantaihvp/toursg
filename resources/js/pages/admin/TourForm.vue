<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { useToursStore } from '../../stores/tours';
import { useToast } from '../../composables/useToast';
import { analyzeSeo, analyzeReadability, ratingMeta } from '../../composables/useSeo';
import tourApi from '../../services/tourApi';
import AppIcon from '../../components/AppIcon.vue';

const props = defineProps({ id: { type: [String, Number], default: null } });

const store = useToursStore();
const router = useRouter();
const toast = useToast();

const isEdit = computed(() => props.id != null);
const loading = ref(false);
const submitting = ref(false);
const errors = ref({});
const tab = ref('content');
const slugEdited = ref(false);

const form = reactive({
    name: '', slug: '', description: '', price: 0, duration_days: 1,
    meta_title: '', meta_description: '', focus_keyword: '', noindex: false,
});

const featuredUrl = ref(null);
const album = ref([]);
const uploadingFeatured = ref(false);
const uploadingAlbum = ref(false);

function slugify(s) {
    return (s || '')
        .toString().toLowerCase().normalize('NFD')
        .replace(/[̀-ͯ]/g, '').replace(/đ/g, 'd')
        .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
}

// Auto-fill slug from the name until the user edits it manually.
watch(() => form.name, (name) => {
    if (!slugEdited.value) form.slug = slugify(name);
});

onMounted(async () => {
    if (!isEdit.value) return;
    loading.value = true;
    try {
        const t = await tourApi.get(props.id);
        Object.assign(form, {
            name: t.name, slug: t.slug, description: t.description ?? '',
            price: t.price, duration_days: t.duration_days,
            meta_title: t.meta_title ?? '', meta_description: t.meta_description ?? '',
            focus_keyword: t.focus_keyword ?? '', noindex: !!t.noindex,
        });
        slugEdited.value = true;
        featuredUrl.value = t.image_url;
        album.value = t.images ?? [];
    } catch {
        toast.error('Không tải được tour.');
        router.push('/admin/tours');
    } finally {
        loading.value = false;
    }
});

// ---- SEO analysis (live) ----
const seoContent = computed(() => `${form.name} ${form.description}`);
const seo = computed(() => analyzeSeo({
    keyword: form.focus_keyword,
    seoTitle: form.meta_title || form.name,
    slug: form.slug,
    metaDescription: form.meta_description,
    content: seoContent.value,
}));
const readability = computed(() => analyzeReadability({
    content: form.description, metaDescription: form.meta_description,
}));

const snippetTitle = computed(() => form.meta_title || form.name || 'Tiêu đề tour của bạn');
const snippetUrl = computed(() => `${location.origin}/tours/${form.slug || slugify(form.name) || 'tour'}`);
const snippetDesc = computed(() =>
    (form.meta_description || form.description || 'Mô tả sẽ hiển thị tại đây. Hãy thêm meta description hấp dẫn để tăng tỉ lệ nhấp.').slice(0, 160),
);

// ---- Save ----
async function submit() {
    errors.value = {};
    submitting.value = true;
    const payload = {
        name: form.name,
        slug: form.slug || null,
        description: form.description || null,
        price: Number(form.price),
        duration_days: Number(form.duration_days),
        meta_title: form.meta_title || null,
        meta_description: form.meta_description || null,
        focus_keyword: form.focus_keyword || null,
        noindex: form.noindex,
    };
    try {
        if (isEdit.value) {
            await store.update(props.id, payload);
            toast.success('Đã cập nhật tour.');
            router.push('/admin/tours');
        } else {
            const created = await store.create(payload);
            toast.success('Đã tạo tour. Giờ bạn có thể thêm hình ảnh.');
            router.push(`/admin/tours/${created.id}/edit`);
        }
    } catch (e) {
        if (e.response?.status === 422) {
            errors.value = e.response.data.errors ?? {};
            toast.error('Vui lòng kiểm tra lại thông tin.');
        } else if (e.response?.status === 403) {
            toast.error('Bạn không có quyền thực hiện thao tác này.');
        } else {
            toast.error(e.response?.data?.message ?? 'Lưu thất bại.');
        }
    } finally {
        submitting.value = false;
    }
}

// ---- Media ----
async function onFeatured(e) {
    const file = e.target.files?.[0];
    if (!file) return;
    uploadingFeatured.value = true;
    try {
        const tour = await tourApi.uploadImage(props.id, file, { featured: true, alt: form.focus_keyword });
        featuredUrl.value = tour.image_url;
        toast.success('Đã cập nhật ảnh đại diện.');
    } catch (err) {
        toast.error(err.response?.data?.message ?? 'Tải ảnh thất bại.');
    } finally {
        uploadingFeatured.value = false;
        e.target.value = '';
    }
}
async function removeFeatured() {
    try {
        await tourApi.deleteFeatured(props.id);
        featuredUrl.value = null;
        toast.success('Đã xoá ảnh đại diện.');
    } catch {
        toast.error('Không xoá được ảnh.');
    }
}
async function onAlbum(e) {
    const files = [...(e.target.files ?? [])];
    if (!files.length) return;
    uploadingAlbum.value = true;
    try {
        for (const file of files) {
            const img = await tourApi.uploadImage(props.id, file);
            album.value.push(img);
        }
        toast.success(`Đã thêm ${files.length} ảnh vào album.`);
    } catch (err) {
        toast.error(err.response?.data?.message ?? 'Tải ảnh thất bại.');
    } finally {
        uploadingAlbum.value = false;
        e.target.value = '';
    }
}
async function removeAlbum(img) {
    try {
        await tourApi.deleteImage(props.id, img.id);
        album.value = album.value.filter((i) => i.id !== img.id);
    } catch {
        toast.error('Không xoá được ảnh.');
    }
}

const tabs = [
    { id: 'content', label: 'Nội dung', icon: 'info' },
    { id: 'media', label: 'Hình ảnh & Album', icon: 'map' },
    { id: 'seo', label: 'SEO', icon: 'chart' },
];
const inputClass = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none';
</script>

<template>
    <div class="mx-auto max-w-4xl space-y-6">
        <!-- Header -->
        <div class="flex items-center gap-3">
            <RouterLink to="/admin/tours" class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50">
                <AppIcon name="chevron" class="h-4 w-4 rotate-180" />
            </RouterLink>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ isEdit ? 'Chỉnh sửa tour' : 'Thêm tour mới' }}</h1>
                <p class="text-sm text-slate-500">Nội dung, hình ảnh và tối ưu SEO.</p>
            </div>
        </div>

        <div v-if="loading" class="rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-400">Đang tải…</div>

        <template v-else>
            <!-- Tabs -->
            <div class="flex gap-1 rounded-xl border border-slate-200 bg-white p-1 shadow-sm">
                <button
                    v-for="t in tabs" :key="t.id" type="button"
                    class="flex flex-1 items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold transition"
                    :class="tab === t.id ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-50'"
                    @click="tab = t.id"
                >
                    <AppIcon :name="t.icon" class="h-4 w-4" /> {{ t.label }}
                    <span v-if="t.id === 'seo'" class="h-2 w-2 rounded-full" :class="ratingMeta[seo.rating].dot"></span>
                </button>
            </div>

            <form @submit.prevent="submit">
                <!-- ===== CONTENT ===== -->
                <div v-show="tab === 'content'" class="space-y-6">
                    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="border-b border-slate-100 px-6 py-4"><h2 class="font-semibold text-slate-900">Thông tin cơ bản</h2></div>
                        <div class="space-y-5 p-6">
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-slate-700">Tên tour <span class="text-rose-500">*</span></label>
                                <input v-model="form.name" type="text" placeholder="VD: City Heritage Tour" :class="[inputClass, errors.name && 'border-rose-400']" />
                                <p v-if="errors.name" class="mt-1 text-xs text-rose-600">{{ errors.name[0] }}</p>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-slate-700">Slug (đường dẫn SEO)</label>
                                <div class="flex items-center gap-2">
                                    <span class="whitespace-nowrap text-sm text-slate-400">/tours/</span>
                                    <input v-model="form.slug" type="text" placeholder="city-heritage-tour" :class="[inputClass, errors.slug && 'border-rose-400']" @input="slugEdited = true" />
                                    <button type="button" class="whitespace-nowrap rounded-lg border border-slate-300 px-3 py-2.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50" @click="form.slug = slugify(form.name); slugEdited = false">
                                        Tự động
                                    </button>
                                </div>
                                <p v-if="errors.slug" class="mt-1 text-xs text-rose-600">{{ errors.slug[0] }}</p>
                                <p v-else class="mt-1 text-xs text-slate-400">Chữ thường, số, gạch ngang. Để trống sẽ tự tạo từ tên.</p>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-slate-700">Mô tả</label>
                                <textarea v-model="form.description" rows="5" placeholder="Mô tả hành trình, điểm đến, trải nghiệm…" :class="inputClass"></textarea>
                            </div>

                            <div class="grid gap-5 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-slate-700">Giá (₫) <span class="text-rose-500">*</span></label>
                                    <input v-model.number="form.price" type="number" min="0" step="100000" :class="[inputClass, errors.price && 'border-rose-400']" />
                                    <p v-if="errors.price" class="mt-1 text-xs text-rose-600">{{ errors.price[0] }}</p>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-slate-700">Số ngày <span class="text-rose-500">*</span></label>
                                    <input v-model.number="form.duration_days" type="number" min="1" max="365" :class="[inputClass, errors.duration_days && 'border-rose-400']" />
                                    <p v-if="errors.duration_days" class="mt-1 text-xs text-rose-600">{{ errors.duration_days[0] }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ===== MEDIA ===== -->
                <div v-show="tab === 'media'" class="space-y-6">
                    <div v-if="!isEdit" class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                        <AppIcon name="map" class="mx-auto h-8 w-8 text-slate-300" />
                        <p class="mt-3 text-sm font-medium text-slate-700">Lưu tour trước khi thêm hình ảnh</p>
                        <p class="text-xs text-slate-400">Bấm “Tạo tour” ở dưới, sau đó bạn có thể tải ảnh lên.</p>
                    </div>

                    <template v-else>
                        <!-- Featured -->
                        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                            <div class="border-b border-slate-100 px-6 py-4"><h2 class="font-semibold text-slate-900">Ảnh đại diện</h2></div>
                            <div class="p-6">
                                <div v-if="featuredUrl" class="relative w-full max-w-md overflow-hidden rounded-xl border border-slate-200">
                                    <img :src="featuredUrl" alt="featured" class="h-56 w-full object-cover" />
                                    <button type="button" class="absolute right-2 top-2 rounded-lg bg-white/90 px-3 py-1.5 text-xs font-semibold text-rose-600 shadow transition hover:bg-white" @click="removeFeatured">Xoá</button>
                                </div>
                                <label v-else class="flex h-40 max-w-md cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 text-center transition hover:border-indigo-400 hover:bg-indigo-50/40">
                                    <AppIcon name="plus" class="h-7 w-7 text-slate-400" />
                                    <span class="mt-2 text-sm font-medium text-slate-600">{{ uploadingFeatured ? 'Đang tải…' : 'Tải ảnh đại diện' }}</span>
                                    <span class="text-xs text-slate-400">JPG, PNG, WEBP — tối đa 5MB</span>
                                    <input type="file" accept="image/*" class="hidden" @change="onFeatured" />
                                </label>
                            </div>
                        </div>

                        <!-- Album -->
                        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                                <h2 class="font-semibold text-slate-900">Thư viện ảnh (Album)</h2>
                                <span class="text-xs text-slate-400">{{ album.length }} ảnh</span>
                            </div>
                            <div class="p-6">
                                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                                    <div v-for="img in album" :key="img.id" class="group relative aspect-square overflow-hidden rounded-lg border border-slate-200">
                                        <img :src="img.url" :alt="img.alt || ''" class="h-full w-full object-cover" />
                                        <button type="button" class="absolute right-1.5 top-1.5 flex h-7 w-7 items-center justify-center rounded-full bg-rose-600 text-white opacity-0 shadow transition group-hover:opacity-100" @click="removeAlbum(img)">
                                            <AppIcon name="trash" class="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                    <label class="flex aspect-square cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-slate-300 text-center transition hover:border-indigo-400 hover:bg-indigo-50/40">
                                        <AppIcon name="plus" class="h-6 w-6 text-slate-400" />
                                        <span class="mt-1 text-xs font-medium text-slate-500">{{ uploadingAlbum ? 'Đang tải…' : 'Thêm ảnh' }}</span>
                                        <input type="file" accept="image/*" multiple class="hidden" @change="onAlbum" />
                                    </label>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- ===== SEO ===== -->
                <div v-show="tab === 'seo'" class="space-y-6">
                    <!-- Score summary -->
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="relative flex h-16 w-16 items-center justify-center">
                                <svg viewBox="0 0 36 36" class="h-16 w-16 -rotate-90">
                                    <circle cx="18" cy="18" r="15.5" fill="none" class="stroke-slate-100" stroke-width="4" />
                                    <circle cx="18" cy="18" r="15.5" fill="none" stroke-width="4" stroke-linecap="round"
                                        :class="ratingMeta[seo.rating].stroke"
                                        :stroke-dasharray="`${(seo.score / 100) * 97.4} 97.4`" />
                                </svg>
                                <span class="absolute text-sm font-bold text-slate-800">{{ seo.score }}</span>
                            </div>
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Điểm SEO</p>
                                <p class="text-lg font-bold" :class="ratingMeta[seo.rating].text">{{ ratingMeta[seo.rating].label }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="relative flex h-16 w-16 items-center justify-center">
                                <svg viewBox="0 0 36 36" class="h-16 w-16 -rotate-90">
                                    <circle cx="18" cy="18" r="15.5" fill="none" class="stroke-slate-100" stroke-width="4" />
                                    <circle cx="18" cy="18" r="15.5" fill="none" stroke-width="4" stroke-linecap="round"
                                        :class="ratingMeta[readability.rating].stroke"
                                        :stroke-dasharray="`${(readability.score / 100) * 97.4} 97.4`" />
                                </svg>
                                <span class="absolute text-sm font-bold text-slate-800">{{ readability.score }}</span>
                            </div>
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Độ dễ đọc</p>
                                <p class="text-lg font-bold" :class="ratingMeta[readability.rating].text">{{ ratingMeta[readability.rating].label }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Focus keyphrase + snippet + fields -->
                    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="border-b border-slate-100 px-6 py-4"><h2 class="font-semibold text-slate-900">Google Snippet & Meta</h2></div>
                        <div class="space-y-5 p-6">
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-slate-700">Từ khoá chính (Focus keyphrase)</label>
                                <input v-model="form.focus_keyword" type="text" placeholder="VD: tour saigon vintage" :class="inputClass" />
                            </div>

                            <!-- Snippet preview -->
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-400">Xem trước trên Google</p>
                                <p class="truncate text-xs text-emerald-700">{{ snippetUrl }}</p>
                                <p class="mt-0.5 truncate text-lg text-[#1a0dab]">{{ snippetTitle }}</p>
                                <p class="mt-0.5 text-sm text-slate-600">{{ snippetDesc }}</p>
                            </div>

                            <div>
                                <div class="mb-1.5 flex items-center justify-between">
                                    <label class="text-sm font-medium text-slate-700">Tiêu đề SEO</label>
                                    <span class="text-xs" :class="form.meta_title.length > 60 ? 'text-rose-500' : 'text-slate-400'">{{ (form.meta_title || form.name).length }}/60</span>
                                </div>
                                <input v-model="form.meta_title" type="text" :placeholder="form.name || 'Tiêu đề hiển thị trên Google'" :class="inputClass" />
                                <div class="mt-1.5 h-1 overflow-hidden rounded bg-slate-100">
                                    <div class="h-full rounded transition-all" :class="(form.meta_title || form.name).length > 60 ? 'bg-rose-500' : (form.meta_title || form.name).length >= 40 ? 'bg-emerald-500' : 'bg-amber-500'" :style="{ width: Math.min(100, ((form.meta_title || form.name).length / 60) * 100) + '%' }"></div>
                                </div>
                            </div>

                            <div>
                                <div class="mb-1.5 flex items-center justify-between">
                                    <label class="text-sm font-medium text-slate-700">Meta description</label>
                                    <span class="text-xs" :class="form.meta_description.length > 156 ? 'text-rose-500' : 'text-slate-400'">{{ form.meta_description.length }}/156</span>
                                </div>
                                <textarea v-model="form.meta_description" rows="3" placeholder="Mô tả ngắn hấp dẫn, chứa từ khoá chính…" :class="inputClass"></textarea>
                                <div class="mt-1.5 h-1 overflow-hidden rounded bg-slate-100">
                                    <div class="h-full rounded transition-all" :class="form.meta_description.length > 156 ? 'bg-rose-500' : form.meta_description.length >= 120 ? 'bg-emerald-500' : 'bg-amber-500'" :style="{ width: Math.min(100, (form.meta_description.length / 156) * 100) + '%' }"></div>
                                </div>
                            </div>

                            <label class="flex items-center gap-3 rounded-lg border border-slate-200 px-4 py-3">
                                <input v-model="form.noindex" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-indigo-600" />
                                <span class="text-sm text-slate-700">Ẩn khỏi công cụ tìm kiếm (noindex)</span>
                            </label>
                        </div>
                    </div>

                    <!-- Analysis -->
                    <div class="grid gap-4 lg:grid-cols-2">
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <h3 class="mb-3 flex items-center gap-2 font-semibold text-slate-900"><span class="h-2.5 w-2.5 rounded-full" :class="ratingMeta[seo.rating].dot"></span> Phân tích SEO</h3>
                            <ul class="space-y-2">
                                <li v-for="(c, i) in seo.checks" :key="i" class="flex items-start gap-2 text-sm">
                                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full" :class="ratingMeta[c.status].dot"></span>
                                    <span class="text-slate-600">{{ c.text }}</span>
                                </li>
                            </ul>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <h3 class="mb-3 flex items-center gap-2 font-semibold text-slate-900"><span class="h-2.5 w-2.5 rounded-full" :class="ratingMeta[readability.rating].dot"></span> Phân tích độ dễ đọc</h3>
                            <ul class="space-y-2">
                                <li v-for="(c, i) in readability.checks" :key="i" class="flex items-start gap-2 text-sm">
                                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full" :class="ratingMeta[c.status].dot"></span>
                                    <span class="text-slate-600">{{ c.text }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="mt-6 flex items-center justify-end gap-3">
                    <RouterLink to="/admin/tours" class="rounded-lg px-5 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100">Huỷ</RouterLink>
                    <button type="submit" :disabled="submitting" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 disabled:opacity-60">
                        <span v-if="submitting" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                        <AppIcon v-else name="check" class="h-4 w-4" />
                        {{ submitting ? 'Đang lưu…' : isEdit ? 'Lưu thay đổi' : 'Tạo tour' }}
                    </button>
                </div>
            </form>
        </template>
    </div>
</template>
