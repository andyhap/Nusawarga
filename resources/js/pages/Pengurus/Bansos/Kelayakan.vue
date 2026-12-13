<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowLeft,
    Check,
    Download,
    Info,
    Pencil,
    Plus,
    RotateCcw,
    Search,
    X,
} from '@lucide/vue';
import { computed, nextTick, reactive, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import {
    DataTable,
    DateLabel,
    FormField,
    StatusBadge,
} from '@/components/shared';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { Textarea } from '@/components/ui/textarea';
import { focusFirstError } from '@/lib/form';
import { upsert as upsertHouseholdBansos } from '@/routes/pengurus/bansos/households';
import {
    index as programsIndex,
    show as showProgram,
} from '@/routes/pengurus/bansos/programs';
import { show as showHousehold } from '@/routes/pengurus/kk';
import type {
    BansosStatus,
    HouseholdBansosRow,
    PengurusBansosKelayakanProps,
} from '@/types/pages/Bansos';
import type { DataTableColumn } from '@/types/shared';

type StatusFilterValue = 'semua' | BansosStatus;

interface CriterionCheckDraft {
    criterion_public_id: string;
    label: string;
    is_met: boolean;
}

const UNSELECTED_HOUSEHOLD = '__unselected__';

const STATUS_FILTER_OPTIONS: readonly {
    value: StatusFilterValue;
    label: string;
}[] = [
    { value: 'semua', label: 'Semua Status' },
    { value: 'diusulkan', label: 'Diusulkan' },
    { value: 'layak', label: 'Layak' },
    { value: 'tidak_layak', label: 'Tidak Layak' },
    { value: 'penerima', label: 'Penerima' },
];

const MANUAL_STATUS_OPTIONS: readonly {
    value: BansosStatus;
    label: string;
    description: string;
}[] = [
    {
        value: 'diusulkan',
        label: 'Diusulkan',
        description: 'Masuk daftar usulan untuk dinilai pengurus.',
    },
    {
        value: 'layak',
        label: 'Layak',
        description: 'Dinilai memenuhi syarat sebagai calon penerima.',
    },
    {
        value: 'tidak_layak',
        label: 'Tidak Layak',
        description: 'Tidak memenuhi pertimbangan pengurus saat ini.',
    },
    {
        value: 'penerima',
        label: 'Penerima',
        description: 'Ditetapkan menerima bantuan pada program ini.',
    },
];

const props = defineProps<PengurusBansosKelayakanProps>();

const filterForm = reactive<{
    status: StatusFilterValue;
    q: string;
}>({
    status: props.filters.status,
    q: props.filters.q,
});

const isFiltering = ref(false);

watch(
    () => props.filters,
    (next) => {
        filterForm.status = next.status;
        filterForm.q = next.q;
    },
    { deep: true },
);

const hasServerFilters = computed(
    () => props.filters.status !== 'semua' || props.filters.q.trim() !== '',
);

const hasDraftFilters = computed(
    () =>
        hasServerFilters.value ||
        filterForm.status !== 'semua' ||
        filterForm.q.trim() !== '',
);

const hasAnyUpdatableRow = computed(() =>
    props.entries.data.some((row) => row.can.update),
);

const columns = computed<DataTableColumn[]>(() => {
    const base: DataTableColumn[] = [
        {
            key: 'household',
            label: 'Kepala Keluarga & Alamat',
            class: 'w-[24%] align-top whitespace-normal',
        },
        {
            key: 'status',
            label: 'Status',
            class: 'w-[13%] align-top whitespace-nowrap',
        },
        {
            key: 'criteria',
            label: 'Checklist Kriteria',
            class: 'w-[28%] align-top whitespace-normal',
        },
        {
            key: 'note',
            label: 'Catatan',
            class: 'w-[15%] align-top whitespace-normal',
        },
        {
            key: 'decided',
            label: 'Dicatat Oleh',
            class: 'w-[12%] align-top whitespace-normal',
        },
    ];

    if (hasAnyUpdatableRow.value || props.can.manage_eligibility) {
        base.push({
            key: 'actions',
            label: 'Aksi',
            align: 'right',
            class: 'w-[8%] align-top whitespace-nowrap',
        });
    }

    return base;
});

const statusSummaryCards = computed(() => [
    {
        status: 'diusulkan' as const,
        label: 'Diusulkan',
        count: props.status_counts.diusulkan,
        cardClass: 'border-slate-200 bg-white',
        countClass: 'text-blue-700',
    },
    {
        status: 'layak' as const,
        label: 'Layak',
        count: props.status_counts.layak,
        cardClass: 'border-slate-200 bg-white',
        countClass: 'text-[#047857]',
    },
    {
        status: 'tidak_layak' as const,
        label: 'Tidak Layak',
        count: props.status_counts.tidak_layak,
        cardClass: 'border-slate-200 bg-white',
        countClass: 'text-slate-800',
    },
    {
        status: 'penerima' as const,
        label: 'Penerima',
        count: props.status_counts.penerima,
        cardClass: 'border-emerald-200 bg-[#ECFDF5]/60',
        countClass: 'text-[#047857]',
    },
]);

const emptyDescription = computed(() => {
    if (hasServerFilters.value) {
        return 'Tidak ada evaluasi KK yang cocok dengan status atau kata kunci pencarian saat ini. Coba ubah filter atau tampilkan semua data.';
    }

    return 'Belum ada KK yang dievaluasi pada program ini. Gunakan tombol Catat / Evaluasi KK untuk mulai mendata.';
});

function applyFilters(nextStatus = filterForm.status): void {
    const query: Record<string, string> = {};
    const trimmedQuery = filterForm.q.trim();

    if (nextStatus !== 'semua') {
        query.status = nextStatus;
    }

    if (trimmedQuery !== '') {
        query.q = trimmedQuery;
    }

    router.get(showProgram(props.program.public_id).url, query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onStart: () => {
            isFiltering.value = true;
        },
        onFinish: () => {
            isFiltering.value = false;
        },
    });
}

