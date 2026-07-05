<script setup>
import { useToast } from '../composables/useToast';
import AppIcon from './AppIcon.vue';

const toast = useToast();

const styles = {
    success: { ring: 'ring-emerald-200', icon: 'text-emerald-600', name: 'check' },
    error: { ring: 'ring-rose-200', icon: 'text-rose-600', name: 'warning' },
    info: { ring: 'ring-sky-200', icon: 'text-sky-600', name: 'info' },
};
</script>

<template>
    <div class="pointer-events-none fixed inset-x-0 top-4 z-50 flex flex-col items-center gap-2 px-4 sm:items-end sm:pr-6">
        <TransitionGroup
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-4"
            enter-to-class="translate-y-0 opacity-100 sm:translate-x-0"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-for="t in toast.items"
                :key="t.id"
                class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl bg-white p-4 shadow-lg ring-1"
                :class="styles[t.type].ring"
            >
                <AppIcon :name="styles[t.type].name" class="mt-0.5 h-5 w-5 shrink-0" :class="styles[t.type].icon" />
                <p class="flex-1 text-sm text-slate-700">{{ t.message }}</p>
                <button class="text-slate-400 hover:text-slate-600" @click="toast.remove(t.id)">
                    <AppIcon name="close" class="h-4 w-4" />
                </button>
            </div>
        </TransitionGroup>
    </div>
</template>
