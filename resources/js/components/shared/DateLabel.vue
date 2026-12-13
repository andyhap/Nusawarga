<script setup lang="ts">
import { computed } from 'vue';
import { formatDateTime } from '@/lib/format';

const props = withDefaults(
    defineProps<{
        value: string | null | undefined;
        showTime?: boolean;
        fallback?: string;
    }>(),
    {
        showTime: true,
        fallback: '-',
    },
);

const hasValue = computed(
    () => typeof props.value === 'string' && props.value.trim() !== '',
);

const formatted = computed(() =>
    formatDateTime(props.value, props.showTime, props.fallback),
);
</script>

<template>
    <time v-if="hasValue" :datetime="props.value ?? undefined">
        {{ formatted }}
    </time>
    <span v-else>{{ fallback }}</span>
</template>
