<script setup lang="ts">
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';

const props = withDefaults(
    defineProps<{
        id: string;
        label: string;
        error?: string;
        hint?: string;
        required?: boolean;
    }>(),
    {
        error: undefined,
        hint: undefined,
        required: false,
    },
);

const describedBy = computed(() => {
    const ids: string[] = [];

    if (props.hint) {
        ids.push(`${props.id}-hint`);
    }

    if (props.error) {
        ids.push(`${props.id}-error`);
    }

    return ids.length > 0 ? ids.join(' ') : undefined;
});
</script>

<template>
    <div class="grid gap-1.5" :data-field="id">
        <Label
            :for="id"
            class="flex items-center gap-1 text-sm font-medium text-slate-900"
        >
            <span>{{ label }}</span>
            <span v-if="required" class="text-red-600" aria-hidden="true">
                *
            </span>
            <span v-if="required" class="sr-only">wajib</span>
        </Label>

        <slot
            :id="id"
            :described-by="describedBy"
            :invalid="Boolean(error)"
            :aria-describedby="describedBy"
            :aria-invalid="error ? 'true' : undefined"
        />

        <p
            v-if="hint"
            :id="`${id}-hint`"
            class="text-xs leading-relaxed text-slate-500"
        >
            {{ hint }}
        </p>

        <InputError v-if="error" :id="`${id}-error`" :message="error" />
    </div>
</template>
