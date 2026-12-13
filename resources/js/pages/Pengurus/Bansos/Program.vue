<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowDown,
    ArrowUp,
    Download,
    HeartHandshake,
    Info,
    Pencil,
    Plus,
    Trash2,
} from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { DateLabel, EmptyState, FormField } from '@/components/shared';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { focusFirstError } from '@/lib/form';
import {
    store as storeProgram,
    update as updateProgram,
} from '@/routes/pengurus/bansos/programs';
import type {
    BansosCriterionItem,
    BansosProgramRow,
    PengurusBansosProgramProps,
} from '@/types/pages/Bansos';

interface CriterionDraft {
    localKey: string;
    public_id: string | null;
    label: string;
    is_active: boolean;
}

const MAX_CRITERIA_ITEMS = 30;

const props = defineProps<PengurusBansosProgramProps>();

const dialogOpen = ref(false);
const editingProgram = ref<BansosProgramRow | null>(null);
let localCriterionCounter = 0;

const form = useForm<{
    name: string;
    description: string;
    is_active: boolean;
    criteria: CriterionDraft[];
}>({
    name: '',
    description: '',
    is_active: true,
    criteria: [],
});

const isEditMode = computed(() => editingProgram.value !== null);

const formErrors = computed(
    () => form.errors as Record<string, string | undefined>,
);

