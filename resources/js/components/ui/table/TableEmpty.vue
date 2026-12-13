<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';
import TableCell from './TableCell.vue';
import TableRow from './TableRow.vue';

const props = withDefaults(
    defineProps<{
        colspan?: number;
        class?: HTMLAttributes['class'];
    }>(),
    {
        colspan: 1,
    },
);
</script>

<template>
    <TableRow>
        <TableCell
            :colspan="colspan"
            :class="
                cn(
                    'p-6 text-center align-middle text-sm text-slate-500',
                    props.class,
                )
            "
        >
            <slot />
        </TableCell>
    </TableRow>
</template>
