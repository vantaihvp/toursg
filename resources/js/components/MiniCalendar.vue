<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    modelValue: { type: Date, default: null },
    compact: { type: Boolean, default: false },
});
const emit = defineEmits(['update:modelValue']);

const today = new Date();
today.setHours(0, 0, 0, 0);

const base = props.modelValue ?? today;
const viewYear = ref(base.getFullYear());
const viewMonth = ref(base.getMonth());

const monthNames = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December',
];
const weekdays = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];

function sameDay(a, b) {
    return a && b && a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth() && a.getDate() === b.getDate();
}

const cells = computed(() => {
    const startDow = new Date(viewYear.value, viewMonth.value, 1).getDay();
    const daysInMonth = new Date(viewYear.value, viewMonth.value + 1, 0).getDate();
    const prevDays = new Date(viewYear.value, viewMonth.value, 0).getDate();
    const out = [];
    for (let i = startDow - 1; i >= 0; i--) out.push({ day: prevDays - i, muted: true });
    for (let d = 1; d <= daysInMonth; d++) {
        out.push({ day: d, muted: false, date: new Date(viewYear.value, viewMonth.value, d) });
    }
    let t = 1;
    while (out.length < 42) out.push({ day: t++, muted: true });
    return out;
});

function isPast(cell) {
    return cell.date && cell.date < today;
}
function isSelected(cell) {
    return cell.date && sameDay(cell.date, props.modelValue);
}
function isToday(cell) {
    return cell.date && sameDay(cell.date, today);
}
function pick(cell) {
    if (cell.muted || isPast(cell)) return;
    emit('update:modelValue', cell.date);
}
function prev() {
    if (viewMonth.value === 0) { viewMonth.value = 11; viewYear.value--; }
    else viewMonth.value--;
}
function next() {
    if (viewMonth.value === 11) { viewMonth.value = 0; viewYear.value++; }
    else viewMonth.value++;
}
</script>

<template>
    <div>
        <div class="flex items-center justify-between" :class="compact ? 'mb-1.5' : 'mb-3'">
            <button type="button" class="rounded-md p-1 text-teal-ink transition hover:bg-teal/10" @click="prev">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" :class="compact ? 'h-3.5 w-3.5' : 'h-4 w-4'"><path d="M15 6l-6 6 6 6" /></svg>
            </button>
            <p class="font-display font-bold text-teal-ink" :class="compact ? 'text-sm' : 'text-lg'">{{ monthNames[viewMonth] }} {{ viewYear }}</p>
            <button type="button" class="rounded-md p-1 text-teal-ink transition hover:bg-teal/10" @click="next">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" :class="compact ? 'h-3.5 w-3.5' : 'h-4 w-4'"><path d="M9 6l6 6-6 6" /></svg>
            </button>
        </div>

        <div class="grid grid-cols-7 text-center" :class="compact ? 'gap-0.5' : 'gap-1'">
            <span v-for="w in weekdays" :key="w" class="font-semibold text-ink/50" :class="compact ? 'text-[10px]' : 'py-1 text-xs'">{{ w }}</span>
            <button
                v-for="(cell, i) in cells"
                :key="i"
                type="button"
                :disabled="cell.muted || isPast(cell)"
                class="flex items-center justify-center rounded-full transition"
                :class="[
                    compact ? 'h-7 text-xs' : 'h-9 text-sm',
                    cell.muted || isPast(cell) ? 'cursor-default text-ink/25' : 'text-ink hover:bg-teal/10',
                    isSelected(cell) ? '!bg-teal font-bold !text-cream-soft shadow' : '',
                    isToday(cell) && !isSelected(cell) ? 'ring-1 ring-teal/50' : '',
                ]"
                @click="pick(cell)"
            >
                {{ cell.day }}
            </button>
        </div>
    </div>
</template>
