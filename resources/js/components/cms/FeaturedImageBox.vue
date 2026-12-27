<script setup>
import MetaBox from './MetaBox.vue';
import AppIcon from '../AppIcon.vue';
import { useI18n } from '../../i18n';

const { t } = useI18n();

const props = defineProps({
    imageUrl: { type: String, default: null },
    uploading: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    hint: { type: String, default: '' },
});
const emit = defineEmits(['upload', 'remove']);

function onChange(e) {
    const file = e.target.files?.[0];
    if (file) emit('upload', file);
    e.target.value = '';
}
</script>

<template>
    <MetaBox :title="t('featuredBox.title')">
        <div v-if="disabled" class="rounded-lg border border-dashed border-slate-300 px-4 py-6 text-center text-xs text-slate-400">
            {{ hint || t('featuredBox.hintDefault') }}
        </div>
        <template v-else>
            <div v-if="imageUrl" class="space-y-2">
                <img :src="imageUrl" alt="featured" class="w-full rounded-lg border border-slate-200 object-cover" />
                <button type="button" class="text-xs font-medium text-rose-600 hover:underline" @click="emit('remove')">{{ t('featuredBox.remove') }}</button>
            </div>
            <label v-else class="flex h-32 cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-slate-300 text-center transition hover:border-indigo-400 hover:bg-indigo-50/40">
                <AppIcon name="plus" class="h-6 w-6 text-slate-400" />
                <span class="mt-1 text-xs font-medium text-slate-600">{{ uploading ? t('common.loading') : t('featuredBox.set') }}</span>
                <input type="file" accept="image/*" class="hidden" @change="onChange" />
            </label>
        </template>
    </MetaBox>
</template>
