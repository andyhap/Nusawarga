<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';

const page = usePage();
const appName = computed(() => page.props.app?.name ?? 'Nusawarga');
const rtLabel = computed(
    () => page.props.app?.rt_label ?? 'RT 66 Sangatta Utara',
);
</script>

<template>
    <div class="flex items-center gap-2.5">
        <div
            class="flex aspect-square size-8 shrink-0 items-center justify-center rounded-xl bg-emerald-700 text-white"
        >
            <AppLogoIcon class="size-4" />
        </div>
        <div class="grid min-w-0 flex-1 text-left leading-tight">
            <span class="truncate text-sm font-bold text-emerald-700">{{
                appName
            }}</span>
            <span class="truncate text-xs text-slate-600">{{ rtLabel }}</span>
        </div>
    </div>
</template>
