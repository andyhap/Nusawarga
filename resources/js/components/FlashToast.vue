<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { watch } from 'vue';
import { Toaster } from '@/components/ui/sonner';
import {
    initializeFlashToast,
    syncFlashToastProps,
    useFlashVisitToken,
} from '@/lib/flashToast';

initializeFlashToast();

const page = usePage();
const visitToken = useFlashVisitToken();

watch(
    () =>
        [
            visitToken.value,
            page.props.flash?.success ?? null,
            page.props.flash?.error ?? null,
        ] as const,
    ([token, success, error]) => {
        syncFlashToastProps(token, success, error);
    },
    { immediate: true },
);
</script>

<template>
    <Toaster position="top-center" />
</template>