const generalError = computed(() => {
    const knownKeys = new Set(['name', 'description', 'is_active', 'criteria']);

    for (const [key, value] of Object.entries(formErrors.value)) {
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

function sortedCriteria(
    criteria: BansosCriterionItem[],
): BansosCriterionItem[] {
    return [...criteria].sort((a, b) => a.sort_order - b.sort_order);
}

function statusMetrics(program: BansosProgramRow): Array<{
    key: string;
    label: string;
    value: number;
    containerClass: string;
    valueClass: string;
}> {
    return [
        {
            key: 'diusulkan',
            label: 'Diusulkan',
            value: program.status_counts.diusulkan,
            containerClass: 'border-blue-200 bg-blue-50/70',
            valueClass: 'text-blue-800',
        },
        {
            key: 'layak',
            label: 'Layak',
            value: program.status_counts.layak,
            containerClass: 'border-emerald-200 bg-emerald-50/60',
            valueClass: 'text-[#065F46]',
        },
        {
            key: 'tidak_layak',
            label: 'Tidak Layak',
            value: program.status_counts.tidak_layak,
            containerClass: 'border-slate-200 bg-slate-50',
            valueClass: 'text-slate-800',
        },
        {
            key: 'penerima',
            label: 'Penerima',
            value: program.status_counts.penerima,
            containerClass: 'border-[#047857]/30 bg-[#ECFDF5]',
            valueClass: 'text-[#047857]',
        },
        {
            key: 'total',
            label: 'Total',
            value: program.status_counts.total,
            containerClass: 'border-slate-200 bg-white',
            valueClass: 'text-slate-900',
        },
    ];
}

function openCreateDialog(): void {
    if (!props.can.create || form.processing) {
        return;
    }

    editingProgram.value = null;
    form.clearErrors();
    form.name = '';
    form.description = '';
    form.is_active = true;
    form.criteria = [];
    dialogOpen.value = true;
}

function openEditDialog(program: BansosProgramRow): void {
    if (!program.can.update || form.processing) {
        return;
    }

    editingProgram.value = program;
    form.clearErrors();
    form.name = program.name;
    form.description = program.description ?? '';
    form.is_active = program.is_active;
    form.criteria = sortedCriteria(program.criteria).map((criterion) => ({
        localKey: criterion.public_id,
        public_id: criterion.public_id,
        label: criterion.label,
        is_active: criterion.is_active,
    }));
    dialogOpen.value = true;
}

function handleDialogOpenChange(nextOpen: boolean): void {
    if (form.processing && !nextOpen) {
        return;
    }

    dialogOpen.value = nextOpen;

    if (!nextOpen) {
        editingProgram.value = null;
        form.clearErrors();
    }
}

function addCriterion(): void {
    if (form.processing || form.criteria.length >= MAX_CRITERIA_ITEMS) {
        return;
    }

    localCriterionCounter += 1;
    form.criteria.push({
        localKey: `new-criterion-${localCriterionCounter}`,
        public_id: null,
        label: '',
        is_active: true,
    });
}

function removeNewCriterion(index: number): void {
    const target = form.criteria[index];

    if (form.processing || !target || target.public_id !== null) {
        return;
    }

    form.criteria.splice(index, 1);
    form.clearErrors();
}

function moveCriterion(index: number, direction: -1 | 1): void {
    if (form.processing) {
        return;
    }

    const targetIndex = index + direction;

    if (targetIndex < 0 || targetIndex >= form.criteria.length) {
        return;
    }

    const nextList = [...form.criteria];
    const [moved] = nextList.splice(index, 1);

    if (!moved) {
        return;
    }

    nextList.splice(targetIndex, 0, moved);
    form.criteria = nextList;
    form.clearErrors();
}

function criterionRowError(index: number): string | undefined {
    return (
        formErrors.value[`criteria.${index}.label`] ??
        formErrors.value[`criteria.${index}.public_id`] ??
        formErrors.value[`criteria.${index}.sort_order`] ??
        formErrors.value[`criteria.${index}.is_active`]
    );
}

function submitProgram(): void {
    if (form.processing) {
        return;
    }

    const current = editingProgram.value;

    if (current !== null && !current.can.update) {
        return;
    }

    if (current === null && !props.can.create) {
        return;
    }

    const trimmedDescription = form.description.trim();

    if (current === null) {
        form.transform((data) => ({
            name: data.name.trim(),
            description: trimmedDescription !== '' ? trimmedDescription : null,
            is_active: data.is_active,
            criteria: data.criteria.map((item, idx) => ({
                label: item.label.trim(),
                sort_order: idx + 1,
                is_active: item.is_active,
            })),
        })).post(storeProgram().url, {
            preserveScroll: true,
            onSuccess: () => {
                dialogOpen.value = false;
                form.reset();
            },
            onError: (errors) => {
                void nextTick(() =>
                    focusFirstError(
                        errors as Record<string, string | undefined>,
                    ),
                );
            },
        });

        return;
    }

    form.transform((data) => ({
        name: data.name.trim(),
        description: trimmedDescription !== '' ? trimmedDescription : null,
        is_active: data.is_active,
        criteria: data.criteria.map((item, idx) => ({
            ...(item.public_id !== null ? { public_id: item.public_id } : {}),
            label: item.label.trim(),
            sort_order: idx + 1,
            is_active: item.is_active,
        })),
    })).put(updateProgram(current.public_id).url, {
        preserveScroll: true,
        onSuccess: () => {
            dialogOpen.value = false;
            editingProgram.value = null;
            form.reset();
        },
        onError: (errors) => {
            void nextTick(() =>
                focusFirstError(errors as Record<string, string | undefined>),
            );
        },
    });
}
</script>

<template>
    <Head title="Program Bansos" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header
            class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
        >
            <div class="min-w-0 space-y-1">
                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                >
                    Program Bansos
                </h1>
                <p class="text-sm text-slate-600">
                    Kelola master program bantuan sosial, daftar kriteria
                    penilaian, dan pemantauan kelayakan KK secara manual.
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
                    v-if="props.can.create"
                    type="button"
                    class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] sm:w-auto"
                    @click="openCreateDialog"
                >
                    <Plus class="size-4" aria-hidden="true" />
                    <span>Tambah Program Bansos</span>
                </Button>
            </div>
        </header>

        <EmptyState
            v-if="props.programs.length === 0"
            :icon="HeartHandshake"
            title="Belum ada program bansos terdaftar"
            description="Tambahkan program bantuan sosial beserta kriteria penilaiannya untuk mulai mencatat status kelayakan warga."
        >
            <template v-if="props.can.create" #action>
                <Button
                    type="button"
                    class="min-h-11 gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46]"
                    @click="openCreateDialog"
                >
                    <Plus class="size-4" aria-hidden="true" />
                    <span>Tambah Program Bansos</span>
                </Button>
            </template>
        </EmptyState>

        <div v-else class="space-y-4">
            <article
                v-for="program in props.programs"
                :key="program.public_id"
                class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5"
            >
                <div
                    class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
                >
                    <div class="min-w-0 space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2
                                class="text-base font-bold break-words text-slate-900 sm:text-lg"
                            >
                                {{ program.name }}
                            </h2>
                            <span
                                class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap"
                                :class="
                                    program.is_active
                                        ? 'border-emerald-200 bg-emerald-50 text-[#047857]'
                                        : 'border-slate-200 bg-slate-100 text-slate-700'
                                "
                            >
                                {{ program.is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>

                        <p
                            v-if="program.description"
                            class="text-sm leading-relaxed break-words text-slate-600"
                        >
                            {{ program.description }}
                        </p>

                        <p class="text-xs text-slate-600">
                            <span class="font-semibold text-slate-800">
                                {{ program.active_criteria_count }} kriteria
                                aktif
                            </span>
                            <span
                                v-if="
                                    program.criteria.length >
                                    program.active_criteria_count
                                "
                            >
                                (dari {{ program.criteria.length }} kriteria
                                terdaftar)
                            </span>
                            <span aria-hidden="true"> · </span>
                            <span>
                                Diperbarui
                                <DateLabel :value="program.updated_at" />
                            </span>
                        </p>
                    </div>
                </div>

                <div
                    class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-5"
                >
                    <div
                        v-for="metric in statusMetrics(program)"
                        :key="metric.key"
                        class="rounded-xl border px-3 py-2.5"
                        :class="metric.containerClass"
                    >
                        <p class="text-xs font-medium text-slate-600">
                            {{ metric.label }}
                        </p>
                        <p
                            class="mt-1 text-lg font-bold tabular-nums"
                            :class="metric.valueClass"
                        >
                            {{ metric.value }}
                        </p>
                    </div>
                </div>

                <div class="space-y-2 rounded-xl bg-slate-50/80 p-3.5">
                    <p class="text-xs font-semibold text-slate-700">
                        Daftar Kriteria Penilaian
                    </p>

                    <p
                        v-if="program.criteria.length === 0"
                        class="text-xs text-slate-600"
                    >
                        Belum ada kriteria penilaian yang ditetapkan pada
                        program ini.
                    </p>

                    <ol v-else class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <li
                            v-for="(criterion, idx) in sortedCriteria(
                                program.criteria,
                            )"
                            :key="criterion.public_id"
                            class="flex items-start justify-between gap-2 rounded-lg border border-slate-200/80 bg-white px-3 py-2 text-xs"
                        >
                            <span class="min-w-0 break-words text-slate-800">
                                <span
                                    class="mr-1 font-semibold text-slate-500 tabular-nums"
                                >
                                    {{ idx + 1 }}.
                                </span>
                                {{ criterion.label }}
                            </span>
                            <span
                                class="shrink-0 rounded-full border px-2 py-0.5 text-[11px] font-medium whitespace-nowrap"
                                :class="
                                    criterion.is_active
                                        ? 'border-emerald-200 bg-emerald-50 text-[#047857]'
                                        : 'border-slate-200 bg-slate-100 text-slate-600'
                                "
                            >
                                {{ criterion.is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </li>
                    </ol>
                </div>

                <div
                    v-if="program.can.update || program.can.view_eligibility"
                    class="flex flex-col gap-2 border-t border-slate-100 pt-3 sm:flex-row sm:items-center sm:justify-end"
                >
                    <Button
                        v-if="program.can.update"
                        type="button"
                        variant="outline"
                        class="min-h-11 w-full gap-2 rounded-xl border-slate-200 sm:w-auto"
                        @click="openEditDialog(program)"
                    >
                        <Pencil class="size-4" aria-hidden="true" />
                        <span>Ubah Program &amp; Kriteria</span>
                    </Button>

                    <Link
                        v-if="program.can.view_eligibility"
                        :href="`/pengurus/bansos/program/${program.public_id}`"
                        class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-[#047857] px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-[#065F46] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:ring-offset-2 focus-visible:outline-none sm:w-auto"
                    >
                        <span>Kelola Kelayakan KK</span>
                    </Link>
                </div>
            </article>
        </div>

        <Dialog :open="dialogOpen" @update:open="handleDialogOpenChange">
            <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-2xl">
                <form class="grid gap-4" @submit.prevent="submitProgram">
                    <DialogHeader>
                        <DialogTitle class="text-slate-900">
                            {{
                                isEditMode
                                    ? 'Ubah Program & Kriteria Bansos'
                                    : 'Tambah Program Bansos'
                            }}
                        </DialogTitle>
                        <DialogDescription class="text-slate-600">
                            {{
                                isEditMode
                                    ? 'Perbarui detail program dan daftar kriteria penilaian. Kriteria yang sudah tersimpan dapat dinonaktifkan tanpa menghapus riwayat evaluasi.'
                                    : 'Buat program bantuan sosial baru beserta daftar kriteria penilaian untuk pencatatan kelayakan KK.'
                            }}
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

                    <FormField
                        id="name"
                        label="Nama Program Bansos"
                        :error="formErrors.name"
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                v-model="form.name"
                                name="name"
                                type="text"
                                maxlength="120"
                                required
                                :disabled="form.processing"
                                placeholder="Contoh: BLT Dana RT 2026"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <FormField
                        id="description"
                        label="Deskripsi Program"
                        :error="formErrors.description"
                        hint="Opsional, maksimal 2000 karakter."
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Textarea
                                :id="id"
                                v-model="form.description"
                                name="description"
                                rows="3"
                                maxlength="2000"
                                :disabled="form.processing"
                                placeholder="Jelaskan sasaran atau keterangan singkat program bansos..."
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <FormField
                        id="is_active"
                        label="Status Program"
                        :error="formErrors.is_active"
                    >
                        <template #default="{ id }">
                            <div
                                class="flex min-h-11 items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2"
                            >
                                <span class="text-sm text-slate-700">
                                    {{
                                        form.is_active
                                            ? 'Aktif (siap dipakai untuk evaluasi KK)'
                                            : 'Nonaktif (arsip program)'
                                    }}
                                </span>
                                <Switch
                                    :id="id"
                                    v-model="form.is_active"
                                    :disabled="form.processing"
                                />
                            </div>
                        </template>
                    </FormField>

                    <div class="space-y-3 border-t border-slate-100 pt-4">
                        <div
                            class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div>
                                <h3
                                    class="text-sm font-semibold text-slate-900"
                                >
                                    Daftar Kriteria Penilaian
                                </h3>
                                <p class="text-xs text-slate-600">
                                    Maksimal {{ MAX_CRITERIA_ITEMS }} kriteria
                                    per program.
                                </p>
                            </div>

                            <Button
                                type="button"
                                variant="outline"
                                class="min-h-11 w-full gap-1.5 rounded-xl border-slate-200 sm:w-auto"
                                :disabled="
                                    form.processing ||
                                    form.criteria.length >= MAX_CRITERIA_ITEMS
                                "
                                @click="addCriterion"
                            >
                                <Plus class="size-4" aria-hidden="true" />
                                <span>Tambah Kriteria</span>
                            </Button>
                        </div>

                        <div
                            v-if="isEditMode"
                            class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs leading-relaxed text-slate-600"
                        >
                            <Info
                                class="mt-0.5 size-4 shrink-0 text-[#047857]"
                                aria-hidden="true"
                            />
                            <p>
                                Kriteria yang sudah tersimpan tidak dihapus agar
                                riwayat checklist warga tetap terjaga. Gunakan
                                sakelar status untuk menonaktifkan kriteria yang
                                tidak lagi dipakai.
                            </p>
                        </div>

                        <InputError
                            v-if="formErrors.criteria"
                            :message="formErrors.criteria"
                        />

                        <p
                            v-if="form.criteria.length === 0"
                            class="rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-5 text-center text-xs text-slate-600"
                        >
                            Belum ada kriteria ditambahkan. Klik Tambah Kriteria
                            untuk menambahkan indikator penilaian.
                        </p>

                        <div v-else class="space-y-3">
                            <div
                                v-for="(item, idx) in form.criteria"
                                :key="item.localKey"
                                class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/50 p-3.5"
                            >
                                <div
                                    class="flex flex-wrap items-center justify-between gap-2"
                                >
                                    <div
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        <span
                                            class="inline-flex items-center rounded-md bg-slate-200/80 px-2 py-0.5 text-xs font-semibold text-slate-800 tabular-nums"
                                        >
                                            #{{ idx + 1 }}
                                        </span>
                                        <span
                                            class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-medium"
                                            :class="
                                                item.public_id !== null
                                                    ? 'border-slate-200 bg-white text-slate-700'
                                                    : 'border-emerald-200 bg-emerald-50 text-[#047857]'
                                            "
                                        >
                                            {{
                                                item.public_id !== null
                                                    ? 'Tersimpan'
                                                    : 'Baru'
                                            }}
                                        </span>
                                    </div>

                                    <div
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        <div
                                            class="flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-2.5"
                                        >
                                            <Label
                                                :for="`criteria.${idx}.is_active`"
                                                class="cursor-pointer text-xs font-medium text-slate-700"
                                            >
                                                {{
                                                    item.is_active
                                                        ? 'Aktif'
                                                        : 'Nonaktif'
                                                }}
                                            </Label>
                                            <Switch
                                                :id="`criteria.${idx}.is_active`"
                                                v-model="item.is_active"
                                                :disabled="form.processing"
                                            />
                                        </div>

                                        <Button
                                            type="button"
                                            variant="outline"
                                            class="min-h-11 gap-1 rounded-xl border-slate-200 px-3 text-xs"
                                            :aria-label="`Naikkan urutan kriteria ${idx + 1}`"
                                            :disabled="
                                                idx === 0 || form.processing
                                            "
                                            @click="moveCriterion(idx, -1)"
                                        >
                                            <ArrowUp
                                                class="size-3.5"
                                                aria-hidden="true"
                                            />
                                            <span>Naik</span>
                                        </Button>

                                        <Button
                                            type="button"
                                            variant="outline"
                                            class="min-h-11 gap-1 rounded-xl border-slate-200 px-3 text-xs"
                                            :aria-label="`Turunkan urutan kriteria ${idx + 1}`"
                                            :disabled="
                                                idx ===
                                                    form.criteria.length - 1 ||
                                                form.processing
                                            "
                                            @click="moveCriterion(idx, 1)"
                                        >
                                            <ArrowDown
                                                class="size-3.5"
                                                aria-hidden="true"
                                            />
                                            <span>Turun</span>
                                        </Button>

                                        <Button
                                            v-if="item.public_id === null"
                                            type="button"
                                            variant="outline"
                                            class="min-h-11 gap-1 rounded-xl border-red-200 bg-red-50/70 px-3 text-xs text-[#DC2626] hover:bg-red-100 hover:text-red-800"
                                            :aria-label="`Hapus kriteria baru ${idx + 1}`"
                                            :disabled="form.processing"
                                            @click="removeNewCriterion(idx)"
                                        >
                                            <Trash2
                                                class="size-3.5"
                                                aria-hidden="true"
                                            />
                                            <span>Hapus</span>
                                        </Button>
                                    </div>
                                </div>

                                <FormField
                                    :id="`criteria.${idx}.label`"
                                    :label="`Label Kriteria ${idx + 1}`"
                                    :error="criterionRowError(idx)"
                                    required
                                >
                                    <template
                                        #default="{ id, describedBy, invalid }"
                                    >
                                        <Input
                                            :id="id"
                                            v-model="item.label"
                                            :name="`criteria.${idx}.label`"
                                            type="text"
                                            maxlength="160"
                                            required
                                            :disabled="form.processing"
                                            placeholder="Contoh: Penghasilan keluarga di bawah UMR"
                                            :aria-describedby="describedBy"
                                            :aria-invalid="
                                                invalid ? 'true' : undefined
                                            "
                                        />
                                    </template>
                                </FormField>
                            </div>
                        </div>
                    </div>

                    <DialogFooter
                        class="flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-11 w-full rounded-xl border-slate-200 sm:w-auto"
                            :disabled="form.processing"
                            @click="handleDialogOpenChange(false)"
                        >
                            Batal
                        </Button>

                        <Button
                            type="submit"
                            class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] text-white hover:bg-[#065F46] sm:w-auto"
                            :disabled="form.processing"
                        >
                            <Spinner v-if="form.processing" />
                            <span>
                                {{
                                    form.processing
                                        ? 'Menyimpan...'
                                        : isEditMode
                                          ? 'Simpan Perubahan'
                                          : 'Simpan Program'
                                }}
                            </span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