function handleStatusFilterChange(value: unknown): void {
    const resolved = String(value) as StatusFilterValue;
    filterForm.status = resolved;
    applyFilters(resolved);
}

function resetFilters(): void {
    filterForm.status = 'semua';
    filterForm.q = '';

    router.get(
        showProgram(props.program.public_id).url,
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => {
                isFiltering.value = true;
            },
            onFinish: () => {
                isFiltering.value = false;
            },
        },
    );
}

const dialogOpen = ref(false);
const editingEntry = ref<HouseholdBansosRow | null>(null);
const householdSearch = ref('');

const evaluationForm = useForm<{
    household_public_id: string;
    status: BansosStatus;
    note: string;
    criteria: CriterionCheckDraft[];
}>({
    household_public_id: UNSELECTED_HOUSEHOLD,
    status: 'diusulkan',
    note: '',
    criteria: [],
});

const isEditMode = computed(() => editingEntry.value !== null);

const evaluationErrors = computed(
    () => evaluationForm.errors as Record<string, string | undefined>,
);

const activeProgramCriteria = computed(() =>
    [...props.program.criteria]
        .filter((criterion) => criterion.is_active)
        .sort((a, b) => a.sort_order - b.sort_order),
);

const filteredHouseholdOptions = computed(() => {
    const needle = householdSearch.value.trim().toLowerCase();

    if (needle === '') {
        return props.household_options;
    }

    return props.household_options.filter(
        (option) =>
            option.head_name.toLowerCase().includes(needle) ||
            option.address.toLowerCase().includes(needle) ||
            option.kk_number_masked.toLowerCase().includes(needle),
    );
});

const selectedHouseholdOption = computed(
    () =>
        props.household_options.find(
            (option) => option.public_id === evaluationForm.household_public_id,
        ) ?? null,
);

const displayedHouseholdOptions = computed(() => {
    const selected = selectedHouseholdOption.value;
    const matches = filteredHouseholdOptions.value;

    if (
        selected !== null &&
        !matches.some((option) => option.public_id === selected.public_id)
    ) {
        return [selected, ...matches];
    }

    return matches;
});

const selectedStatusDescription = computed(
    () =>
        MANUAL_STATUS_OPTIONS.find(
            (option) => option.value === evaluationForm.status,
        )?.description ?? '',
);

