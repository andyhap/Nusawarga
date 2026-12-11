<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { update } from '@/routes/password';
import type { AkunKataSandiProps } from '@/types/pages/Akun';

defineProps<AkunKataSandiProps>();
</script>

<template>
    <Head title="Ganti Kata Sandi" />

    <div class="mx-auto flex w-full max-w-lg flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold">Ganti Kata Sandi</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Minimal {{ min_password_length }} karakter dan maksimal
                {{ max_password_bytes }} byte.
            </p>
        </div>

        <div
            v-if="must_change_password"
            class="rounded-md border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
        >
            Anda harus mengganti kata sandi sementara sebelum menggunakan menu
            lain.
        </div>

        <Form
            v-bind="update.form()"
            :reset-on-success="[
                'current_password',
                'password',
                'password_confirmation',
            ]"
            v-slot="{ errors, processing }"
            class="grid gap-4"
        >
            <div class="grid gap-2">
                <Label for="current_password">Kata Sandi Lama</Label>
                <PasswordInput
                    id="current_password"
                    name="current_password"
                    required
                    autocomplete="current-password"
                />
                <InputError :message="errors.current_password" />
            </div>

            <div class="grid gap-2">
                <Label for="password">Kata Sandi Baru</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    autocomplete="new-password"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation"
                    >Konfirmasi Kata Sandi Baru</Label
                >
                <PasswordInput
                    id="password_confirmation"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <Button type="submit" :disabled="processing">
                <Spinner v-if="processing" />
                Simpan Kata Sandi
            </Button>
        </Form>
    </div>
</template>
