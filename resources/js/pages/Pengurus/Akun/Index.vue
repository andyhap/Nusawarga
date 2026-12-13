<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ChevronLeft,
    ChevronRight,
    KeyRound,
    Pencil,
    RotateCcw,
    Search,
    ShieldCheck,
    UserCheck,
    UserMinus,
    UserPlus,
} from '@lucide/vue';
import { computed, nextTick, reactive, ref, watch } from 'vue';
import {
    ConfirmDialog,
    DataTable,
    DateLabel,
    EmptyState,
    FormField,
    SecretRevealDialog,
} from '@/components/shared';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { focusFirstError } from '@/lib/form';
import { roleLabel } from '@/lib/warga-labels';
import {
    index as akunIndex,
    resetPassword,
    store,
    update,
} from '@/routes/pengurus/akun';
import { handoverKetua, update as updateRoles } from '@/routes/pengurus/peran';
import type { AccountRow, PengurusAkunIndexProps } from '@/types/pages/Akun';
import type { DataTableColumn, Role } from '@/types/shared';

type AssignableRole = 'sekretaris' | 'bendahara';

interface PendingRoleChange {
    account: AccountRow;
    role: AssignableRole;
    mode: 'assign' | 'revoke';
    nextRoles: AssignableRole[];
}

const props = defineProps<PengurusAkunIndexProps>();

const activeTab = ref<'akun' | 'peran'>('akun');

const showRolesTab = computed(
    () =>
        props.can.handover_ketua ||
        props.accounts.data.some((account) => account.can.manage_roles),
);

watch(showRolesTab, (allowed) => {
    if (!allowed && activeTab.value === 'peran') {
        activeTab.value = 'akun';
    }
});

const filterForm = reactive<{
    q: string;
    status: 'semua' | 'aktif' | 'nonaktif';
}>({
    q: props.filters.q,
    status: props.filters.status,
});

watch(
    () => props.filters,
    (next) => {
        filterForm.q = next.q;
        filterForm.status = next.status;
    },
    { deep: true },
);

const hasActiveFilters = computed(
    () => props.filters.q !== '' || props.filters.status !== 'semua',
);

const accountColumns: DataTableColumn[] = [
    { key: 'account', label: 'Akun' },
    { key: 'roles', label: 'Peran' },
    { key: 'status', label: 'Status' },
    { key: 'last_login_at', label: 'Masuk Terakhir' },
    { key: 'actions', label: 'Aksi', align: 'right' },
];

const accountEmptyTitle = computed(() =>
    hasActiveFilters.value
        ? 'Akun tidak ditemukan'
        : 'Belum ada akun terdaftar',
);

const accountEmptyDescription = computed(() =>
    hasActiveFilters.value
        ? 'Tidak ada akun yang cocok dengan pencarian atau filter status saat ini.'
        : 'Buat akun baru agar kepala keluarga atau pengurus dapat masuk ke sistem.',
);

function roleBadgeClass(role: Role): string {
    switch (role) {
        case 'ketua':
            return 'border-emerald-200 bg-emerald-50 text-[#047857]';
        case 'sekretaris':
            return 'border-blue-200 bg-blue-50 text-blue-700';
        case 'bendahara':
            return 'border-purple-200 bg-purple-100 text-purple-700';
        default:
            return 'border-slate-200 bg-slate-100 text-slate-700';
    }
}

function canToggleActive(account: AccountRow): boolean {
    return account.is_active ? account.can.deactivate : account.can.update;
}

function hasAnyAccountAction(account: AccountRow): boolean {
    return (
        account.can.update ||
        account.can.reset_password ||
        canToggleActive(account)
    );
}

function applyFilters(): void {
    const query: Record<string, string> = {};

    if (filterForm.q.trim() !== '') {
        query.q = filterForm.q.trim();
    }

    if (filterForm.status !== 'semua') {
        query.status = filterForm.status;
    }

    router.get(akunIndex().url, query, {
        preserveState: true,
        replace: true,
    });
}

function resetFilters(): void {
    filterForm.q = '';
    filterForm.status = 'semua';

    router.get(
        akunIndex().url,
        {},
        {
            preserveState: true,
            replace: true,
        },
    );
}

function goToAccountsPage(url: string | null): void {
    if (!url) {
        return;
    }

    router.get(url, {}, { preserveState: true, preserveScroll: true });
}

// Create account dialog
const createDialogOpen = ref(false);
const createForm = useForm({
    username: '',
});

function openCreateDialog(): void {
    createForm.clearErrors();
    createForm.reset();
    createDialogOpen.value = true;
}

function handleCreateDialogOpenChange(nextOpen: boolean): void {
    if (createForm.processing && !nextOpen) {
        return;
    }

    createDialogOpen.value = nextOpen;

    if (!nextOpen) {
        createForm.clearErrors();
    }
}

function submitCreate(): void {
    createForm.post(store().url, {
        preserveScroll: true,
        onSuccess: () => {
            createForm.reset();
            createDialogOpen.value = false;
        },
        onError: (errors) => {
            void nextTick(() => focusFirstError(errors));
        },
    });
}