const generalError = computed(() => {
    const knownKeys = new Set([
        'household_public_id',
        'status',
        'note',
        'criteria',
    ]);

    for (const [key, value] of Object.entries(evaluationErrors.value)) {
        if (!value) {
            continue;
        }

        if (key.startsWith('criteria.')) {
            continue;
        }

        if (!knownKeys.has(key)) {
            return value;
        }
    }

    return null;
});

function openCreateDialog(): void {
    if (!props.can.manage_eligibility || evaluationForm.processing) {
        return;
    }

    editingEntry.value = null;
    householdSearch.value = '';
    evaluationForm.clearErrors();
    evaluationForm.household_public_id = UNSELECTED_HOUSEHOLD;
    evaluationForm.status = 'diusulkan';
    evaluationForm.note = '';
    evaluationForm.criteria = activeProgramCriteria.value.map((criterion) => ({
        criterion_public_id: criterion.public_id,
        label: criterion.label,
        is_met: false,
    }));
    dialogOpen.value = true;
}

function openEditDialog(row: HouseholdBansosRow): void {
    if (!row.can.update || evaluationForm.processing) {
        return;
    }

    editingEntry.value = row;
    householdSearch.value = '';
    evaluationForm.clearErrors();
    evaluationForm.household_public_id = row.household_public_id;
    evaluationForm.status = row.status;
    evaluationForm.note = row.note ?? '';

    const checkByCriterionId = new Map(
        row.criteria_checks.map((item) => [
            item.criterion_public_id,
            item.is_met,
        ]),
    );

    evaluationForm.criteria = activeProgramCriteria.value.map((criterion) => ({
        criterion_public_id: criterion.public_id,
        label: criterion.label,
        is_met: checkByCriterionId.get(criterion.public_id) ?? false,
    }));
    dialogOpen.value = true;
}

function handleDialogOpenChange(nextOpen: boolean): void {
    if (evaluationForm.processing && !nextOpen) {
        return;
    }

    dialogOpen.value = nextOpen;

    if (!nextOpen) {
        editingEntry.value = null;
        householdSearch.value = '';
        evaluationForm.clearErrors();
    }
}

function criterionError(index: number): string | undefined {
    return (
        evaluationErrors.value[`criteria.${index}.criterion_public_id`] ??
        evaluationErrors.value[`criteria.${index}.is_met`]
    );
}

function submitEvaluation(): void {
    if (evaluationForm.processing) {
        return;
    }

    const current = editingEntry.value;

    if (current !== null && !current.can.update) {
        return;
    }

    if (current === null && !props.can.manage_eligibility) {
        return;
    }

    const targetHouseholdPublicId =
        current !== null
            ? current.household_public_id
            : evaluationForm.household_public_id;

    if (
        !targetHouseholdPublicId ||
        targetHouseholdPublicId === UNSELECTED_HOUSEHOLD
    ) {
        evaluationForm.setError(
            'household_public_id',
            'Pilih KK terlebih dahulu sebelum menyimpan evaluasi.',
        );
        void nextTick(() => focusFirstError(evaluationErrors.value));

        return;
    }

    evaluationForm
        .transform((data) => ({
            program_public_id: props.program.public_id,
            status: data.status,
            note: data.note.trim() !== '' ? data.note.trim() : null,
            criteria: data.criteria.map((item) => ({
                criterion_public_id: item.criterion_public_id,
                is_met: item.is_met,
            })),
        }))
        .put(upsertHouseholdBansos(targetHouseholdPublicId).url, {
            preserveScroll: true,
            onSuccess: () => {
                dialogOpen.value = false;
                editingEntry.value = null;
                householdSearch.value = '';
                evaluationForm.reset();
            },
            onError: (errors) => {
                void nextTick(() =>
                    focusFirstError(
                        errors as Record<string, string | undefined>,
                    ),
                );
            },
        });
}
</script>

