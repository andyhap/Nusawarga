<script setup lang="ts">
import { reactiveOmit } from '@vueuse/core';
import type { SwitchRootEmits, SwitchRootProps } from 'reka-ui';
import { SwitchRoot, SwitchThumb, useForwardPropsEmits } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

const props = defineProps<
    SwitchRootProps & { class?: HTMLAttributes['class'] }
>();
const emits = defineEmits<SwitchRootEmits>();

const delegatedProps = reactiveOmit(props, 'class');
const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>

<template>
    <SwitchRoot
        v-slot="slotProps"
        data-slot="switch"
        v-bind="forwarded"
        :class="
            cn(
                'peer relative inline-flex h-6 w-11 shrink-0 items-center rounded-full border-2 border-transparent shadow-xs transition-colors outline-none before:absolute before:-inset-x-1 before:-inset-y-2.5 before:content-[\'\'] focus-visible:ring-[3px] focus-visible:ring-[#047857]/40 disabled:cursor-not-allowed disabled:opacity-50 data-[state=checked]:bg-[#047857] data-[state=unchecked]:bg-slate-300',
                props.class,
            )
        "
    >
        <SwitchThumb
            data-slot="switch-thumb"
            class="pointer-events-none block size-5 rounded-full bg-white shadow-xs ring-0 transition-transform data-[state=checked]:translate-x-5 data-[state=unchecked]:translate-x-0"
        >
            <slot name="thumb" v-bind="slotProps" />
        </SwitchThumb>
    </SwitchRoot>
</template>
