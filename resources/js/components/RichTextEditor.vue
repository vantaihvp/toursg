<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import AppIcon from './AppIcon.vue';

const props = defineProps({
    modelValue: { type: String, default: '' },
    placeholder: { type: String, default: 'Viết nội dung bài viết tại đây…' },
});
const emit = defineEmits(['update:modelValue']);

const el = ref(null);
const root = ref(null);

// The empty-state hint lives in CSS (:empty::before), which can only read a
// custom property — so hand it over as a quoted CSS string.
const placeholderCss = computed(() => JSON.stringify(props.placeholder));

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

/* ── Text colour ──────────────────────────────────────────────────────────
   Opening the swatch popover (and especially the native colour input) moves
   focus out of the editable area, which drops the caret/selection. Stash the
   range on the way out and put it back before running the command. */
const openPalette = ref(null); // 'fore' | 'hilite' | null
const savedRange = ref(null);

function saveSelection() {
    const sel = window.getSelection();
    if (sel?.rangeCount && el.value?.contains(sel.getRangeAt(0).commonAncestorContainer)) {
        savedRange.value = sel.getRangeAt(0).cloneRange();
    }
}
function restoreSelection() {
    const sel = window.getSelection();
    // Controls that call mousedown.prevent never lose focus, so the caret is
    // still where the user left it — reinstating savedRange there would drag
    // it back to whatever was stashed last. Only the controls that DO steal
    // focus (the selects, the native colour input) need the stash. Read this
    // before focus(), which would make the editor active either way.
    const keepLive = document.activeElement === el.value
        && sel?.rangeCount
        && el.value.contains(sel.getRangeAt(0).commonAncestorContainer);

    el.value.focus();
    if (keepLive) return;

    const range = savedRange.value;
    if (!range) return;
    sel.removeAllRanges();
    sel.addRange(range);
}
/* Runs a command in CSS mode. Without styleWithCSS these emit legacy tags
   (<font color>, align attributes); with it they produce inline styles, which
   is what the public pages render through v-html. */
function runStyled(command, value = null) {
    restoreSelection();
    document.execCommand('styleWithCSS', false, true);
    document.execCommand(command, false, value);
    document.execCommand('styleWithCSS', false, false);
    sync();
}
function applyColor(command, value) {
    runStyled(command, value);
    openPalette.value = null;
}
function togglePalette(which) {
    saveSelection();
    openPalette.value = openPalette.value === which ? null : which;
}

/* execCommand has no "reset this property" verb, and browsers reject a value
   of `inherit`, so strip the property off every styled node the selection
   spans (plus any legacy <font color>/<font face> left by older content). */
function clearStyle(prop, legacyAttr = null) {
    restoreSelection();
    const sel = window.getSelection();
    if (!sel.rangeCount) { openPalette.value = null; return; }
    const range = sel.getRangeAt(0);

    el.value.querySelectorAll('[style]').forEach((n) => {
        if (!range.intersectsNode(n)) return;
        n.style.removeProperty(prop);
        if (!n.getAttribute('style')) n.removeAttribute('style');
    });
    if (legacyAttr) {
        el.value.querySelectorAll(`font[${legacyAttr}]`).forEach((n) => {
            if (range.intersectsNode(n)) n.removeAttribute(legacyAttr);
        });
    }
    sync();
    openPalette.value = null;
}

/* Only the faces the site actually loads — MesquiteStd is declared in the
   theme but its font file is missing, so offering it would silently render as
   the Playfair fallback.
   `vn` records whether the face ships Vietnamese glyphs (checked against the
   Google subsets and the self-hosted cmaps). Everything except Playfair lacks
   them, so accented characters drop to a system fallback mid-word — the label
   warns the author before they pick one for Vietnamese copy. */
const fonts = [
    { label: 'Poppins (mặc định)', value: 'Poppins, sans-serif', vn: false },
    { label: 'Playfair Display', value: "'Playfair Display', serif", vn: true },
    { label: 'Young Serif', value: "'Young Serif', serif", vn: false },
    { label: 'Pirata One', value: "'Pirata One', serif", vn: false },
    { label: 'Yellowtail', value: 'Yellowtail, cursive', vn: false },
    { label: 'Stuffing', value: 'Stuffing, serif', vn: false },
    { label: 'Runavess Demo', value: "'Runavess Demo', serif", vn: false },
];

function applyFont(value) {
    if (!value) return;
    if (value === '__reset__') return clearStyle('font-family', 'face');
    runStyled('fontName', value);
}

