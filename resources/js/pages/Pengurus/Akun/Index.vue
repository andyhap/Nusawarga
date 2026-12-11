<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { resetPassword, store, update } from '@/routes/pengurus/akun';
import { handoverKetua, update as updateRoles } from '@/routes/pengurus/peran';
import type { AccountRow, PengurusAkunIndexProps } from '@/types/pages/Akun';

const props = defineProps<PengurusAkunIndexProps>();

const page = usePage();
const secret = computed(() => page.props.flash.secret ?? null);

const createForm = useForm({
    username: '',
});

const handoverForm = useForm({
    target_user_public_id: '',
});

const handoverCandidates = computed(() =>
    props.accounts.data.filter(
        (account) =>
            account.is_active &&
            account.public_id !== props.current_ketua?.public_id,
    ),
);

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

const handleToggleRole = (
    account: AccountRow,
    role: 'sekretaris' | 'bendahara',
) => {
    const currentManageable = account.roles.filter(
        (r): r is 'sekretaris' | 'bendahara' =>
            r === 'sekretaris' || r === 'bendahara',
    );

    const nextRoles = currentManageable.includes(role)
        ? currentManageable.filter((r) => r !== role)
        : [...currentManageable, role];

    router.put(
        updateRoles(account.public_id).url,
        { roles: nextRoles },
        { preserveScroll: true },
    );
};

const submitHandover = () => {
    handoverForm.post(handoverKetua().url);
};
</script>

<template>
    <Head title="Kelola Akun & Peran" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold">Kelola Akun & Peran</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Daftar akun KK, reset kata sandi, status aktif, dan peran
                pengurus.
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
                                <template v-if="account.can.manage_roles">
                                    <Button
                                        v-for="role in assignable_roles"
                                        :key="role"
                                        type="button"
                                        :variant="
                                            account.roles.includes(role)
                                                ? 'default'
                                                : 'outline'
                                        "
                                        size="sm"
                                        @click="handleToggleRole(account, role)"
                                    >
                                        {{
                                            account.roles.includes(role)
                                                ? `Cabut ${role}`
                                                : `Jadikan ${role}`
                                        }}
                                    </Button>
                                </template>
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

        <form
            v-if="can.handover_ketua"
            @submit.prevent="submitHandover"
            class="flex flex-col gap-3 rounded-lg border border-amber-300 p-4 dark:border-amber-800"
        >
            <div>
                <h2 class="font-medium">Serah Terima Peran Ketua RT</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Peran Ketua RT Anda akan otomatis dicabut dan sesi Anda
                    diakhiri setelah diserahkan.
                </p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="grid flex-1 gap-2">
                    <Label for="target-ketua">Pilih Ketua RT Baru</Label>
                    <select
                        id="target-ketua"
                        v-model="handoverForm.target_user_public_id"
                        required
                        class="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="" disabled>Pilih akun aktif…</option>
                        <option
                            v-for="candidate in handoverCandidates"
                            :key="candidate.public_id"
                            :value="candidate.public_id"
                        >
                            {{ candidate.display_name }} ({{
                                candidate.username
                            }})
                        </option>
                    </select>
                    <InputError
                        :message="handoverForm.errors.target_user_public_id"
                    />
                </div>
                <Button
                    type="submit"
                    variant="destructive"
                    :disabled="handoverForm.processing"
                >
                    Serahkan Peran Ketua
                </Button>
            </div>
        </form>
    </div>
</template>
