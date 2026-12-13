<script setup lang="ts">
import { computed } from 'vue';
import { formatRupiah } from '@/lib/format';

const props = defineProps<{
    amount: number;
}>();

const formatted = computed(() => formatRupiah(props.amount));
</script>

<template>
    <span class="tabular-nums">{{ formatted }}</span>
</template>
