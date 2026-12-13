<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    FileText,
    Plus,
    RotateCcw,
    Search,
    Settings2,
    Sparkles,
} from '@lucide/vue';
import { computed, nextTick, reactive, ref, watch } from 'vue';
import { DataTable, DateLabel, FormField } from '@/components/shared';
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
import { Switch } from '@/components/ui/switch';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import { focusFirstError } from '@/lib/form';
import {
    edit as editDocumentType,
    index as indexDocumentTypes,
    status as toggleDocumentTypeStatus,
    store as storeDocumentType,
} from '@/routes/pengurus/jenis-surat';
import { update as updateDocumentSettings } from '@/routes/pengurus/jenis-surat/settings';
import type {
    AttachmentPolicy,
    DocumentSettings,
    DocumentTypeListItem,
    PengurusJenisSuratIndexProps,
} from '@/types/pages/Dokumen';
import type { DataTableColumn } from '@/types/shared';

const props = defineProps<PengurusJenisSuratIndexProps>();

const activeTab = ref<'jenis' | 'pengaturan'>('jenis');

const POLICY_LABELS: Record<AttachmentPolicy, string> = {
    none: 'Tidak perlu lampiran',
    optional: 'Lampiran opsional',
    required: 'Wajib lampiran',
};

const ROMAN_MONTHS = [
    '',
    'I',
    'II',
    'III',
    'IV',
    'V',
    'VI',
    'VII',
    'VIII',
    'IX',
    'X',
    'XI',
    'XII',
];

function policyLabel(policy: AttachmentPolicy): string {
    return POLICY_LABELS[policy] ?? policy;
}

const columns: DataTableColumn[] = [
    { key: 'code', label: 'Kode', class: 'whitespace-nowrap' },
    { key: 'name', label: 'Jenis Surat', class: 'min-w-48 whitespace-normal' },
    {
        key: 'attachment_policy',
        label: 'Kebijakan Lampiran',
        class: 'whitespace-nowrap',
    },
    {
        key: 'fields_count',
        label: 'Field',
        align: 'center',
        class: 'whitespace-nowrap',
    },
    {
        key: 'current_template_version',
        label: 'Templat',
        align: 'center',
        class: 'whitespace-nowrap',
    },
    { key: 'status', label: 'Status', class: 'whitespace-nowrap' },
    { key: 'updated_at', label: 'Diperbarui', class: 'whitespace-nowrap' },
    {
        key: 'actions',
        label: 'Aksi',
        align: 'right',
        class: 'whitespace-nowrap',
    },
];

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
    () => props.filters.q.trim() !== '' || props.filters.status !== 'semua',
);

const emptyTitle = computed(() =>
    hasActiveFilters.value
        ? 'Jenis surat tidak ditemukan'
        : 'Belum ada jenis surat',
);

const emptyDescription = computed(() =>
    hasActiveFilters.value
        ? 'Ubah kata kunci pencarian atau pilih status lain untuk melihat daftar jenis surat.'
        : 'Tambahkan jenis surat pertama agar warga dapat mengajukan surat melalui sistem.',
);

function applyFilters(): void {
    const query: Record<string, string> = {};

    if (filterForm.q.trim() !== '') {
        query.q = filterForm.q.trim();
    }

    if (filterForm.status !== 'semua') {
        query.status = filterForm.status;
    }

    router.get(indexDocumentTypes().url, query, {
        preserveState: true,
        replace: true,
    });
}

function resetFilters(): void {
    filterForm.q = '';
    filterForm.status = 'semua';

    router.get(
        indexDocumentTypes().url,
        {},
        {
            preserveState: true,
            replace: true,
        },
    );
}

const togglingPublicId = ref<string | null>(null);

function toggleStatus(row: DocumentTypeListItem, nextStatus: boolean): void {
    if (!row.can.toggle_status || togglingPublicId.value === row.public_id) {
        return;
    }

    router.patch(
        toggleDocumentTypeStatus(row.public_id).url,
        { is_active: nextStatus },
        {
            preserveScroll: true,
            preserveState: true,
            onStart: () => {
                togglingPublicId.value = row.public_id;
            },
            onFinish: () => {
                togglingPublicId.value = null;
            },
        },
    );
}

const createDialogOpen = ref(false);

