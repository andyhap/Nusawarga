<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Plus, RotateCcw, Search, ShieldCheck } from '@lucide/vue';
import { computed, nextTick, reactive, ref, watch } from 'vue';
import { DataTable, FormField, StatusBadge } from '@/components/shared';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { focusFirstError } from '@/lib/form';
import {
    maritalStatusLabel,
    religionLabel,
    residencyStatusLabel,
} from '@/lib/warga-labels';
import {
    index as kkIndex,
    searchIdentity,
    show as kkShow,
    store as kkStore,
} from '@/routes/pengurus/kk';
import type {
    BloodType,
    Citizenship,
    Gender,
    HouseholdListRow,
    MaritalStatus,
    PengurusKkIndexProps,
    Religion,
    ResidencyStatus,
} from '@/types/pages/Warga';
import type { DataTableColumn } from '@/types/shared';
import { useRtLabel } from '@/lib/rtLabel';

const rtLabel = useRtLabel();

const props = defineProps<PengurusKkIndexProps>();

function todayWitaDate(): string {
    try {
        return new Intl.DateTimeFormat('en-CA', {
            timeZone: 'Asia/Makassar',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
        }).format(new Date());
    } catch {
        return new Date().toISOString().slice(0, 10);
    }
}

const RESIDENCY_OPTIONS: { value: ResidencyStatus; label: string }[] = [
    { value: 'tetap', label: residencyStatusLabel('tetap') },
    { value: 'pendatang', label: residencyStatusLabel('pendatang') },
];

const GENDER_OPTIONS: { value: Gender; label: string }[] = [
    { value: 'L', label: 'Laki-laki' },
    { value: 'P', label: 'Perempuan' },
];

const RELIGION_VALUES: Religion[] = [
    'islam',
    'kristen',
    'katolik',
    'hindu',
    'buddha',
    'konghucu',
    'kepercayaan',
];

const MARITAL_STATUS_VALUES: MaritalStatus[] = [
    'belum_kawin',
    'kawin',
    'cerai_hidup',
    'cerai_mati',
];

const CITIZENSHIP_VALUES: Citizenship[] = ['WNI', 'WNA'];

const BLOOD_TYPE_OPTIONS: { value: BloodType; label: string }[] = [
    { value: 'A', label: 'A' },
    { value: 'B', label: 'B' },
    { value: 'AB', label: 'AB' },
    { value: 'O', label: 'O' },
    { value: '-', label: 'Tidak diketahui' },
];

const filterForm = reactive({
    q: props.filters.q,
    status: props.filters.status as string,
});

watch(
    () => props.filters,
    (next) => {
        filterForm.q = next.q;
        filterForm.status = next.status;
    },
);

const identityForm = useForm({
    identity_number: '',
});

const createDialogOpen = ref(false);

const createForm = useForm({
    kk_number: '',
    address: '',
    rt: props.household_defaults.rt ?? '',
    rw: props.household_defaults.rw ?? '',
    village: props.household_defaults.village ?? '',
    district: props.household_defaults.district ?? '',
    regency: props.household_defaults.regency ?? '',
    province: props.household_defaults.province ?? '',
    postal_code: props.household_defaults.postal_code ?? '',
    residency_status: 'tetap',
    whatsapp_number: '',
    registered_on: todayWitaDate(),
    username: '',
    head: {
        nik: '',
        full_name: '',
        birth_place: '',
        birth_date: '',
        gender: 'L',
        religion: 'islam',
        marital_status: 'kawin',
        education: '',
        occupation: '',
        citizenship: 'WNI',
        blood_type: '-',
        father_name: '',
        mother_name: '',
    },
});

