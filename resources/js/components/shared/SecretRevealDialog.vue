<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Check, Copy, KeyRound } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

const props = withDefaults(
    defineProps<{
        secret?: string | null;
        title?: string;
        description?: string;
    }>(),
    {
        secret: undefined,
        title: 'Kata Sandi Sementara',
        description:
            'Salin dan berikan kata sandi ini kepada pemilik akun. Kata sandi hanya ditampilkan satu kali dan tidak dapat dilihat lagi setelah dialog ditutup.',
    },
);

const emit = defineEmits<{
    (e: 'close'): void;
}>();

const page = usePage();

const open = ref(false);
const displayedSecret = ref<string | null>(null);
const copied = ref(false);
let copyResetTimer: number | null = null;

const incomingSecret = computed(() => {
    const direct = props.secret;

    if (typeof direct === 'string' && direct.trim() !== '') {
        return direct;
    }

    const flashSecret = page.props.flash?.secret;

    if (typeof flashSecret === 'string' && flashSecret.trim() !== '') {
        return flashSecret;
    }

    return null;
});

function clearCopyTimer(): void {
    if (copyResetTimer !== null) {
        window.clearTimeout(copyResetTimer);
        copyResetTimer = null;
    }
}

function closeDialog(): void {
    clearCopyTimer();
    open.value = false;
    displayedSecret.value = null;
    copied.value = false;
    emit('close');
}

function handleOpenChange(nextOpen: boolean): void {
    if (!nextOpen) {
        closeDialog();
    }
}

async function copySecret(): Promise<void> {
    if (!displayedSecret.value) {
        return;
    }

    const valueToCopy = displayedSecret.value;
    let success = false;

    if (typeof navigator !== 'undefined' && navigator.clipboard?.writeText) {
        try {
            await navigator.clipboard.writeText(valueToCopy);
            success = true;
        } catch {
            success = false;
        }
    }

    if (!success && typeof document !== 'undefined') {
        const textarea = document.createElement('textarea');
        textarea.value = valueToCopy;
        textarea.setAttribute('readonly', 'true');
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.select();

        try {
            success = document.execCommand('copy');
        } catch {
            success = false;
        } finally {
            document.body.removeChild(textarea);
        }
    }

    if (success) {
        copied.value = true;
        clearCopyTimer();
        copyResetTimer = window.setTimeout(() => {
            copied.value = false;
        }, 2500);
    }
}

watch(
    incomingSecret,
    (next) => {
        if (next) {
            displayedSecret.value = next;
            copied.value = false;
            open.value = true;
        }
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    clearCopyTimer();
    displayedSecret.value = null;
});
</script>

<template>
    <Dialog :open="open" @update:open="handleOpenChange">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#047857]"
                        aria-hidden="true"
                    >
                        <KeyRound class="size-5" />
                    </div>
                    <div>
                        <DialogTitle class="text-left text-slate-900">
                            {{ title }}
                        </DialogTitle>
                    </div>
                </div>
                <DialogDescription class="pt-1 text-left text-slate-600">
                    {{ description }}
                </DialogDescription>
            </DialogHeader>

            <div
                class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 text-center"
            >
                <p class="text-xs font-medium text-emerald-800">
                    Kata sandi sementara
                </p>
                <p
                    class="mt-1 font-mono text-xl font-semibold tracking-wider text-slate-900 select-all"
                >
                    {{ displayedSecret }}
                </p>
            </div>

            <DialogFooter class="gap-2 sm:justify-between">
                <Button
                    type="button"
                    variant="outline"
                    class="min-h-11 flex-1 gap-2 rounded-xl border-slate-200"
                    @click="copySecret"
                >
                    <Check
                        v-if="copied"
                        class="size-4 text-[#047857]"
                        aria-hidden="true"
                    />
                    <Copy v-else class="size-4" aria-hidden="true" />
                    <span>{{ copied ? 'Tersalin' : 'Salin Kata Sandi' }}</span>
                </Button>

                <Button
                    type="button"
                    class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                    @click="closeDialog"
                >
                    Sudah Saya Catat
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
