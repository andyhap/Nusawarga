<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { AlertTriangle } from '@lucide/vue';
import { nextTick } from 'vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { FormField } from '@/components/shared';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { focusFirstError } from '@/lib/form';
import { update } from '@/routes/password';
import type { AkunKataSandiProps } from '@/types/pages/Akun';

defineProps<AkunKataSandiProps>();

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function submit(): void {
    form.put(update().url, {
        onSuccess: () => {
            form.reset();
        },
        onError: () => {
            void nextTick(() => focusFirstError(form.errors));
        },
    });
}
</script>

<template>
    <Head title="Ganti Kata Sandi" />

    <div class="mx-auto w-full max-w-lg px-4 py-6 sm:px-6">
        <div
            class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8"
        >
            <div class="space-y-1.5">
                <h1 class="text-xl font-semibold tracking-tight text-slate-900">
                    Ganti Kata Sandi
                </h1>
                <p class="text-sm leading-relaxed text-slate-600">
                    Minimal {{ min_password_length }} karakter dan maksimal
                    {{ max_password_bytes }} byte.
                </p>
            </div>

            <div
                v-if="must_change_password"
                role="alert"
                class="mt-5 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900"
            >
                <AlertTriangle
                    class="mt-0.5 size-4 shrink-0 text-amber-700"
                    aria-hidden="true"
                />
                <p class="min-w-0 flex-1 leading-relaxed">
                    Anda wajib mengganti kata sandi sementara sebelum mengakses
                    menu lain. Tombol Keluar tetap tersedia di header atas.
                </p>
            </div>

            <form class="mt-6 flex flex-col gap-5" @submit.prevent="submit">
                <FormField
                    id="current_password"
                    v-slot="field"
                    label="Kata Sandi Lama"
                    :error="form.errors.current_password"
                    required
                >
                    <PasswordInput
                        :id="field.id"
                        v-model="form.current_password"
                        name="current_password"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi lama"
                        class="min-h-11"
                        :aria-describedby="field.ariaDescribedby"
                        :aria-invalid="field.ariaInvalid"
                    />
                </FormField>

                <FormField
                    id="password"
                    v-slot="field"
                    label="Kata Sandi Baru"
                    :error="form.errors.password"
                    required
                >
                    <PasswordInput
                        :id="field.id"
                        v-model="form.password"
                        name="password"
                        required
                        autocomplete="new-password"
                        placeholder="Masukkan kata sandi baru"
                        class="min-h-11"
                        :aria-describedby="field.ariaDescribedby"
                        :aria-invalid="field.ariaInvalid"
                    />
                </FormField>

                <FormField
                    id="password_confirmation"
                    v-slot="field"
                    label="Konfirmasi Kata Sandi Baru"
                    :error="form.errors.password_confirmation"
                    required
                >
                    <PasswordInput
                        :id="field.id"
                        v-model="form.password_confirmation"
                        name="password_confirmation"
                        required
                        autocomplete="new-password"
                        placeholder="Ulangi kata sandi baru"
                        class="min-h-11"
                        :aria-describedby="field.ariaDescribedby"
                        :aria-invalid="field.ariaInvalid"
                    />
                </FormField>

                <Button
                    type="submit"
                    :disabled="form.processing"
                    class="mt-1 min-h-11 w-full rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                >
                    <Spinner v-if="form.processing" />
                    <span>Simpan Kata Sandi</span>
                </Button>
            </form>
        </div>
    </div>
</template>