const columns = computed<DataTableColumn[]>(() => {
    if (props.compact_mode) {
        return [
            { key: 'head_name', label: 'Kepala Keluarga' },
            { key: 'address', label: 'Alamat', class: 'whitespace-normal' },
            { key: 'status', label: 'Status' },
        ];
    }

    return [
        { key: 'head_name', label: 'Kepala Keluarga' },
        { key: 'kk_number', label: 'No. KK', class: 'whitespace-nowrap' },
        {
            key: 'address',
            label: 'Alamat',
            class: 'max-w-xs whitespace-normal',
        },
        { key: 'residency_status', label: 'Domisili' },
        {
            key: 'active_members_count',
            label: 'Anggota Aktif',
            align: 'center',
        },
        { key: 'username', label: 'Akun' },
        { key: 'status', label: 'Status' },
        {
            key: 'actions',
            label: 'Aksi',
            align: 'right',
            class: 'whitespace-nowrap',
        },
    ];
});

const hasActiveTextFilter = computed(
    () =>
        props.filters.q.trim() !== '' ||
        props.filters.status !== 'semua' ||
        props.identity_search.performed,
);

const emptyStateTitle = computed(() => {
    if (props.identity_search.performed) {
        return 'Kartu Keluarga tidak ditemukan';
    }

    if (hasActiveTextFilter.value) {
        return 'Tidak ada Kartu Keluarga yang cocok';
    }

    return 'Belum ada data Kartu Keluarga';
});

const emptyStateDescription = computed(() => {
    if (props.identity_search.performed) {
        return 'Tidak ada KK dengan nomor identitas tersebut. Periksa kembali 16 digit yang dimasukkan atau tampilkan semua data.';
    }

    if (hasActiveTextFilter.value) {
        return 'Ubah kata kunci pencarian atau atur ulang filter status untuk melihat data lainnya.';
    }

    return props.can.create
        ? 'Tambahkan Kartu Keluarga pertama melalui tombol Tambah KK.'
        : 'Data Kartu Keluarga akan tampil di sini setelah dicatat oleh Sekretaris.';
});

function createError(key: string): string | undefined {
    return (createForm.errors as Record<string, string | undefined>)[key];
}

function applyFilters(): void {
    const query: Record<string, string> = {};

    if (filterForm.q.trim() !== '') {
        query.q = filterForm.q.trim();
    }

    if (filterForm.status !== 'semua') {
        query.status = filterForm.status;
    }

    router.get(kkIndex().url, query, {
        preserveState: true,
        replace: true,
    });
}

function resetFilters(): void {
    filterForm.q = '';
    filterForm.status = 'semua';

    router.get(kkIndex().url, {}, { preserveState: true, replace: true });
}

function submitIdentitySearch(): void {
    identityForm.post(searchIdentity().url, {
        preserveScroll: true,
        onSuccess: () => {
            identityForm.reset('identity_number');
        },
        onError: () => {
            void nextTick(() => focusFirstError(identityForm.errors));
        },
    });
}

function openCreateDialog(): void {
    createForm.clearErrors();
    createDialogOpen.value = true;
}

function cancelCreateDialog(): void {
    createDialogOpen.value = false;
    createForm.reset();
    createForm.registered_on = todayWitaDate();
    createForm.clearErrors();
}

function submitCreateHousehold(): void {
    createForm.post(kkStore().url, {
        preserveScroll: true,
        onSuccess: () => {
            createDialogOpen.value = false;
            createForm.reset();
            createForm.registered_on = todayWitaDate();
        },
        onError: () => {
            void nextTick(() =>
                focusFirstError(
                    createForm.errors as Record<string, string | undefined>,
                ),
            );
        },
    });
}

function formatHeadName(row: HouseholdListRow): string {
    return row.head_name ?? 'Belum ada kepala keluarga';
}

function formatUsername(row: HouseholdListRow): string {
    return row.username ? `@${row.username}` : 'Belum ada';
}
</script>