/* ── Font size ────────────────────────────────────────────────────────────
   execCommand('fontSize') only speaks the legacy 1–7 scale, so ask for size 7
   with styleWithCSS OFF (which reliably emits <font size="7">), then rewrite
   those markers to the real size. Letting execCommand do the splitting is what
   keeps multi-paragraph selections valid. */
const fontSizes = ['12px', '14px', '16px', '18px', '20px', '24px', '30px', '36px', '48px'];

function applyFontSize(size) {
    if (!size) return;
    if (size === '__reset__') return clearStyle('font-size', 'size');
    restoreSelection();
    document.execCommand('styleWithCSS', false, false);
    document.execCommand('fontSize', false, '7');
    el.value.querySelectorAll('font[size="7"]').forEach((node) => {
        const span = document.createElement('span');
        span.style.fontSize = size;
        while (node.firstChild) span.appendChild(node.firstChild);
        node.replaceWith(span);
    });
    sync();
}

/* ── Tables ───────────────────────────────────────────────────────────────
   Cells get a <br> so they have a clickable line box; an empty <td> is not
   reachable with the caret in most browsers. The trailing paragraph gives the
   author somewhere to continue typing after the table. */
const tableGrid = { rows: 8, cols: 6 };
const hoverCell = ref({ r: 0, c: 0 });
const tableHeader = ref(true);

function buildTable(rows, cols, withHeader) {
    const cell = (tag) => `<${tag}><br></${tag}>`;
    const rowOf = (tag, n) => '<tr>' + Array.from({ length: n }, () => cell(tag)).join('') + '</tr>';
    let html = '<table>';
    if (withHeader) html += '<thead>' + rowOf('th', cols) + '</thead>';
    html += '<tbody>';
    for (let r = 0; r < Math.max(withHeader ? rows - 1 : rows, 1); r++) html += rowOf('td', cols);
    return html + '</tbody></table><p><br></p>';
}

function insertTable(rows, cols) {
    restoreSelection();
    document.execCommand('insertHTML', false, buildTable(rows, cols, tableHeader.value));
    openPalette.value = null;
    hoverCell.value = { r: 0, c: 0 };
    sync();
    updateContext();
}

/* The row/column commands work on the cell holding the caret. execCommand has
   no table verbs at all, so these edit the DOM directly and then re-sync. */
function currentCell() {
    const sel = window.getSelection();
    if (!sel?.rangeCount) return null;
    let node = sel.getRangeAt(0).startContainer;
    if (node.nodeType === Node.TEXT_NODE) node = node.parentNode;
    if (!node?.closest || !el.value?.contains(node)) return null;
    return node.closest('td, th');
}

const inTable = ref(false);
function updateContext() {
    inTable.value = !!currentCell();
}

function newCell(tag) {
    const cell = document.createElement(tag);
    cell.innerHTML = '<br>';
    return cell;
}

function addRow(where) {
    const cell = currentCell();
    if (!cell) return;
    const row = cell.parentElement;
    const fresh = document.createElement('tr');
    for (let i = 0; i < row.cells.length; i++) fresh.appendChild(newCell('td'));
    row.parentElement.insertBefore(fresh, where === 'above' ? row : row.nextSibling);
    sync();
}

function addColumn(where) {
    const cell = currentCell();
    if (!cell) return;
    const index = cell.cellIndex;
    Array.from(cell.closest('table').rows).forEach((row) => {
        const ref = row.cells[index];
        // Match the neighbour so a header row keeps getting <th>, not <td>.
        const fresh = newCell(ref?.tagName === 'TH' ? 'th' : 'td');
        row.insertBefore(fresh, where === 'left' ? ref : (ref ? ref.nextSibling : null));
    });
    sync();
}

function deleteRow() {
    const cell = currentCell();
    if (!cell) return;
    const table = cell.closest('table');
    if (table.rows.length <= 1) return deleteTable();
    cell.parentElement.remove();
    sync();
    updateContext();
}

function deleteColumn() {
    const cell = currentCell();
    if (!cell) return;
    const index = cell.cellIndex;
    const table = cell.closest('table');
    if ((table.rows[0]?.cells.length ?? 0) <= 1) return deleteTable();
    Array.from(table.rows).forEach((row) => row.cells[index]?.remove());
    sync();
    updateContext();
}

function deleteTable() {
    currentCell()?.closest('table')?.remove();
    sync();
    updateContext();
}

const tableOps = [
    { label: '+ Hàng trên', run: () => addRow('above') },
    { label: '+ Hàng dưới', run: () => addRow('below') },
    { label: '+ Cột trái', run: () => addColumn('left') },
    { label: '+ Cột phải', run: () => addColumn('right') },
    { label: '− Xoá hàng', run: deleteRow, danger: true },
    { label: '− Xoá cột', run: deleteColumn, danger: true },
    { label: '✕ Xoá bảng', run: deleteTable, danger: true },
];

