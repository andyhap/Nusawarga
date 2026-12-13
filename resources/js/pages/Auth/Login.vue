<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { nextTick } from 'vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { FormField } from '@/components/shared';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { focusFirstError } from '@/lib/form';
import { store } from '@/routes/login';
import type { AuthLoginProps } from '@/types/pages/Akun';

defineOptions({
    layout: {
        title: 'Masuk ke Nusawarga',
        description: 'Masukkan username dan kata sandi akun KK Anda',
    },
});

defineProps<AuthLoginProps>();

const form = useForm({
    username: '',
    password: '',
});

function extractRateLimitMessage(data: unknown): string {
    const fallback =
        'Terlalu banyak percobaan. Silakan coba lagi beberapa saat lagi.';

    if (typeof data === 'string') {
        const trimmed = data.trim();

        if (trimmed !== '' && !trimmed.startsWith('<')) {
            return trimmed;
        }

        return fallback;
    }

    if (typeof data === 'object' && data !== null && 'message' in data) {
        const message = (data as { message?: unknown }).message;

        if (typeof message === 'string' && message.trim() !== '') {
            return message.trim();
        }
    }

    return fallback;
}

function submit(): void {
    form.post(store().url, {
        onSuccess: () => {
            form.reset('password');
        },
        onError: () => {
            form.reset('password');
            void nextTick(() => focusFirstError(form.errors));
        },
        onHttpException: (response) => {
            if (response.status !== 429) {
                return;
            }

            form.reset('password');
            form.clearErrors();
            form.setError('username', extractRateLimitMessage(response.data));
            void nextTick(() => focusFirstError(form.errors));

            return false;
        },
    });
}
</script>

<template>
    <Head title="Masuk" />

    <div
        v-if="status"
        role="status"
        class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-sm text-amber-900"
    >
        {{ status }}
    </div>

    <form class="flex flex-col gap-5" @submit.prevent="submit">
        <FormField
            id="username"
            v-slot="field"
            label="Username"
            :error="form.errors.username"
            required
        >
            <Input
                :id="field.id"
                v-model="form.username"
                v-focus
                name="username"
                type="text"
                required
                :tabindex="1"
                autocomplete="username"
                placeholder="Masukkan username akun KK"
                class="min-h-11"
                :aria-describedby="field.ariaDescribedby"
                :aria-invalid="field.ariaInvalid"
            />
        </FormField>

        <FormField
            id="password"
            v-slot="field"
            label="Kata Sandi"
            :error="form.errors.password"
            required
        >
            <PasswordInput
                :id="field.id"
                v-model="form.password"
                name="password"
                required
                :tabindex="2"
                autocomplete="current-password"
                placeholder="Masukkan kata sandi"
                class="min-h-11"
                :aria-describedby="field.ariaDescribedby"
                :aria-invalid="field.ariaInvalid"
            />
        </FormField>

        <Button
            type="submit"
            :tabindex="3"
            :disabled="form.processing"
            class="mt-1 min-h-11 w-full rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
            data-test="login-button"
        >
            <Spinner v-if="form.processing" />
            <span>Masuk</span>
        </Button>

        <p
            class="border-t border-slate-100 pt-4 text-center text-sm leading-relaxed text-slate-600"
        >
            Lupa kata sandi? Hubungi Sekretaris RT untuk mendapatkan kata sandi
            sementara.
        </p>
    </form>
</template>