<template>
    <Head title="Data Kartu Keluarga" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="min-w-0 space-y-1">
                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                >
                    Data Kartu Keluarga
                </h1>
                <p class="text-sm text-slate-600">
                    {{
                        props.compact_mode
                            ? 'Daftar ringkas kepala keluarga dan alamat untuk keperluan iuran.'
                            : `Kelola Kartu Keluarga dan anggota warga ${rtLabel}.`
                    }}
                </p>
            </div>

            <Button
                v-if="props.can.create"
                type="button"
                class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] text-white hover:bg-[#065F46] sm:w-auto"
                @click="openCreateDialog"
            >
                <Plus class="size-4" aria-hidden="true" />
                <span>Tambah KK</span>
            </Button>
        </header>

        <section
            v-if="props.can.search_identity"
            aria-labelledby="identity-search-heading"
            class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5"
        >
            <div class="mb-3 flex items-start gap-2.5">
                <div
                    class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#047857]"
                    aria-hidden="true"
                >
                    <ShieldCheck class="size-4" />
                </div>
                <div class="min-w-0">
                    <h2
                        id="identity-search-heading"
                        class="text-sm font-semibold text-slate-900"
                    >
                        Cari NIK / No. KK Lengkap
                    </h2>
                    <p class="text-xs leading-relaxed text-slate-600">
                        Pencarian 16 digit dikirim aman melalui permintaan
                        tertutup dan tidak muncul pada alamat URL.
                    </p>
                </div>
            </div>

            <form
                class="flex flex-col gap-3 sm:flex-row sm:items-start"
                @submit.prevent="submitIdentitySearch"
            >
                <div class="min-w-0 flex-1">
                    <FormField
                        id="identity_number"
                        label="NIK atau No. KK (16 digit)"
                        :error="identityForm.errors.identity_number"
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                v-model="identityForm.identity_number"
                                name="identity_number"
                                type="text"
                                inputmode="numeric"
                                maxlength="16"
                                autocomplete="off"
                                placeholder="Masukkan 16 digit NIK atau No. KK"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>
                </div>

                <Button
                    type="submit"
                    variant="outline"
                    class="min-h-11 w-full shrink-0 gap-2 rounded-xl border-slate-200 sm:mt-6 sm:w-auto"
                    :disabled="identityForm.processing"
                >
                    <Search class="size-4" aria-hidden="true" />
                    <span>
                        {{
                            identityForm.processing
                                ? 'Mencari...'
                                : 'Cari Identitas'
                        }}
                    </span>
                </Button>
            </form>
        </section>

        <div
            v-if="props.identity_search.performed"
            role="status"
            class="flex flex-col gap-3 rounded-2xl border p-4 sm:flex-row sm:items-center sm:justify-between"
            :class="
                props.identity_search.matched_by
                    ? 'border-emerald-200 bg-emerald-50 text-emerald-950'
                    : 'border-amber-200 bg-amber-50 text-amber-950'
            "
        >
            <p class="text-sm font-medium">
                {{
                    props.identity_search.matched_by
                        ? `Hasil pencarian identitas ditemukan berdasarkan ${props.identity_search.matched_by === 'kk_number' ? 'No. KK' : 'NIK'}.`
                        : 'Tidak ada KK yang cocok dengan NIK atau No. KK tersebut.'
                }}
            </p>
            <Link
                :href="kkIndex().url"
                class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 text-sm font-medium text-slate-800 transition-colors hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
            >
                Tampilkan Semua KK
            </Link>
        </div>

        <DataTable
            :items="props.households"
            :columns="columns"
            row-key="public_id"
            :empty-title="emptyStateTitle"
            :empty-description="emptyStateDescription"
        >
            <template #toolbar>
                <form
                    class="rounded-2xl border border-slate-200 bg-white p-4"
                    @submit.prevent="applyFilters"
                >
                    <div
                        class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end"
                    >
                        <div class="sm:col-span-2 lg:col-span-6">
                            <FormField
                                id="filter-q"
                                label="Cari Nama Warga atau Alamat"
                            >
                                <template #default="{ id }">
                                    <Input
                                        :id="id"
                                        v-model="filterForm.q"
                                        type="text"
                                        placeholder="Ketik sebagian nama atau alamat"
                                    />
                                </template>
                            </FormField>
                        </div>

                        <div class="lg:col-span-3">
                            <FormField id="filter-status" label="Status KK">
                                <template #default="{ id }">
                                    <Select v-model="filterForm.status">
                                        <SelectTrigger
                                            :id="id"
                                            class="min-h-11 w-full rounded-md border-slate-200"
                                        >
                                            <SelectValue
                                                placeholder="Pilih status KK"
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="semua">
                                                Semua
                                            </SelectItem>
                                            <SelectItem value="aktif">
                                                Aktif
                                            </SelectItem>
                                            <SelectItem value="pindah">
                                                Pindah
                                            </SelectItem>
                                            <SelectItem value="nonaktif">
                                                Nonaktif
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </template>
                            </FormField>
                        </div>

                        <div class="flex gap-2 lg:col-span-3">
                            <Button
                                type="submit"
                                class="min-h-11 flex-1 gap-1.5 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            >
                                <Search class="size-4" aria-hidden="true" />
                                <span>Cari</span>
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                class="min-h-11 gap-1.5 rounded-xl border-slate-200"
                                @click="resetFilters"
                            >
                                <RotateCcw class="size-4" aria-hidden="true" />
                                <span>Reset</span>
                            </Button>
                        </div>
                    </div>
                </form>
            </template>

            <template #cell-head_name="{ row }">
                <span class="font-medium text-slate-900">
                    {{ formatHeadName(row) }}
                </span>
            </template>

            <template #cell-kk_number="{ row }">
                <span class="font-mono text-xs text-slate-700 tabular-nums">
                    {{ row.kk_number?.masked ?? '-' }}
                </span>
            </template>

            <template #cell-address="{ row }">
                <span class="text-slate-700">{{ row.address }}</span>
            </template>

            <template #cell-residency_status="{ row }">
                <span class="text-slate-700">
                    {{
                        row.residency_status
                            ? residencyStatusLabel(row.residency_status)
                            : '-'
                    }}
                </span>
            </template>

            <template #cell-active_members_count="{ row }">
                <span class="font-medium text-slate-800 tabular-nums">
                    {{ row.active_members_count ?? 0 }}
                </span>
            </template>

            <template #cell-username="{ row }">
                <span
                    class="text-xs"
                    :class="
                        row.username
                            ? 'font-mono text-slate-700'
                            : 'text-slate-500'
                    "
                >
                    {{ formatUsername(row) }}
                </span>
            </template>

            <template #cell-status="{ row }">
                <StatusBadge module="kk" :status="row.status" />
            </template>

            <template #cell-actions="{ row }">
                <Link
                    v-if="row.can.view_detail"
                    :href="kkShow({ household: row.public_id }).url"
                    class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                >
                    Lihat Detail
                </Link>
            </template>

            <template #mobile-card="{ row }">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0 flex-1 space-y-1">
                            <p
                                class="text-sm font-semibold break-words text-slate-900"
                            >
                                {{ formatHeadName(row) }}
                            </p>
                            <p class="text-xs break-words text-slate-600">
                                {{ row.address }}
                            </p>
                        </div>
                        <StatusBadge module="kk" :status="row.status" />
                    </div>

                    <dl
                        v-if="!props.compact_mode"
                        class="grid grid-cols-1 gap-2 border-t border-slate-100 pt-3 text-xs sm:grid-cols-2"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-slate-500">No. KK</dt>
                            <dd
                                class="font-mono font-medium text-slate-800 tabular-nums"
                            >
                                {{ row.kk_number?.masked ?? '-' }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-slate-500">Domisili</dt>
                            <dd class="font-medium text-slate-800">
                                {{
                                    row.residency_status
                                        ? residencyStatusLabel(
                                              row.residency_status,
                                          )
                                        : '-'
                                }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-slate-500">Anggota Aktif</dt>
                            <dd class="font-medium text-slate-800 tabular-nums">
                                {{ row.active_members_count ?? 0 }} orang
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-slate-500">Akun</dt>
                            <dd
                                class="truncate font-medium text-slate-800"
                                :class="row.username ? 'font-mono' : ''"
                            >
                                {{ formatUsername(row) }}
                            </dd>
                        </div>
                    </dl>

                    <div v-if="!props.compact_mode && row.can.view_detail">
                        <Link
                            :href="kkShow({ household: row.public_id }).url"
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                        >
                            Lihat Detail
                        </Link>
                    </div>
                </div>
            </template>

            <template #empty-action>
                <Link
                    v-if="props.identity_search.performed"
                    :href="kkIndex().url"
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[#047857] px-4 text-sm font-medium text-white transition-colors hover:bg-[#065F46] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                >
                    Tampilkan Semua KK
                </Link>
                <Button
                    v-else-if="hasActiveTextFilter"
                    type="button"
                    variant="outline"
                    class="min-h-11 rounded-xl border-slate-200"
                    @click="resetFilters"
                >
                    Reset Filter
                </Button>
                <Button
                    v-else-if="props.can.create"
                    type="button"
                    class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                    @click="openCreateDialog"
                >
                    Tambah KK Pertama
                </Button>
            </template>
        </DataTable>

        <Dialog v-if="props.can.create" v-model:open="createDialogOpen">
            <DialogContent class="max-h-[85dvh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader class="pr-10 text-left">
                    <DialogTitle class="text-slate-900">
                        Tambah Kartu Keluarga &amp; Akun Baru
                    </DialogTitle>
                    <DialogDescription class="text-slate-600">
                        Isi data Kartu Keluarga, akun login KK, dan biodata
                        Kepala Keluarga. Kata sandi sementara akan tampil satu
                        kali setelah data tersimpan.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-6" @submit.prevent="submitCreateHousehold">
                    <section class="space-y-4">
                        <h3
                            class="border-b border-slate-200 pb-2 text-sm font-semibold text-slate-900"
                        >
                            Data Kartu Keluarga &amp; Akun
                        </h3>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <FormField
                                id="create-kk-number"
                                label="Nomor KK (16 digit)"
                                :error="createError('kk_number')"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="createForm.kk_number"
                                        name="kk_number"
                                        type="text"
                                        inputmode="numeric"
                                        maxlength="16"
                                        autocomplete="off"
                                        placeholder="16 digit angka sesuai KK/KTP"
                                        required
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <FormField
                                id="create-username"
                                label="Username Akun KK"
                                :error="createError('username')"
                                hint="Huruf kecil, angka, titik, garis bawah, atau tanda hubung."
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="createForm.username"
                                        name="username"
                                        type="text"
                                        autocomplete="off"
                                        placeholder="Contoh format: kk.keluarga01"
                                        required
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <div class="sm:col-span-2">
                                <FormField
                                    id="create-address"
                                    label="Alamat Lengkap"
                                    :error="createError('address')"
                                    required
                                >
                                    <template
                                        #default="{ id, describedBy, invalid }"
                                    >
                                        <Input
                                            :id="id"
                                            v-model="createForm.address"
                                            name="address"
                                            type="text"
                                            maxlength="500"
                                            placeholder="Nama jalan, gang, blok, dan nomor rumah"
                                            required
                                            :aria-describedby="describedBy"
                                            :aria-invalid="
                                                invalid ? 'true' : undefined
                                            "
                                        />
                                    </template>
                                </FormField>
                            </div>

                            <FormField
                                id="create-rt"
                                label="RT"
                                :error="createError('rt')"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="createForm.rt"
                                        name="rt"
                                        type="text"
                                        maxlength="3"
                                        required
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <FormField
                                id="create-rw"
                                label="RW"
                                :error="createError('rw')"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="createForm.rw"
                                        name="rw"
                                        type="text"
                                        maxlength="3"
                                        required
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <FormField
                                id="create-village"
                                label="Kelurahan / Desa"
                                :error="createError('village')"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="createForm.village"
                                        name="village"
                                        type="text"
                                        maxlength="100"
                                        required
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <FormField
                                id="create-district"
                                label="Kecamatan"
                                :error="createError('district')"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="createForm.district"
                                        name="district"
                                        type="text"
                                        maxlength="100"
                                        required
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <FormField
                                id="create-regency"
                                label="Kabupaten / Kota"
                                :error="createError('regency')"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="createForm.regency"
                                        name="regency"
                                        type="text"
                                        maxlength="100"
                                        required
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <FormField
                                id="create-province"
                                label="Provinsi"
                                :error="createError('province')"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="createForm.province"
                                        name="province"
                                        type="text"
                                        maxlength="100"
                                        required
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <FormField
                                id="create-postal-code"
                                label="Kode Pos (opsional)"
                                :error="createError('postal_code')"
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="createForm.postal_code"
                                        name="postal_code"
                                        type="text"
                                        inputmode="numeric"
                                        maxlength="10"
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <FormField
                                id="create-residency-status"
                                label="Status Domisili"
                                :error="createError('residency_status')"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Select
                                        v-model="createForm.residency_status"
                                    >
                                        <SelectTrigger
                                            :id="id"
                                            name="residency_status"
                                            class="min-h-11 w-full"
                                            :aria-describedby="describedBy"
                                            :aria-invalid="
                                                invalid ? 'true' : undefined
                                            "
                                        >
                                            <SelectValue
                                                placeholder="Pilih status domisili"
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="option in RESIDENCY_OPTIONS"
                                                :key="option.value"
                                                :value="option.value"
                                            >
                                                {{ option.label }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </template>
                            </FormField>

                            <FormField
                                id="create-whatsapp-number"
                                label="Nomor WhatsApp (opsional)"
                                :error="createError('whatsapp_number')"
                                hint="Format Indonesia, misalnya diawali 08 atau 628."
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="createForm.whatsapp_number"
                                        name="whatsapp_number"
                                        type="text"
                                        inputmode="tel"
                                        maxlength="20"
                                        placeholder="628..."
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <FormField
                                id="create-registered-on"
                                label="Tanggal Terdaftar"
                                :error="createError('registered_on')"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="createForm.registered_on"
                                        name="registered_on"
                                        type="date"
                                        required
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>
                        </div>
                    </section>

                    <section class="space-y-4">
                        <h3
                            class="border-b border-slate-200 pb-2 text-sm font-semibold text-slate-900"
                        >
                            Data Kepala Keluarga
                        </h3>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <FormField
                                id="create-head-nik"
                                label="NIK Kepala Keluarga (16 digit)"
                                :error="createError('head.nik')"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="createForm.head.nik"
                                        name="head.nik"
                                        type="text"
                                        inputmode="numeric"
                                        maxlength="16"
                                        autocomplete="off"
                                        placeholder="16 digit angka sesuai KK/KTP"
                                        required
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <FormField
                                id="create-head-full-name"
                                label="Nama Lengkap Kepala Keluarga"
                                :error="createError('head.full_name')"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="createForm.head.full_name"
                                        name="head.full_name"
                                        type="text"
                                        maxlength="150"
                                        placeholder="Nama lengkap sesuai KTP"
                                        required
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <FormField
                                id="create-head-birth-place"
                                label="Tempat Lahir"
                                :error="createError('head.birth_place')"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="createForm.head.birth_place"
                                        name="head.birth_place"
                                        type="text"
                                        maxlength="100"
                                        placeholder="Kota atau kabupaten tempat lahir"
                                        required
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <FormField
                                id="create-head-birth-date"
                                label="Tanggal Lahir"
                                :error="createError('head.birth_date')"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="createForm.head.birth_date"
                                        name="head.birth_date"
                                        type="date"
                                        required
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <FormField
                                id="create-head-gender"
                                label="Jenis Kelamin"
                                :error="createError('head.gender')"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Select v-model="createForm.head.gender">
                                        <SelectTrigger
                                            :id="id"
                                            name="head.gender"
                                            class="min-h-11 w-full"
                                            :aria-describedby="describedBy"
                                            :aria-invalid="
                                                invalid ? 'true' : undefined
                                            "
                                        >
                                            <SelectValue
                                                placeholder="Pilih jenis kelamin"
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="option in GENDER_OPTIONS"
                                                :key="option.value"
                                                :value="option.value"
                                            >
                                                {{ option.label }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </template>
                            </FormField>

                            <FormField
                                id="create-head-religion"
                                label="Agama"
                                :error="createError('head.religion')"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Select v-model="createForm.head.religion">
                                        <SelectTrigger
                                            :id="id"
                                            name="head.religion"
                                            class="min-h-11 w-full"
                                            :aria-describedby="describedBy"
                                            :aria-invalid="
                                                invalid ? 'true' : undefined
                                            "
                                        >
                                            <SelectValue
                                                placeholder="Pilih agama"
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="religion in RELIGION_VALUES"
                                                :key="religion"
                                                :value="religion"
                                            >
                                                {{ religionLabel(religion) }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </template>
                            </FormField>

                            <FormField
                                id="create-head-marital-status"
                                label="Status Perkawinan"
                                :error="createError('head.marital_status')"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Select
                                        v-model="createForm.head.marital_status"
                                    >
                                        <SelectTrigger
                                            :id="id"
                                            name="head.marital_status"
                                            class="min-h-11 w-full"
                                            :aria-describedby="describedBy"
                                            :aria-invalid="
                                                invalid ? 'true' : undefined
                                            "
                                        >
                                            <SelectValue
                                                placeholder="Pilih status perkawinan"
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="status in MARITAL_STATUS_VALUES"
                                                :key="status"
                                                :value="status"
                                            >
                                                {{ maritalStatusLabel(status) }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </template>
                            </FormField>

                            <FormField
                                id="create-head-blood-type"
                                label="Golongan Darah"
                                :error="createError('head.blood_type')"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Select
                                        v-model="createForm.head.blood_type"
                                    >
                                        <SelectTrigger
                                            :id="id"
                                            name="head.blood_type"
                                            class="min-h-11 w-full"
                                            :aria-describedby="describedBy"
                                            :aria-invalid="
                                                invalid ? 'true' : undefined
                                            "
                                        >
                                            <SelectValue
                                                placeholder="Pilih golongan darah"
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="option in BLOOD_TYPE_OPTIONS"
                                                :key="option.value"
                                                :value="option.value"
                                            >
                                                {{ option.label }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </template>
                            </FormField>

                            <FormField
                                id="create-head-education"
                                label="Pendidikan Terakhir"
                                :error="createError('head.education')"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="createForm.head.education"
                                        name="head.education"
                                        type="text"
                                        maxlength="50"
                                        placeholder="Contoh: SLTA/Sederajat atau S1"
                                        required
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <FormField
                                id="create-head-occupation"
                                label="Pekerjaan"
                                :error="createError('head.occupation')"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="createForm.head.occupation"
                                        name="head.occupation"
                                        type="text"
                                        maxlength="100"
                                        placeholder="Jenis pekerjaan sesuai KTP"
                                        required
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <FormField
                                id="create-head-citizenship"
                                label="Kewarganegaraan"
                                :error="createError('head.citizenship')"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Select
                                        v-model="createForm.head.citizenship"
                                    >
                                        <SelectTrigger
                                            :id="id"
                                            name="head.citizenship"
                                            class="min-h-11 w-full"
                                            :aria-describedby="describedBy"
                                            :aria-invalid="
                                                invalid ? 'true' : undefined
                                            "
                                        >
                                            <SelectValue
                                                placeholder="Pilih kewarganegaraan"
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="citizenship in CITIZENSHIP_VALUES"
                                                :key="citizenship"
                                                :value="citizenship"
                                            >
                                                {{ citizenship }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </template>
                            </FormField>

                            <FormField
                                id="create-head-father-name"
                                label="Nama Ayah"
                                :error="createError('head.father_name')"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="createForm.head.father_name"
                                        name="head.father_name"
                                        type="text"
                                        maxlength="150"
                                        placeholder="Nama lengkap ayah kandung"
                                        required
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <FormField
                                id="create-head-mother-name"
                                label="Nama Ibu"
                                :error="createError('head.mother_name')"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="createForm.head.mother_name"
                                        name="head.mother_name"
                                        type="text"
                                        maxlength="150"
                                        placeholder="Nama lengkap ibu kandung"
                                        required
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>
                        </div>
                    </section>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-11 rounded-xl border-slate-200"
                            :disabled="createForm.processing"
                            @click="cancelCreateDialog"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="createForm.processing"
                        >
                            {{
                                createForm.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan KK & Buat Akun'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
