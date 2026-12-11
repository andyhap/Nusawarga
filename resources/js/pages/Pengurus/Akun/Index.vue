<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { resetPassword, store, update } from '@/routes/pengurus/akun';
import type { AccountRow, PengurusAkunIndexProps } from '@/types/pages/Akun';

defineProps<PengurusAkunIndexProps>();

const page = usePage();
const secret = computed(() => page.props.flash.secret ?? null);

const createForm = useForm({
    username: '',
});

const submitCreate = () => {
    createForm.post(store().url, {
        preserveScroll: true,
        onSuccess: () => createForm.reset(),
    });
};

const handleResetPassword = (account: AccountRow) => {
    router.post(
        resetPassword(account.public_id).url,
        {},
        { preserveScroll: true },
    );
};

const handleToggleActive = (account: AccountRow) => {
    router.patch(
        update(account.public_id).url,
        { is_active: !account.is_active },
        { preserveScroll: true },
    );
};
</script>

<template>
    <Head title="Kelola Akun" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold">Kelola Akun</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Daftar akun KK, reset kata sandi, dan status aktif.
            </p>
        </div>

        <div
            v-if="secret"
            class="rounded-md border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-950 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-100"
        >
            <p class="font-medium">
                Kata sandi sementara (hanya tampil sekali):
            </p>
            <p class="mt-1 font-mono text-base font-semibold">{{ secret }}</p>
        </div>

        <form
            v-if="can.create"
            @submit.prevent="submitCreate"
            class="flex flex-col gap-3 rounded-lg border p-4 sm:flex-row sm:items-end"
        >
            <div class="grid flex-1 gap-2">
                <Label for="new-username">Buat Akun Baru (Username)</Label>
                <Input
                    id="new-username"
                    v-model="createForm.username"
                    type="text"
                    required
                    placeholder="contoh: budi.santoso"
                />
                <InputError :message="createForm.errors.username" />
            </div>
            <Button type="submit" :disabled="createForm.processing">
                Buat Akun
            </Button>
        </form>

        <div class="overflow-x-auto rounded-lg border">
            <table class="w-full text-left text-sm">
                <thead class="border-b bg-muted/50">
                    <tr>
                        <th class="px-4 py-3 font-medium">Username</th>
                        <th class="px-4 py-3 font-medium">Peran</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr
                        v-for="account in accounts.data"
                        :key="account.public_id"
                    >
                        <td class="px-4 py-3 font-mono">
                            {{ account.username }}
                        </td>
                        <td class="px-4 py-3">
                            {{ account.roles.join(', ') }}
                        </td>
                        <td class="px-4 py-3">
                            {{ account.is_active ? 'Aktif' : 'Nonaktif' }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div
                                class="inline-flex flex-wrap justify-end gap-2"
                            >
                                <Button
                                    v-if="account.can.reset_password"
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="handleResetPassword(account)"
                                >
                                    Reset Sandi
                                </Button>
                                <Button
                                    v-if="
                                        account.can.deactivate ||
                                        (!account.is_active &&
                                            account.can.update)
                                    "
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="handleToggleActive(account)"
                                >
                                    {{
                                        account.is_active
                                            ? 'Nonaktifkan'
                                            : 'Aktifkan'
                                    }}
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
