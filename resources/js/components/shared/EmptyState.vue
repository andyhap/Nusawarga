<script setup lang="ts">
import { Inbox } from '@lucide/vue';
import type { Component } from 'vue';
import { computed } from 'vue';

const props = defineProps<{
    title: string;
    description?: string;
    icon?: Component;
}>();

const resolvedIcon = computed(() => props.icon ?? Inbox);
</script>

<template>
    <div
        class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-white px-6 py-10 text-center"
    >
        <div
            class="flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-500 duration-200 ease-out motion-safe:animate-in motion-safe:fade-in-0 motion-safe:zoom-in-90"
            aria-hidden="true"
        >
            <component :is="resolvedIcon" class="size-6" />
        </div>

        <h3 class="mt-4 text-base font-semibold text-slate-900">
            {{ title }}
        </h3>

        <p
            v-if="description"
            class="mt-1.5 max-w-md text-sm leading-relaxed text-slate-600"
        >
            {{ description }}
        </p>

        <div
            v-if="$slots.action || $slots.default"
            class="mt-5 flex flex-wrap items-center justify-center gap-2"
        >
            <slot name="action" />
            <slot />
        </div>
    </div>
</template>
