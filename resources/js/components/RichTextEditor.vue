<script setup>
import { onMounted, ref, watch } from 'vue';
import AppIcon from './AppIcon.vue';

const props = defineProps({ modelValue: { type: String, default: '' } });
const emit = defineEmits(['update:modelValue']);

const el = ref(null);

function sync() {
    emit('update:modelValue', el.value.innerHTML);
}
function cmd(command, value = null) {
    el.value.focus();
    document.execCommand(command, false, value);
    sync();
}
function block(tag) {
    el.value.focus();
    document.execCommand('formatBlock', false, tag);
    sync();
}
function link() {
    const url = window.prompt('Nhập URL liên kết:', 'https://');
    if (url) cmd('createLink', url);
}

onMounted(() => { el.value.innerHTML = props.modelValue || ''; });
watch(() => props.modelValue, (v) => {
    if (el.value && document.activeElement !== el.value && v !== el.value.innerHTML) {
        el.value.innerHTML = v || '';
    }
});

const tools = [
    { t: 'block', a: 'p', label: '¶', title: 'Đoạn văn' },
    { t: 'block', a: 'h2', label: 'H2', title: 'Tiêu đề 2' },
    { t: 'block', a: 'h3', label: 'H3', title: 'Tiêu đề 3' },
];
</script>

<template>
    <div class="overflow-hidden rounded-lg border border-slate-300 bg-white focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20">
        <!-- Toolbar -->
        <div class="flex flex-wrap items-center gap-0.5 border-b border-slate-200 bg-slate-50 px-2 py-1.5">
            <button type="button" class="rounded px-2 py-1 text-sm font-bold text-slate-600 hover:bg-slate-200" title="Đậm" @click="cmd('bold')">B</button>
            <button type="button" class="rounded px-2 py-1 text-sm italic text-slate-600 hover:bg-slate-200" title="Nghiêng" @click="cmd('italic')">I</button>
            <button type="button" class="rounded px-2 py-1 text-sm text-slate-600 underline hover:bg-slate-200" title="Gạch chân" @click="cmd('underline')">U</button>
            <span class="mx-1 h-5 w-px bg-slate-300"></span>
            <button v-for="b in tools" :key="b.a" type="button" class="rounded px-2 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-200" :title="b.title" @click="block(b.a)">{{ b.label }}</button>
            <span class="mx-1 h-5 w-px bg-slate-300"></span>
            <button type="button" class="rounded px-2 py-1 text-slate-600 hover:bg-slate-200" title="Danh sách" @click="cmd('insertUnorderedList')">• —</button>
            <button type="button" class="rounded px-2 py-1 text-slate-600 hover:bg-slate-200" title="Danh sách số" @click="cmd('insertOrderedList')">1.</button>
            <button type="button" class="rounded px-2 py-1 text-slate-600 hover:bg-slate-200" title="Trích dẫn" @click="block('blockquote')">❝</button>
            <button type="button" class="rounded px-2 py-1 text-slate-600 hover:bg-slate-200" title="Liên kết" @click="link"><AppIcon name="external" class="h-4 w-4" /></button>
            <button type="button" class="rounded px-2 py-1 text-xs text-slate-500 hover:bg-slate-200" title="Xoá định dạng" @click="cmd('removeFormat')">✕ format</button>
        </div>

        <!-- Editable area -->
        <div
            ref="el"
            contenteditable="true"
            class="prose-editor min-h-[280px] max-w-none px-4 py-3 text-sm leading-relaxed text-slate-800 focus:outline-none"
            @input="sync"
            @blur="sync"
        ></div>
    </div>
</template>

<style scoped>
.prose-editor :deep(h2) { font-size: 1.35rem; font-weight: 700; margin: 0.8em 0 0.4em; color: #1e293b; }
.prose-editor :deep(h3) { font-size: 1.1rem; font-weight: 700; margin: 0.7em 0 0.3em; color: #1e293b; }
.prose-editor :deep(p) { margin: 0.5em 0; }
.prose-editor :deep(ul) { list-style: disc; padding-left: 1.4em; margin: 0.5em 0; }
.prose-editor :deep(ol) { list-style: decimal; padding-left: 1.4em; margin: 0.5em 0; }
.prose-editor :deep(blockquote) { border-left: 3px solid #c7d2fe; padding-left: 1em; color: #64748b; font-style: italic; margin: 0.6em 0; }
.prose-editor :deep(a) { color: #4f46e5; text-decoration: underline; }
.prose-editor:empty::before { content: 'Viết nội dung bài viết tại đây…'; color: #94a3b8; }
</style>
