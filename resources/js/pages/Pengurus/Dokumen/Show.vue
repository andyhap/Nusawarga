<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    AlertTriangle,
    ArrowLeft,
    Check,
    ExternalLink,
    Eye,
    FileText,
    Forward,
    MessageCircle,
    Printer,
    Send,
    X,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref, useId } from 'vue';
import InputError from '@/components/InputError.vue';
import {
    ConfirmDialog,
    DateLabel,
    MaskedId,
    StatusBadge,
    Timeline,
} from '@/components/shared';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import {
    familyRelationshipLabel,
    genderLabel,
    maritalStatusLabel,
    religionLabel,
} from '@/lib/warga-labels';
import { preview as previewDocument } from '@/routes/dokumen';
import {
    approve as approveDocument,
    forwardedRw as forwardDocumentToRw,
    index as indexPengurusDocuments,
    pickedUp as markPickedUpDocument,
    print as printDocument,
    ready as markReadyDocument,
    reject as rejectDocument,
    revision as requestRevisionDocument,
    verify as verifyDocument,
} from '@/routes/pengurus/dokumen';
import { show as showHousehold } from '@/routes/pengurus/kk';
import { resend as resendWhatsApp } from '@/routes/pengurus/whatsapp';
import type { PengurusDokumenShowProps } from '@/types/pages/Dokumen';

type ConfirmActionKind =
    | 'verify'
    | 'request_revision'
    | 'approve'
    | 'reject'
    | 'mark_ready'
    | 'mark_picked_up'
    | 'resend_wa';

interface ConfirmDialogSpec {
    title: string;
    description: string;
    confirmLabel: string;
    variant: 'default' | 'destructive';
    requireReason: boolean;
    reasonLabel?: string;
    reasonPlaceholder?: string;
    url: string;
}

const WA_TEMPLATE_LABELS: Record<string, string> = {
    'dokumen.siap_diambil': 'Surat Siap Diambil',
    'dokumen.perlu_perbaikan': 'Surat Perlu Perbaikan',
    'dokumen.ditolak': 'Surat Ditolak',
};

const props = defineProps<PengurusDokumenShowProps>();

const confirmKind = ref<ConfirmActionKind | null>(null);
const forwardDialogOpen = ref(false);
const waResendProcessing = ref(false);
const actionError = ref<string | null>(null);
const forwardNoteId = useId();

let printReloadTimeout: number | null = null;

const actionForm = useForm<{
    note: string | null;
}>({
    note: null,
});

const forwardForm = useForm<{
    note: string;
}>({
    note: '',
});

const pemohon = computed(() => props.pengajuan.pemohon);
const latestWa = computed(() => props.pengajuan.whatsapp_terakhir);

const hasAnyAction = computed(() => {
    const c = props.can;

    return (
        c.verify ||
        c.request_revision ||
        c.approve ||
        c.reject ||
        c.preview ||
        c.print ||
        c.mark_ready ||
        c.mark_picked_up ||
        c.mark_forwarded_to_rw
    );
});

const isConfirmProcessing = computed(
    () => actionForm.processing || waResendProcessing.value,
);

