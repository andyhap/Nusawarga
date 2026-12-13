<script setup lang="ts">
import { Home } from '@lucide/vue';
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <Home :class="className" aria-hidden="true" v-bind="$attrs" />
</template>
