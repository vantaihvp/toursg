<script setup>
import { onMounted, ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { storeToRefs } from 'pinia';
import { useToursStore } from '../../stores/tours';
import { useAuthStore } from '../../stores/auth';
import { useToast } from '../../composables/useToast';
import { useI18n } from '../../i18n';
import AppIcon from '../../components/AppIcon.vue';
import Badge from '../../components/ui/Badge.vue';
import Pagination from '../../components/ui/Pagination.vue';

const { t } = useI18n();
const PER_PAGE = 10;
const store = useToursStore();
const auth = useAuthStore();
const toast = useToast();
const { items, meta, loading, error } = storeToRefs(store);
const { isAdmin } = storeToRefs(auth);

const search = ref('');
const page = ref(1);
const deletingId = ref(null);
const confirmTour = ref(null);
let searchTimer = null;

function fetchPage() {
    store.fetch({ page: page.value, per_page: PER_PAGE, search: search.value.trim() || undefined });
}

// Debounced server-side search — reset to first page on new query.
watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        page.value = 1;
        fetchPage();
    }, 350);
});

function changePage(p) {
    page.value = p;
    fetchPage();
}

onMounted(fetchPage);

function durationColor(days) {
    if (days <= 2) return 'emerald';
    if (days <= 5) return 'amber';
    return 'indigo';
}

async function confirmDelete() {
    const tour = confirmTour.value;
    if (!tour) return;
    deletingId.value = tour.id;
    try {
        await store.remove(tour.id);
        toast.success(t('tours.deleted', { name: tour.name }));
        // If we removed the last row on a page, step back a page.
        if (items.value.length === 0 && page.value > 1) page.value -= 1;
        fetchPage();
    } catch (e) {
        toast.error(e.response?.data?.message ?? t('tours.deleteFailed'));
    } finally {
        deletingId.value = null;
        confirmTour.value = null;
    }
}
</script>

