<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { useToursStore } from '../../stores/tours';
import { useToast } from '../../composables/useToast';
import tourApi from '../../services/tourApi';
import AppIcon from '../../components/AppIcon.vue';
import MetaBox from '../../components/cms/MetaBox.vue';
import FeaturedImageBox from '../../components/cms/FeaturedImageBox.vue';
import SeoMetaBox from '../../components/cms/SeoMetaBox.vue';

const props = defineProps({ id: { type: [String, Number], default: null } });
const store = useToursStore();
const router = useRouter();
const toast = useToast();

const isEdit = computed(() => props.id != null);
const loading = ref(false);
const saving = ref(false);
const errors = ref({});
const slugEdited = ref(false);
const editingSlug = ref(false);

const form = reactive({
    name: '', slug: '', description: '', duration_days: 1,
    price_adult_vnd: 0, price_child_vnd: 0, price_adult_usd: 0, price_child_usd: 0,
    meta_title: '', meta_description: '', focus_keyword: '', noindex: false,
});
const featuredUrl = ref(null);
const album = ref([]);
const uploadingFeatured = ref(false);
const uploadingAlbum = ref(false);

function slugify(s) {
    return (s || '').toString().toLowerCase().normalize('NFD')
        .replace(/[̀-ͯ]/g, '').replace(/đ/g, 'd')
        .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
}
watch(() => form.name, (n) => { if (!slugEdited.value) form.slug = slugify(n); });