const alignments = [
    { cmdName: 'justifyLeft', title: 'Canh trái', icon: 'align-left' },
    { cmdName: 'justifyCenter', title: 'Canh giữa', icon: 'align-center' },
    { cmdName: 'justifyRight', title: 'Canh phải', icon: 'align-right' },
    { cmdName: 'justifyFull', title: 'Canh đều', icon: 'align-justify' },
];

function onDocPointerDown(e) {
    if (openPalette.value && root.value && !root.value.contains(e.target)) {
        openPalette.value = null;
    }
}
onMounted(() => document.addEventListener('pointerdown', onDocPointerDown));
onBeforeUnmount(() => document.removeEventListener('pointerdown', onDocPointerDown));

// Site palette first (so authors stay on-brand), then neutrals.
const swatches = [
    { c: '#c34a24', n: 'Rust' },
    { c: '#d9663a', n: 'Rust nhạt' },
    { c: '#3a8b81', n: 'Teal' },
    { c: '#1e5b53', n: 'Teal đậm' },
    { c: '#e7ad3c', n: 'Mustard' },
    { c: '#47392a', n: 'Ink' },
    { c: '#0f172a', n: 'Đen' },
    { c: '#64748b', n: 'Xám' },
    { c: '#dc2626', n: 'Đỏ' },
    { c: '#2563eb', n: 'Xanh dương' },
    { c: '#16a34a', n: 'Xanh lá' },
    { c: '#ffffff', n: 'Trắng' },
];

onMounted(() => { el.value.innerHTML = props.modelValue || ''; });
watch(() => props.modelValue, (v) => {
    if (el.value && document.activeElement !== el.value && v !== el.value.innerHTML) {
        el.value.innerHTML = v || '';
    }
});

const tools = [
    { t: 'block', a: 'p', label: '¶', title: 'Đoạn văn' },
    { t: 'block', a: 'h1', label: 'H1', title: 'Tiêu đề 1' },
    { t: 'block', a: 'h2', label: 'H2', title: 'Tiêu đề 2' },
    { t: 'block', a: 'h3', label: 'H3', title: 'Tiêu đề 3' },
    { t: 'block', a: 'h4', label: 'H4', title: 'Tiêu đề 4' },
];
</script>