const confirmSpec = computed<ConfirmDialogSpec | null>(() => {
    const id = props.pengajuan.public_id;

    switch (confirmKind.value) {
        case 'verify':
            return {
                title: 'Verifikasi & Teruskan ke Ketua RT?',
                description:
                    'Pengajuan ini akan ditandai sudah diverifikasi dan diteruskan ke Ketua RT untuk persetujuan dan penerbitan nomor surat.',
                confirmLabel: 'Verifikasi & Teruskan',
                variant: 'default',
                requireReason: false,
                url: verifyDocument(id).url,
            };
        case 'request_revision':
            return {
                title: 'Minta Perbaikan Warga?',
                description:
                    'Pengajuan akan dikembalikan kepada warga untuk diperbaiki. Catatan perbaikan akan dikirimkan lewat notifikasi dan WhatsApp.',
                confirmLabel: 'Kirim Permintaan Perbaikan',
                variant: 'default',
                requireReason: true,
                reasonLabel: 'Catatan Perbaikan',
                reasonPlaceholder:
                    'Tuliskan bagian data atau lampiran yang perlu diperbaiki warga...',
                url: requestRevisionDocument(id).url,
            };
        case 'approve':
            return {
                title: 'Setujui & Terbitkan Nomor Surat?',
                description:
                    'Setelah disetujui, nomor surat resmi akan diterbitkan otomatis oleh sistem dan snapshot data pemohon dikunci agar tidak berubah walau data KK diubah belakangan.',
                confirmLabel: 'Setujui & Terbitkan Nomor',
                variant: 'default',
                requireReason: false,
                url: approveDocument(id).url,
            };
        case 'reject':
            return {
                title: 'Tolak Pengajuan Surat?',
                description:
                    'Pengajuan yang ditolak tidak dapat diproses lagi. Alasan penolakan akan disampaikan kepada warga lewat notifikasi dan WhatsApp.',
                confirmLabel: 'Tolak Pengajuan',
                variant: 'destructive',
                requireReason: true,
                reasonLabel: 'Alasan Penolakan',
                reasonPlaceholder:
                    'Tuliskan alasan penolakan pengajuan surat...',
                url: rejectDocument(id).url,
            };
        case 'mark_ready':
            return {
                title: 'Tandai Surat Siap Diambil?',
                description:
                    'Status pengajuan akan berubah menjadi Siap Diambil. Notifikasi in-app dan pesan WhatsApp otomatis akan dijadwalkan untuk warga.',
                confirmLabel: 'Tandai Siap Diambil',
                variant: 'default',
                requireReason: false,
                url: markReadyDocument(id).url,
            };
        case 'mark_picked_up':
            return {
                title: 'Tandai Surat Sudah Diambil?',
                description:
                    'Pastikan dokumen fisik telah diserahkan kepada pemohon atau perwakilan KK yang berhak.',
                confirmLabel: 'Tandai Sudah Diambil',
                variant: 'default',
                requireReason: false,
                url: markPickedUpDocument(id).url,
            };
        case 'resend_wa': {
            const wa = latestWa.value;

            if (!wa) {
                return null;
            }

            const targetText = wa.to_number
                ? `nomor ${wa.to_number}`
                : 'KK pemohon (pastikan nomor WA sudah diisi di data KK)';

            return {
                title: 'Kirim Ulang Pesan WhatsApp?',
                description: `Pesan pemberitahuan surat untuk ${targetText} akan dibuat ulang dan dimasukkan kembali ke antrean pengiriman WhatsApp.`,
                confirmLabel: 'Kirim Ulang WhatsApp',
                variant: 'default',
                requireReason: false,
                url: resendWhatsApp(wa.public_id).url,
            };
        }
        default:
            return null;
    }
});

const statusNoteHeading = computed(() => {
    if (props.pengajuan.status === 'ditolak') {
        return 'Alasan Penolakan';
    }

    if (props.pengajuan.status === 'perlu_perbaikan') {
        return 'Catatan Perbaikan untuk Warga';
    }

    return 'Catatan Status';
});

const statusNoteClasses = computed(() => {
    if (props.pengajuan.status === 'ditolak') {
        return 'border-red-200 bg-red-50 text-red-900';
    }

    if (props.pengajuan.status === 'perlu_perbaikan') {
        return 'border-amber-200 bg-amber-50 text-amber-900';
    }

    return 'border-slate-200 bg-slate-50 text-slate-800';
});

function waTemplateLabel(key: string): string {
    return WA_TEMPLATE_LABELS[key] ?? key;
}

function displayFieldValue(value: string | null): string {
    if (value === null || value.trim() === '') {
        return '-';
    }

    return value;
}

function isSafeRelativeUrl(url: string | null | undefined): url is string {
    return (
        typeof url === 'string' && url.startsWith('/') && !url.startsWith('//')
    );
}

function openConfirmDialog(kind: ConfirmActionKind): void {
    if (isConfirmProcessing.value) {
        return;
    }

    actionError.value = null;
    actionForm.clearErrors();
    confirmKind.value = kind;
}

function handleConfirmOpenChange(nextOpen: boolean): void {
    if (isConfirmProcessing.value && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        confirmKind.value = null;
        actionForm.clearErrors();
    }
}