onMounted(async () => {
    if (!isEdit.value) return;
    loading.value = true;
    try {
        const t = await tourApi.get(props.id);
        Object.assign(form, {
            name: t.name, slug: t.slug, description: t.description ?? '',
            duration_days: t.duration_days,
            price_adult_vnd: t.price_adult_vnd, price_child_vnd: t.price_child_vnd,
            price_adult_usd: t.price_adult_usd, price_child_usd: t.price_child_usd,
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

async function save() {
    errors.value = {};
    saving.value = true;
    const payload = {
        name: form.name, slug: form.slug || null, description: form.description || null,
        duration_days: Number(form.duration_days),
        price_adult_vnd: Number(form.price_adult_vnd), price_child_vnd: Number(form.price_child_vnd),
        price_adult_usd: Number(form.price_adult_usd), price_child_usd: Number(form.price_child_usd),
        meta_title: form.meta_title || null, meta_description: form.meta_description || null,
        focus_keyword: form.focus_keyword || null, noindex: form.noindex,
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
        if (e.response?.status === 422) { errors.value = e.response.data.errors ?? {}; toast.error('Kiểm tra lại thông tin.'); }
        else if (e.response?.status === 403) toast.error('Bạn không có quyền thực hiện.');
        else toast.error(e.response?.data?.message ?? 'Lưu thất bại.');
    } finally {
        saving.value = false;
    }
}

async function onFeatured(file) {
    uploadingFeatured.value = true;
    try { const t = await tourApi.uploadImage(props.id, file, { featured: true, alt: form.focus_keyword }); featuredUrl.value = t.image_url; toast.success('Đã cập nhật ảnh đại diện.'); }
    catch (e) { toast.error(e.response?.data?.message ?? 'Tải ảnh thất bại.'); }
    finally { uploadingFeatured.value = false; }
}
async function removeFeatured() {
    try { await tourApi.deleteFeatured(props.id); featuredUrl.value = null; } catch { toast.error('Không xoá được ảnh.'); }
}
async function onAlbum(e) {
    const files = [...(e.target.files ?? [])];
    if (!files.length) return;
    uploadingAlbum.value = true;
    try { for (const f of files) album.value.push(await tourApi.uploadImage(props.id, f)); toast.success(`Đã thêm ${files.length} ảnh.`); }
    catch (err) { toast.error(err.response?.data?.message ?? 'Tải ảnh thất bại.'); }
    finally { uploadingAlbum.value = false; e.target.value = ''; }
}
async function removeAlbum(img) {
    try { await tourApi.deleteImage(props.id, img.id); album.value = album.value.filter((i) => i.id !== img.id); } catch { toast.error('Không xoá được ảnh.'); }
}
</script>

<template>
    <div class="space-y-5">
        <div class="flex items-center gap-3">
            <RouterLink to="/admin/tours" class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50"><AppIcon name="chevron" class="h-4 w-4 rotate-180" /></RouterLink>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ isEdit ? 'Chỉnh sửa tour' : 'Thêm tour mới' }}</h1>
        </div>

        <div v-if="loading" class="rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-400">Đang tải…</div>

        <div v-else class="grid gap-5 lg:grid-cols-3">
            <!-- MAIN -->
            <div class="space-y-5 lg:col-span-2">
                <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <input v-model="form.name" type="text" placeholder="Nhập tên tour" class="w-full border-0 px-1 py-2 text-2xl font-bold text-slate-900 placeholder:text-slate-300 focus:outline-none" />
                    <p v-if="errors.name" class="px-1 text-xs text-rose-600">{{ errors.name[0] }}</p>
                    <div class="mt-2 flex items-center gap-2 px-1 text-sm text-slate-500">
                        <span>Đường dẫn:</span><span class="text-slate-400">/tours/</span>
                        <template v-if="editingSlug">
                            <input v-model="form.slug" type="text" class="rounded border border-slate-300 px-2 py-0.5 text-sm focus:border-indigo-500 focus:outline-none" @input="slugEdited = true" />
                            <button type="button" class="text-xs font-semibold text-indigo-600" @click="editingSlug = false">OK</button>
                        </template>
                        <template v-else>
                            <span class="font-medium text-indigo-600">{{ form.slug || 'tu-dong-tao' }}</span>
                            <button type="button" class="text-xs font-semibold text-indigo-600 hover:underline" @click="editingSlug = true">Sửa</button>
                        </template>
                    </div>
                    <p v-if="errors.slug" class="px-1 text-xs text-rose-600">{{ errors.slug[0] }}</p>
                </div>

                <MetaBox title="Mô tả tour">
                    <textarea v-model="form.description" rows="6" placeholder="Mô tả hành trình, điểm đến, trải nghiệm…" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none"></textarea>
                </MetaBox>

                <!-- Album -->
                <MetaBox title="Thư viện ảnh (Album)">
                    <template #header-action><span class="text-xs text-slate-400">{{ album.length }} ảnh</span></template>
                    <div v-if="!isEdit" class="rounded-lg border border-dashed border-slate-300 px-4 py-6 text-center text-xs text-slate-400">Lưu tour trước khi thêm ảnh album.</div>
                    <div v-else class="grid grid-cols-3 gap-3 sm:grid-cols-4">
                        <div v-for="img in album" :key="img.id" class="group relative aspect-square overflow-hidden rounded-lg border border-slate-200">
                            <img :src="img.url" :alt="img.alt || ''" class="h-full w-full object-cover" />
                            <button type="button" class="absolute right-1.5 top-1.5 flex h-7 w-7 items-center justify-center rounded-full bg-rose-600 text-white opacity-0 transition group-hover:opacity-100" @click="removeAlbum(img)"><AppIcon name="trash" class="h-3.5 w-3.5" /></button>
                        </div>
                        <label class="flex aspect-square cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-slate-300 text-center transition hover:border-indigo-400 hover:bg-indigo-50/40">
                            <AppIcon name="plus" class="h-6 w-6 text-slate-400" />
                            <span class="mt-1 text-xs font-medium text-slate-500">{{ uploadingAlbum ? 'Đang tải…' : 'Thêm ảnh' }}</span>
                            <input type="file" accept="image/*" multiple class="hidden" @change="onAlbum" />
                        </label>
                    </div>
                </MetaBox>

                <SeoMetaBox
                    v-model:keyword="form.focus_keyword"
                    v-model:metaTitle="form.meta_title"
                    v-model:metaDescription="form.meta_description"
                    v-model:noindex="form.noindex"
                    :title="form.name" :slug="form.slug" :content="form.description" url-base="/tours/"
                />
            </div>

            <!-- SIDEBAR -->
            <div class="space-y-5">
                <MetaBox title="Đăng tour">
                    <div class="flex flex-col gap-2">
                        <a v-if="isEdit && form.slug" :href="`/tours/${form.slug}`" target="_blank" class="text-center text-xs font-medium text-indigo-600 hover:underline">Xem trên trang public ↗</a>
                        <button type="button" :disabled="saving" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 disabled:opacity-60" @click="save">
                            <span v-if="saving" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                            <AppIcon v-else name="check" class="h-4 w-4" />
                            {{ isEdit ? 'Cập nhật tour' : 'Tạo tour' }}
                        </button>
                    </div>
                </MetaBox>

                <MetaBox title="Giá tour">
                    <div class="space-y-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">VND (₫)</p>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-500">Người lớn</label>
                                <input v-model.number="form.price_adult_vnd" type="number" min="0" step="100000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" :class="errors.price_adult_vnd && 'border-rose-400'" />
                                <p v-if="errors.price_adult_vnd" class="mt-1 text-xs text-rose-600">{{ errors.price_adult_vnd[0] }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-500">Trẻ em</label>
                                <input v-model.number="form.price_child_vnd" type="number" min="0" step="100000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" :class="errors.price_child_vnd && 'border-rose-400'" />
                                <p v-if="errors.price_child_vnd" class="mt-1 text-xs text-rose-600">{{ errors.price_child_vnd[0] }}</p>
                            </div>
                        </div>

                        <p class="pt-1 text-xs font-semibold uppercase tracking-wide text-slate-400">USD ($)</p>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-500">Người lớn</label>
                                <input v-model.number="form.price_adult_usd" type="number" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" :class="errors.price_adult_usd && 'border-rose-400'" />
                                <p v-if="errors.price_adult_usd" class="mt-1 text-xs text-rose-600">{{ errors.price_adult_usd[0] }}</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-500">Trẻ em</label>
                                <input v-model.number="form.price_child_usd" type="number" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" :class="errors.price_child_usd && 'border-rose-400'" />
                                <p v-if="errors.price_child_usd" class="mt-1 text-xs text-rose-600">{{ errors.price_child_usd[0] }}</p>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 pt-3">
                            <label class="mb-1 block text-xs font-medium text-slate-500">Số ngày</label>
                            <input v-model.number="form.duration_days" type="number" min="1" max="365" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none" :class="errors.duration_days && 'border-rose-400'" />
                            <p v-if="errors.duration_days" class="mt-1 text-xs text-rose-600">{{ errors.duration_days[0] }}</p>
                        </div>
                    </div>
                </MetaBox>

                <FeaturedImageBox :image-url="featuredUrl" :uploading="uploadingFeatured" :disabled="!isEdit" hint="Lưu tour trước khi thêm ảnh." @upload="onFeatured" @remove="removeFeatured" />
            </div>
        </div>
    </div>
</template>