const createForm = useForm<{
    code: string;
    name: string;
    description: string;
    attachment_policy: AttachmentPolicy;
    is_active: boolean;
}>({
    code: '',
    name: '',
    description: '',
    attachment_policy: props.attachment_policies.includes('optional')
        ? 'optional'
        : (props.attachment_policies[0] ?? 'none'),
    is_active: true,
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

function normalizeCreateCode(value: string | number): void {
    createForm.code = String(value).toUpperCase();
}

function submitCreate(): void {
    if (createForm.processing) {
        return;
    }

    createForm.code = createForm.code.trim().toUpperCase();
    createForm.post(storeDocumentType().url, {
        preserveScroll: true,
        onSuccess: () => {
            createDialogOpen.value = false;
            createForm.reset();
        },
        onError: (errors) => {
            void nextTick(() => focusFirstError(errors));
        },
    });
}

const settingsForm = useForm<DocumentSettings>({
    letter_number_format: props.settings.letter_number_format,
    rt_name: props.settings.rt_name,
    rw_name: props.settings.rw_name,
    kelurahan_name: props.settings.kelurahan_name,
    kecamatan_name: props.settings.kecamatan_name,
    kabupaten_name: props.settings.kabupaten_name,
    letterhead_address: props.settings.letterhead_address,
    pickup_instructions: props.settings.pickup_instructions,
});

function syncSettingsFromProps(next: DocumentSettings): void {
    settingsForm.letter_number_format = next.letter_number_format;
    settingsForm.rt_name = next.rt_name;
    settingsForm.rw_name = next.rw_name;
    settingsForm.kelurahan_name = next.kelurahan_name;
    settingsForm.kecamatan_name = next.kecamatan_name;
    settingsForm.kabupaten_name = next.kabupaten_name;
    settingsForm.letterhead_address = next.letterhead_address;
    settingsForm.pickup_instructions = next.pickup_instructions;
    settingsForm.defaults();
}

watch(
    () => props.settings,
    (next) => {
        syncSettingsFromProps(next);
    },
    { deep: true },
);

function currentWitaYearMonth(): { year: string; month: number } {
    try {
        const parts = new Intl.DateTimeFormat('en-CA', {
            timeZone: 'Asia/Makassar',
            year: 'numeric',
            month: '2-digit',
        }).formatToParts(new Date());

        const year =
            parts.find((part) => part.type === 'year')?.value ?? '2026';
        const monthRaw = Number(
            parts.find((part) => part.type === 'month')?.value ?? '1',
        );

        return {
            year,
            month: monthRaw >= 1 && monthRaw <= 12 ? monthRaw : 1,
        };
    } catch {
        const now = new Date();

        return {
            year: String(now.getFullYear()),
            month: now.getMonth() + 1,
        };
    }
}

const liveLetterNumberPreview = computed(() => {
    const rawFormat = settingsForm.letter_number_format.trim();

    if (rawFormat === '') {
        return '-';
    }

    const { year, month } = currentWitaYearMonth();
    const romanMonth = ROMAN_MONTHS[month] || 'I';
    const paddedMonth = String(month).padStart(2, '0');

    return rawFormat.replace(/\{([^{}]+)\}/g, (fullMatch, token: string) => {
        if (token === 'seq') {
            return '1';
        }

        const seqMatch = /^seq:(\d+)$/.exec(token);

        if (seqMatch) {
            const pad = Math.max(1, Math.min(10, Number(seqMatch[1])));

            return '1'.padStart(pad, '0');
        }

        switch (token) {
            case 'kode':
                return 'DOM';
            case 'bulan_romawi':
                return romanMonth;
            case 'bulan':
                return paddedMonth;
            case 'tahun':
                return year;
            default:
                return fullMatch;
        }
    });
});

function insertLetterToken(token: string): void {
    if (!props.can.update_settings || settingsForm.processing) {
        return;
    }

    const inputEl = document.getElementById(
        'letter_number_format',
    ) as HTMLInputElement | null;
    const current = settingsForm.letter_number_format;

    if (
        inputEl &&
        typeof inputEl.selectionStart === 'number' &&
        typeof inputEl.selectionEnd === 'number'
    ) {
        const start = inputEl.selectionStart;
        const end = inputEl.selectionEnd;
        settingsForm.letter_number_format =
            current.slice(0, start) + token + current.slice(end);

        void nextTick(() => {
            inputEl.focus();
            const caret = start + token.length;
            inputEl.setSelectionRange(caret, caret);
        });

        return;
    }

    settingsForm.letter_number_format = `${current}${token}`;
}

function submitSettings(): void {
    if (!props.can.update_settings || settingsForm.processing) {
        return;
    }

    settingsForm.put(updateDocumentSettings().url, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            settingsForm.defaults();
        },
        onError: (errors) => {
            void nextTick(() => focusFirstError(errors));
        },
    });
}
</script>