function handleConfirmSubmit({ reason }: { reason: string }): void {
    const spec = confirmSpec.value;

    if (!spec || isConfirmProcessing.value) {
        return;
    }

    if (confirmKind.value === 'resend_wa') {
        router.post(
            spec.url,
            {},
            {
                preserveScroll: true,
                onStart: () => {
                    waResendProcessing.value = true;
                },
                onFinish: () => {
                    waResendProcessing.value = false;
                },
                onSuccess: () => {
                    confirmKind.value = null;
                },
                onError: (errors) => {
                    confirmKind.value = null;
                    actionError.value =
                        Object.values(errors)[0] ??
                        'Gagal menjadwalkan kirim ulang pesan WhatsApp.';
                },
            },
        );

        return;
    }

    actionForm.clearErrors();
    actionForm.note = spec.requireReason ? reason : null;
    actionForm.post(spec.url, {
        preserveScroll: true,
        onSuccess: () => {
            confirmKind.value = null;
            actionForm.reset();
        },
        onError: (errors) => {
            if (spec.requireReason && errors.note) {
                return;
            }

            confirmKind.value = null;
            actionError.value =
                errors.status ??
                errors.note ??
                'Tindakan gagal diproses. Silakan muat ulang halaman.';
        },
    });
}

function handlePrintOfficial(): void {
    if (!props.can.print) {
        return;
    }

    actionError.value = null;

    const printUrl = printDocument(props.pengajuan.public_id).url;
    window.open(printUrl, '_blank', 'noopener');

    // Beri jeda singkat agar endpoint cetak sempat memperbarui status & printed_count sebelum reload parsial.
    if (printReloadTimeout !== null) {
        window.clearTimeout(printReloadTimeout);
    }

    printReloadTimeout = window.setTimeout(() => {
        printReloadTimeout = null;
        router.reload({ only: ['pengajuan', 'can'] });
    }, 900);
}

function openForwardDialog(): void {
    if (!props.can.mark_forwarded_to_rw || forwardForm.processing) {
        return;
    }

    actionError.value = null;
    forwardForm.clearErrors();
    forwardForm.note = props.pengajuan.forwarded_note ?? '';
    forwardDialogOpen.value = true;
}

function handleForwardOpenChange(nextOpen: boolean): void {
    if (forwardForm.processing && !nextOpen) {
        return;
    }

    forwardDialogOpen.value = nextOpen;

    if (!nextOpen) {
        forwardForm.clearErrors();
    }
}

function submitForwardToRw(): void {
    if (!props.can.mark_forwarded_to_rw || forwardForm.processing) {
        return;
    }

    const trimmed = forwardForm.note.trim();

    forwardForm
        .transform(() => ({
            note: trimmed === '' ? null : trimmed,
        }))
        .post(forwardDocumentToRw(props.pengajuan.public_id).url, {
            preserveScroll: true,
            onSuccess: () => {
                forwardDialogOpen.value = false;
                forwardForm.reset();
            },
            onError: (errors) => {
                if (!errors.note) {
                    forwardDialogOpen.value = false;
                    actionError.value =
                        errors.status ??
                        'Penanda diteruskan ke RW/Desa gagal disimpan.';
                }
            },
        });
}

onBeforeUnmount(() => {
    if (printReloadTimeout !== null) {
        window.clearTimeout(printReloadTimeout);
        printReloadTimeout = null;
    }
});
</script>