// Edit username dialog
const editUsernameDialogOpen = ref(false);
const editingAccount = ref<AccountRow | null>(null);
const editUsernameForm = useForm({
    username: '',
});

function openEditUsernameDialog(account: AccountRow): void {
    editingAccount.value = account;
    editUsernameForm.clearErrors();
    editUsernameForm.username = account.username;
    editUsernameDialogOpen.value = true;
}

function handleEditUsernameDialogOpenChange(nextOpen: boolean): void {
    if (editUsernameForm.processing && !nextOpen) {
        return;
    }

    editUsernameDialogOpen.value = nextOpen;

    if (!nextOpen) {
        editingAccount.value = null;
        editUsernameForm.clearErrors();
    }
}

function submitEditUsername(): void {
    if (!editingAccount.value) {
        return;
    }

    editUsernameForm.patch(update(editingAccount.value.public_id).url, {
        preserveScroll: true,
        onSuccess: () => {
            editUsernameDialogOpen.value = false;
            editingAccount.value = null;
            editUsernameForm.reset();
        },
        onError: (errors) => {
            void nextTick(() => focusFirstError(errors));
        },
    });
}

// Reset password confirmation
const resetTarget = ref<AccountRow | null>(null);
const resetProcessing = ref(false);

const resetDescription = computed(() => {
    if (!resetTarget.value) {
        return '';
    }

    return `Kata sandi sementara baru akan dibuat untuk akun @${resetTarget.value.username} (${resetTarget.value.display_name}). Pemilik akun wajib mengganti kata sandi saat masuk berikutnya dan seluruh sesi aktif akun ini akan langsung dicabut.`;
});

function openResetConfirm(account: AccountRow): void {
    resetTarget.value = account;
}

function handleResetOpenChange(nextOpen: boolean): void {
    if (resetProcessing.value && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        resetTarget.value = null;
    }
}

function confirmResetPassword(): void {
    if (!resetTarget.value || resetProcessing.value) {
        return;
    }

    router.post(
        resetPassword(resetTarget.value.public_id).url,
        {},
        {
            preserveScroll: true,
            onStart: () => {
                resetProcessing.value = true;
            },
            onFinish: () => {
                resetProcessing.value = false;
            },
            onSuccess: () => {
                resetTarget.value = null;
            },
            onError: () => {
                resetTarget.value = null;
            },
        },
    );
}

// Activate / Deactivate account confirmation
const toggleActiveTarget = ref<AccountRow | null>(null);
const toggleActiveProcessing = ref(false);
const toggleActiveError = ref<string | null>(null);

const toggleActiveTitle = computed(() =>
    toggleActiveTarget.value?.is_active
        ? 'Nonaktifkan Akun Warga'
        : 'Aktifkan Kembali Akun',
);

const toggleActiveDescription = computed(() => {
    if (!toggleActiveTarget.value) {
        return '';
    }

    const base = toggleActiveTarget.value.is_active
        ? `Akun @${toggleActiveTarget.value.username} (${toggleActiveTarget.value.display_name}) akan dinonaktifkan sehingga tidak dapat masuk ke sistem, dan seluruh sesi aktifnya langsung dicabut.`
        : `Akun @${toggleActiveTarget.value.username} (${toggleActiveTarget.value.display_name}) akan diaktifkan kembali sehingga dapat masuk ke sistem.`;

    return toggleActiveError.value
        ? `${base} (${toggleActiveError.value})`
        : base;
});

function openToggleActiveConfirm(account: AccountRow): void {
    toggleActiveError.value = null;
    toggleActiveTarget.value = account;
}

function handleToggleActiveOpenChange(nextOpen: boolean): void {
    if (toggleActiveProcessing.value && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        toggleActiveTarget.value = null;
        toggleActiveError.value = null;
    }
}

function confirmToggleActive(): void {
    if (!toggleActiveTarget.value || toggleActiveProcessing.value) {
        return;
    }

    router.patch(
        update(toggleActiveTarget.value.public_id).url,
        { is_active: !toggleActiveTarget.value.is_active },
        {
            preserveScroll: true,
            onStart: () => {
                toggleActiveProcessing.value = true;
                toggleActiveError.value = null;
            },
            onFinish: () => {
                toggleActiveProcessing.value = false;
            },
            onSuccess: () => {
                toggleActiveTarget.value = null;
            },
            onError: (errors) => {
                const message = errors.is_active ?? errors.username ?? null;
                if (message) {
                    toggleActiveError.value = message;
                    return;
                }

                toggleActiveTarget.value = null;
            },
        },
    );
}

// Role management (FE-12)
const manageableRoleAccounts = computed(() =>
    props.accounts.data.filter((account) => account.can.manage_roles),
);

const pendingRoleChange = ref<PendingRoleChange | null>(null);
const roleActionProcessing = ref(false);
const roleUpdateError = ref<string | null>(null);

