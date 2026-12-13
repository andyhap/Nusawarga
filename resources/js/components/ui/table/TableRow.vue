<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

const props = defineProps<{
    class?: HTMLAttributes['class'];
}>();
</script>

<template>
    <tr
        data-slot="table-row"
        :class="
            cn(
                'border-b border-slate-200 transition-colors hover:bg-slate-50/70 data-[state=selected]:bg-emerald-50/50',
                props.class,
            )
        "
    >
        <slot />
    </tr>
</template>