<template>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ t('tours.title') }}</h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ t(search ? 'tours.subtitleSearch' : 'tours.subtitle', { n: meta?.total ?? 0 }) }}
                </p>
            </div>
            <RouterLink
                to="/admin/tours/create"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-600/20 transition hover:bg-indigo-500"
            >
                <AppIcon name="plus" class="h-4 w-4" /> {{ t('tours.add') }}
            </RouterLink>
        </div>

        <!-- Card -->
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <!-- Toolbar -->
            <div class="border-b border-slate-100 p-4">
                <div class="relative max-w-sm">
                    <AppIcon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="search"
                        type="text"
                        :placeholder="t('tours.searchPh')"
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2 pl-9 pr-3 text-sm transition placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                    />
                </div>
            </div>

            <!-- Error -->
            <p v-if="error" class="px-6 py-4 text-sm text-rose-600">{{ error }}</p>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <th class="px-6 py-3">{{ t('tours.colTour') }}</th>
                            <th class="px-6 py-3">USD</th>
                            <th class="px-6 py-3">VND</th>
                            <th class="px-6 py-3">{{ t('tours.colDuration') }}</th>
                            <th class="px-6 py-3 text-right">{{ t('tours.colActions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <!-- Skeleton -->
                        <template v-if="loading">
                            <tr v-for="i in 6" :key="'sk' + i">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="h-10 w-14 animate-pulse rounded-md bg-slate-100"></div>
                                        <div class="space-y-2">
                                            <div class="h-3 w-40 animate-pulse rounded bg-slate-100"></div>
                                            <div class="h-2.5 w-24 animate-pulse rounded bg-slate-100"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4"><div class="h-3 w-20 animate-pulse rounded bg-slate-100"></div></td>
                                <td class="px-6 py-4"><div class="h-3 w-24 animate-pulse rounded bg-slate-100"></div></td>
                                <td class="px-6 py-4"><div class="h-5 w-16 animate-pulse rounded-full bg-slate-100"></div></td>
                                <td class="px-6 py-4"><div class="ml-auto h-3 w-16 animate-pulse rounded bg-slate-100"></div></td>
                            </tr>
                        </template>

                        <!-- Rows -->
                        <template v-else-if="items.length">
                            <tr v-for="tour in items" :key="tour.id" class="group transition hover:bg-slate-50">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="h-10 w-14 shrink-0 overflow-hidden rounded-md bg-slate-100">
                                            <img v-if="tour.image_url" :src="tour.image_url" :alt="tour.name" class="h-full w-full object-cover" />
                                            <div v-else class="flex h-full w-full items-center justify-center bg-linear-to-br from-indigo-500/10 to-violet-500/10 text-indigo-400">
                                                <AppIcon name="map" class="h-5 w-5" />
                                            </div>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="truncate font-medium text-slate-900">{{ tour.name }}</p>
                                            <p class="truncate text-xs text-slate-400">{{ tour.slug }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="font-semibold text-slate-900">
                                        {{ tour.prices_formatted.adult_usd }}
                                        <span class="text-xs font-normal text-slate-400">{{ t('tourForm.adult') }}</span>
                                        <span v-if="tour.on_sale" class="ml-1 rounded-full bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700">-{{ tour.discount_percent }}%</span>
                                    </p>
                                    <p class="text-xs text-slate-500">
                                        {{ tour.prices_formatted.child_usd }}
                                        <span class="text-slate-400">{{ t('tourForm.child') }}</span>
                                    </p>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="font-semibold text-slate-900">
                                        {{ tour.prices_formatted.adult_vnd }}
                                        <span class="text-xs font-normal text-slate-400">{{ t('tourForm.adult') }}</span>
                                    </p>
                                    <p class="text-xs text-slate-500">
                                        {{ tour.prices_formatted.child_vnd }}
                                        <span class="text-slate-400">{{ t('tourForm.child') }}</span>
                                    </p>
                                </td>
                                <td class="px-6 py-4">
                                    <Badge :color="durationColor(tour.duration_days)">
                                        <AppIcon name="clock" class="h-3.5 w-3.5" /> {{ t('tours.daysBadge', { n: tour.duration_days }) }}
                                    </Badge>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-1">
                                        <RouterLink
                                            :to="`/admin/tours/${tour.id}/edit`"
                                            class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-indigo-50 hover:text-indigo-600"
                                        >
                                            <AppIcon name="pencil" class="h-4 w-4" /> {{ t('common.edit') }}
                                        </RouterLink>
                                        <button
                                            v-if="isAdmin"
                                            class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-rose-50 hover:text-rose-600 disabled:opacity-50"
                                            :disabled="deletingId === tour.id"
                                            @click="confirmTour = tour"
                                        >
                                            <AppIcon name="trash" class="h-4 w-4" /> {{ t('common.delete') }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>

                        <!-- Empty -->
                        <tr v-else>
                            <td colspan="5" class="px-6 py-16">
                                <div class="flex flex-col items-center text-center">
                                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <AppIcon name="map" class="h-7 w-7" />
                                    </div>
                                    <p class="mt-4 font-medium text-slate-900">
                                        {{ search ? t('tours.emptyFound') : t('tours.emptyNone') }}
                                    </p>
                                    <p class="mt-1 text-sm text-slate-400">
                                        {{ search ? t('tours.emptyFoundHint') : t('tours.emptyNoneHint') }}
                                    </p>
                                    <RouterLink
                                        v-if="!search"
                                        to="/admin/tours/create"
                                        class="mt-4 inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500"
                                    >
                                        <AppIcon name="plus" class="h-4 w-4" /> {{ t('tours.add') }}
                                    </RouterLink>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination v-if="!loading" :meta="meta" @change="changePage" />
        </div>

        <!-- Delete confirm modal -->
        <Transition
            enter-active-class="transition duration-150"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-100"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="confirmTour" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @click.self="confirmTour = null">
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-rose-600">
                        <AppIcon name="trash" class="h-6 w-6" />
                    </div>
                    <h3 class="mt-4 text-lg font-bold text-slate-900">{{ t('tours.confirmTitle') }}</h3>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ t('tours.confirmBody', { name: confirmTour.name }) }}
                    </p>
                    <div class="mt-6 flex justify-end gap-3">
                        <button
                            class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100"
                            @click="confirmTour = null"
                        >
                            {{ t('common.cancel') }}
                        </button>
                        <button
                            class="inline-flex items-center gap-2 rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-rose-500 disabled:opacity-60"
                            :disabled="deletingId"
                            @click="confirmDelete"
                        >
                            <span v-if="deletingId" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                            {{ deletingId ? t('common.deleting') : t('tours.deleteBtn') }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </div>
</template>