const roleConfirmTitle = computed(() => {
    if (!pendingRoleChange.value) {
        return '';
    }

    const label = roleLabel(pendingRoleChange.value.role);

    return pendingRoleChange.value.mode === 'assign'
        ? `Tetapkan Peran ${label}`
        : `Cabut Peran ${label}`;
});

const roleConfirmDescription = computed(() => {
    if (!pendingRoleChange.value) {
        return '';
    }

    const { account, role, mode } = pendingRoleChange.value;
    const label = roleLabel(role);

    if (mode === 'assign') {
        return `Akun @${account.username} (${account.display_name}) akan diberi peran ${label}. Akun ini wajib mengganti kata sandi (minimal 8 karakter) saat masuk berikutnya dan seluruh sesi aktifnya langsung dicabut.`;
    }

    return `Peran ${label} akan dicabut dari akun @${account.username} (${account.display_name}). Seluruh sesi aktif akun ini akan langsung dicabut seketika.`;
});

function openRoleChangeConfirm(
    account: AccountRow,
    role: AssignableRole,
): void {
    roleUpdateError.value = null;

    const currentManageable = account.roles.filter(
        (item): item is AssignableRole =>
            item === 'sekretaris' || item === 'bendahara',
    );

    const hasRole = currentManageable.includes(role);
    const nextRoles = hasRole
        ? currentManageable.filter((item) => item !== role)
        : [...currentManageable, role];

    pendingRoleChange.value = {
        account,
        role,
        mode: hasRole ? 'revoke' : 'assign',
        nextRoles,
    };
}

function handleRoleConfirmOpenChange(nextOpen: boolean): void {
    if (roleActionProcessing.value && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        pendingRoleChange.value = null;
    }
}

function confirmRoleChange(): void {
    if (!pendingRoleChange.value || roleActionProcessing.value) {
        return;
    }

    const target = pendingRoleChange.value;

    router.put(
        updateRoles(target.account.public_id).url,
        { roles: target.nextRoles },
        {
            preserveScroll: true,
            onStart: () => {
                roleActionProcessing.value = true;
                roleUpdateError.value = null;
            },
            onFinish: () => {
                roleActionProcessing.value = false;
            },
            onSuccess: () => {
                pendingRoleChange.value = null;
            },
            onError: (errors) => {
                roleUpdateError.value =
                    errors.roles ??
                    errors['roles.0'] ??
                    'Gagal memperbarui peran pengurus.';
                pendingRoleChange.value = null;
            },
        },
    );
}

// Ketua handover (FE-12)
const handoverForm = useForm({
    target_user_public_id: '',
});

const handoverConfirmOpen = ref(false);

const handoverCandidates = computed(() =>
    props.accounts.data.filter(
        (account) =>
            account.is_active &&
            account.public_id !== props.current_ketua?.public_id,
    ),
);

const selectedHandoverCandidate = computed(
    () =>
        handoverCandidates.value.find(
            (candidate) =>
                candidate.public_id === handoverForm.target_user_public_id,
        ) ?? null,
);

watch(handoverCandidates, (candidates) => {
    if (
        handoverForm.target_user_public_id !== '' &&
        !candidates.some(
            (candidate) =>
                candidate.public_id === handoverForm.target_user_public_id,
        )
    ) {
        handoverForm.target_user_public_id = '';
        handoverConfirmOpen.value = false;
    }
});

const handoverConfirmDescription = computed(() => {
    if (!selectedHandoverCandidate.value) {
        return '';
    }

    return `Jabatan Ketua RT akan diserahkan kepada ${selectedHandoverCandidate.value.display_name} (@${selectedHandoverCandidate.value.username}). Peran Ketua RT Anda langsung berpindah dan sesi Anda akan langsung keluar dalam satu transaksi.`;
});

function openHandoverConfirm(): void {
    if (!selectedHandoverCandidate.value) {
        return;
    }

    handoverForm.clearErrors();
    handoverConfirmOpen.value = true;
}

function handleHandoverConfirmOpenChange(nextOpen: boolean): void {
    if (handoverForm.processing && !nextOpen) {
        return;
    }

    handoverConfirmOpen.value = nextOpen;
}

function submitHandover(): void {
    if (!selectedHandoverCandidate.value || handoverForm.processing) {
        return;
    }

    handoverForm.post(handoverKetua().url, {
        onError: (errors) => {
            handoverConfirmOpen.value = false;
            void nextTick(() => focusFirstError(errors));
        },
    });
}
</script>

