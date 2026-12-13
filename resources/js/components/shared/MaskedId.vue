<script setup lang="ts">
import { Eye, EyeOff } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import type { MaskedIdentifier } from '@/types/shared';

const props = withDefaults(
    defineProps<{
        value: MaskedIdentifier;
        canReveal?: boolean;
        revealUrl?: string;
        label?: string;
    }>(),
    {
        canReveal: false,
        revealUrl: undefined,
        label: 'identitas',
    },
);

const revealedValue = ref<string | null>(null);
const remainingSeconds = ref(0);
const loading = ref(false);
const errorMessage = ref<string | null>(null);

let countdownInterval: number | null = null;
let autoHideTimeout: number | null = null;

const canTriggerReveal = computed(() =>
    Boolean(props.canReveal && props.revealUrl),
);

function getCsrfHeaders(): Record<string, string> {
    if (typeof document === 'undefined') {
        return {};
    }

    const xsrfMatch = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    if (xsrfMatch?.[1]) {
        try {
            return {
                'X-XSRF-TOKEN': decodeURIComponent(xsrfMatch[1]),
            };
        } catch {
            return {
                'X-XSRF-TOKEN': xsrfMatch[1],
            };
        }
    }

    const metaToken = document
        .querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
        ?.getAttribute('content');

    if (metaToken) {
        return {
            'X-CSRF-TOKEN': metaToken,
        };
    }

    return {};
}

function clearTimers(): void {
    if (countdownInterval !== null) {
        window.clearInterval(countdownInterval);
        countdownInterval = null;
    }

    if (autoHideTimeout !== null) {
        window.clearTimeout(autoHideTimeout);
        autoHideTimeout = null;
    }
}

function hideRevealed(): void {
    clearTimers();
    revealedValue.value = null;
    remainingSeconds.value = 0;
}

function startAutoHideTimer(ttlSeconds: number): void {
    clearTimers();
    remainingSeconds.value = ttlSeconds;

    countdownInterval = window.setInterval(() => {
        if (remainingSeconds.value <= 1) {
            hideRevealed();

            return;
        }

        remainingSeconds.value -= 1;
    }, 1000);

    autoHideTimeout = window.setTimeout(() => {
        hideRevealed();
    }, ttlSeconds * 1000);
}

async function reveal(): Promise<void> {
    if (!canTriggerReveal.value || !props.revealUrl || loading.value) {
        return;
    }

    loading.value = true;
    errorMessage.value = null;

    try {
        const response = await fetch(props.revealUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...getCsrfHeaders(),
            },
        });

        if (response.status === 403 || response.status === 404) {
            errorMessage.value = 'Anda tidak memiliki izin membuka data ini.';

            return;
        }

        if (response.status === 419) {
            errorMessage.value =
                'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.';

            return;
        }

        if (!response.ok) {
            errorMessage.value =
                'Gagal membuka nomor lengkap. Silakan coba lagi.';

            return;
        }

        const payload = (await response.json()) as {
            value?: unknown;
            expires_in_seconds?: unknown;
        };

        if (typeof payload.value !== 'string' || payload.value.trim() === '') {
            errorMessage.value = 'Data lengkap tidak tersedia.';

            return;
        }

        const ttl =
            typeof payload.expires_in_seconds === 'number' &&
            Number.isFinite(payload.expires_in_seconds) &&
            payload.expires_in_seconds > 0
                ? Math.floor(payload.expires_in_seconds)
                : 30;

        revealedValue.value = payload.value;
        startAutoHideTimer(ttl);
    } catch {
        errorMessage.value =
            'Tidak dapat terhubung ke server. Periksa koneksi Anda lalu coba lagi.';
    } finally {
        loading.value = false;
    }
}

watch(
    () => [props.value.masked, props.revealUrl],
    () => {
        hideRevealed();
        errorMessage.value = null;
    },
);

onBeforeUnmount(() => {
    hideRevealed();
});
</script>

<template>
    <div class="inline-flex flex-col gap-1">
        <div class="inline-flex flex-wrap items-center gap-2">
            <span
                class="font-mono text-sm tracking-wide text-slate-900 tabular-nums"
            >
                {{ revealedValue ?? value.masked }}
            </span>

            <span
                v-if="revealedValue !== null"
                class="text-xs text-slate-500 tabular-nums"
                aria-live="polite"
            >
                ({{ remainingSeconds }} detik)
            </span>

            <Button
                v-if="canTriggerReveal && revealedValue === null"
                type="button"
                variant="outline"
                size="sm"
                class="min-h-11 gap-1.5 rounded-lg border-slate-200 px-3 text-xs font-medium text-slate-700 hover:bg-slate-50 sm:min-h-9"
                :disabled="loading"
                :aria-label="`Lihat lengkap ${label}`"
                @click="reveal"
            >
                <Eye class="size-3.5" aria-hidden="true" />
                <span>{{ loading ? 'Membuka...' : 'Lihat lengkap' }}</span>
            </Button>

            <Button
                v-else-if="revealedValue !== null"
                type="button"
                variant="secondary"
                size="sm"
                class="min-h-11 gap-1.5 rounded-lg px-3 text-xs font-medium text-slate-700 sm:min-h-9"
                :aria-label="`Sembunyikan ${label}`"
                @click="hideRevealed"
            >
                <EyeOff class="size-3.5" aria-hidden="true" />
                <span>Sembunyikan</span>
            </Button>
        </div>

        <p v-if="errorMessage" role="alert" class="text-xs text-red-700">
            {{ errorMessage }}
        </p>
    </div>
</template>
