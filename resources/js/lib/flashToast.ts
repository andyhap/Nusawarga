import { router } from '@inertiajs/vue3';
import type { Ref } from 'vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import type { FlashToast } from '@/types/ui';

const visitToken = ref(0);
let initialized = false;
let skipNextBeforeUpdateToken = false;
let lastSuccess = { token: -1, message: '' };
let lastError = { token: -1, message: '' };

function showInertiaToast(data: FlashToast | undefined): void {
    if (!data || typeof data.message !== 'string' || data.message === '') {
        return;
    }

    const handler = toast[data.type];
    if (typeof handler === 'function') {
        handler(data.message);
    }
}

export function useFlashVisitToken(): Ref<number> {
    return visitToken;
}

export function syncFlashToastProps(
    token: number,
    success: string | null | undefined,
    error: string | null | undefined,
): void {
    if (
        success &&
        (token !== lastSuccess.token || success !== lastSuccess.message)
    ) {
        lastSuccess = { token, message: success };
        toast.success(success);
    } else if (!success) {
        lastSuccess = { token, message: '' };
    }

    if (error && (token !== lastError.token || error !== lastError.message)) {
        lastError = { token, message: error };
        toast.error(error);
    } else if (!error) {
        lastError = { token, message: '' };
    }
}

export function initializeFlashToast(): void {
    if (initialized) {
        return;
    }
    initialized = true;

    router.on('start', (event) => {
        const visit = event.detail.visit;
        if (visit.prefetch) {
            return;
        }

        // Partial reloads without 'flash' reuse the prior flash prop via mergeProps.
        skipNextBeforeUpdateToken =
            visit.only.length > 0 && !visit.only.includes('flash');
    });

    router.on('beforeUpdate', () => {
        if (!skipNextBeforeUpdateToken) {
            visitToken.value += 1;
        }
        skipNextBeforeUpdateToken = false;
    });

    router.on('finish', (event) => {
        if (!event.detail.visit.prefetch) {
            skipNextBeforeUpdateToken = false;
        }
    });

    router.on('flash', (event) => {
        const flash = event.detail.flash as { toast?: FlashToast } | undefined;
        showInertiaToast(flash?.toast);
    });
}
