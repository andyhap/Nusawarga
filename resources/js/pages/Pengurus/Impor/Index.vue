<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Check,
    CheckCircle2,
    Download,
    FileSpreadsheet,
    RotateCcw,
    ShieldAlert,
    Upload,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import {
    ConfirmDialog,
    DateLabel,
    EmptyState,
    FileUpload,
} from '@/components/shared';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { logout } from '@/routes';
import {
    commit as commitImport,
    index as importIndex,
    validate as validateImport,
} from '@/routes/pengurus/impor';
import type {
    PengurusImporIndexProps,
    ResidentImportBatchSummary,
} from '@/types/pages/Warga';
import type { UploadRules } from '@/types/shared';

const props = defineProps<PengurusImporIndexProps>();

const numberFormatter = new Intl.NumberFormat('id-ID');

const STEPS: ReadonlyArray<{
    number: 1 | 2 | 3;
    title: string;
    subtitle: string;
}> = [
    {
        number: 1,
        title: 'Unggah Berkas',
        subtitle: 'Templat dan validasi awal',
    },
    {
        number: 2,
        title: 'Validasi (Dry Run)',
        subtitle: 'Tinjau hasil dan perbaiki error',
    },
    {
        number: 3,
        title: 'Commit & Unduh Kredensial',
        subtitle: 'Simpan data dan ambil sandi',
    },
];

const CREDENTIAL_STATUS_META: Record<
    ResidentImportBatchSummary['credential_status'],
    { label: string; badgeClass: string }
> = {
    tersedia: {
        label: 'Tersedia',
        badgeClass: 'border-emerald-200 bg-emerald-50 text-[#047857]',
    },
    diunduh: {
        label: 'Sudah Diunduh',
        badgeClass: 'border-slate-200 bg-slate-100 text-slate-700',
    },
    kedaluwarsa: {
        label: 'Kedaluwarsa',
        badgeClass: 'border-amber-200 bg-amber-50 text-amber-900',
    },
};

const backToStep1 = ref(false);
const uploadFiles = ref<File[]>([]);
const confirmCommitOpen = ref(false);
const isCommitting = ref(false);
const credentialDownloaded = ref(false);

const validateForm = useForm<{
    file: File | null;
}>({
    file: null,
});

const commitForm = useForm<{
    batch_public_id: string;
    file?: File | null;
}>({
    batch_public_id: '',
});

const activeStep = computed<1 | 2 | 3>(() => {
    if (props.import_result !== null) {
        return 3;
    }

    if (props.validation !== null && !backToStep1.value) {
        return 2;
    }

    return 1;
});

const uploadRules = computed<UploadRules>(() => ({
    max_files: 1,
    max_kb: props.limits.max_file_mb * 1024,
    mimes: props.limits.allowed_extensions,
}));

const formattedExtensions = computed(() =>
    props.limits.allowed_extensions
        .map((ext) => `.${ext.replace(/^\./, '')}`)
        .join(' / '),
);

const canCommit = computed(() => {
    const validation = props.validation;

    if (!validation) {
        return false;
    }

    return (
        validation.valid &&
        validation.summary.error_rows === 0 &&
        validation.file_errors.length === 0 &&
        validation.batch_public_id !== null
    );
});

const commitErrorMessage = computed(
    () => commitForm.errors.batch_public_id ?? commitForm.errors.file ?? null,
);

const commitDialogDescription = computed(() => {
    if (!props.validation) {
        return '';
    }

    return `Sebanyak ${formatNumber(props.validation.summary.households_count)} KK dan ${formatNumber(props.validation.summary.residents_count)} warga dari berkas "${props.validation.original_filename}" akan disimpan dalam satu transaksi beserta akun KK dengan kata sandi sementara.`;
});

const shouldWarnOnLeave = computed(() => {
    if (activeStep.value === 2) {
        return (
            Boolean(props.validation?.valid) &&
            props.validation?.summary.error_rows === 0 &&
            !isCommitting.value &&
            !commitForm.processing
        );
    }

    if (activeStep.value === 3) {
        return !credentialDownloaded.value;
    }

    return false;
});

