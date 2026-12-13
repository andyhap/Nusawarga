<script setup lang="ts">
import { computed } from 'vue';
import type { StatusModule } from '@/lib/status';
import { getStatusMeta } from '@/lib/status';

const props = withDefaults(
    defineProps<{
        module: StatusModule;
        status: string;
        subType?: string | null;
    }>(),
    {
        subType: null,
    },
);

const meta = computed(() =>
    getStatusMeta(props.module, props.status, props.subType),
);
</script>

<template>
    <span
        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap"
        :class="meta.className"
    >
        {{ meta.label }}
    </span>
</template>
