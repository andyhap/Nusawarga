<script setup lang="ts">
import { nextTick, ref, watch } from 'vue';

defineOptions({
    inheritAttrs: false,
});

const props = withDefaults(
    defineProps<{
        modelValue: number | null;
        id?: string;
        placeholder?: string;
        disabled?: boolean;
        required?: boolean;
        min?: number;
    }>(),
    {
        id: undefined,
        placeholder: '0',
        disabled: false,
        required: false,
        min: undefined,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: number | null): void;
}>();

const numberFormatter = new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 0,
});

const inputRef = ref<HTMLInputElement | null>(null);
const displayValue = ref(formatDigits(props.modelValue));

function formatDigits(value: number | null | undefined): string {
    if (value === null || value === undefined || !Number.isFinite(value)) {
        return '';
    }

    return numberFormatter.format(Math.max(0, Math.round(value)));
}

function countDigitsBeforeCaret(text: string, caretIndex: number): number {
    let digits = 0;

    for (let i = 0; i < Math.min(caretIndex, text.length); i += 1) {
        if (/\d/.test(text[i])) {
            digits += 1;
        }
    }

    return digits;
}

function findCaretPositionForDigits(
    text: string,
    targetDigits: number,
): number {
    if (targetDigits <= 0) {
        return 0;
    }

    let seen = 0;

    for (let i = 0; i < text.length; i += 1) {
        if (/\d/.test(text[i])) {
            seen += 1;
            if (seen === targetDigits) {
                return i + 1;
            }
        }
    }

    return text.length;
}

function handleKeydown(event: KeyboardEvent): void {
    if (event.ctrlKey || event.metaKey || event.altKey) {
        return;
    }

    const allowedKeys = [
        'Backspace',
        'Delete',
        'Tab',
        'Enter',
        'Escape',
        'ArrowLeft',
        'ArrowRight',
        'ArrowUp',
        'ArrowDown',
        'Home',
        'End',
    ];

    if (allowedKeys.includes(event.key)) {
        return;
    }

    if (!/^\d$/.test(event.key)) {
        event.preventDefault();
    }
}

async function handleInput(event: Event): Promise<void> {
    const target = event.target as HTMLInputElement;
    const rawValue = target.value;
    const caretPos = target.selectionStart ?? rawValue.length;
    const digitsBeforeCaret = countDigitsBeforeCaret(rawValue, caretPos);

    const digitsOnly = rawValue.replace(/\D+/g, '');

    if (digitsOnly === '') {
        displayValue.value = '';
        target.value = '';
        emit('update:modelValue', null);

        return;
    }

    const numericValue = Number.parseInt(digitsOnly, 10);

    if (!Number.isFinite(numericValue)) {
        displayValue.value = '';
        target.value = '';
        emit('update:modelValue', null);

        return;
    }

    const formatted = formatDigits(numericValue);
    displayValue.value = formatted;
    target.value = formatted;
    emit('update:modelValue', numericValue);

    await nextTick();

    if (inputRef.value && document.activeElement === inputRef.value) {
        const nextCaret = findCaretPositionForDigits(
            formatted,
            digitsBeforeCaret,
        );
        inputRef.value.setSelectionRange(nextCaret, nextCaret);
    }
}

watch(
    () => props.modelValue,
    (next) => {
        const formatted = formatDigits(next);

        if (formatted !== displayValue.value) {
            displayValue.value = formatted;
        }
    },
);
</script>

<template>
    <div
        class="flex h-11 w-full items-center rounded-md border border-input bg-white shadow-xs transition-[color,box-shadow] focus-within:border-[#047857] focus-within:ring-[3px] focus-within:ring-[#047857]/30 has-[[aria-invalid=true]]:border-destructive has-[[aria-invalid=true]]:ring-destructive/20 sm:h-10"
        :class="disabled ? 'cursor-not-allowed opacity-50' : ''"
    >
        <span
            class="pl-3 text-sm font-medium text-slate-500 select-none"
            aria-hidden="true"
        >
            Rp
        </span>

        <input
            ref="inputRef"
            :id="id"
            v-bind="$attrs"
            type="text"
            inputmode="numeric"
            autocomplete="off"
            :value="displayValue"
            :placeholder="placeholder"
            :disabled="disabled"
            :required="required"
            :aria-valuemin="min"
            class="h-full w-full min-w-0 bg-transparent px-2.5 py-2 text-base text-slate-900 tabular-nums outline-none placeholder:text-muted-foreground disabled:cursor-not-allowed md:text-sm"
            @keydown="handleKeydown"
            @input="handleInput"
        />
    </div>
</template>
