<script setup>
import { RouterView } from 'vue-router';
import AppIcon from '../components/AppIcon.vue';
</script>

<template>
    <div class="grid min-h-screen lg:grid-cols-2">
        <!-- Brand panel -->
        <div class="relative hidden overflow-hidden bg-slate-900 lg:flex lg:flex-col lg:justify-between lg:p-12">
            <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full bg-indigo-600/30 blur-3xl"></div>
            <div class="absolute -bottom-32 -left-16 h-96 w-96 rounded-full bg-violet-600/20 blur-3xl"></div>

            <div class="relative flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-linear-to-br from-indigo-500 to-violet-500 shadow-lg shadow-indigo-500/30">
                    <AppIcon name="pin" class="h-6 w-6 text-white" />
                </div>
                <span class="text-lg font-bold text-white">Tour SG</span>
            </div>

            <div class="relative">
                <h2 class="max-w-md text-3xl font-bold leading-tight text-white">
                    Quản lý tour du lịch của bạn, đơn giản và chuyên nghiệp.
                </h2>
                <p class="mt-4 max-w-md text-slate-400">
                    Bảng điều khiển tập trung để tạo, chỉnh sửa và theo dõi toàn bộ tour —
                    nhanh, an toàn, phân quyền rõ ràng.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <div class="flex items-center gap-2 rounded-full bg-white/5 px-3 py-1.5 text-sm text-slate-300 ring-1 ring-white/10">
                        <AppIcon name="check" class="h-4 w-4 text-emerald-400" /> Phân quyền theo vai trò
                    </div>
                    <div class="flex items-center gap-2 rounded-full bg-white/5 px-3 py-1.5 text-sm text-slate-300 ring-1 ring-white/10">
                        <AppIcon name="check" class="h-4 w-4 text-emerald-400" /> Bảo mật Sanctum
                    </div>
                </div>
            </div>

            <p class="relative text-sm text-slate-500">© 2026 Tour SG. All rights reserved.</p>
        </div>

        <!-- Form panel -->
        <div class="flex items-center justify-center bg-slate-50 p-6 sm:p-10">
            <div class="w-full max-w-sm">
                <RouterView />
            </div>
        </div>
    </div>
</template>
