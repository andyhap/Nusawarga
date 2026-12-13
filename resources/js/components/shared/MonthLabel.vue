<script setup lang="ts">
import { computed } from 'vue';
import { formatMonthLabel } from '@/lib/format';

const props = withDefaults(
    defineProps<{
        value: string;
        fallback?: string;
    }>(),
    {
        fallback: '-',
    },
);

const formatted = computed(() => formatMonthLabel(props.value, props.fallback));
</script>

<template>
    <span>{{ formatted }}</span>
</template>
