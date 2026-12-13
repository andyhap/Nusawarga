<script setup lang="ts">
import { AlertTriangle } from '@lucide/vue';
import { computed, ref, useId, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        description?: string;
        confirmLabel?: string;
        cancelLabel?: string;
        variant?: 'default' | 'destructive';
        processing?: boolean;
        requireReason?: boolean;
        reasonLabel?: string;
        reasonPlaceholder?: string;
        reasonError?: string;
        confirmTextMatch?: string;
        confirmTextLabel?: string;
    }>(),
    {
        description: undefined,
        confirmLabel: 'Konfirmasi',
        cancelLabel: 'Batal',
        variant: 'default',
        processing: false,
        requireReason: false,
        reasonLabel: 'Alasan',
        reasonPlaceholder: 'Tuliskan alasan singkat...',
        reasonError: undefined,
        confirmTextMatch: undefined,
        confirmTextLabel: undefined,
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'confirm', payload: { reason: string }): void;
}>();

const reason = ref('');
const typedMatch = ref('');
const reasonInputId = useId();
const matchInputId = useId();

const canConfirm = computed(() => {
    if (props.processing) {
        return false;
    }

    if (props.requireReason && reason.value.trim() === '') {
        return false;
    }

    if (props.confirmTextMatch && typedMatch.value !== props.confirmTextMatch) {
        return false;
    }

    return true;
});

function handleOpenChange(nextOpen: boolean): void {
    if (props.processing && !nextOpen) {
        return;
    }

    emit('update:open', nextOpen);
}

function handleConfirm(): void {
    if (!canConfirm.value) {
        return;
    }

    emit('confirm', { reason: reason.value.trim() });
}

watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) {
            reason.value = '';
            typedMatch.value = '';
        }
    },
);
</script>

<template>
    <Dialog :open="open" @update:open="handleOpenChange">
        <DialogContent class="sm:max-w-md">
            <form class="grid gap-4" @submit.prevent="handleConfirm">
                <DialogHeader>
                    <div class="flex items-start gap-3">
                        <div
                            v-if="variant === 'destructive'"
                            class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-red-100 text-[#DC2626]"
                            aria-hidden="true"
                        >
                            <AlertTriangle class="size-5" />
                        </div>

                        <div class="min-w-0 flex-1 text-left">
                            <DialogTitle class="text-slate-900">
                                {{ title }}
                            </DialogTitle>
                            <DialogDescription
                                v-if="description"
                                class="mt-1.5 text-slate-600"
                            >
                                {{ description }}
                            </DialogDescription>
                        </div>
                    </div>
                </DialogHeader>

                <div v-if="requireReason" class="grid gap-1.5">
                    <Label
                        :for="reasonInputId"
                        class="flex items-center gap-1 text-sm font-medium text-slate-900"
                    >
                        <span>{{ reasonLabel }}</span>
                        <span class="text-red-600" aria-hidden="true">*</span>
                        <span class="sr-only">wajib</span>
                    </Label>
                    <Textarea
                        :id="reasonInputId"
                        v-model="reason"
                        :placeholder="reasonPlaceholder"
                        :disabled="processing"
                        :aria-invalid="reasonError ? 'true' : undefined"
                    />
                    <InputError :message="reasonError" />
                </div>

                <div v-if="confirmTextMatch" class="grid gap-1.5">
                    <Label
                        :for="matchInputId"
                        class="text-sm font-medium text-slate-900"
                    >
                        {{
                            confirmTextLabel ??
                            `Ketik "${confirmTextMatch}" untuk melanjutkan`
                        }}
                    </Label>
                    <Input
                        :id="matchInputId"
                        v-model="typedMatch"
                        type="text"
                        autocomplete="off"
                        :placeholder="confirmTextMatch"
                        :disabled="processing"
                    />
                </div>

                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="secondary"
                        class="min-h-11 rounded-xl"
                        :disabled="processing"
                        @click="handleOpenChange(false)"
                    >
                        {{ cancelLabel }}
                    </Button>

                    <Button
                        type="submit"
                        :variant="
                            variant === 'destructive'
                                ? 'destructive'
                                : 'default'
                        "
                        class="min-h-11 rounded-xl"
                        :class="
                            variant === 'destructive'
                                ? 'bg-[#DC2626] text-white hover:bg-red-700'
                                : 'bg-[#047857] text-white hover:bg-[#065F46]'
                        "
                        :disabled="!canConfirm"
                    >
                        <Spinner v-if="processing" />
                        <span>{{ confirmLabel }}</span>
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