<template>
    <Head :title="`Kelayakan Bansos - ${props.program.name}`" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <div class="space-y-4">
            <Link
                :href="programsIndex().url"
                class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
            >
                <ArrowLeft class="size-4" aria-hidden="true" />
                <span>Kembali ke Daftar Program</span>
            </Link>

            <header
                class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
            >
                <div class="min-w-0 space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1
                            class="text-xl font-bold tracking-tight break-words text-slate-900 sm:text-2xl"
                        >
                            {{ props.program.name }}
                        </h1>
                        <span
                            class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap"
                            :class="
                                props.program.is_active
                                    ? 'border-emerald-200 bg-emerald-50 text-[#047857]'
                                    : 'border-slate-200 bg-slate-100 text-slate-700'
                            "
                        >
                            {{ props.program.is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    <p
                        v-if="props.program.description"
                        class="text-sm leading-relaxed break-words text-slate-600"
                    >
                        {{ props.program.description }}
                    </p>
                </div>

                <div
                    class="flex flex-col gap-2 sm:shrink-0 sm:flex-row sm:items-center"
                >
                    <a
                        v-if="props.can.download_report"
                        :href="props.report_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-800 transition-colors hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:ring-offset-2 focus-visible:outline-none sm:w-auto"
                    >
                        <Download class="size-4" aria-hidden="true" />
                        <span>Unduh Laporan PDF</span>
                    </a>

                    <Button
                        v-if="props.can.manage_eligibility"
                        type="button"
                        class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] sm:w-auto"
                        @click="openCreateDialog"
                    >
                        <Plus class="size-4" aria-hidden="true" />
                        <span>Catat / Evaluasi KK</span>
                    </Button>
                </div>
            </header>
        </div>

        <section
            aria-label="Ringkasan jumlah KK per status"
            class="grid grid-cols-2 gap-3 lg:grid-cols-4"
        >
            <div
                v-for="item in statusSummaryCards"
                :key="item.status"
                class="rounded-2xl border p-4"
                :class="item.cardClass"
            >
                <div class="flex items-center justify-between gap-2">
                    <StatusBadge module="bansos" :status="item.status" />
                </div>
                <p
                    class="mt-3 text-2xl font-bold tabular-nums"
                    :class="item.countClass"
                >
                    {{ item.count }}
                </p>
                <p class="mt-0.5 text-xs text-slate-600">
                    KK berstatus {{ item.label }}
                </p>
            </div>
        </section>

        <DataTable
            :items="props.entries"
            :columns="columns"
            row-key="public_id"
            empty-title="Belum ada evaluasi KK pada program ini"
            :empty-description="emptyDescription"
        >
            <template #toolbar>
                <div
                    class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4"
                >
                    <form
                        class="flex flex-col gap-3 lg:flex-row lg:items-end"
                        @submit.prevent="applyFilters()"
                    >
                        <div class="grid gap-1.5 lg:w-56">
                            <Label
                                for="bansos-filter-status"
                                class="text-sm font-medium text-slate-900"
                            >
                                Filter Status
                            </Label>
                            <Select
                                :model-value="filterForm.status"
                                :disabled="isFiltering"
                                @update:model-value="handleStatusFilterChange"
                            >
                                <SelectTrigger
                                    id="bansos-filter-status"
                                    class="min-h-11 w-full rounded-xl bg-white"
                                >
                                    <SelectValue placeholder="Pilih status" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in STATUS_FILTER_OPTIONS"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="grid min-w-0 flex-1 gap-1.5">
                            <Label
                                for="bansos-filter-q"
                                class="text-sm font-medium text-slate-900"
                            >
                                Cari Kepala Keluarga atau Alamat
                            </Label>
                            <div class="relative">
                                <Search
                                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
                                    aria-hidden="true"
                                />
                                <Input
                                    id="bansos-filter-q"
                                    v-model="filterForm.q"
                                    type="search"
                                    placeholder="Cari nama kepala keluarga atau alamat..."
                                    class="min-h-11 rounded-xl pl-9"
                                />
                            </div>
                        </div>

                        <div
                            class="flex flex-col gap-2 sm:flex-row sm:items-center"
                        >
                            <Button
                                type="submit"
                                :disabled="isFiltering"
                                class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] sm:w-auto"
                            >
                                <Spinner v-if="isFiltering" />
                                <span>Cari</span>
                            </Button>

                            <Button
                                v-if="hasDraftFilters"
                                type="button"
                                variant="outline"
                                :disabled="isFiltering"
                                class="min-h-11 w-full gap-1.5 rounded-xl border-slate-200 sm:w-auto"
                                @click="resetFilters"
                            >
                                <RotateCcw class="size-4" aria-hidden="true" />
                                <span>Reset</span>
                            </Button>
                        </div>
                    </form>
                </div>
            </template>

            <template #empty-action>
                <div class="flex flex-wrap items-center justify-center gap-2">
                    <Button
                        v-if="hasServerFilters"
                        type="button"
                        variant="outline"
                        :disabled="isFiltering"
                        class="min-h-11 rounded-xl border-slate-200 bg-white"
                        @click="resetFilters"
                    >
                        Tampilkan Semua Status
                    </Button>

                    <Button
                        v-else-if="props.can.manage_eligibility"
                        type="button"
                        class="min-h-11 gap-2 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                        @click="openCreateDialog"
                    >
                        <Plus class="size-4" aria-hidden="true" />
                        <span>Catat / Evaluasi KK</span>
                    </Button>
                </div>
            </template>

            <template #cell-household="{ row }">
                <div class="min-w-0 space-y-1">
                    <Link
                        :href="showHousehold(row.household_public_id).url"
                        class="inline-flex min-h-11 items-center font-semibold break-words text-[#047857] underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none sm:min-h-0"
                    >
                        {{ row.head_name }}
                    </Link>
                    <p class="font-mono text-xs text-slate-600 tabular-nums">
                        {{ row.kk_number_masked }}
                    </p>
                    <p
                        class="text-xs leading-relaxed break-words text-slate-600"
                    >
                        {{ row.address }}
                    </p>
                </div>
            </template>

            <template #cell-status="{ row }">
                <StatusBadge module="bansos" :status="row.status" />
            </template>

            <template #cell-criteria="{ row }">
                <div class="min-w-0 space-y-1.5">
                    <p
                        class="text-xs font-semibold text-slate-900 tabular-nums"
                    >
                        {{ row.met_criteria_count }}/{{
                            row.total_active_criteria
                        }}
                        kriteria terpenuhi
                    </p>

                    <ul
                        v-if="row.criteria_checks.length > 0"
                        class="space-y-1 text-xs"
                    >
                        <li
                            v-for="check in row.criteria_checks"
                            :key="check.criterion_public_id"
                            class="flex items-start gap-1.5 break-words"
                            :class="
                                check.is_met
                                    ? 'text-slate-800'
                                    : 'text-slate-600'
                            "
                        >
                            <Check
                                v-if="check.is_met"
                                class="mt-0.5 size-3.5 shrink-0 text-[#047857]"
                                aria-hidden="true"
                            />
                            <X
                                v-else
                                class="mt-0.5 size-3.5 shrink-0 text-slate-400"
                                aria-hidden="true"
                            />
                            <span class="min-w-0">
                                <span class="sr-only">
                                    {{
                                        check.is_met
                                            ? 'Terpenuhi: '
                                            : 'Belum terpenuhi: '
                                    }}
                                </span>
                                {{ check.label }}
                                <span
                                    v-if="!check.is_active"
                                    class="text-slate-500"
                                >
                                    (Nonaktif)
                                </span>
                            </span>
                        </li>
                    </ul>
                </div>
            </template>

            <template #cell-note="{ row }">
                <p
                    class="text-xs leading-relaxed break-words"
                    :class="row.note ? 'text-slate-700' : 'text-slate-500'"
                >
                    {{ row.note ?? '-' }}
                </p>
            </template>

            <template #cell-decided="{ row }">
                <div class="space-y-0.5 text-xs">
                    <p class="font-medium break-words text-slate-900">
                        {{ row.decided_by_name }}
                    </p>
                    <p class="text-slate-600">
                        <DateLabel :value="row.decided_at" show-time />
                    </p>
                </div>
            </template>

            <template #cell-actions="{ row }">
                <Button
                    v-if="row.can.update"
                    type="button"
                    variant="outline"
                    class="min-h-11 gap-1.5 rounded-xl border-slate-200"
                    @click="openEditDialog(row)"
                >
                    <Pencil class="size-4" aria-hidden="true" />
                    <span>Ubah Evaluasi</span>
                </Button>
            </template>

            <template #mobile-card="{ row }">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <Link
                                :href="
                                    showHousehold(row.household_public_id).url
                                "
                                class="inline-flex min-h-11 items-center text-base font-semibold break-words text-[#047857] underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                            >
                                {{ row.head_name }}
                            </Link>
                            <p
                                class="font-mono text-xs text-slate-600 tabular-nums"
                            >
                                {{ row.kk_number_masked }}
                            </p>
                        </div>
                        <StatusBadge module="bansos" :status="row.status" />
                    </div>

                    <p
                        class="text-xs leading-relaxed break-words text-slate-600"
                    >
                        {{ row.address }}
                    </p>

                    <div class="space-y-1.5 rounded-xl bg-slate-50 p-3">
                        <p
                            class="text-xs font-semibold text-slate-900 tabular-nums"
                        >
                            {{ row.met_criteria_count }}/{{
                                row.total_active_criteria
                            }}
                            kriteria terpenuhi
                        </p>

                        <ul
                            v-if="row.criteria_checks.length > 0"
                            class="space-y-1 text-xs"
                        >
                            <li
                                v-for="check in row.criteria_checks"
                                :key="check.criterion_public_id"
                                class="flex items-start gap-1.5 break-words"
                                :class="
                                    check.is_met
                                        ? 'text-slate-800'
                                        : 'text-slate-600'
                                "
                            >
                                <Check
                                    v-if="check.is_met"
                                    class="mt-0.5 size-3.5 shrink-0 text-[#047857]"
                                    aria-hidden="true"
                                />
                                <X
                                    v-else
                                    class="mt-0.5 size-3.5 shrink-0 text-slate-400"
                                    aria-hidden="true"
                                />
                                <span class="min-w-0">
                                    <span class="sr-only">
                                        {{
                                            check.is_met
                                                ? 'Terpenuhi: '
                                                : 'Belum terpenuhi: '
                                        }}
                                    </span>
                                    {{ check.label }}
                                    <span
                                        v-if="!check.is_active"
                                        class="text-slate-600"
                                    >
                                        (Nonaktif)
                                    </span>
                                </span>
                            </li>
                        </ul>
                    </div>

                    <p
                        v-if="row.note"
                        class="text-xs leading-relaxed break-words text-slate-700"
                    >
                        <span class="font-semibold text-slate-900">
                            Catatan:
                        </span>
                        {{ row.note }}
                    </p>

                    <div
                        class="flex flex-col gap-2 border-t border-slate-100 pt-3"
                    >
                        <p class="text-xs text-slate-600">
                            Dicatat oleh
                            <span class="font-medium text-slate-900">
                                {{ row.decided_by_name }}
                            </span>
                            pada
                            <DateLabel :value="row.decided_at" show-time />
                        </p>

                        <Button
                            v-if="row.can.update"
                            type="button"
                            variant="outline"
                            class="min-h-11 w-full gap-1.5 rounded-xl border-slate-200"
                            @click="openEditDialog(row)"
                        >
                            <Pencil class="size-4" aria-hidden="true" />
                            <span>Ubah Evaluasi</span>
                        </Button>
                    </div>
                </div>
            </template>
        </DataTable>

        <Dialog :open="dialogOpen" @update:open="handleDialogOpenChange">
            <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-2xl">
                <form class="grid gap-4" @submit.prevent="submitEvaluation">
                    <DialogHeader>
                        <DialogTitle class="text-slate-900">
                            {{
                                isEditMode
                                    ? 'Ubah Evaluasi Kelayakan KK'
                                    : 'Catat Evaluasi Kelayakan KK'
                            }}
                        </DialogTitle>
                        <DialogDescription class="text-slate-600">
                            Program: {{ props.program.name }}
                        </DialogDescription>
                    </DialogHeader>

                    <Alert
                        v-if="generalError"
                        variant="destructive"
                        role="alert"
                        class="rounded-xl border-red-200 bg-red-50 text-red-900"
                    >
                        <AlertCircle class="size-4" aria-hidden="true" />
                        <AlertDescription>{{ generalError }}</AlertDescription>
                    </Alert>

                    <template v-if="isEditMode && editingEntry">
                        <div
                            class="space-y-1 rounded-xl border border-slate-200 bg-slate-50 p-3.5"
                        >
                            <p class="text-xs font-medium text-slate-600">
                                Identitas KK Terpilih
                            </p>
                            <p class="text-sm font-semibold text-slate-900">
                                {{ editingEntry.head_name }}
                            </p>
                            <p
                                class="font-mono text-xs text-slate-600 tabular-nums"
                            >
                                {{ editingEntry.kk_number_masked }}
                            </p>
                            <p class="text-xs text-slate-600">
                                {{ editingEntry.address }}
                            </p>
                        </div>
                    </template>

                    <template v-else>
                        <div
                            class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3.5"
                        >
                            <FormField
                                id="household-option-search"
                                label="Cari KK di Daftar"
                                hint="Ketik nama kepala keluarga, alamat, atau 4 digit terakhir No. KK untuk mempersempit pilihan."
                            >
                                <template #default="{ id, describedBy }">
                                    <div class="relative">
                                        <Search
                                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
                                            aria-hidden="true"
                                        />
                                        <Input
                                            :id="id"
                                            v-model="householdSearch"
                                            type="search"
                                            :disabled="
                                                evaluationForm.processing ||
                                                props.household_options
                                                    .length === 0
                                            "
                                            placeholder="Ketik nama kepala keluarga atau alamat..."
                                            class="min-h-11 bg-white pl-9"
                                            :aria-describedby="describedBy"
                                        />
                                    </div>
                                </template>
                            </FormField>

                            <FormField
                                id="household_public_id"
                                label="Pilih Kepala Keluarga (KK)"
                                :error="evaluationErrors.household_public_id"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Select
                                        v-model="
                                            evaluationForm.household_public_id
                                        "
                                        :disabled="
                                            evaluationForm.processing ||
                                            props.household_options.length === 0
                                        "
                                    >
                                        <SelectTrigger
                                            :id="id"
                                            class="min-h-11 w-full bg-white"
                                            :aria-describedby="describedBy"
                                            :aria-invalid="
                                                invalid ? 'true' : undefined
                                            "
                                        >
                                            <SelectValue
                                                placeholder="Pilih KK aktif"
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                :value="UNSELECTED_HOUSEHOLD"
                                            >
                                                Pilih KK aktif
                                            </SelectItem>
                                            <SelectItem
                                                v-for="opt in displayedHouseholdOptions"
                                                :key="opt.public_id"
                                                :value="opt.public_id"
                                            >
                                                {{ opt.head_name }} -
                                                {{ opt.address }} ({{
                                                    opt.kk_number_masked
                                                }}){{
                                                    opt.has_record
                                                        ? ' [Sudah tercatat]'
                                                        : ''
                                                }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </template>
                            </FormField>

                            <p
                                v-if="props.household_options.length === 0"
                                class="text-xs text-slate-600"
                            >
                                Belum ada KK berstatus aktif yang tersedia.
                            </p>

                            <p
                                v-else-if="householdSearch.trim() !== ''"
                                class="text-xs text-slate-600"
                            >
                                Menampilkan
                                {{ filteredHouseholdOptions.length }} dari
                                {{ props.household_options.length }} KK aktif.
                            </p>

                            <div
                                v-if="selectedHouseholdOption?.has_record"
                                class="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs leading-relaxed text-amber-900"
                            >
                                <Info
                                    class="mt-0.5 size-4 shrink-0 text-amber-700"
                                    aria-hidden="true"
                                />
                                <p>
                                    KK ini sudah memiliki catatan pada program
                                    ini. Menyimpan formulir ini akan memperbarui
                                    data evaluasi lama tanpa membuat baris
                                    ganda.
                                </p>
                            </div>
                        </div>
                    </template>

                    <div
                        class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 text-xs leading-relaxed text-[#065F46]"
                    >
                        <Info
                            class="mt-0.5 size-4 shrink-0 text-[#047857]"
                            aria-hidden="true"
                        />
                        <p>
                            Status kelayakan ditetapkan secara manual oleh
                            Sekretaris atau Ketua RT dan tidak dihitung otomatis
                            dari checklist kriteria.
                        </p>
                    </div>

                    <FormField
                        id="status"
                        label="Status Kelayakan Manual"
                        :error="evaluationErrors.status"
                        :hint="selectedStatusDescription"
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Select
                                v-model="evaluationForm.status"
                                :disabled="evaluationForm.processing"
                            >
                                <SelectTrigger
                                    :id="id"
                                    class="min-h-11 w-full bg-white"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                >
                                    <SelectValue
                                        placeholder="Pilih status kelayakan"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in MANUAL_STATUS_OPTIONS"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </template>
                    </FormField>

                    <div class="space-y-2.5">
                        <div>
                            <h3 class="text-sm font-semibold text-slate-900">
                                Kriteria Penilaian
                            </h3>
                            <p class="text-xs text-slate-600">
                                Centang kriteria aktif yang terpenuhi oleh KK.
                                Checklist ini hanya sebagai catatan bantu dan
                                tidak mengubah status secara otomatis.
                            </p>
                        </div>

                        <InputError
                            v-if="evaluationErrors.criteria"
                            :message="evaluationErrors.criteria"
                        />

                        <p
                            v-if="evaluationForm.criteria.length === 0"
                            class="rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-4 text-xs text-slate-600"
                        >
                            Program ini belum memiliki kriteria aktif. Anda
                            tetap dapat menyimpan status kelayakan manual dan
                            catatan evaluasi.
                        </p>

                        <div v-else class="space-y-2">
                            <div
                                v-for="(item, idx) in evaluationForm.criteria"
                                :key="item.criterion_public_id"
                                :data-field="`criteria.${idx}.criterion_public_id`"
                                class="space-y-1"
                            >
                                <label
                                    :for="`criterion-${item.criterion_public_id}`"
                                    class="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border px-3.5 py-2.5 transition-colors"
                                    :class="
                                        item.is_met
                                            ? 'border-[#047857]/50 bg-[#ECFDF5]/60 text-slate-900'
                                            : 'border-slate-200 bg-white text-slate-900 hover:bg-slate-50'
                                    "
                                >
                                    <Checkbox
                                        :id="`criterion-${item.criterion_public_id}`"
                                        :model-value="item.is_met"
                                        :disabled="evaluationForm.processing"
                                        class="size-5"
                                        @update:model-value="
                                            (val) => {
                                                item.is_met = val === true;
                                            }
                                        "
                                    />
                                    <span
                                        class="min-w-0 flex-1 text-sm leading-snug font-medium break-words"
                                    >
                                        {{ item.label }}
                                    </span>
                                </label>
                                <InputError
                                    v-if="criterionError(idx)"
                                    :message="criterionError(idx)"
                                />
                            </div>
                        </div>
                    </div>

                    <FormField
                        id="note"
                        label="Catatan Evaluasi"
                        :error="evaluationErrors.note"
                        hint="Opsional, maksimal 1000 karakter."
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Textarea
                                :id="id"
                                v-model="evaluationForm.note"
                                name="note"
                                rows="3"
                                maxlength="1000"
                                :disabled="evaluationForm.processing"
                                placeholder="Tuliskan pertimbangan musyawarah RT atau keterangan kondisi keluarga..."
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <DialogFooter
                        class="flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-11 w-full rounded-xl border-slate-200 sm:w-auto"
                            :disabled="evaluationForm.processing"
                            @click="handleDialogOpenChange(false)"
                        >
                            Batal
                        </Button>

                        <Button
                            type="submit"
                            class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] text-white hover:bg-[#065F46] sm:w-auto"
                            :disabled="
                                evaluationForm.processing ||
                                (!isEditMode &&
                                    props.household_options.length === 0)
                            "
                        >
                            <Spinner v-if="evaluationForm.processing" />
                            <span>
                                {{
                                    evaluationForm.processing
                                        ? 'Menyimpan...'
                                        : isEditMode
                                          ? 'Simpan Perubahan'
                                          : 'Simpan Evaluasi'
                                }}
                            </span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