<template>
    <Head title="Kelola Akun & Peran" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="min-w-0">
                <h1
                    class="text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl"
                >
                    Kelola Akun & Peran
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    Kelola akun masuk warga, kata sandi sementara, status aktif,
                    dan peran pengurus RT.
                </p>
            </div>

            <Button
                v-if="can.create"
                type="button"
                class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] sm:w-auto"
                @click="openCreateDialog"
            >
                <UserPlus class="size-4" aria-hidden="true" />
                <span>Buat Akun</span>
            </Button>
        </div>

        <Tabs v-model="activeTab" class="space-y-4">
            <TabsList class="w-full sm:w-fit">
                <TabsTrigger value="akun" class="flex-1 sm:flex-initial">
                    Akun Warga
                </TabsTrigger>
                <TabsTrigger
                    v-if="showRolesTab"
                    value="peran"
                    class="flex-1 sm:flex-initial"
                >
                    Peran Pengurus
                </TabsTrigger>
            </TabsList>

            <TabsContent value="akun" class="mt-0 space-y-4">
                <DataTable
                    :items="accounts"
                    :columns="accountColumns"
                    row-key="public_id"
                    :empty-title="accountEmptyTitle"
                    :empty-description="accountEmptyDescription"
                >
                    <template #toolbar>
                        <form
                            class="rounded-2xl border border-slate-200 bg-white p-4"
                            @submit.prevent="applyFilters"
                        >
                            <div
                                class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end"
                            >
                                <div class="grid gap-1.5 lg:col-span-5">
                                    <Label
                                        for="account-search-q"
                                        class="text-sm font-medium text-slate-900"
                                    >
                                        Cari Username
                                    </Label>
                                    <div class="relative">
                                        <Search
                                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
                                            aria-hidden="true"
                                        />
                                        <Input
                                            id="account-search-q"
                                            v-model="filterForm.q"
                                            type="search"
                                            placeholder="Ketik username akun"
                                            class="min-h-11 rounded-xl pl-9"
                                        />
                                    </div>
                                </div>

                                <div class="grid gap-1.5 lg:col-span-3">
                                    <Label
                                        for="account-filter-status"
                                        class="text-sm font-medium text-slate-900"
                                    >
                                        Status Akun
                                    </Label>
                                    <Select v-model="filterForm.status">
                                        <SelectTrigger
                                            id="account-filter-status"
                                            class="min-h-11 w-full rounded-xl bg-white"
                                        >
                                            <SelectValue
                                                placeholder="Pilih status"
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="semua">
                                                Semua Status
                                            </SelectItem>
                                            <SelectItem value="aktif">
                                                Aktif
                                            </SelectItem>
                                            <SelectItem value="nonaktif">
                                                Nonaktif
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>

                                <div
                                    class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-4"
                                >
                                    <Button
                                        type="submit"
                                        class="min-h-11 flex-1 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                                    >
                                        Terapkan
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        class="min-h-11 gap-1.5 rounded-xl border-slate-200"
                                        @click="resetFilters"
                                    >
                                        <RotateCcw
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                        <span>Reset</span>
                                    </Button>
                                </div>
                            </div>
                        </form>
                    </template>

                    <template #empty-action>
                        <Button
                            v-if="hasActiveFilters"
                            type="button"
                            variant="outline"
                            class="min-h-11 rounded-xl border-slate-200"
                            @click="resetFilters"
                        >
                            Reset Filter
                        </Button>
                        <Button
                            v-else-if="can.create"
                            type="button"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            @click="openCreateDialog"
                        >
                            Buat Akun
                        </Button>
                    </template>

                    <template #cell-account="{ row }">
                        <div class="min-w-0">
                            <p class="font-medium text-slate-900">
                                {{ row.display_name }}
                            </p>
                            <p class="font-mono text-xs text-slate-600">
                                @{{ row.username }}
                            </p>
                        </div>
                    </template>

                    <template #cell-roles="{ row }">
                        <div class="flex flex-wrap gap-1.5">
                            <span
                                v-for="role in row.roles"
                                :key="role"
                                class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap"
                                :class="roleBadgeClass(role)"
                            >
                                {{ roleLabel(role) }}
                            </span>
                        </div>
                    </template>

                    <template #cell-status="{ row }">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span
                                class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap"
                                :class="
                                    row.is_active
                                        ? 'border-emerald-200 bg-emerald-50 text-[#047857]'
                                        : 'border-slate-200 bg-slate-100 text-slate-700'
                                "
                            >
                                {{ row.is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                            <span
                                v-if="row.must_change_password"
                                class="inline-flex items-center rounded-full border border-amber-200 bg-amber-100 px-2.5 py-0.5 text-xs font-medium whitespace-nowrap text-amber-800"
                            >
                                Wajib ganti sandi
                            </span>
                        </div>
                    </template>

                    <template #cell-last_login_at="{ row }">
                        <DateLabel
                            :value="row.last_login_at"
                            fallback="Belum pernah masuk"
                            class="text-sm text-slate-600"
                        />
                    </template>

                    <template #cell-actions="{ row }">
                        <div
                            v-if="hasAnyAccountAction(row)"
                            class="inline-flex flex-wrap justify-end gap-2"
                        >
                            <Button
                                v-if="row.can.update"
                                type="button"
                                variant="outline"
                                class="min-h-11 gap-1.5 rounded-xl border-slate-200"
                                @click="openEditUsernameDialog(row)"
                            >
                                <Pencil class="size-4" aria-hidden="true" />
                                <span>Ubah Username</span>
                            </Button>

                            <Button
                                v-if="row.can.reset_password"
                                type="button"
                                variant="outline"
                                class="min-h-11 gap-1.5 rounded-xl border-slate-200"
                                @click="openResetConfirm(row)"
                            >
                                <KeyRound class="size-4" aria-hidden="true" />
                                <span>Reset Sandi</span>
                            </Button>

                            <Button
                                v-if="canToggleActive(row)"
                                type="button"
                                variant="outline"
                                class="min-h-11 gap-1.5 rounded-xl"
                                :class="
                                    row.is_active
                                        ? 'border-red-200 bg-red-50/70 text-[#DC2626] hover:bg-red-100 hover:text-red-800'
                                        : 'border-emerald-200 bg-emerald-50/70 text-[#047857] hover:bg-emerald-100'
                                "
                                @click="openToggleActiveConfirm(row)"
                            >
                                <UserMinus
                                    v-if="row.is_active"
                                    class="size-4"
                                    aria-hidden="true"
                                />
                                <UserCheck
                                    v-else
                                    class="size-4"
                                    aria-hidden="true"
                                />
                                <span>{{
                                    row.is_active ? 'Nonaktifkan' : 'Aktifkan'
                                }}</span>
                            </Button>
                        </div>
                        <span v-else class="text-xs text-slate-500">-</span>
                    </template>

                    <template #mobile-card="{ row }">
                        <div class="space-y-3">
                            <div
                                class="flex flex-wrap items-start justify-between gap-2"
                            >
                                <div class="min-w-0">
                                    <p
                                        class="font-semibold break-words text-slate-900"
                                    >
                                        {{ row.display_name }}
                                    </p>
                                    <p
                                        class="font-mono text-xs break-all text-slate-600"
                                    >
                                        @{{ row.username }}
                                    </p>
                                </div>

                                <div
                                    class="flex flex-wrap items-center gap-1.5"
                                >
                                    <span
                                        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap"
                                        :class="
                                            row.is_active
                                                ? 'border-emerald-200 bg-emerald-50 text-[#047857]'
                                                : 'border-slate-200 bg-slate-100 text-slate-700'
                                        "
                                    >
                                        {{
                                            row.is_active ? 'Aktif' : 'Nonaktif'
                                        }}
                                    </span>
                                    <span
                                        v-if="row.must_change_password"
                                        class="inline-flex items-center rounded-full border border-amber-200 bg-amber-100 px-2.5 py-0.5 text-xs font-medium whitespace-nowrap text-amber-800"
                                    >
                                        Wajib ganti sandi
                                    </span>
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-1.5">
                                <span
                                    v-for="role in row.roles"
                                    :key="role"
                                    class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap"
                                    :class="roleBadgeClass(role)"
                                >
                                    {{ roleLabel(role) }}
                                </span>
                            </div>

                            <div
                                class="flex flex-wrap items-center justify-between gap-1 text-xs text-slate-600"
                            >
                                <span class="font-medium text-slate-500">
                                    Masuk terakhir
                                </span>
                                <DateLabel
                                    :value="row.last_login_at"
                                    fallback="Belum pernah masuk"
                                    class="text-slate-700"
                                />
                            </div>

                            <div
                                v-if="hasAnyAccountAction(row)"
                                class="flex flex-wrap gap-2 border-t border-slate-100 pt-3"
                            >
                                <Button
                                    v-if="row.can.update"
                                    type="button"
                                    variant="outline"
                                    class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200"
                                    @click="openEditUsernameDialog(row)"
                                >
                                    <Pencil class="size-4" aria-hidden="true" />
                                    <span>Ubah Username</span>
                                </Button>

                                <Button
                                    v-if="row.can.reset_password"
                                    type="button"
                                    variant="outline"
                                    class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200"
                                    @click="openResetConfirm(row)"
                                >
                                    <KeyRound
                                        class="size-4"
                                        aria-hidden="true"
                                    />
                                    <span>Reset Sandi</span>
                                </Button>

                                <Button
                                    v-if="canToggleActive(row)"
                                    type="button"
                                    variant="outline"
                                    class="min-h-11 flex-1 gap-1.5 rounded-xl"
                                    :class="
                                        row.is_active
                                            ? 'border-red-200 bg-red-50/70 text-[#DC2626] hover:bg-red-100 hover:text-red-800'
                                            : 'border-emerald-200 bg-emerald-50/70 text-[#047857] hover:bg-emerald-100'
                                    "
                                    @click="openToggleActiveConfirm(row)"
                                >
                                    <UserMinus
                                        v-if="row.is_active"
                                        class="size-4"
                                        aria-hidden="true"
                                    />
                                    <UserCheck
                                        v-else
                                        class="size-4"
                                        aria-hidden="true"
                                    />
                                    <span>{{
                                        row.is_active
                                            ? 'Nonaktifkan'
                                            : 'Aktifkan'
                                    }}</span>
                                </Button>
                            </div>
                        </div>
                    </template>
                </DataTable>
            </TabsContent>

            <TabsContent
                v-if="showRolesTab"
                value="peran"
                class="mt-0 space-y-6"
            >
                <section
                    class="rounded-2xl border border-slate-200 bg-white p-5"
                >
                    <div class="flex items-start gap-3">
                        <div
                            class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#047857]"
                            aria-hidden="true"
                        >
                            <ShieldCheck class="size-5" />
                        </div>
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <h2 class="text-base font-semibold text-slate-900">
                                Aturan Peran Pengurus
                            </h2>
                            <ul
                                class="list-disc space-y-1 pl-4 text-sm leading-relaxed text-slate-600"
                            >
                                <li>
                                    Pemberian peran Sekretaris atau Bendahara
                                    mewajibkan akun target mengganti kata sandi
                                    (minimal 8 karakter) pada login berikutnya
                                    dan langsung mencabut seluruh sesi aktifnya.
                                </li>
                                <li>
                                    Pencabutan peran pengurus juga langsung
                                    mencabut seluruh sesi aktif akun tersebut.
                                </li>
                                <li>
                                    Akun yang sedang nonaktif tidak dapat diberi
                                    peran pengurus sebelum diaktifkan kembali.
                                </li>
                            </ul>
                        </div>
                    </div>
                </section>

                <div
                    v-if="hasActiveFilters"
                    class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <p class="text-sm text-slate-600">
                        Daftar akun mengikuti pencarian atau filter status dari
                        tab Akun Warga.
                    </p>
                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-11 rounded-xl border-slate-200"
                        @click="resetFilters"
                    >
                        Tampilkan Semua Akun
                    </Button>
                </div>

                <div
                    v-if="roleUpdateError"
                    role="alert"
                    class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
                >
                    {{ roleUpdateError }}
                </div>

                <section class="space-y-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">
                            Penetapan Peran Sekretaris & Bendahara
                        </h2>
                        <p class="mt-0.5 text-sm text-slate-600">
                            Pilih akun untuk menetapkan atau mencabut peran
                            pengurus.
                        </p>
                    </div>

                    <EmptyState
                        v-if="manageableRoleAccounts.length === 0"
                        title="Tidak ada akun yang dapat dikelola perannya"
                        description="Ubah pencarian atau muat halaman akun lainnya jika akun yang dicari belum tampil."
                    >
                        <template v-if="hasActiveFilters" #action>
                            <Button
                                type="button"
                                variant="outline"
                                class="min-h-11 rounded-xl border-slate-200"
                                @click="resetFilters"
                            >
                                Reset Filter
                            </Button>
                        </template>
                    </EmptyState>

                    <div v-else class="space-y-3">
                        <article
                            v-for="account in manageableRoleAccounts"
                            :key="account.public_id"
                            class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5"
                        >
                            <div class="min-w-0 space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p
                                        class="font-semibold break-words text-slate-900"
                                    >
                                        {{ account.display_name }}
                                    </p>
                                    <span
                                        class="font-mono text-xs text-slate-600"
                                    >
                                        @{{ account.username }}
                                    </span>
                                    <span
                                        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap"
                                        :class="
                                            account.is_active
                                                ? 'border-emerald-200 bg-emerald-50 text-[#047857]'
                                                : 'border-slate-200 bg-slate-100 text-slate-700'
                                        "
                                    >
                                        {{
                                            account.is_active
                                                ? 'Aktif'
                                                : 'Nonaktif'
                                        }}
                                    </span>
                                </div>

                                <div class="flex flex-wrap gap-1.5">
                                    <span
                                        v-for="role in account.roles"
                                        :key="role"
                                        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap"
                                        :class="roleBadgeClass(role)"
                                    >
                                        {{ roleLabel(role) }}
                                    </span>
                                </div>

                                <p
                                    v-if="!account.is_active"
                                    class="text-xs text-slate-500"
                                >
                                    Aktifkan akun terlebih dahulu sebelum
                                    memberikan peran pengurus.
                                </p>
                            </div>

                            <div class="flex flex-wrap gap-2 sm:shrink-0">
                                <Button
                                    v-for="role in assignable_roles"
                                    :key="role"
                                    type="button"
                                    variant="outline"
                                    class="min-h-11 flex-1 rounded-xl sm:flex-initial"
                                    :class="
                                        account.roles.includes(role)
                                            ? 'border-red-200 bg-red-50/70 text-[#DC2626] hover:bg-red-100 hover:text-red-800'
                                            : 'border-slate-200 bg-white text-slate-900 hover:border-[#047857] hover:bg-emerald-50 hover:text-[#047857]'
                                    "
                                    :disabled="
                                        roleActionProcessing ||
                                        (!account.is_active &&
                                            !account.roles.includes(role))
                                    "
                                    @click="
                                        openRoleChangeConfirm(account, role)
                                    "
                                >
                                    {{
                                        account.roles.includes(role)
                                            ? `Cabut ${roleLabel(role)}`
                                            : `Tetapkan ${roleLabel(role)}`
                                    }}
                                </Button>
                            </div>
                        </article>
                    </div>

                    <div
                        v-if="accounts.meta.last_page > 1"
                        class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <p class="text-xs text-slate-600 sm:text-sm">
                            Menampilkan halaman
                            {{ accounts.meta.current_page }} dari
                            {{ accounts.meta.last_page }} ({{
                                accounts.meta.total
                            }}
                            akun)
                        </p>

                        <div class="flex items-center gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200 sm:flex-none"
                                :disabled="!accounts.links.prev"
                                @click="goToAccountsPage(accounts.links.prev)"
                            >
                                <ChevronLeft
                                    class="size-4"
                                    aria-hidden="true"
                                />
                                <span>Sebelumnya</span>
                            </Button>

                            <Button
                                type="button"
                                variant="outline"
                                class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200 sm:flex-none"
                                :disabled="!accounts.links.next"
                                @click="goToAccountsPage(accounts.links.next)"
                            >
                                <span>Berikutnya</span>
                                <ChevronRight
                                    class="size-4"
                                    aria-hidden="true"
                                />
                            </Button>
                        </div>
                    </div>
                </section>

                <section
                    v-if="can.handover_ketua"
                    class="space-y-4 rounded-2xl border border-amber-200 bg-white p-5 sm:p-6"
                >
                    <div class="flex items-start gap-3">
                        <div
                            class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-800"
                            aria-hidden="true"
                        >
                            <AlertTriangle class="size-5" />
                        </div>

                        <div class="min-w-0 flex-1">
                            <h2 class="text-base font-semibold text-slate-900">
                                Serah Terima Jabatan Ketua RT
                            </h2>
                            <p
                                v-if="current_ketua"
                                class="mt-1 text-sm text-slate-600"
                            >
                                Ketua RT saat ini:
                                <span class="font-medium text-slate-900">{{
                                    current_ketua.display_name
                                }}</span>
                                <span class="font-mono text-xs text-slate-600">
                                    (@{{ current_ketua.username }})
                                </span>
                            </p>
                        </div>
                    </div>

                    <div
                        class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-relaxed text-amber-900"
                    >
                        Seluruh peran Ketua RT Anda akan langsung berpindah ke
                        akun terpilih, penerima jabatan wajib mengganti kata
                        sandi saat masuk berikutnya, dan sesi Anda akan langsung
                        keluar dalam satu transaksi.
                    </div>

                    <div class="space-y-4">
                        <div class="max-w-lg">
                            <FormField
                                id="handover-target"
                                label="Calon Ketua RT Baru"
                                :error="
                                    handoverForm.errors.target_user_public_id
                                "
                                hint="Hanya akun berstatus aktif selain Ketua RT saat ini yang dapat dipilih."
                                required
                            >
                                <template #default="slotProps">
                                    <Select
                                        v-model="
                                            handoverForm.target_user_public_id
                                        "
                                        :disabled="
                                            handoverCandidates.length === 0 ||
                                            handoverForm.processing
                                        "
                                    >
                                        <SelectTrigger
                                            :id="slotProps.id"
                                            class="min-h-11 w-full rounded-xl bg-white"
                                            :aria-describedby="
                                                slotProps.describedBy
                                            "
                                            :aria-invalid="
                                                slotProps.ariaInvalid
                                            "
                                        >
                                            <SelectValue
                                                placeholder="Pilih akun aktif penerima jabatan"
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="candidate in handoverCandidates"
                                                :key="candidate.public_id"
                                                :value="candidate.public_id"
                                            >
                                                {{ candidate.display_name }}
                                                (@{{ candidate.username }})
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </template>
                            </FormField>
                        </div>

                        <p
                            v-if="handoverCandidates.length === 0"
                            class="text-xs text-slate-600"
                        >
                            Tidak ada akun aktif lain pada halaman daftar akun
                            saat ini.
                        </p>

                        <div>
                            <Button
                                type="button"
                                variant="destructive"
                                class="min-h-11 w-full rounded-xl bg-[#DC2626] px-4 text-white hover:bg-red-700 sm:w-auto"
                                :disabled="
                                    !selectedHandoverCandidate ||
                                    handoverForm.processing
                                "
                                @click="openHandoverConfirm"
                            >
                                Serahkan Jabatan Ketua
                            </Button>
                        </div>
                    </div>
                </section>
            </TabsContent>
        </Tabs>

        <!-- Dialog Buat Akun Baru -->
        <Dialog
            :open="createDialogOpen"
            @update:open="handleCreateDialogOpenChange"
        >
            <DialogContent class="sm:max-w-md">
                <form class="grid gap-4" @submit.prevent="submitCreate">
                    <DialogHeader class="pr-8 text-left">
                        <DialogTitle class="text-slate-900">
                            Buat Akun Baru
                        </DialogTitle>
                        <DialogDescription class="text-slate-600">
                            Kata sandi sementara akan dibuat otomatis dan
                            ditampilkan satu kali setelah akun disimpan.
                        </DialogDescription>
                    </DialogHeader>

                    <FormField
                        id="create-username"
                        label="Username"
                        :error="createForm.errors.username"
                        hint="Gunakan 3 sampai 30 karakter: huruf kecil, angka, titik, atau garis bawah."
                        required
                    >
                        <template #default="slotProps">
                            <Input
                                :id="slotProps.id"
                                v-model="createForm.username"
                                name="username"
                                type="text"
                                required
                                autocomplete="off"
                                autocapitalize="none"
                                spellcheck="false"
                                placeholder="Masukkan username baru"
                                :disabled="createForm.processing"
                                :aria-describedby="slotProps.describedBy"
                                :aria-invalid="slotProps.ariaInvalid"
                                class="min-h-11 rounded-xl"
                            />
                        </template>
                    </FormField>

                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="secondary"
                            class="min-h-11 rounded-xl"
                            :disabled="createForm.processing"
                            @click="handleCreateDialogOpenChange(false)"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="createForm.processing"
                        >
                            <Spinner v-if="createForm.processing" />
                            <span>Buat Akun</span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Dialog Ubah Username -->
        <Dialog
            :open="editUsernameDialogOpen"
            @update:open="handleEditUsernameDialogOpenChange"
        >
            <DialogContent class="sm:max-w-md">
                <form class="grid gap-4" @submit.prevent="submitEditUsername">
                    <DialogHeader class="pr-8 text-left">
                        <DialogTitle class="text-slate-900">
                            Ubah Username Akun
                        </DialogTitle>
                        <DialogDescription class="text-slate-600">
                            <span v-if="editingAccount">
                                Ubah username untuk akun
                                <strong class="font-medium text-slate-900">{{
                                    editingAccount.display_name
                                }}</strong>
                                (@{{ editingAccount.username }}).
                            </span>
                        </DialogDescription>
                    </DialogHeader>

                    <FormField
                        id="edit-username"
                        label="Username Baru"
                        :error="editUsernameForm.errors.username"
                        hint="Gunakan 3 sampai 30 karakter: huruf kecil, angka, titik, atau garis bawah."
                        required
                    >
                        <template #default="slotProps">
                            <Input
                                :id="slotProps.id"
                                v-model="editUsernameForm.username"
                                name="username"
                                type="text"
                                required
                                autocomplete="off"
                                autocapitalize="none"
                                spellcheck="false"
                                placeholder="Masukkan username baru"
                                :disabled="editUsernameForm.processing"
                                :aria-describedby="slotProps.describedBy"
                                :aria-invalid="slotProps.ariaInvalid"
                                class="min-h-11 rounded-xl"
                            />
                        </template>
                    </FormField>

                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="secondary"
                            class="min-h-11 rounded-xl"
                            :disabled="editUsernameForm.processing"
                            @click="handleEditUsernameDialogOpenChange(false)"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="editUsernameForm.processing"
                        >
                            <Spinner v-if="editUsernameForm.processing" />
                            <span>Simpan Username</span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Konfirmasi Reset Kata Sandi -->
        <ConfirmDialog
            :open="resetTarget !== null"
            title="Reset Kata Sandi Akun"
            :description="resetDescription"
            confirm-label="Reset Kata Sandi"
            :processing="resetProcessing"
            @update:open="handleResetOpenChange"
            @confirm="confirmResetPassword"
        />

        <!-- Konfirmasi Nonaktifkan / Aktifkan Akun -->
        <ConfirmDialog
            :open="toggleActiveTarget !== null"
            :title="toggleActiveTitle"
            :description="toggleActiveDescription"
            :confirm-label="
                toggleActiveTarget?.is_active
                    ? 'Nonaktifkan Akun'
                    : 'Aktifkan Akun'
            "
            :variant="toggleActiveTarget?.is_active ? 'destructive' : 'default'"
            :processing="toggleActiveProcessing"
            @update:open="handleToggleActiveOpenChange"
            @confirm="confirmToggleActive"
        />

        <!-- Konfirmasi Tetapkan / Cabut Peran Pengurus -->
        <ConfirmDialog
            :open="pendingRoleChange !== null"
            :title="roleConfirmTitle"
            :description="roleConfirmDescription"
            :confirm-label="
                pendingRoleChange?.mode === 'revoke'
                    ? 'Cabut Peran'
                    : 'Tetapkan Peran'
            "
            :variant="
                pendingRoleChange?.mode === 'revoke' ? 'destructive' : 'default'
            "
            :processing="roleActionProcessing"
            @update:open="handleRoleConfirmOpenChange"
            @confirm="confirmRoleChange"
        />

        <!-- Konfirmasi Serah Terima Jabatan Ketua RT -->
        <ConfirmDialog
            :open="handoverConfirmOpen"
            title="Konfirmasi Serah Terima Jabatan Ketua RT"
            :description="handoverConfirmDescription"
            confirm-label="Serahkan Jabatan Ketua"
            variant="destructive"
            :processing="handoverForm.processing"
            :confirm-text-match="selectedHandoverCandidate?.username"
            :confirm-text-label="
                selectedHandoverCandidate
                    ? 'Ketik ulang username ' +
                      selectedHandoverCandidate.username +
                      ' untuk konfirmasi'
                    : undefined
            "
            @update:open="handleHandoverConfirmOpenChange"
            @confirm="submitHandover"
        />

        <!-- Dialog Sandi Sementara Sekali Tampil -->
        <SecretRevealDialog />
    </div>
</template>