<template>
    <Head :title="`Detail ${props.pengajuan.jenis.name}`" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <div>
            <Link
                :href="indexPengurusDocuments().url"
                class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
            >
                <ArrowLeft class="size-4" aria-hidden="true" />
                <span>Kembali ke Antrian Surat</span>
            </Link>
        </div>

        <section
            class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
        >
            <div
                class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
            >
                <div class="min-w-0 space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center rounded-md border border-slate-200 bg-slate-100 px-2.5 py-0.5 font-mono text-xs font-semibold text-slate-800"
                        >
                            {{ props.pengajuan.jenis.code }}
                        </span>
                        <StatusBadge
                            module="surat"
                            :status="props.pengajuan.status"
                        />
                        <span
                            v-if="props.pengajuan.kind === 'salinan'"
                            class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700"
                        >
                            Salinan
                        </span>
                        <span
                            v-if="props.pengajuan.forwarded_to_rw_at !== null"
                            class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700"
                        >
                            Diteruskan RW/Desa
                        </span>
                    </div>

                    <h1
                        class="text-xl font-bold tracking-tight break-words text-slate-900 sm:text-2xl"
                    >
                        {{ props.pengajuan.jenis.name }}
                    </h1>
                </div>

                <div
                    class="shrink-0 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 sm:text-right"
                >
                    <p class="text-xs font-medium text-slate-500">
                        Nomor Surat Resmi
                    </p>
                    <p
                        class="mt-0.5 text-sm break-all tabular-nums"
                        :class="
                            props.pengajuan.letter_number
                                ? 'font-mono font-semibold text-slate-900'
                                : 'font-medium text-slate-600'
                        "
                    >
                        {{ props.pengajuan.letter_number ?? '-' }}
                    </p>
                </div>
            </div>

            <dl
                class="mt-5 grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 text-sm sm:grid-cols-3"
            >
                <div class="min-w-0">
                    <dt class="text-xs font-medium text-slate-500">
                        Tanggal Pengajuan
                    </dt>
                    <dd class="mt-0.5 text-slate-900">
                        <DateLabel
                            :value="props.pengajuan.created_at"
                            show-time
                        />
                    </dd>
                </div>

                <div class="min-w-0">
                    <dt class="text-xs font-medium text-slate-500">
                        Persetujuan Ketua RT
                    </dt>
                    <dd class="mt-0.5 break-words text-slate-900">
                        <template
                            v-if="
                                props.pengajuan.approved_by_label ||
                                props.pengajuan.approved_at
                            "
                        >
                            <span class="block font-medium">{{
                                props.pengajuan.approved_by_label ?? 'Ketua RT'
                            }}</span>
                            <DateLabel
                                v-if="props.pengajuan.approved_at"
                                :value="props.pengajuan.approved_at"
                                show-time
                                class="block text-xs text-slate-600"
                            />
                        </template>
                        <span v-else class="text-slate-600">-</span>
                    </dd>
                </div>

                <div class="min-w-0">
                    <dt class="text-xs font-medium text-slate-500">
                        Jumlah Cetak Resmi
                    </dt>
                    <dd class="mt-0.5 font-medium text-slate-900 tabular-nums">
                        {{ props.pengajuan.printed_count }} kali
                    </dd>
                </div>
            </dl>
        </section>

        <Alert
            v-if="props.pengajuan.is_own_household"
            class="rounded-2xl border-amber-200 bg-amber-50 text-amber-900"
        >
            <AlertTriangle class="size-4 text-amber-800" aria-hidden="true" />
            <AlertDescription class="text-amber-900">
                <span class="font-semibold"
                    >Pengajuan dari KK Anda Sendiri:</span
                >
                pengajuan surat ini berasal dari Kartu Keluarga pengurus
                sendiri, sehingga kewenangan verifikasi, persetujuan, dan tindak
                lanjut dikontrol penuh oleh server sesuai aturan peran.
            </AlertDescription>
        </Alert>

        <Alert
            v-if="actionError"
            variant="destructive"
            role="alert"
            class="rounded-2xl border-red-200 bg-red-50 text-red-900"
        >
            <AlertCircle class="size-4" aria-hidden="true" />
            <AlertDescription class="text-red-900">
                {{ actionError }}
            </AlertDescription>
        </Alert>

        <section
            aria-labelledby="tindakan-pengurus-title"
            class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
        >
            <div class="space-y-1">
                <h2
                    id="tindakan-pengurus-title"
                    class="text-base font-semibold text-slate-900"
                >
                    Tindakan Pengurus
                </h2>
                <p class="text-sm text-slate-600">
                    Tindakan yang tersedia menyesuaikan status pengajuan dan
                    kewenangan peran Anda saat ini.
                </p>
            </div>

            <div v-if="hasAnyAction" class="flex flex-wrap gap-2.5">
                <Button
                    v-if="props.can.verify"
                    type="button"
                    :disabled="isConfirmProcessing"
                    class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] sm:w-auto"
                    @click="openConfirmDialog('verify')"
                >
                    <Check class="size-4" aria-hidden="true" />
                    <span>Verifikasi &amp; Teruskan ke Ketua</span>
                </Button>

                <Button
                    v-if="props.can.request_revision"
                    type="button"
                    variant="outline"
                    :disabled="isConfirmProcessing"
                    class="min-h-11 w-full gap-2 rounded-xl border-amber-300 bg-amber-50 px-4 text-amber-900 hover:bg-amber-100 sm:w-auto"
                    @click="openConfirmDialog('request_revision')"
                >
                    <AlertTriangle class="size-4" aria-hidden="true" />
                    <span>Minta Perbaikan Warga</span>
                </Button>

                <Button
                    v-if="props.can.approve"
                    type="button"
                    :disabled="isConfirmProcessing"
                    class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] sm:w-auto"
                    @click="openConfirmDialog('approve')"
                >
                    <Check class="size-4" aria-hidden="true" />
                    <span>Setujui &amp; Terbitkan Nomor</span>
                </Button>

                <Button
                    v-if="props.can.print"
                    type="button"
                    class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] sm:w-auto"
                    @click="handlePrintOfficial"
                >
                    <Printer class="size-4" aria-hidden="true" />
                    <span>Cetak PDF Resmi</span>
                </Button>

                <a
                    v-if="props.can.preview"
                    :href="previewDocument(props.pengajuan.public_id).url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-medium text-slate-800 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none sm:w-auto"
                >
                    <Eye class="size-4" aria-hidden="true" />
                    <span>Pratinjau PDF</span>
                </a>

                <Button
                    v-if="props.can.mark_ready"
                    type="button"
                    :disabled="isConfirmProcessing"
                    class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] sm:w-auto"
                    @click="openConfirmDialog('mark_ready')"
                >
                    <Check class="size-4" aria-hidden="true" />
                    <span>Tandai Siap Diambil</span>
                </Button>

                <Button
                    v-if="props.can.mark_picked_up"
                    type="button"
                    :disabled="isConfirmProcessing"
                    class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] sm:w-auto"
                    @click="openConfirmDialog('mark_picked_up')"
                >
                    <Check class="size-4" aria-hidden="true" />
                    <span>Tandai Sudah Diambil</span>
                </Button>

                <Button
                    v-if="props.can.mark_forwarded_to_rw"
                    type="button"
                    variant="outline"
                    :disabled="forwardForm.processing"
                    class="min-h-11 w-full gap-2 rounded-xl border-slate-200 bg-white px-4 text-slate-800 hover:bg-slate-50 sm:w-auto"
                    @click="openForwardDialog"
                >
                    <Forward class="size-4" aria-hidden="true" />
                    <span>Tandai Diteruskan ke RW/Desa</span>
                </Button>

                <Button
                    v-if="props.can.reject"
                    type="button"
                    variant="destructive"
                    :disabled="isConfirmProcessing"
                    class="min-h-11 w-full gap-2 rounded-xl bg-[#DC2626] px-4 text-white hover:bg-red-700 focus-visible:ring-red-600/40 sm:w-auto"
                    @click="openConfirmDialog('reject')"
                >
                    <X class="size-4" aria-hidden="true" />
                    <span>Tolak Pengajuan</span>
                </Button>
            </div>

            <p
                v-else
                class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-600"
            >
                Tidak ada tindakan lanjutan yang tersedia untuk akun Anda pada
                status pengajuan ini.
            </p>
        </section>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="min-w-0 space-y-6 lg:col-span-8">
                <section
                    aria-labelledby="profil-pemohon-title"
                    class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
                >
                    <div
                        class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex flex-wrap items-center gap-2">
                            <h2
                                id="profil-pemohon-title"
                                class="text-base font-semibold text-slate-900"
                            >
                                Profil Pemohon &amp; KK
                            </h2>
                            <span
                                v-if="pemohon.from_snapshot"
                                class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-[#047857]"
                            >
                                Snapshot Disetujui
                            </span>
                        </div>

                        <Link
                            :href="
                                showHousehold(
                                    props.pengajuan.household_public_id,
                                ).url
                            "
                            class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-[#047857] transition-colors hover:border-[#047857] hover:bg-emerald-50/50 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                        >
                            <span>Lihat Data KK</span>
                            <ExternalLink class="size-3.5" aria-hidden="true" />
                        </Link>
                    </div>

                    <p
                        v-if="pemohon.from_snapshot"
                        class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 py-2.5 text-xs leading-relaxed text-emerald-950"
                    >
                        Data Snapshot Saat Disetujui - tidak berubah walau data
                        KK diubah belakangan.
                    </p>

                    <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                        <div class="min-w-0">
                            <dt class="text-xs font-medium text-slate-500">
                                Nama Lengkap
                            </dt>
                            <dd
                                class="mt-0.5 font-semibold break-words text-slate-900"
                            >
                                {{ pemohon.nama }}
                            </dd>
                        </div>

                        <div class="min-w-0">
                            <dt class="text-xs font-medium text-slate-500">
                                Hubungan dalam KK
                            </dt>
                            <dd class="mt-0.5 text-slate-900">
                                {{ familyRelationshipLabel(pemohon.hubungan) }}
                            </dd>
                        </div>

                        <div class="min-w-0">
                            <dt class="text-xs font-medium text-slate-500">
                                NIK Pemohon
                            </dt>
                            <dd class="mt-0.5">
                                <MaskedId
                                    :value="pemohon.nik"
                                    label="NIK Pemohon"
                                />
                            </dd>
                        </div>

                        <div class="min-w-0">
                            <dt class="text-xs font-medium text-slate-500">
                                No. KK
                            </dt>
                            <dd class="mt-0.5">
                                <MaskedId
                                    :value="pemohon.no_kk"
                                    label="No. KK"
                                />
                            </dd>
                        </div>

                        <div class="min-w-0">
                            <dt class="text-xs font-medium text-slate-500">
                                Tempat, Tanggal Lahir
                            </dt>
                            <dd class="mt-0.5 break-words text-slate-900">
                                {{ pemohon.tempat_lahir }},
                                <DateLabel
                                    :value="pemohon.tanggal_lahir"
                                    :show-time="false"
                                />
                            </dd>
                        </div>

                        <div class="min-w-0">
                            <dt class="text-xs font-medium text-slate-500">
                                Jenis Kelamin
                            </dt>
                            <dd class="mt-0.5 text-slate-900">
                                {{ genderLabel(pemohon.jenis_kelamin) }}
                            </dd>
                        </div>

                        <div class="min-w-0">
                            <dt class="text-xs font-medium text-slate-500">
                                Agama
                            </dt>
                            <dd class="mt-0.5 text-slate-900">
                                {{ religionLabel(pemohon.agama) }}
                            </dd>
                        </div>

                        <div class="min-w-0">
                            <dt class="text-xs font-medium text-slate-500">
                                Status Perkawinan
                            </dt>
                            <dd class="mt-0.5 text-slate-900">
                                {{
                                    maritalStatusLabel(
                                        pemohon.status_perkawinan,
                                    )
                                }}
                            </dd>
                        </div>

                        <div class="min-w-0">
                            <dt class="text-xs font-medium text-slate-500">
                                Pekerjaan
                            </dt>
                            <dd class="mt-0.5 break-words text-slate-900">
                                {{ pemohon.pekerjaan }}
                            </dd>
                        </div>

                        <div class="min-w-0">
                            <dt class="text-xs font-medium text-slate-500">
                                Kewarganegaraan
                            </dt>
                            <dd class="mt-0.5 text-slate-900">
                                {{ pemohon.kewarganegaraan }}
                            </dd>
                        </div>

                        <div class="min-w-0">
                            <dt class="text-xs font-medium text-slate-500">
                                Nomor WhatsApp KK
                            </dt>
                            <dd
                                class="mt-0.5 break-all tabular-nums"
                                :class="
                                    pemohon.whatsapp_number
                                        ? 'font-mono text-slate-900'
                                        : 'text-slate-600'
                                "
                            >
                                {{ pemohon.whatsapp_number ?? '-' }}
                            </dd>
                        </div>

                        <div class="min-w-0 sm:col-span-2">
                            <dt class="text-xs font-medium text-slate-500">
                                Alamat KK
                            </dt>
                            <dd
                                class="mt-0.5 leading-relaxed break-words text-slate-900"
                            >
                                {{ pemohon.alamat }}
                            </dd>
                        </div>
                    </dl>
                </section>

                <section
                    aria-labelledby="rincian-pengajuan-title"
                    class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
                >
                    <h2
                        id="rincian-pengajuan-title"
                        class="text-base font-semibold text-slate-900"
                    >
                        Rincian Pengajuan &amp; Lampiran
                    </h2>

                    <div class="space-y-1">
                        <p class="text-xs font-medium text-slate-500">
                            Keperluan Pengajuan
                        </p>
                        <p
                            class="text-sm leading-relaxed font-medium break-words text-slate-900"
                        >
                            {{ props.pengajuan.purpose }}
                        </p>
                    </div>

                    <div
                        v-if="props.pengajuan.status_note"
                        class="rounded-xl border px-4 py-3 text-sm leading-relaxed"
                        :class="statusNoteClasses"
                    >
                        <p class="font-semibold">{{ statusNoteHeading }}</p>
                        <p class="mt-1 break-words">
                            {{ props.pengajuan.status_note }}
                        </p>
                    </div>

                    <div
                        v-if="props.pengajuan.forwarded_to_rw_at !== null"
                        class="rounded-xl border border-blue-200 bg-blue-50/70 px-4 py-3 text-sm leading-relaxed text-blue-950"
                    >
                        <p class="font-semibold">Diteruskan ke RW/Desa</p>
                        <p class="mt-1 text-xs text-blue-900">
                            Ditandai pada
                            <DateLabel
                                :value="props.pengajuan.forwarded_to_rw_at"
                                show-time
                            />
                        </p>
                        <p
                            v-if="props.pengajuan.forwarded_note"
                            class="mt-1.5 break-words text-blue-950"
                        >
                            Catatan: {{ props.pengajuan.forwarded_note }}
                        </p>
                    </div>

                    <div
                        v-if="props.pengajuan.fields.length > 0"
                        class="space-y-3 border-t border-slate-100 pt-4"
                    >
                        <h3 class="text-sm font-semibold text-slate-900">
                            Isian Tambahan Surat
                        </h3>
                        <dl
                            class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2"
                        >
                            <div
                                v-for="field in props.pengajuan.fields"
                                :key="field.key"
                                class="min-w-0 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5"
                            >
                                <dt
                                    class="text-xs font-medium break-words text-slate-500"
                                >
                                    {{ field.label }}
                                </dt>
                                <dd
                                    class="mt-1 font-medium break-words text-slate-900"
                                >
                                    {{ displayFieldValue(field.value) }}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div class="space-y-3 border-t border-slate-100 pt-4">
                        <h3 class="text-sm font-semibold text-slate-900">
                            Lampiran Berkas
                        </h3>

                        <p
                            v-if="props.pengajuan.lampiran.length === 0"
                            class="text-sm text-slate-600"
                        >
                            Tidak ada lampiran yang diunggah.
                        </p>

                        <ul v-else class="space-y-2">
                            <li
                                v-for="att in props.pengajuan.lampiran"
                                :key="att.id"
                            >
                                <a
                                    v-if="isSafeRelativeUrl(att.url)"
                                    :href="att.url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="flex min-h-11 items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm transition-colors hover:border-[#047857] hover:bg-emerald-50/40 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                                >
                                    <span
                                        class="flex min-w-0 items-center gap-2.5"
                                    >
                                        <FileText
                                            class="size-4 shrink-0 text-[#047857]"
                                            aria-hidden="true"
                                        />
                                        <span
                                            class="truncate font-medium text-slate-900"
                                        >
                                            {{ att.original_name }}
                                        </span>
                                    </span>
                                    <span
                                        class="inline-flex shrink-0 items-center gap-1.5 text-xs font-medium text-slate-600 tabular-nums"
                                    >
                                        <span>{{ att.size_kb }} KB</span>
                                        <ExternalLink
                                            class="size-3.5 text-slate-500"
                                            aria-hidden="true"
                                        />
                                    </span>
                                </a>
                                <div
                                    v-else
                                    class="flex min-h-11 items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-600"
                                >
                                    <span class="truncate font-medium">
                                        {{ att.original_name }}
                                    </span>
                                    <span class="shrink-0 text-xs tabular-nums">
                                        {{ att.size_kb }} KB
                                    </span>
                                </div>
                            </li>
                        </ul>
                    </div>
                </section>
            </div>

            <aside class="min-w-0 space-y-6 lg:col-span-4">
                <section
                    v-if="latestWa"
                    aria-labelledby="status-whatsapp-title"
                    class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-2">
                            <MessageCircle
                                class="size-4 shrink-0 text-[#047857]"
                                aria-hidden="true"
                            />
                            <h2
                                id="status-whatsapp-title"
                                class="text-base font-semibold text-slate-900"
                            >
                                Status WhatsApp Terakhir
                            </h2>
                        </div>
                        <StatusBadge
                            module="whatsapp"
                            :status="latestWa.status"
                            class="shrink-0"
                        />
                    </div>

                    <dl class="space-y-2.5 text-sm">
                        <div class="min-w-0">
                            <dt class="text-xs font-medium text-slate-500">
                                Jenis Pesan
                            </dt>
                            <dd class="mt-0.5 font-medium text-slate-900">
                                {{ waTemplateLabel(latestWa.template_key) }}
                            </dd>
                        </div>

                        <div class="min-w-0">
                            <dt class="text-xs font-medium text-slate-500">
                                Nomor Tujuan
                            </dt>
                            <dd
                                class="mt-0.5 break-all tabular-nums"
                                :class="
                                    latestWa.to_number
                                        ? 'font-mono text-slate-900'
                                        : 'font-medium text-amber-800'
                                "
                            >
                                {{
                                    latestWa.to_number ?? 'Nomor WA belum diisi'
                                }}
                            </dd>
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-xs font-medium text-slate-500">
                                Jumlah Percobaan
                            </dt>
                            <dd class="font-medium text-slate-900 tabular-nums">
                                Percobaan: {{ latestWa.attempts }}
                            </dd>
                        </div>

                        <div class="min-w-0">
                            <dt class="text-xs font-medium text-slate-500">
                                Waktu Terakhir
                            </dt>
                            <dd class="mt-0.5 text-slate-900">
                                <DateLabel
                                    :value="
                                        latestWa.sent_at ?? latestWa.created_at
                                    "
                                    show-time
                                />
                            </dd>
                        </div>
                    </dl>

                    <div
                        v-if="latestWa.last_error"
                        role="alert"
                        class="rounded-xl border border-red-200 bg-red-50 px-3 py-2.5 text-xs leading-relaxed break-words text-red-800"
                    >
                        <span class="font-semibold">Alasan gagal:</span>
                        {{ latestWa.last_error }}
                    </div>

                    <Button
                        v-if="latestWa.can.resend"
                        type="button"
                        :disabled="isConfirmProcessing"
                        class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                        @click="openConfirmDialog('resend_wa')"
                    >
                        <Send class="size-4" aria-hidden="true" />
                        <span>Kirim Ulang WhatsApp</span>
                    </Button>
                </section>

                <section
                    aria-labelledby="riwayat-status-title"
                    class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
                >
                    <h2
                        id="riwayat-status-title"
                        class="text-base font-semibold text-slate-900"
                    >
                        Riwayat Status
                    </h2>

                    <Timeline
                        :items="props.pengajuan.timeline"
                        status-module="surat"
                    />
                </section>
            </aside>
        </div>

        <ConfirmDialog
            :open="confirmSpec !== null"
            :title="confirmSpec?.title ?? ''"
            :description="confirmSpec?.description"
            :confirm-label="confirmSpec?.confirmLabel ?? 'Konfirmasi'"
            cancel-label="Batal"
            :variant="confirmSpec?.variant ?? 'default'"
            :processing="isConfirmProcessing"
            :require-reason="confirmSpec?.requireReason ?? false"
            :reason-label="confirmSpec?.reasonLabel ?? 'Alasan'"
            :reason-placeholder="confirmSpec?.reasonPlaceholder"
            :reason-error="actionForm.errors.note"
            @update:open="handleConfirmOpenChange"
            @confirm="handleConfirmSubmit"
        />

        <Dialog
            :open="forwardDialogOpen"
            @update:open="handleForwardOpenChange"
        >
            <DialogContent class="sm:max-w-md">
                <form class="grid gap-4" @submit.prevent="submitForwardToRw">
                    <DialogHeader>
                        <DialogTitle class="text-slate-900">
                            Tandai Diteruskan ke RW/Desa
                        </DialogTitle>
                        <DialogDescription class="text-slate-600">
                            Catat bahwa pengajuan surat ini telah diteruskan ke
                            RW atau Desa/Kelurahan. Status surat tetap
                            dipertahankan.
                        </DialogDescription>
                    </DialogHeader>

                    <div class="grid gap-1.5">
                        <Label
                            :for="forwardNoteId"
                            class="text-sm font-medium text-slate-900"
                        >
                            Catatan Penerusan (Opsional)
                        </Label>
                        <Textarea
                            :id="forwardNoteId"
                            v-model="forwardForm.note"
                            maxlength="1000"
                            placeholder="Contoh: Diteruskan ke RW 05 untuk pengesahan lanjut..."
                            :disabled="forwardForm.processing"
                            :aria-invalid="
                                forwardForm.errors.note ? 'true' : undefined
                            "
                        />
                        <InputError :message="forwardForm.errors.note" />
                    </div>

                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="secondary"
                            class="min-h-11 rounded-xl"
                            :disabled="forwardForm.processing"
                            @click="handleForwardOpenChange(false)"
                        >
                            Batal
                        </Button>

                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="forwardForm.processing"
                        >
                            <Spinner v-if="forwardForm.processing" />
                            <span>Simpan Penanda</span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