<template>
    <Head title="Jenis Surat & Pengaturan RT" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="min-w-0 space-y-1">
                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                >
                    Jenis Surat &amp; Pengaturan RT
                </h1>
                <p class="text-sm text-slate-600">
                    Kelola daftar jenis surat, kebijakan lampiran, format nomor
                    surat, kop surat RT, dan instruksi pengambilan surat.
                </p>
            </div>

            <Button
                v-if="props.can.create"
                type="button"
                class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] sm:w-auto"
                @click="openCreateDialog"
            >
                <Plus class="size-4" aria-hidden="true" />
                <span>Tambah Jenis Surat</span>
            </Button>
        </header>

        <Tabs v-model="activeTab" default-value="jenis" class="space-y-4">
            <TabsList class="flex w-full flex-wrap sm:w-fit">
                <TabsTrigger
                    value="jenis"
                    class="min-h-11 flex-1 gap-1.5 sm:min-h-10 sm:flex-initial"
                >
                    <FileText class="size-4" aria-hidden="true" />
                    <span>Daftar Jenis Surat</span>
                </TabsTrigger>
                <TabsTrigger
                    value="pengaturan"
                    class="min-h-11 flex-1 gap-1.5 sm:min-h-10 sm:flex-initial"
                >
                    <Settings2 class="size-4" aria-hidden="true" />
                    <span>Pengaturan Surat &amp; Kop RT</span>
                </TabsTrigger>
            </TabsList>

            <TabsContent value="jenis" class="mt-0 space-y-4">
                <DataTable
                    :items="props.document_types"
                    :columns="columns"
                    row-key="public_id"
                    :empty-title="emptyTitle"
                    :empty-description="emptyDescription"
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
                                        for="jenis-filter-q"
                                        class="text-sm font-medium text-slate-900"
                                    >
                                        Cari Jenis Surat
                                    </Label>
                                    <div class="relative">
                                        <Search
                                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
                                            aria-hidden="true"
                                        />
                                        <Input
                                            id="jenis-filter-q"
                                            v-model="filterForm.q"
                                            type="search"
                                            placeholder="Ketik kode atau nama jenis surat"
                                            class="min-h-11 rounded-xl pl-9"
                                        />
                                    </div>
                                </div>

                                <div class="grid gap-1.5 lg:col-span-3">
                                    <Label
                                        for="jenis-filter-status"
                                        class="text-sm font-medium text-slate-900"
                                    >
                                        Status Jenis Surat
                                    </Label>
                                    <Select v-model="filterForm.status">
                                        <SelectTrigger
                                            id="jenis-filter-status"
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
                            v-else-if="props.can.create"
                            type="button"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            @click="openCreateDialog"
                        >
                            Tambah Jenis Surat
                        </Button>
                    </template>

                    <template #cell-code="{ row }">
                        <span
                            class="inline-flex items-center rounded-md border border-slate-200 bg-slate-100 px-2.5 py-0.5 font-mono text-xs font-semibold text-slate-800"
                        >
                            {{ row.code }}
                        </span>
                    </template>

                    <template #cell-name="{ row }">
                        <div class="min-w-0 space-y-0.5">
                            <p class="font-medium text-slate-900">
                                {{ row.name }}
                            </p>
                            <p
                                v-if="row.description"
                                class="text-xs leading-relaxed text-slate-600"
                            >
                                {{ row.description }}
                            </p>
                        </div>
                    </template>

                    <template #cell-attachment_policy="{ row }">
                        <span class="text-sm text-slate-700">
                            {{ policyLabel(row.attachment_policy) }}
                        </span>
                    </template>

                    <template #cell-fields_count="{ row }">
                        <span
                            class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-xs font-medium text-slate-700 tabular-nums"
                        >
                            {{ row.fields_count }} field
                        </span>
                    </template>

                    <template #cell-current_template_version="{ row }">
                        <span
                            class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                            :class="
                                row.current_template_version
                                    ? 'border-emerald-200 bg-emerald-50 text-[#047857]'
                                    : 'border-amber-200 bg-amber-100 text-amber-800'
                            "
                        >
                            {{
                                row.current_template_version
                                    ? `v${row.current_template_version}`
                                    : 'Belum ada templat'
                            }}
                        </span>
                    </template>

                    <template #cell-status="{ row }">
                        <div class="flex items-center gap-2.5">
                            <Switch
                                v-if="row.can.toggle_status"
                                :id="`status-switch-${row.public_id}`"
                                :model-value="row.is_active"
                                :disabled="togglingPublicId === row.public_id"
                                :aria-label="
                                    row.is_active
                                        ? `Nonaktifkan ${row.name}`
                                        : `Aktifkan ${row.name}`
                                "
                                @update:model-value="
                                    (next) => toggleStatus(row, Boolean(next))
                                "
                            />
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
                        </div>
                    </template>

                    <template #cell-updated_at="{ row }">
                        <DateLabel
                            :value="row.updated_at"
                            class="text-xs text-slate-600"
                        />
                    </template>

                    <template #cell-actions="{ row }">
                        <Link
                            :href="editDocumentType(row.public_id).url"
                            class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                        >
                            Kelola
                        </Link>
                    </template>

                    <template #mobile-card="{ row }">
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0 flex-1 space-y-1">
                                    <div
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        <span
                                            class="inline-flex items-center rounded-md border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono text-xs font-semibold text-slate-800"
                                        >
                                            {{ row.code }}
                                        </span>
                                        <span
                                            class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                                            :class="
                                                row.is_active
                                                    ? 'border-emerald-200 bg-emerald-50 text-[#047857]'
                                                    : 'border-slate-200 bg-slate-100 text-slate-700'
                                            "
                                        >
                                            {{
                                                row.is_active
                                                    ? 'Aktif'
                                                    : 'Nonaktif'
                                            }}
                                        </span>
                                    </div>
                                    <p
                                        class="text-sm font-semibold break-words text-slate-900"
                                    >
                                        {{ row.name }}
                                    </p>
                                    <p
                                        v-if="row.description"
                                        class="text-xs leading-relaxed break-words text-slate-600"
                                    >
                                        {{ row.description }}
                                    </p>
                                </div>
                            </div>

                            <dl
                                class="grid grid-cols-1 gap-2 border-t border-slate-100 pt-3 text-xs sm:grid-cols-2"
                            >
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <dt class="text-slate-500">Lampiran</dt>
                                    <dd class="font-medium text-slate-800">
                                        {{ policyLabel(row.attachment_policy) }}
                                    </dd>
                                </div>
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <dt class="text-slate-500">
                                        Field Tambahan
                                    </dt>
                                    <dd
                                        class="font-medium text-slate-800 tabular-nums"
                                    >
                                        {{ row.fields_count }} field
                                    </dd>
                                </div>
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <dt class="text-slate-500">Templat</dt>
                                    <dd class="font-medium text-slate-800">
                                        {{
                                            row.current_template_version
                                                ? `v${row.current_template_version}`
                                                : 'Belum ada templat'
                                        }}
                                    </dd>
                                </div>
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <dt class="text-slate-500">Diperbarui</dt>
                                    <dd class="font-medium text-slate-800">
                                        <DateLabel :value="row.updated_at" />
                                    </dd>
                                </div>
                            </dl>

                            <div
                                class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3"
                            >
                                <label
                                    v-if="row.can.toggle_status"
                                    :for="`mobile-status-switch-${row.public_id}`"
                                    class="inline-flex min-h-11 items-center gap-2.5 text-sm font-medium text-slate-700"
                                >
                                    <Switch
                                        :id="`mobile-status-switch-${row.public_id}`"
                                        :model-value="row.is_active"
                                        :disabled="
                                            togglingPublicId === row.public_id
                                        "
                                        :aria-label="
                                            row.is_active
                                                ? `Nonaktifkan ${row.name}`
                                                : `Aktifkan ${row.name}`
                                        "
                                        @update:model-value="
                                            (next) =>
                                                toggleStatus(row, Boolean(next))
                                        "
                                    />
                                    <span>{{
                                        row.is_active ? 'Aktif' : 'Nonaktif'
                                    }}</span>
                                </label>

                                <Link
                                    :href="editDocumentType(row.public_id).url"
                                    class="inline-flex min-h-11 flex-1 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none sm:flex-initial"
                                >
                                    Kelola
                                </Link>
                            </div>
                        </div>
                    </template>
                </DataTable>
            </TabsContent>

            <TabsContent value="pengaturan" class="mt-0 space-y-6">
                <form class="space-y-6" @submit.prevent="submitSettings">
                    <section
                        class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
                    >
                        <div class="space-y-1">
                            <h2 class="text-base font-semibold text-slate-900">
                                Format Nomor Surat
                            </h2>
                            <p class="text-sm text-slate-600">
                                Tentukan pola penomoran otomatis ketika surat
                                disetujui Ketua RT. Wajib menyertakan token
                                nomor urut
                                <code class="font-mono text-xs">{seq}</code>
                                atau
                                <code class="font-mono text-xs">{seq:N}</code>.
                            </p>
                        </div>

                        <FormField
                            id="letter_number_format"
                            label="Format Nomor Surat"
                            :error="settingsForm.errors.letter_number_format"
                            hint="Maksimal 60 karakter. Klik token di bawah untuk menyisipkan ke posisi kursor."
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model="settingsForm.letter_number_format"
                                    name="letter_number_format"
                                    type="text"
                                    maxlength="60"
                                    placeholder="{seq:3}/{kode}/RT66/{bulan_romawi}/{tahun}"
                                    class="font-mono"
                                    :disabled="
                                        !props.can.update_settings ||
                                        settingsForm.processing
                                    "
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>

                        <div class="space-y-2.5">
                            <p class="text-xs font-medium text-slate-700">
                                Token yang tersedia:
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="item in props.letter_number_tokens"
                                    :key="item.token"
                                    type="button"
                                    class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-medium text-[#047857] transition-colors outline-none hover:bg-emerald-100 focus-visible:ring-2 focus-visible:ring-[#047857] disabled:cursor-not-allowed disabled:opacity-50 sm:min-h-9"
                                    :disabled="
                                        !props.can.update_settings ||
                                        settingsForm.processing
                                    "
                                    :title="item.description"
                                    @click="insertLetterToken(item.token)"
                                >
                                    <span class="font-mono font-semibold">{{
                                        item.token
                                    }}</span>
                                    <span class="text-emerald-800/80">
                                        ({{ item.example }})
                                    </span>
                                </button>
                            </div>

                            <ul
                                class="grid grid-cols-1 gap-1.5 rounded-xl border border-slate-200 bg-slate-50/70 p-3 text-xs text-slate-600 sm:grid-cols-2"
                            >
                                <li
                                    v-for="item in props.letter_number_tokens"
                                    :key="`${item.token}-desc`"
                                    class="flex flex-wrap items-baseline gap-1.5"
                                >
                                    <code
                                        class="rounded bg-white px-1.5 py-0.5 font-mono font-semibold text-slate-800 ring-1 ring-slate-200"
                                    >
                                        {{ item.token }}
                                    </code>
                                    <span>: {{ item.description }}</span>
                                </li>
                            </ul>
                        </div>

                        <div
                            class="space-y-2 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4"
                        >
                            <div class="flex items-center gap-2 text-[#047857]">
                                <Sparkles class="size-4" aria-hidden="true" />
                                <p class="text-sm font-semibold">
                                    Pratinjau Nomor Surat Langsung
                                </p>
                            </div>

                            <div
                                class="rounded-xl border border-emerald-200/80 bg-white px-4 py-3"
                            >
                                <p class="text-xs text-slate-500">
                                    Simulasi hasil dari format yang diketik
                                    (kode contoh DOM):
                                </p>
                                <p
                                    class="mt-1 font-mono text-base font-bold break-all text-slate-900"
                                >
                                    {{ liveLetterNumberPreview }}
                                </p>
                            </div>

                            <p class="text-xs text-slate-700">
                                Format tersimpan di server saat ini:
                                <span
                                    class="font-mono font-semibold text-slate-900"
                                >
                                    {{ props.letter_number_preview }}
                                </span>
                            </p>

                            <div
                                v-if="settingsForm.errors.letter_number_format"
                                role="alert"
                                class="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700"
                            >
                                {{ settingsForm.errors.letter_number_format }}
                            </div>
                        </div>
                    </section>

                    <section
                        class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
                    >
                        <div class="space-y-1">
                            <h2 class="text-base font-semibold text-slate-900">
                                Identitas Kop Surat RT
                            </h2>
                            <p class="text-sm text-slate-600">
                                Data ini dicetak pada kepala surat resmi (PDF)
                                dan halaman pratinjau templat.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <FormField
                                id="rt_name"
                                label="Nama RT"
                                :error="settingsForm.errors.rt_name"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="settingsForm.rt_name"
                                        name="rt_name"
                                        type="text"
                                        maxlength="60"
                                        placeholder="RT 66"
                                        :disabled="
                                            !props.can.update_settings ||
                                            settingsForm.processing
                                        "
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <FormField
                                id="rw_name"
                                label="Nama RW"
                                :error="settingsForm.errors.rw_name"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="settingsForm.rw_name"
                                        name="rw_name"
                                        type="text"
                                        maxlength="60"
                                        placeholder="RW 01"
                                        :disabled="
                                            !props.can.update_settings ||
                                            settingsForm.processing
                                        "
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <FormField
                                id="kelurahan_name"
                                label="Desa / Kelurahan"
                                :error="settingsForm.errors.kelurahan_name"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="settingsForm.kelurahan_name"
                                        name="kelurahan_name"
                                        type="text"
                                        maxlength="100"
                                        placeholder="Desa Sangatta Utara"
                                        :disabled="
                                            !props.can.update_settings ||
                                            settingsForm.processing
                                        "
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <FormField
                                id="kecamatan_name"
                                label="Kecamatan"
                                :error="settingsForm.errors.kecamatan_name"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="settingsForm.kecamatan_name"
                                        name="kecamatan_name"
                                        type="text"
                                        maxlength="100"
                                        placeholder="Kecamatan Sangatta Utara"
                                        :disabled="
                                            !props.can.update_settings ||
                                            settingsForm.processing
                                        "
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <FormField
                                id="kabupaten_name"
                                label="Kabupaten / Kota"
                                :error="settingsForm.errors.kabupaten_name"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="settingsForm.kabupaten_name"
                                        name="kabupaten_name"
                                        type="text"
                                        maxlength="100"
                                        placeholder="Kabupaten Kutai Timur"
                                        :disabled="
                                            !props.can.update_settings ||
                                            settingsForm.processing
                                        "
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <div class="sm:col-span-2">
                                <FormField
                                    id="letterhead_address"
                                    label="Alamat Kop Surat"
                                    :error="
                                        settingsForm.errors.letterhead_address
                                    "
                                    required
                                >
                                    <template
                                        #default="{ id, describedBy, invalid }"
                                    >
                                        <Input
                                            :id="id"
                                            v-model="
                                                settingsForm.letterhead_address
                                            "
                                            name="letterhead_address"
                                            type="text"
                                            maxlength="255"
                                            placeholder="Alamat sekretariat RT yang tampil di kop surat"
                                            :disabled="
                                                !props.can.update_settings ||
                                                settingsForm.processing
                                            "
                                            :aria-describedby="describedBy"
                                            :aria-invalid="
                                                invalid ? 'true' : undefined
                                            "
                                        />
                                    </template>
                                </FormField>
                            </div>
                        </div>
                    </section>

                    <section
                        class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
                    >
                        <div class="space-y-1">
                            <h2 class="text-base font-semibold text-slate-900">
                                Instruksi Pengambilan Surat
                            </h2>
                            <p class="text-sm text-slate-600">
                                Teks ini ditampilkan di halaman pengajuan warga
                                saat surat berstatus
                                <span class="font-semibold text-slate-900"
                                    >Siap Diambil</span
                                >
                                dan disertakan pada pesan WhatsApp otomatis
                                kepada pemohon.
                            </p>
                        </div>

                        <FormField
                            id="pickup_instructions"
                            label="Jam & Lokasi Pengambilan Surat"
                            :error="settingsForm.errors.pickup_instructions"
                            hint="Cantumkan hari, jam pelayanan, dan alamat atau kontak pengambilan surat."
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Textarea
                                    :id="id"
                                    v-model="settingsForm.pickup_instructions"
                                    name="pickup_instructions"
                                    rows="4"
                                    maxlength="500"
                                    placeholder="Contoh: Ambil surat di Sekretariat RT 66 setiap Senin-Jumat pukul 19.00-21.00 WITA."
                                    :disabled="
                                        !props.can.update_settings ||
                                        settingsForm.processing
                                    "
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>

                        <div
                            class="flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500"
                        >
                            <span>
                                Muncul di detail surat warga berstatus Siap
                                Diambil &amp; notifikasi WhatsApp otomatis.
                            </span>
                            <span class="tabular-nums">
                                {{ settingsForm.pickup_instructions.length }} /
                                500 karakter
                            </span>
                        </div>
                    </section>

                    <div
                        v-if="props.can.update_settings"
                        class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <p
                            v-if="settingsForm.isDirty"
                            class="text-xs font-medium text-amber-800"
                        >
                            Ada perubahan pengaturan yang belum disimpan.
                        </p>
                        <span v-else />

                        <Button
                            type="submit"
                            class="min-h-11 w-full rounded-xl bg-[#047857] px-6 text-white hover:bg-[#065F46] sm:w-auto"
                            :disabled="settingsForm.processing"
                        >
                            {{
                                settingsForm.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Pengaturan'
                            }}
                        </Button>
                    </div>
                </form>
            </TabsContent>
        </Tabs>

        <Dialog
            v-if="props.can.create"
            :open="createDialogOpen"
            @update:open="handleCreateDialogOpenChange"
        >
            <DialogContent class="max-h-[85dvh] overflow-y-auto sm:max-w-lg">
                <DialogHeader class="pr-10 text-left">
                    <DialogTitle class="text-slate-900">
                        Tambah Jenis Surat Baru
                    </DialogTitle>
                    <DialogDescription class="text-slate-600">
                        Setelah dibuat, Anda akan diarahkan ke halaman editor
                        untuk mengatur field tambahan dan isi templat surat.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitCreate">
                    <FormField
                        id="code"
                        label="Kode Jenis Surat"
                        :error="createForm.errors.code"
                        hint="2-20 karakter: huruf kapital, angka, garis bawah, atau tanda hubung (mis. DOM)."
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                :model-value="createForm.code"
                                name="code"
                                type="text"
                                maxlength="20"
                                placeholder="DOM"
                                class="font-mono uppercase"
                                required
                                :disabled="createForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                                @update:model-value="normalizeCreateCode"
                            />
                        </template>
                    </FormField>

                    <FormField
                        id="name"
                        label="Nama Jenis Surat"
                        :error="createForm.errors.name"
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                v-model="createForm.name"
                                name="name"
                                type="text"
                                maxlength="100"
                                placeholder="Surat Keterangan Domisili"
                                required
                                :disabled="createForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <FormField
                        id="description"
                        label="Deskripsi Singkat"
                        :error="createForm.errors.description"
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Textarea
                                :id="id"
                                v-model="createForm.description"
                                name="description"
                                rows="3"
                                maxlength="1000"
                                placeholder="Keterangan singkat kegunaan surat untuk panduan warga"
                                :disabled="createForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <FormField
                        id="attachment_policy"
                        label="Kebijakan Lampiran"
                        :error="createForm.errors.attachment_policy"
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Select
                                v-model="createForm.attachment_policy"
                                :disabled="createForm.processing"
                            >
                                <SelectTrigger
                                    :id="id"
                                    class="min-h-11 w-full rounded-md bg-white"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                >
                                    <SelectValue
                                        placeholder="Pilih kebijakan lampiran"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="policy in props.attachment_policies"
                                        :key="policy"
                                        :value="policy"
                                    >
                                        {{ policyLabel(policy) }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </template>
                    </FormField>

                    <FormField
                        id="is_active"
                        label="Status Awal"
                        :error="createForm.errors.is_active"
                    >
                        <template #default="{ id }">
                            <div
                                class="flex min-h-11 items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2"
                            >
                                <span class="text-sm text-slate-700">
                                    {{
                                        createForm.is_active
                                            ? 'Aktif (langsung tersedia untuk warga)'
                                            : 'Nonaktif (disimpan sebagai draf)'
                                    }}
                                </span>
                                <Switch
                                    :id="id"
                                    v-model="createForm.is_active"
                                    :disabled="createForm.processing"
                                />
                            </div>
                        </template>
                    </FormField>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-11 rounded-xl border-slate-200"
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
                            {{
                                createForm.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan & Buka Editor'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