watch(uploadFiles, (files) => {
    validateForm.file = files[0] ?? null;

    if (files.length > 0) {
        validateForm.clearErrors('file');
    }
});

watch(
    () => props.import_result?.batch_public_id ?? null,
    (nextId, prevId) => {
        if (nextId !== null && nextId !== prevId) {
            credentialDownloaded.value = false;
            confirmCommitOpen.value = false;
        }
    },
);

function formatNumber(value: number): string {
    return numberFormatter.format(value);
}

function getCredentialStatusMeta(
    status: ResidentImportBatchSummary['credential_status'],
): { label: string; badgeClass: string } {
    return (
        CREDENTIAL_STATUS_META[status] ?? {
            label: status,
            badgeClass: 'border-slate-200 bg-slate-100 text-slate-700',
        }
    );
}

function submitValidate(): void {
    validateForm.file = uploadFiles.value[0] ?? null;
    validateForm.post(validateImport().url, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            backToStep1.value = false;
            uploadFiles.value = [];
            validateForm.reset();
            commitForm.clearErrors();
        },
    });
}

function goBackToStep1(): void {
    backToStep1.value = true;
    uploadFiles.value = [];
    validateForm.reset();
    validateForm.clearErrors();
    commitForm.clearErrors();
}

function openCommitDialog(): void {
    if (!canCommit.value || commitForm.processing || isCommitting.value) {
        return;
    }

    commitForm.clearErrors();
    confirmCommitOpen.value = true;
}

function handleConfirmCommitOpenChange(nextOpen: boolean): void {
    if (commitForm.processing || isCommitting.value) {
        return;
    }

    confirmCommitOpen.value = nextOpen;
}

function executeCommit(): void {
    if (
        !canCommit.value ||
        !props.validation?.batch_public_id ||
        commitForm.processing ||
        isCommitting.value
    ) {
        return;
    }

    isCommitting.value = true;
    commitForm.batch_public_id = props.validation.batch_public_id;
    commitForm.post(commitImport().url, {
        preserveScroll: true,
        onSuccess: () => {
            confirmCommitOpen.value = false;
            credentialDownloaded.value = false;
            backToStep1.value = false;
            uploadFiles.value = [];
        },
        onError: () => {
            confirmCommitOpen.value = false;
        },
        onFinish: () => {
            isCommitting.value = false;
        },
    });
}

function markCredentialDownloaded(): void {
    credentialDownloaded.value = true;
}

function startNewImport(): void {
    router.get(importIndex().url);
}

function handleBeforeUnload(event: BeforeUnloadEvent): void {
    if (!shouldWarnOnLeave.value) {
        return;
    }

    event.preventDefault();
    event.returnValue = '';
}

let removeInertiaBeforeListener: (() => void) | null = null;

onMounted(() => {
    if (typeof window === 'undefined') {
        return;
    }

    window.addEventListener('beforeunload', handleBeforeUnload);
    removeInertiaBeforeListener = router.on('before', (event) => {
        if (!shouldWarnOnLeave.value) {
            return;
        }

        const visit = event.detail.visit;

        if (visit.prefetch) {
            return;
        }

        // Izinkan commit impor dan logout melewati penjaga navigasi.
        const targetPath = visit.url.pathname;

        if (targetPath === commitImport().url || targetPath === logout().url) {
            return;
        }

        const message =
            activeStep.value === 3
                ? 'Berkas kredensial awal hanya dapat diunduh satu kali dan belum Anda unduh. Yakin ingin meninggalkan halaman ini?'
                : 'Hasil validasi sudah siap dan belum disimpan. Yakin ingin meninggalkan halaman ini?';

        if (!window.confirm(message)) {
            event.preventDefault();
            return false;
        }
    });
});

onBeforeUnmount(() => {
    if (typeof window !== 'undefined') {
        window.removeEventListener('beforeunload', handleBeforeUnload);
    }

    removeInertiaBeforeListener?.();
    removeInertiaBeforeListener = null;
});
</script>