<template>
    <div ref="root" class="rounded-lg border border-slate-300 bg-white focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20">
        <!-- Toolbar -->
        <div class="flex flex-wrap items-center gap-0.5 rounded-t-lg border-b border-slate-200 bg-slate-50 px-2 py-1.5">
            <button type="button" class="rounded px-2 py-1 text-sm font-bold text-slate-600 hover:bg-slate-200" title="Đậm" @click="cmd('bold')">B</button>
            <button type="button" class="rounded px-2 py-1 text-sm italic text-slate-600 hover:bg-slate-200" title="Nghiêng" @click="cmd('italic')">I</button>
            <button type="button" class="rounded px-2 py-1 text-sm text-slate-600 underline hover:bg-slate-200" title="Gạch chân" @click="cmd('underline')">U</button>
            <button type="button" class="rounded px-2 py-1 text-sm text-slate-600 line-through hover:bg-slate-200" title="Gạch ngang" @click="cmd('strikeThrough')">S</button>
            <span class="mx-1 h-5 w-px bg-slate-300"></span>

            <!-- Font picker. Acts as a command menu, not a state display: it
                 resets to its label after each pick because execCommand gives
                 us no reliable read-back of the caret's current face.
                 mousedown fires before the select takes focus, which is the
                 last chance to stash the selection. -->
            <select
                class="max-w-[9.5rem] rounded border border-slate-300 bg-white px-1.5 py-1 text-xs text-slate-600 focus:outline-none"
                title="Phông chữ"
                @mousedown="saveSelection()"
                @change="applyFont($event.target.value); $event.target.selectedIndex = 0"
            >
                <option value="">Phông chữ</option>
                <option v-for="f in fonts" :key="f.label" :value="f.value" :style="{ fontFamily: f.value }">{{ f.label }}{{ f.vn ? '' : ' — không dấu' }}</option>
                <option value="__reset__">— Xoá phông —</option>
            </select>

            <select
                class="rounded border border-slate-300 bg-white px-1.5 py-1 text-xs text-slate-600 focus:outline-none"
                title="Cỡ chữ"
                @mousedown="saveSelection()"
                @change="applyFontSize($event.target.value); $event.target.selectedIndex = 0"
            >
                <option value="">Cỡ chữ</option>
                <option v-for="sz in fontSizes" :key="sz" :value="sz">{{ sz.replace('px', '') }}</option>
                <option value="__reset__">— Xoá cỡ —</option>
            </select>

            <span class="mx-1 h-5 w-px bg-slate-300"></span>
            <button v-for="b in tools" :key="b.a" type="button" class="rounded px-2 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-200" :title="b.title" @click="block(b.a)">{{ b.label }}</button>
            <span class="mx-1 h-5 w-px bg-slate-300"></span>
            <button
                v-for="al in alignments"
                :key="al.cmdName"
                type="button"
                class="rounded px-2 py-1 text-slate-600 hover:bg-slate-200"
                :title="al.title"
                @mousedown.prevent
                @click="runStyled(al.cmdName)"
            ><AppIcon :name="al.icon" class="h-4 w-4" /></button>
            <span class="mx-1 h-5 w-px bg-slate-300"></span>

            <button type="button" class="rounded px-2 py-1 text-slate-600 hover:bg-slate-200" title="Danh sách" @click="cmd('insertUnorderedList')">• —</button>
            <button type="button" class="rounded px-2 py-1 text-slate-600 hover:bg-slate-200" title="Danh sách số" @click="cmd('insertOrderedList')">1.</button>
            <button type="button" class="rounded px-2 py-1 text-slate-600 hover:bg-slate-200" title="Trích dẫn" @click="block('blockquote')">❝</button>
            <button type="button" class="rounded px-2 py-1 text-slate-600 hover:bg-slate-200" title="Liên kết" @click="link"><AppIcon name="external" class="h-4 w-4" /></button>

            <!-- Insert table: hover the grid to choose the size. -->
            <div class="relative">
                <button
                    type="button"
                    class="flex items-center gap-1 rounded px-2 py-1 text-sm text-slate-600 hover:bg-slate-200"
                    :class="openPalette === 'table' ? 'bg-slate-200' : ''"
                    title="Chèn bảng"
                    @mousedown.prevent
                    @click="togglePalette('table')"
                >
                    <span>▦</span>
                    <span class="text-[9px] leading-none text-slate-400">▾</span>
                </button>

                <div
                    v-if="openPalette === 'table'"
                    class="absolute left-0 top-full z-20 mt-1 rounded-lg border border-slate-200 bg-white p-2 shadow-lg"
                    @mousedown.prevent
                    @mouseleave="hoverCell = { r: 0, c: 0 }"
                >
                    <div v-for="r in tableGrid.rows" :key="r" class="flex">
                        <button
                            v-for="c in tableGrid.cols"
                            :key="c"
                            type="button"
                            class="m-px h-4 w-4 rounded-[2px] border"
                            :class="r <= hoverCell.r && c <= hoverCell.c
                                ? 'border-indigo-500 bg-indigo-200'
                                : 'border-slate-300 bg-slate-50'"
                            @mouseenter="hoverCell = { r, c }"
                            @click="insertTable(r, c)"
                        ></button>
                    </div>
                    <div class="mt-2 flex items-center justify-between gap-3 border-t border-slate-100 pt-2 text-xs text-slate-500">
                        <label class="flex cursor-pointer items-center gap-1.5">
                            <input v-model="tableHeader" type="checkbox" class="rounded border-slate-300" />
                            <span>Hàng tiêu đề</span>
                        </label>
                        <span class="tabular-nums">{{ hoverCell.r || 0 }} × {{ hoverCell.c || 0 }}</span>
                    </div>
                </div>
            </div>
            <span class="mx-1 h-5 w-px bg-slate-300"></span>

            <!-- Text colour + highlight. mousedown.prevent keeps the caret in
                 the editable area so the command has something to act on. -->
            <div v-for="pal in [
                    { key: 'fore', cmdName: 'foreColor', title: 'Màu chữ', glyph: 'A' },
                    { key: 'hilite', cmdName: 'hiliteColor', title: 'Tô nền chữ', glyph: '▨' },
                 ]" :key="pal.key" class="relative">
                <button
                    type="button"
                    class="flex items-center gap-1 rounded px-2 py-1 text-sm font-bold text-slate-600 hover:bg-slate-200"
                    :class="openPalette === pal.key ? 'bg-slate-200' : ''"
                    :title="pal.title"
                    @mousedown.prevent
                    @click="togglePalette(pal.key)"
                >
                    <span>{{ pal.glyph }}</span>
                    <span class="text-[9px] leading-none text-slate-400">▾</span>
                </button>

                <div
                    v-if="openPalette === pal.key"
                    class="absolute left-0 top-full z-20 mt-1 w-52 rounded-lg border border-slate-200 bg-white p-2 shadow-lg"
                    @mousedown.prevent
                >
                    <div class="grid grid-cols-6 gap-1">
                        <button
                            v-for="sw in swatches"
                            :key="sw.c"
                            type="button"
                            class="h-6 w-6 rounded border border-slate-300 transition hover:scale-110"
                            :style="{ backgroundColor: sw.c }"
                            :title="sw.n"
                            @click="applyColor(pal.cmdName, sw.c)"
                        ></button>
                    </div>
                    <div class="mt-2 flex items-center gap-2 border-t border-slate-100 pt-2">
                        <label class="flex flex-1 cursor-pointer items-center gap-1.5 text-xs text-slate-500">
                            <input
                                type="color"
                                class="h-6 w-8 cursor-pointer rounded border border-slate-300 bg-white p-0"
                                @input="applyColor(pal.cmdName, $event.target.value)"
                            />
                            <span>Tuỳ chọn</span>
                        </label>
                        <button
                            type="button"
                            class="rounded px-2 py-1 text-xs text-slate-500 hover:bg-slate-100"
                            @click="pal.key === 'fore' ? clearStyle('color', 'color') : clearStyle('background-color')"
                        >Xoá màu</button>
                    </div>
                </div>
            </div>

            <span class="mx-1 h-5 w-px bg-slate-300"></span>
            <button type="button" class="rounded px-2 py-1 text-xs text-slate-500 hover:bg-slate-200" title="Xoá định dạng" @click="cmd('removeFormat')">✕ format</button>
        </div>

        <!-- Table controls, only while the caret sits inside a table. -->
        <div v-if="inTable" class="flex flex-wrap items-center gap-1 border-b border-slate-200 bg-indigo-50/60 px-2 py-1.5 text-xs">
            <span class="mr-1 font-semibold text-indigo-700">Bảng:</span>
            <button v-for="op in tableOps" :key="op.label" type="button"
                class="rounded border border-slate-300 bg-white px-2 py-1 text-slate-600 hover:bg-slate-100"
                :class="op.danger ? 'text-rose-600 hover:bg-rose-50' : ''"
                @mousedown.prevent @click="op.run()">{{ op.label }}</button>
        </div>

        <!-- Editable area -->
        <div
            ref="el"
            contenteditable="true"
            class="prose-editor min-h-[280px] max-w-none rounded-b-lg px-4 py-3 text-sm leading-relaxed text-slate-800 focus:outline-none"
            :style="{ '--rte-placeholder': placeholderCss }"
            @input="sync"
            @blur="sync"
            @keyup="updateContext"
            @mouseup="updateContext"
        ></div>
    </div>
