<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue';
import FlashToast from '@/components/FlashToast.vue';

const { title = '', description = '' } = defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="flex min-h-dvh flex-col items-center justify-center bg-slate-100 px-4 py-8 text-slate-900"
    >
        <main class="w-full max-w-md">
            <div class="mb-6 flex justify-center">
                <AppLogo />
            </div>

            <div
                class="w-full rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8"
            >
                <div
                    v-if="title || description"
                    class="mb-6 space-y-1.5 text-center"
                >
                    <h1
                        v-if="title"
                        class="text-xl font-semibold tracking-tight text-slate-900"
                    >
                        {{ title }}
                    </h1>
                    <p v-if="description" class="text-sm text-slate-600">
                        {{ description }}
                    </p>
                </div>

                <slot />
            </div>
        </main>

        <FlashToast />
    </div>
</template>