<template>
    <Head title="Impor Data Awal Warga" />

    <div class="mx-auto w-full max-w-5xl space-y-6 px-4 py-6 sm:px-6">
        <header class="min-w-0 space-y-1">
            <h1
                class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
            >
                Impor Data Awal Warga
            </h1>
            <p class="text-sm leading-relaxed text-slate-600">
                Unggah data KK dan anggota keluarga dari berkas Excel atau CSV.
                Data divalidasi per baris sebelum disimpan dalam satu transaksi.
            </p>
        </header>

        <nav aria-label="Tahapan impor data">
            <ol class="grid grid-cols-1 gap-2.5 md:grid-cols-3 md:gap-3">
                <li
                    v-for="step in STEPS"
                    :key="step.number"
                    :aria-current="
                        step.number === activeStep ? 'step' : undefined
                    "
                    class="flex min-w-0 items-center gap-3 rounded-2xl border px-4 py-3 transition-colors"
                    :class="
                        step.number < activeStep
                            ? 'border-emerald-200 bg-emerald-50 text-emerald-950'
                            : step.number === activeStep
                              ? 'border-[#047857] bg-white text-slate-900 ring-1 ring-[#047857]/20'
                              : 'border-slate-200 bg-white text-slate-600'
                    "
                >
                    <span
                        class="flex size-8 shrink-0 items-center justify-center rounded-xl text-sm font-semibold tabular-nums"
                        :class="
                            step.number <= activeStep
                                ? 'bg-[#047857] text-white'
                                : 'bg-slate-100 text-slate-700'
                        "
                        aria-hidden="true"
                    >
                        <Check v-if="step.number < activeStep" class="size-4" />
                        <span v-else>{{ step.number }}</span>
                    </span>

                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-slate-900">
                            <span class="sr-only">
                                {{
                                    step.number < activeStep
                                        ? 'Selesai: '
                                        : step.number === activeStep
                                          ? 'Langkah aktif: '
                                          : 'Langkah berikutnya: '
                                }}
                            </span>
                            {{ step.title }}
                        </p>
                        <p class="text-xs text-slate-600">
                            {{ step.subtitle }}
                        </p>
                    </div>
                </li>
            </ol>
        </nav>

        <section
            v-if="activeStep === 1"
            aria-labelledby="step-1-heading"
            class="space-y-5"
        >
            <div
                class="space-y-5 rounded-2xl border border-slate-200 bg-white p-4 sm:p-6"
            >
                <div class="space-y-1">
                    <h2
                        id="step-1-heading"
                        class="text-base font-semibold text-slate-900 sm:text-lg"
                    >
                        Langkah 1: Unggah Berkas
                    </h2>
                    <p class="text-sm text-slate-600">
                        Pilih berkas {{ formattedExtensions }} untuk diperiksa
                        terlebih dahulu tanpa menulis data ke sistem.
                    </p>
                </div>

                <form class="space-y-4" @submit.prevent="submitValidate">
                    <FileUpload
                        v-model="uploadFiles"
                        :rules="uploadRules"
                        :progress="validateForm.progress?.percentage ?? null"
                        :disabled="validateForm.processing"
                        :error="validateForm.errors.file"
                    />

                    <div
                        class="flex flex-col gap-3 border-t border-slate-200 pt-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <p class="text-xs leading-relaxed text-slate-600">
                            Pemeriksaan awal mencakup format 16 digit NIK/No.
                            KK, duplikasi data, dan susunan kepala keluarga.
                        </p>

                        <Button
                            type="submit"
                            class="min-h-11 w-full shrink-0 gap-2 rounded-xl bg-[#047857] px-5 text-white hover:bg-[#065F46] sm:w-auto"
                            :disabled="
                                validateForm.processing ||
                                uploadFiles.length === 0
                            "
                        >
                            <Spinner v-if="validateForm.processing" />
                            <Upload v-else class="size-4" aria-hidden="true" />
                            <span>
                                {{
                                    validateForm.processing
                                        ? 'Memvalidasi Berkas...'
                                        : 'Validasi Berkas'
                                }}
                            </span>
                        </Button>
                    </div>
                </form>
            </div>

            <div
                class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5"
            >
                <div
                    class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="min-w-0 space-y-1">
                        <h3 class="text-base font-semibold text-slate-900">
                            Aturan Berkas &amp; Templat Resmi
                        </h3>
                        <p class="text-sm text-slate-600">
                            Gunakan templat resmi agar urutan kolom sesuai
                            ketentuan sistem.
                        </p>
                    </div>

                    <a
                        :href="props.template_url"
                        class="inline-flex min-h-11 w-full shrink-0 items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-800 transition-colors hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none sm:w-auto"
                    >
                        <Download
                            class="size-4 text-[#047857]"
                            aria-hidden="true"
                        />
                        <span>Unduh Templat (.xlsx)</span>
                    </a>
                </div>

                <ul
                    class="list-disc space-y-1.5 rounded-xl border border-slate-200 bg-slate-50/70 py-3.5 pr-4 pl-8 text-sm leading-relaxed text-slate-700"
                >
                    <li>
                        <span class="font-medium text-slate-900"
                            >1 baris = 1 anggota warga.</span
                        >
                        Baris dengan nilai
                        <code
                            class="rounded bg-slate-200/70 px-1 py-0.5 font-mono text-xs text-slate-900"
                            >no_kk</code
                        >
                        yang sama digabung menjadi 1 KK.
                    </li>
                    <li>
                        Setiap KK wajib memiliki tepat 1 anggota berstatus
                        <code
                            class="rounded bg-slate-200/70 px-1 py-0.5 font-mono text-xs text-slate-900"
                            >kepala_keluarga</code
                        >.
                    </li>
                    <li>
                        Format berkas
                        <span class="font-medium text-slate-900">{{
                            formattedExtensions
                        }}</span>
                        dengan batas maksimal
                        <span class="font-medium text-slate-900 tabular-nums"
                            >{{
                                formatNumber(props.limits.max_rows)
                            }}
                            baris</span
                        >
                        dan ukuran
                        <span class="font-medium text-slate-900 tabular-nums"
                            >{{ props.limits.max_file_mb }} MB</span
                        >.
                    </li>
                </ul>

                <div class="space-y-2">
                    <p class="text-xs font-semibold text-slate-700">
                        Kolom resmi templat ({{ props.columns.length }} kolom):
                    </p>
                    <div class="flex flex-wrap gap-1.5">
                        <code
                            v-for="column in props.columns"
                            :key="column"
                            class="rounded-md border border-slate-200 bg-slate-50 px-2 py-1 font-mono text-xs break-all text-slate-800"
                        >
                            {{ column }}
                        </code>
                    </div>
                </div>
            </div>
        </section>

        <section
            v-else-if="activeStep === 2 && props.validation"
            aria-labelledby="step-2-heading"
            class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 sm:p-6"
        >
            <div
                class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
            >
                <div class="min-w-0 space-y-1">
                    <h2
                        id="step-2-heading"
                        class="text-base font-semibold text-slate-900 sm:text-lg"
                    >
                        Langkah 2: Hasil Validasi (Dry Run)
                    </h2>
                    <p class="text-sm break-all text-slate-600">
                        Berkas:
                        <span class="font-medium text-slate-900">{{
                            props.validation.original_filename
                        }}</span>
                    </p>
                </div>

                <span
                    class="inline-flex w-fit shrink-0 items-center rounded-full border px-3 py-1 text-xs font-semibold"
                    :class="
                        canCommit
                            ? 'border-emerald-200 bg-emerald-50 text-[#047857]'
                            : 'border-red-200 bg-red-50 text-[#B91C1C]'
                    "
                >
                    {{ canCommit ? 'Siap Di-commit' : 'Ditemukan Kesalahan' }}
                </span>
            </div>

            <div class="grid grid-cols-2 gap-3 md:grid-cols-5">
                <div
                    class="col-span-2 rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 md:col-span-1"
                >
                    <p class="text-xs font-medium text-slate-600">
                        Total Baris
                    </p>
                    <p
                        class="mt-1 text-lg font-bold text-slate-900 tabular-nums"
                    >
                        {{ formatNumber(props.validation.summary.total_rows) }}
                    </p>
                </div>

                <div
                    class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5"
                >
                    <p class="text-xs font-medium text-slate-600">Jumlah KK</p>
                    <p
                        class="mt-1 text-lg font-bold text-slate-900 tabular-nums"
                    >
                        {{
                            formatNumber(
                                props.validation.summary.households_count,
                            )
                        }}
                    </p>
                </div>

                <div
                    class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5"
                >
                    <p class="text-xs font-medium text-slate-600">
                        Jumlah Warga
                    </p>
                    <p
                        class="mt-1 text-lg font-bold text-slate-900 tabular-nums"
                    >
                        {{
                            formatNumber(
                                props.validation.summary.residents_count,
                            )
                        }}
                    </p>
                </div>

                <div
                    class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5"
                >
                    <p class="text-xs font-medium text-slate-600">
                        Baris Valid
                    </p>
                    <p
                        class="mt-1 text-lg font-bold text-[#047857] tabular-nums"
                    >
                        {{ formatNumber(props.validation.summary.valid_rows) }}
                    </p>
                </div>

                <div
                    class="rounded-xl border p-3.5"
                    :class="
                        props.validation.summary.error_rows > 0
                            ? 'border-red-200 bg-red-50/70'
                            : 'border-slate-200 bg-slate-50/70'
                    "
                >
                    <p class="text-xs font-medium text-slate-600">
                        Baris Error
                    </p>
                    <p
                        class="mt-1 text-lg font-bold tabular-nums"
                        :class="
                            props.validation.summary.error_rows > 0
                                ? 'text-[#B91C1C]'
                                : 'text-slate-900'
                        "
                    >
                        {{ formatNumber(props.validation.summary.error_rows) }}
                    </p>
                </div>
            </div>

            <div
                v-if="props.validation.file_errors.length > 0"
                role="alert"
                class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-950"
            >
                <div class="flex items-center gap-2 font-semibold text-red-900">
                    <AlertTriangle
                        class="size-4 shrink-0 text-[#DC2626]"
                        aria-hidden="true"
                    />
                    <h3>Kesalahan Struktur Berkas</h3>
                </div>
                <ul class="mt-2 min-w-0 list-disc space-y-1 pl-5">
                    <li
                        v-for="(err, idx) in props.validation.file_errors"
                        :key="idx"
                        class="break-words"
                    >
                        {{ err }}
                    </li>
                </ul>
            </div>

            <div
                v-if="props.validation.row_errors.length > 0"
                class="space-y-3"
            >
                <div class="space-y-1">
                    <h3 class="text-sm font-semibold text-red-900">
                        Daftar Kesalahan Per Baris ({{
                            formatNumber(props.validation.row_errors.length)
                        }}
                        baris bermasalah)
                    </h3>
                    <p class="text-sm text-slate-600">
                        Perbaiki seluruh baris di bawah pada berkas sumber lalu
                        unggah ulang. Commit terkunci selama masih ada error.
                    </p>
                </div>

                <div class="space-y-3 lg:hidden">
                    <article
                        v-for="err in props.validation.row_errors"
                        :key="err.row_number"
                        class="min-w-0 space-y-2.5 rounded-xl border border-red-200 bg-red-50/70 p-4"
                    >
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex shrink-0 items-center rounded-md bg-red-100 px-2 py-0.5 font-mono text-xs font-semibold text-red-900"
                            >
                                Baris #{{ err.row_number }}
                            </span>
                            <span
                                class="min-w-0 text-sm font-semibold break-words text-slate-900"
                            >
                                {{ err.full_name ?? '-' }}
                            </span>
                        </div>

                        <div
                            class="flex flex-col gap-1 text-xs text-slate-700 sm:flex-row sm:flex-wrap sm:gap-4"
                        >
                            <span class="min-w-0 break-all">
                                No. KK:
                                <span class="font-mono font-medium">{{
                                    err.kk_masked ?? '-'
                                }}</span>
                            </span>
                            <span class="min-w-0 break-all">
                                NIK:
                                <span class="font-mono font-medium">{{
                                    err.nik_masked ?? '-'
                                }}</span>
                            </span>
                        </div>

                        <ul
                            class="min-w-0 list-disc space-y-1 pl-5 text-sm text-red-900"
                        >
                            <li
                                v-for="(msg, idx) in err.messages"
                                :key="idx"
                                class="break-words"
                            >
                                {{ msg }}
                            </li>
                        </ul>
                    </article>
                </div>

                <div
                    class="hidden overflow-hidden rounded-xl border border-red-200 bg-white lg:block"
                >
                    <Table>
                        <TableHeader class="bg-red-50/80">
                            <TableRow class="hover:bg-transparent">
                                <TableHead class="text-red-950"
                                    >Baris</TableHead
                                >
                                <TableHead class="text-red-950">Nama</TableHead>
                                <TableHead class="text-red-950"
                                    >No. KK</TableHead
                                >
                                <TableHead class="text-red-950">NIK</TableHead>
                                <TableHead class="text-red-950"
                                    >Kesalahan</TableHead
                                >
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-for="err in props.validation.row_errors"
                                :key="err.row_number"
                                class="bg-red-50/35 align-top hover:bg-red-50/60"
                            >
                                <TableCell
                                    class="font-mono font-semibold whitespace-nowrap text-red-900"
                                >
                                    Baris #{{ err.row_number }}
                                </TableCell>
                                <TableCell
                                    class="max-w-56 font-medium break-words whitespace-normal text-slate-900"
                                >
                                    {{ err.full_name ?? '-' }}
                                </TableCell>
                                <TableCell
                                    class="font-mono text-xs whitespace-nowrap text-slate-700"
                                >
                                    {{ err.kk_masked ?? '-' }}
                                </TableCell>
                                <TableCell
                                    class="font-mono text-xs whitespace-nowrap text-slate-700"
                                >
                                    {{ err.nik_masked ?? '-' }}
                                </TableCell>
                                <TableCell class="whitespace-normal">
                                    <ul
                                        class="list-disc space-y-1 pl-4 text-sm text-red-900"
                                    >
                                        <li
                                            v-for="(msg, idx) in err.messages"
                                            :key="idx"
                                            class="break-words"
                                        >
                                            {{ msg }}
                                        </li>
                                    </ul>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>
            </div>

            <div
                v-if="canCommit"
                role="status"
                class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-950"
            >
                <CheckCircle2
                    class="mt-0.5 size-5 shrink-0 text-[#047857]"
                    aria-hidden="true"
                />
                <div class="min-w-0 space-y-1 text-sm">
                    <p class="font-semibold text-emerald-950">
                        Validasi Bersih: Seluruh Baris Lolos Pemeriksaan
                    </p>
                    <p class="leading-relaxed text-emerald-900">
                        Sebanyak
                        {{ formatNumber(props.validation.summary.valid_rows) }}
                        baris siap disimpan menjadi
                        {{
                            formatNumber(
                                props.validation.summary.households_count,
                            )
                        }}
                        KK dan
                        {{
                            formatNumber(
                                props.validation.summary.residents_count,
                            )
                        }}
                        warga beserta akun KK dalam satu transaksi.
                    </p>
                </div>
            </div>

            <div
                v-if="commitErrorMessage"
                role="alert"
                class="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900"
            >
                <AlertTriangle
                    class="mt-0.5 size-4 shrink-0 text-[#DC2626]"
                    aria-hidden="true"
                />
                <p class="min-w-0 break-words">{{ commitErrorMessage }}</p>
            </div>

            <div
                class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <Button
                    type="button"
                    variant="outline"
                    class="min-h-11 w-full gap-2 rounded-xl border-slate-300 bg-white text-slate-800 hover:bg-slate-50 sm:w-auto"
                    :disabled="commitForm.processing || isCommitting"
                    @click="goBackToStep1"
                >
                    <RotateCcw class="size-4" aria-hidden="true" />
                    <span>Unggah Ulang Perbaikan</span>
                </Button>

                <Button
                    type="button"
                    class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-5 text-white hover:bg-[#065F46] sm:w-auto"
                    :disabled="
                        !canCommit || commitForm.processing || isCommitting
                    "
                    @click="openCommitDialog"
                >
                    <Spinner v-if="commitForm.processing || isCommitting" />
                    <span>
                        {{
                            commitForm.processing || isCommitting
                                ? 'Menyimpan Impor...'
                                : 'Commit Impor & Buat Akun KK'
                        }}
                    </span>
                </Button>
            </div>
        </section>

        <section
            v-else-if="activeStep === 3 && props.import_result"
            aria-labelledby="step-3-heading"
            class="space-y-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 sm:p-6"
        >
            <div class="flex items-start gap-3">
                <div
                    class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#047857] text-white"
                    aria-hidden="true"
                >
                    <CheckCircle2 class="size-5" />
                </div>
                <div class="min-w-0 space-y-1">
                    <h2
                        id="step-3-heading"
                        class="text-base font-semibold text-emerald-950 sm:text-lg"
                    >
                        Langkah 3: Impor Berhasil Disimpan
                    </h2>
                    <p class="text-sm break-all text-emerald-900">
                        Data dari berkas
                        <span class="font-semibold">{{
                            props.import_result.original_filename
                        }}</span>
                        telah disimpan dan akun KK siap dibagikan.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div
                    class="rounded-xl border border-emerald-200 bg-white p-3.5"
                >
                    <p class="text-xs font-medium text-slate-600">KK Terbuat</p>
                    <p
                        class="mt-1 text-lg font-bold text-[#047857] tabular-nums"
                    >
                        {{ formatNumber(props.import_result.households_count) }}
                        KK
                    </p>
                </div>

                <div
                    class="rounded-xl border border-emerald-200 bg-white p-3.5"
                >
                    <p class="text-xs font-medium text-slate-600">
                        Warga Tersimpan
                    </p>
                    <p
                        class="mt-1 text-lg font-bold text-slate-900 tabular-nums"
                    >
                        {{ formatNumber(props.import_result.residents_count) }}
                        warga
                    </p>
                </div>

                <div
                    class="rounded-xl border border-emerald-200 bg-white p-3.5"
                >
                    <p class="text-xs font-medium text-slate-600">
                        Akun KK Dibuat
                    </p>
                    <p
                        class="mt-1 text-lg font-bold text-slate-900 tabular-nums"
                    >
                        {{ formatNumber(props.import_result.accounts_count) }}
                        akun
                    </p>
                </div>
            </div>

            <div
                role="alert"
                class="space-y-1.5 rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-950"
            >
                <div class="flex items-center gap-2 text-sm font-semibold">
                    <ShieldAlert
                        class="size-4 shrink-0 text-amber-800"
                        aria-hidden="true"
                    />
                    <h3>Peringatan Keamanan: Unduhan Sekali Pakai</h3>
                </div>
                <p class="text-sm leading-relaxed">
                    Berkas kredensial awal (username dan kata sandi sementara)
                    <span class="font-semibold"
                        >hanya dapat diunduh satu kali</span
                    >
                    dan kedaluwarsa dalam
                    <span class="font-semibold tabular-nums"
                        >{{ props.limits.credential_ttl_minutes }} menit</span
                    >. Setelah diunduh atau melewati batas waktu, berkas dihapus
                    otomatis dari server.
                </p>
                <p class="text-xs font-medium text-amber-900">
                    Batas waktu unduh:
                    <DateLabel
                        :value="props.import_result.credential_expires_at"
                        show-time
                    />
                </p>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <a
                    v-if="!credentialDownloaded"
                    :href="props.import_result.credential_download_url"
                    class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-[#047857] px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#065F46] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:ring-offset-2 focus-visible:outline-none sm:w-auto"
                    @click="markCredentialDownloaded"
                >
                    <Download class="size-4" aria-hidden="true" />
                    <span>Unduh Kredensial Awal (.xlsx)</span>
                </a>

                <template v-else>
                    <div
                        role="status"
                        class="flex-1 rounded-xl border border-emerald-300 bg-white p-4 text-sm text-emerald-950"
                    >
                        <p class="font-semibold text-[#047857]">
                            Unduhan kredensial awal telah dijalankan.
                        </p>
                        <p class="mt-1 text-slate-700">
                            Simpan berkas tersebut dengan aman sebelum
                            membagikannya kepada kepala keluarga. Tautan sekali
                            pakai tidak dapat digunakan ulang.
                        </p>
                    </div>

                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-11 w-full shrink-0 gap-2 rounded-xl border-slate-300 bg-white text-slate-900 hover:bg-slate-50 sm:w-auto"
                        @click="startNewImport"
                    >
                        <RotateCcw class="size-4" aria-hidden="true" />
                        <span>Mulai Impor Baru</span>
                    </Button>
                </template>
            </div>
        </section>

        <section
            aria-labelledby="recent-batches-heading"
            class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 sm:p-6"
        >
            <div class="space-y-1">
                <h2
                    id="recent-batches-heading"
                    class="text-base font-semibold text-slate-900"
                >
                    Riwayat Impor Terakhir
                </h2>
                <p class="text-sm text-slate-600">
                    Daftar impor data warga yang telah Anda commit beserta
                    status berkas kredensialnya.
                </p>
            </div>

            <EmptyState
                v-if="props.recent_batches.length === 0"
                title="Belum ada riwayat impor"
                description="Batch impor data warga yang berhasil di-commit akan ditampilkan di sini."
                :icon="FileSpreadsheet"
            />

            <template v-else>
                <div class="space-y-3 lg:hidden">
                    <article
                        v-for="batch in props.recent_batches"
                        :key="batch.public_id"
                        class="space-y-2 rounded-xl border border-slate-200 bg-slate-50/60 p-4"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <p
                                class="min-w-0 text-sm font-semibold break-all text-slate-900"
                            >
                                {{ batch.original_filename }}
                            </p>
                            <span
                                class="inline-flex shrink-0 items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold"
                                :class="
                                    getCredentialStatusMeta(
                                        batch.credential_status,
                                    ).badgeClass
                                "
                            >
                                {{
                                    getCredentialStatusMeta(
                                        batch.credential_status,
                                    ).label
                                }}
                            </span>
                        </div>

                        <div
                            class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600"
                        >
                            <span class="tabular-nums">
                                {{ formatNumber(batch.households_count) }} KK,
                                {{ formatNumber(batch.residents_count) }} warga
                            </span>
                            <span>
                                Commit:
                                <DateLabel
                                    :value="batch.committed_at"
                                    show-time
                                />
                            </span>
                        </div>
                    </article>
                </div>

                <div
                    class="hidden overflow-hidden rounded-xl border border-slate-200 lg:block"
                >
                    <Table>
                        <TableHeader>
                            <TableRow class="hover:bg-transparent">
                                <TableHead>Berkas</TableHead>
                                <TableHead>Jumlah Data</TableHead>
                                <TableHead>Waktu Commit</TableHead>
                                <TableHead>Status Kredensial</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-for="batch in props.recent_batches"
                                :key="batch.public_id"
                            >
                                <TableCell
                                    class="max-w-xs font-medium break-all whitespace-normal"
                                >
                                    {{ batch.original_filename }}
                                </TableCell>
                                <TableCell
                                    class="whitespace-nowrap tabular-nums"
                                >
                                    {{ formatNumber(batch.households_count) }}
                                    KK,
                                    {{ formatNumber(batch.residents_count) }}
                                    warga
                                </TableCell>
                                <TableCell
                                    class="whitespace-nowrap text-slate-600"
                                >
                                    <DateLabel
                                        :value="batch.committed_at"
                                        show-time
                                    />
                                </TableCell>
                                <TableCell class="whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold"
                                        :class="
                                            getCredentialStatusMeta(
                                                batch.credential_status,
                                            ).badgeClass
                                        "
                                    >
                                        {{
                                            getCredentialStatusMeta(
                                                batch.credential_status,
                                            ).label
                                        }}
                                    </span>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>
            </template>
        </section>

        <ConfirmDialog
            :open="confirmCommitOpen"
            title="Konfirmasi Commit Impor Data Warga"
            :description="commitDialogDescription"
            confirm-label="Ya, Commit Impor"
            cancel-label="Batal"
            :processing="commitForm.processing || isCommitting"
            @update:open="handleConfirmCommitOpenChange"
            @confirm="executeCommit"
        />
    </div>
</template>