</template>

<style scoped>
.prose-editor :deep(h1) { font-size: 1.7rem; font-weight: 800; margin: 0.9em 0 0.45em; color: #0f172a; }
.prose-editor :deep(h2) { font-size: 1.35rem; font-weight: 700; margin: 0.8em 0 0.4em; color: #1e293b; }
.prose-editor :deep(h3) { font-size: 1.1rem; font-weight: 700; margin: 0.7em 0 0.3em; color: #1e293b; }
.prose-editor :deep(h4) { font-size: 0.98rem; font-weight: 700; margin: 0.6em 0 0.25em; color: #334155; }
.prose-editor :deep(p) { margin: 0.5em 0; }
.prose-editor :deep(ul) { list-style: disc; padding-left: 1.4em; margin: 0.5em 0; }
.prose-editor :deep(ol) { list-style: decimal; padding-left: 1.4em; margin: 0.5em 0; }
.prose-editor :deep(blockquote) { border-left: 3px solid #c7d2fe; padding-left: 1em; color: #64748b; font-style: italic; margin: 0.6em 0; }
.prose-editor :deep(a) { color: #4f46e5; text-decoration: underline; }
.prose-editor :deep(table) { width: 100%; border-collapse: collapse; margin: 0.8em 0; }
/* min-width keeps an empty cell big enough to aim the caret at. */
.prose-editor :deep(th), .prose-editor :deep(td) { border: 1px solid #cbd5e1; padding: 0.4em 0.6em; min-width: 3rem; vertical-align: top; }
.prose-editor :deep(th) { background: #f1f5f9; font-weight: 700; text-align: left; }
.prose-editor:empty::before { content: var(--rte-placeholder, 'Viết nội dung tại đây…'); color: #94a3b8; }
</style>
