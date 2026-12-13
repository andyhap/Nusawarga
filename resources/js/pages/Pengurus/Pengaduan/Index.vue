<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { createReusableTemplate } from '@vueuse/core';
import {
    AlertCircle,
    ArrowRight,
    ChevronLeft,
    ChevronRight,
    ExternalLink,
    Eye,
    Globe,
    Lock,
    MapPin,
    MessageSquarePlus,
    RotateCcw,
    User,
} from '@lucide/vue';
import { computed, nextTick, onBeforeUnmount, reactive, ref, watch } from 'vue';
import {
    ConfirmDialog,
    DataTable,
    DateLabel,
    FileUpload,
    FormField,
    StatusBadge,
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
import { getStatusMeta } from '@/lib/status';
import { show as showPengaduan } from '@/routes/pengaduan';
import { show as showHousehold } from '@/routes/pengurus/kk';
import {
    index as indexPengurusPengaduan,
    publicMethod as togglePublicComplaint,
    status as updateComplaintStatus,
} from '@/routes/pengurus/pengaduan';
import type {
    ComplaintCategory,
    ComplaintPhotoItem,
    ComplaintStatus,
    PengurusComplaintRow,
    PengurusComplaintUpdateItem,
    PengurusPengaduanIndexProps,
} from '@/types/pages/Pengaduan';
import type { DataTableColumn } from '@/types/shared';
import { useRtLabel } from '@/lib/rtLabel';

const rtLabel = useRtLabel();

type StatusFilter = 'semua' | ComplaintStatus;
type CategoryFilter = 'semua' | ComplaintCategory;
type VisibilityFilter = 'semua' | 'publik' | 'privat';

interface PreviewPhotoItem {
    url: string;
    alt: string;
    caption: string;
    width: number | null;
    height: number | null;
}

const CATEGORY_LABELS: Record<ComplaintCategory, string> = {
    kebersihan: 'Kebersihan',
    keamanan: 'Keamanan',
    infrastruktur: 'Infrastruktur',
    sosial: 'Sosial',
    lainnya: 'Lainnya',
};

const VISIBILITY_OPTIONS: ReadonlyArray<{
    value: VisibilityFilter;
    label: string;
}> = [
    { value: 'semua', label: 'Semua visibilitas' },
    { value: 'publik', label: 'Publik' },
    { value: 'privat', label: 'Privat' },
];

const COLUMNS: DataTableColumn[] = [
    {
        key: 'complaint',
        label: 'Pengaduan & Foto',
        class: 'w-[34%] align-top whitespace-normal',
    },
    {
        key: 'reporter',
        label: 'Pelapor & KK',
        class: 'w-[20%] align-top whitespace-normal',
    },
    {
        key: 'updates',
        label: 'Status & Riwayat Tanggapan',
        class: 'w-[28%] align-top whitespace-normal',
    },
    {
        key: 'actions',
        label: 'Aksi',
        align: 'right',
        class: 'w-[18%] align-top whitespace-normal',
    },
];

const props = defineProps<PengurusPengaduanIndexProps>();

const [DefinePhotoThumbnails, ReusePhotoThumbnails] = createReusableTemplate<{
    photos: ComplaintPhotoItem[];
    grid?: boolean;
}>();

const [DefineUpdateHistory, ReuseUpdateHistory] = createReusableTemplate<{
    updates: PengurusComplaintUpdateItem[];
}>();

const [DefineRowActions, ReuseRowActions] = createReusableTemplate<{
    row: PengurusComplaintRow;
}>();

const filtering = ref(false);

const filterState = reactive<{
    status: StatusFilter;
    category: CategoryFilter;
    visibility: VisibilityFilter;
}>({
    status: props.filters.status,
    category: props.filters.category,
    visibility: props.filters.visibility,
});

watch(
    () => props.filters,
    (next) => {
        filterState.status = next.status;
        filterState.category = next.category;
        filterState.visibility = next.visibility;
    },
    { deep: true },
);

const hasActiveFilters = computed(
    () =>
        props.filters.status !== 'semua' ||
        props.filters.category !== 'semua' ||
        props.filters.visibility !== 'semua',
);

const emptyTitle = computed(() =>
    hasActiveFilters.value
        ? 'Tidak ada pengaduan yang cocok'
        : 'Belum ada pengaduan yang masuk',
);

const emptyDescription = computed(() =>
    hasActiveFilters.value
        ? 'Ubah atau atur ulang filter status, kategori, dan visibilitas untuk melihat pengaduan lainnya.'
        : `Pengaduan yang dikirim oleh warga ${rtLabel.value} akan tampil di antrian ini untuk ditindaklanjuti.`,
);

function categoryLabel(category: ComplaintCategory): string {
    return CATEGORY_LABELS[category] ?? category;
}

function statusLabel(status: ComplaintStatus): string {
    return getStatusMeta('pengaduan', status).label;
}

function visitFilters(next: {
    status?: StatusFilter;
    category?: CategoryFilter;
    visibility?: VisibilityFilter;
}): void {
    const status = next.status ?? filterState.status;
    const category = next.category ?? filterState.category;
    const visibility = next.visibility ?? filterState.visibility;

    filterState.status = status;
    filterState.category = category;
    filterState.visibility = visibility;

    const query: Record<string, string> = {};

    if (status !== 'semua') {
        query.status = status;
    }

    if (category !== 'semua') {
        query.category = category;
    }

    if (visibility !== 'semua') {
        query.visibility = visibility;
    }

    router.get(indexPengurusPengaduan().url, query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onStart: () => {
            filtering.value = true;
        },
        onFinish: () => {
            filtering.value = false;
        },
    });
}

function handleStatusFilterChange(value: unknown): void {
    if (typeof value !== 'string') {
        return;
    }

    visitFilters({ status: value as StatusFilter });
}

function handleCategoryFilterChange(value: unknown): void {
    if (typeof value !== 'string') {
        return;
    }

    visitFilters({ category: value as CategoryFilter });
}

function handleVisibilityFilterChange(value: unknown): void {
    if (typeof value !== 'string') {
        return;
    }

    visitFilters({ visibility: value as VisibilityFilter });
}

function resetFilters(): void {
    visitFilters({
        status: 'semua',
        category: 'semua',
        visibility: 'semua',
    });
}

const statusDialogOpen = ref(false);
const statusTarget = ref<PengurusComplaintRow | null>(null);

const statusForm = useForm<{
    status: string;
    response: string;
    photo: File | null;
}>({
    status: '',
    response: '',
    photo: null,
});

const statusErrors = computed(
    () => statusForm.errors as Record<string, string | undefined>,
);

const resolutionPhotos = computed<File[]>({
    get: () => (statusForm.photo ? [statusForm.photo] : []),
    set: (files) => {
        statusForm.photo = files[0] ?? null;
    },
});

function openStatusDialog(row: PengurusComplaintRow): void {
    if (!row.can.update_status || row.allowed_next_statuses.length === 0) {
        return;
    }

    statusTarget.value = row;
    statusForm.clearErrors();
    statusForm.reset();
    statusForm.status = '';
    statusForm.response = '';
    statusForm.photo = null;
    statusDialogOpen.value = true;
}

function handleStatusDialogOpenChange(nextOpen: boolean): void {
    if (statusForm.processing && !nextOpen) {
        return;
    }

    statusDialogOpen.value = nextOpen;

    if (!nextOpen) {
        statusTarget.value = null;
        statusForm.clearErrors();
    }
}

function submitStatusUpdate(): void {
    if (!statusTarget.value || statusForm.processing) {
        return;
    }

    const complaintPublicId = statusTarget.value.public_id;

    statusForm
        .transform((data) => {
            const payload: Record<string, unknown> = {
                status: data.status,
                response: data.response,
            };

            if (data.photo !== null) {
                payload.photo = data.photo;
            }

            return payload;
        })
        .post(updateComplaintStatus(complaintPublicId).url, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                statusDialogOpen.value = false;
                statusTarget.value = null;
                statusForm.reset();
                statusForm.photo = null;
            },
            onError: (errors) => {
                void nextTick(() => focusFirstError(errors));
            },
        });
}

const visibilityTarget = ref<PengurusComplaintRow | null>(null);
const visibilityProcessing = ref(false);
const visibilityError = ref<string | null>(null);

const visibilityDialogOpen = computed(() => visibilityTarget.value !== null);

const visibilityDialogTitle = computed(() => {
    if (!visibilityTarget.value) {
        return '';
    }

    return visibilityTarget.value.is_public
        ? 'Kembalikan Pengaduan ke Privat?'
        : 'Tandai Pengaduan sebagai Publik?';
});

const visibilityDialogDescription = computed(() => {
    if (!visibilityTarget.value) {
        return '';
    }

    if (visibilityTarget.value.is_public) {
        return `Pengaduan "${visibilityTarget.value.title}" tidak lagi tampil pada tab Pengaduan Publik dan hanya dapat diakses oleh pelapor serta pengurus RT.`;
    }

    return `Pengaduan "${visibilityTarget.value.title}" akan dapat dilihat seluruh warga ${rtLabel.value} pada tab Pengaduan Publik tanpa identitas pelapor (nama, username, dan alamat KK pelapor tetap disembunyikan).`;
});

const visibilityConfirmLabel = computed(() => {
    if (!visibilityTarget.value) {
        return 'Konfirmasi';
    }

    return visibilityTarget.value.is_public
        ? 'Ya, Jadikan Privat'
        : 'Ya, Tandai Publik';
});

function openVisibilityDialog(row: PengurusComplaintRow): void {
    if (!row.can.toggle_public) {
        return;
    }

    visibilityError.value = null;
    visibilityTarget.value = row;
}

function handleVisibilityDialogOpenChange(nextOpen: boolean): void {
    if (visibilityProcessing.value && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        visibilityTarget.value = null;
    }
}

function confirmVisibilityToggle(): void {
    if (!visibilityTarget.value || visibilityProcessing.value) {
        return;
    }

    const target = visibilityTarget.value;
    visibilityError.value = null;

    router.post(
        togglePublicComplaint(target.public_id).url,
        { is_public: !target.is_public },
        {
            preserveScroll: true,
            onStart: () => {
                visibilityProcessing.value = true;
            },
            onSuccess: () => {
                visibilityTarget.value = null;
            },
            onError: (errors) => {
                visibilityTarget.value = null;
                visibilityError.value =
                    (errors as Record<string, string | undefined>).is_public ??
                    'Visibilitas pengaduan tidak dapat diperbarui saat ini.';
            },
            onFinish: () => {
                visibilityProcessing.value = false;
            },
        },
    );
}

const previewOpen = ref(false);
const previewItems = ref<PreviewPhotoItem[]>([]);
const previewIndex = ref(0);

const activePreviewPhoto = computed<PreviewPhotoItem | null>(
    () => previewItems.value[previewIndex.value] ?? null,
);

function detachPreviewKeydown(): void {
    if (typeof window !== 'undefined') {
        window.removeEventListener('keydown', handlePreviewKeydown);
    }
}

function attachPreviewKeydown(): void {
    if (typeof window !== 'undefined') {
        window.removeEventListener('keydown', handlePreviewKeydown);
        window.addEventListener('keydown', handlePreviewKeydown);
    }
}

function openPreview(items: PreviewPhotoItem[], initialIndex: number): void {
    if (items.length === 0) {
        return;
    }

    previewItems.value = items;
    previewIndex.value = Math.min(Math.max(0, initialIndex), items.length - 1);
    previewOpen.value = true;
    attachPreviewKeydown();
}

function closePreview(): void {
    previewOpen.value = false;
    detachPreviewKeydown();
}

function handlePreviewOpenChange(nextOpen: boolean): void {
    if (!nextOpen) {
        closePreview();

        return;
    }

    previewOpen.value = true;
    attachPreviewKeydown();
}

function showPreviousPhoto(): void {
    if (previewItems.value.length <= 1) {
        return;
    }

    previewIndex.value =
        (previewIndex.value - 1 + previewItems.value.length) %
        previewItems.value.length;
}

function showNextPhoto(): void {
    if (previewItems.value.length <= 1) {
        return;
    }

    previewIndex.value = (previewIndex.value + 1) % previewItems.value.length;
}

function handlePreviewKeydown(event: KeyboardEvent): void {
    if (!previewOpen.value) {
        return;
    }

    if (event.key === 'ArrowLeft') {
        event.preventDefault();
        showPreviousPhoto();

        return;
    }

    if (event.key === 'ArrowRight') {
        event.preventDefault();
        showNextPhoto();

        return;
    }

    if (event.key === 'Escape') {
        event.preventDefault();
        closePreview();
    }
}

function openPhotoGallery(photos: ComplaintPhotoItem[], index: number): void {
    const items = photos.map((photo, idx) => ({
        url: photo.url,
        alt: photo.original_name || `Foto pengaduan ${idx + 1}`,
        caption: `Foto laporan ${idx + 1} - ${photo.original_name || 'Lampiran'}`,
        width: photo.width,
        height: photo.height,
    }));

    openPreview(items, index);
}

function openSingleResolutionPhoto(update: PengurusComplaintUpdateItem): void {
    if (!update.photo) {
        return;
    }

    openPreview(
        [
            {
                url: update.photo.url,
                alt:
                    update.photo.original_name ||
                    `Foto penyelesaian oleh ${update.actor_name}`,
                caption: `Foto penyelesaian oleh ${update.actor_name} (${update.actor_label})`,
                width: update.photo.width,
                height: update.photo.height,
            },
        ],
        0,
    );
}

onBeforeUnmount(() => {
    detachPreviewKeydown();
});
</script>

<template>
    <Head title="Pengaduan Masuk" />

    <DefinePhotoThumbnails v-slot="{ photos, grid }">
        <div
            v-if="photos.length > 0"
            :class="
                grid
                    ? 'grid grid-cols-3 gap-2'
                    : 'flex flex-wrap items-center gap-2'
            "
        >
            <button
                v-for="(photo, index) in photos"
                :key="photo.public_id"
                type="button"
                :aria-label="`Perbesar foto pengaduan ${index + 1}`"
                class="group overflow-hidden rounded-lg border border-slate-200 bg-slate-100 transition-colors hover:border-[#047857] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                :class="
                    grid ? 'aspect-[4/3] w-full' : 'aspect-[4/3] w-16 shrink-0'
                "
                @click="openPhotoGallery(photos, index)"
            >
                <img
                    :src="photo.url"
                    :alt="photo.original_name || `Foto pengaduan ${index + 1}`"
                    :width="photo.width ?? undefined"
                    :height="photo.height ?? undefined"
                    loading="lazy"
                    class="h-full w-full object-cover transition-transform duration-200 group-hover:scale-[1.03]"
                />
            </button>
        </div>
    </DefinePhotoThumbnails>

    <DefineUpdateHistory v-slot="{ updates }">
        <p v-if="updates.length === 0" class="text-xs text-slate-500">
            Belum ada tanggapan pengurus.
        </p>

        <ol v-else class="space-y-2.5 border-l-2 border-slate-200 pl-3">
            <li
                v-for="update in updates"
                :key="update.public_id"
                class="space-y-1.5"
            >
                <div class="flex flex-wrap items-center gap-1.5">
                    <StatusBadge
                        module="pengaduan"
                        :status="update.from_status"
                    />
                    <ArrowRight
                        class="size-3 shrink-0 text-slate-400"
                        aria-hidden="true"
                    />
                    <span class="sr-only">menjadi</span>
                    <StatusBadge
                        module="pengaduan"
                        :status="update.to_status"
                    />
                </div>

                <p class="text-[11px] text-slate-600">
                    <span class="font-semibold text-slate-800">
                        {{ update.actor_name }}
                    </span>
                    <span> ({{ update.actor_label }})</span>
                    <span> - </span>
                    <DateLabel :value="update.created_at" show-time />
                </p>

                <p
                    class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2 text-xs leading-relaxed break-words whitespace-pre-line text-slate-700"
                >
                    {{ update.response }}
                </p>

                <button
                    v-if="update.photo"
                    type="button"
                    :aria-label="`Perbesar foto penyelesaian oleh ${update.actor_name}`"
                    class="group inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white p-1.5 text-left transition-colors hover:border-[#047857] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                    @click="openSingleResolutionPhoto(update)"
                >
                    <span
                        class="block aspect-[4/3] w-16 shrink-0 overflow-hidden rounded-md bg-slate-100"
                    >
                        <img
                            :src="update.photo.url"
                            :alt="
                                update.photo.original_name ||
                                `Foto penyelesaian oleh ${update.actor_name}`
                            "
                            :width="update.photo.width ?? undefined"
                            :height="update.photo.height ?? undefined"
                            loading="lazy"
                            class="h-full w-full object-cover"
                        />
                    </span>
                    <span
                        class="inline-flex items-center gap-1 pr-1 text-xs font-medium text-[#047857] group-hover:underline"
                    >
                        <Eye class="size-3.5 shrink-0" aria-hidden="true" />
                        <span>Foto hasil</span>
                    </span>
                </button>
            </li>
        </ol>
    </DefineUpdateHistory>

    <DefineRowActions v-slot="{ row }">
        <div class="flex flex-col items-stretch gap-2">
            <Button
                v-if="
                    row.can.update_status &&
                    row.allowed_next_statuses.length > 0
                "
                type="button"
                class="min-h-11 w-full gap-1.5 rounded-xl bg-[#047857] px-3.5 text-xs font-medium text-white hover:bg-[#065F46] sm:text-sm"
                @click="openStatusDialog(row)"
            >
                <MessageSquarePlus class="size-4 shrink-0" aria-hidden="true" />
                <span>Ubah Status &amp; Tanggapi</span>
            </Button>

            <Button
                v-if="row.can.toggle_public"
                type="button"
                variant="outline"
                class="min-h-11 w-full gap-1.5 rounded-xl border-slate-200 bg-white px-3.5 text-xs font-medium text-slate-700 hover:bg-slate-50 hover:text-slate-900 sm:text-sm"
                @click="openVisibilityDialog(row)"
            >
                <Lock
                    v-if="row.is_public"
                    class="size-4 shrink-0 text-slate-500"
                    aria-hidden="true"
                />
                <Globe
                    v-else
                    class="size-4 shrink-0 text-[#047857]"
                    aria-hidden="true"
                />
                <span>
                    {{ row.is_public ? 'Jadikan Privat' : 'Tandai Publik' }}
                </span>
            </Button>

            <Link
                :href="showPengaduan(row.public_id).url"
                class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-medium text-slate-700 transition-colors hover:border-[#047857] hover:bg-emerald-50/40 hover:text-[#047857] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none sm:text-sm"
            >
                <Eye class="size-4 shrink-0" aria-hidden="true" />
                <span>Lihat Detail</span>
            </Link>
        </div>
    </DefineRowActions>

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header class="min-w-0 space-y-1">
            <h1
                class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
            >
                Pengaduan Masuk
            </h1>
            <p class="text-sm text-slate-600">
                Tindak lanjuti pengaduan warga {{ rtLabel }}, catat tanggapan
                resmi, dan kelola visibilitas pengaduan publik.
            </p>
        </header>

        <div
            v-if="visibilityError"
            role="alert"
            class="flex items-start gap-2.5 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-900"
        >
            <AlertCircle
                class="mt-0.5 size-4 shrink-0 text-red-700"
                aria-hidden="true"
            />
            <p>{{ visibilityError }}</p>
        </div>

        <DataTable
            :items="props.complaints"
            :columns="COLUMNS"
            row-key="public_id"
            :empty-title="emptyTitle"
            :empty-description="emptyDescription"
        >
            <template #toolbar>
                <div
                    class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:flex-wrap sm:items-end sm:justify-between"
                >
                    <div
                        class="grid w-full grid-cols-1 gap-3 sm:flex sm:flex-1 sm:flex-wrap sm:items-end"
                    >
                        <div class="grid w-full gap-1.5 sm:w-48">
                            <Label
                                for="pengurus-pengaduan-status-filter"
                                class="text-sm font-medium text-slate-900"
                            >
                                Status
                            </Label>
                            <Select
                                :model-value="filterState.status"
                                :disabled="filtering"
                                @update:model-value="handleStatusFilterChange"
                            >
                                <SelectTrigger
                                    id="pengurus-pengaduan-status-filter"
                                    class="min-h-11 w-full rounded-xl bg-white"
                                >
                                    <SelectValue placeholder="Semua status" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="semua">
                                        Semua status
                                    </SelectItem>
                                    <SelectItem
                                        v-for="status in props.statuses"
                                        :key="status"
                                        :value="status"
                                    >
                                        {{ statusLabel(status) }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="grid w-full gap-1.5 sm:w-48">
                            <Label
                                for="pengurus-pengaduan-category-filter"
                                class="text-sm font-medium text-slate-900"
                            >
                                Kategori
                            </Label>
                            <Select
                                :model-value="filterState.category"
                                :disabled="filtering"
                                @update:model-value="handleCategoryFilterChange"
                            >
                                <SelectTrigger
                                    id="pengurus-pengaduan-category-filter"
                                    class="min-h-11 w-full rounded-xl bg-white"
                                >
                                    <SelectValue placeholder="Semua kategori" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="semua">
                                        Semua kategori
                                    </SelectItem>
                                    <SelectItem
                                        v-for="category in props.categories"
                                        :key="category"
                                        :value="category"
                                    >
                                        {{ categoryLabel(category) }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="grid w-full gap-1.5 sm:w-48">
                            <Label
                                for="pengurus-pengaduan-visibility-filter"
                                class="text-sm font-medium text-slate-900"
                            >
                                Visibilitas
                            </Label>
                            <Select
                                :model-value="filterState.visibility"
                                :disabled="filtering"
                                @update:model-value="
                                    handleVisibilityFilterChange
                                "
                            >
                                <SelectTrigger
                                    id="pengurus-pengaduan-visibility-filter"
                                    class="min-h-11 w-full rounded-xl bg-white"
                                >
                                    <SelectValue
                                        placeholder="Semua visibilitas"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in VISIBILITY_OPTIONS"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <Spinner
                            v-if="filtering"
                            class="size-4 shrink-0 text-[#047857]"
                        />
                        <Button
                            v-if="hasActiveFilters"
                            type="button"
                            variant="outline"
                            :disabled="filtering"
                            class="min-h-11 w-full gap-1.5 rounded-xl border-slate-200 sm:w-auto"
                            @click="resetFilters"
                        >
                            <RotateCcw class="size-4" aria-hidden="true" />
                            <span>Tampilkan Semua</span>
                        </Button>
                    </div>
                </div>
            </template>

            <template #empty-action>
                <Button
                    v-if="hasActiveFilters"
                    type="button"
                    variant="outline"
                    class="min-h-11 rounded-xl border-slate-200 bg-white"
                    @click="resetFilters"
                >
                    Tampilkan Semua
                </Button>
            </template>

            <template #cell-complaint="{ row }">
                <div class="min-w-0 space-y-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span
                            class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700"
                        >
                            {{ categoryLabel(row.category) }}
                        </span>
                        <span
                            class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                            :class="
                                row.is_public
                                    ? 'border-emerald-200 bg-[#ECFDF5] text-[#047857]'
                                    : 'border-slate-200 bg-slate-100 text-slate-700'
                            "
                        >
                            {{ row.is_public ? 'Publik' : 'Privat' }}
                        </span>
                        <DateLabel
                            :value="row.created_at"
                            show-time
                            class="text-xs text-slate-500"
                        />
                    </div>

                    <p class="font-semibold break-words text-slate-900">
                        {{ row.title }}
                    </p>

                    <p class="flex items-start gap-1.5 text-xs text-slate-600">
                        <MapPin
                            class="mt-0.5 size-3.5 shrink-0 text-slate-500"
                            aria-hidden="true"
                        />
                        <span class="min-w-0 break-words">{{
                            row.location
                        }}</span>
                    </p>

                    <p
                        class="text-xs leading-relaxed break-words whitespace-pre-line text-slate-700"
                    >
                        {{ row.description }}
                    </p>

                    <ReusePhotoThumbnails :photos="row.photos" />
                </div>
            </template>

            <template #cell-reporter="{ row }">
                <div class="min-w-0 space-y-1.5">
                    <p
                        class="flex items-start gap-1.5 text-sm font-semibold text-slate-900"
                    >
                        <User
                            class="mt-0.5 size-4 shrink-0 text-slate-500"
                            aria-hidden="true"
                        />
                        <span class="min-w-0 break-words">
                            {{ row.reporter.display_name }}
                        </span>
                    </p>

                    <p
                        class="text-xs leading-relaxed break-words text-slate-600"
                    >
                        {{ row.reporter.household_address }}
                    </p>

                    <Link
                        :href="
                            showHousehold(row.reporter.household_public_id).url
                        "
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-xs font-medium text-[#047857] transition-colors hover:border-[#047857] hover:bg-emerald-50/40 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                    >
                        <span>Lihat Profil KK</span>
                        <ExternalLink class="size-3.5" aria-hidden="true" />
                    </Link>
                </div>
            </template>

            <template #cell-updates="{ row }">
                <div class="min-w-0 space-y-2.5">
                    <StatusBadge module="pengaduan" :status="row.status" />
                    <ReuseUpdateHistory :updates="row.updates" />
                </div>
            </template>

            <template #cell-actions="{ row }">
                <ReuseRowActions :row="row" />
            </template>

            <template #mobile-card="{ row }">
                <div class="min-w-0 space-y-3.5">
                    <div class="flex items-start justify-between gap-2">
                        <div
                            class="flex min-w-0 flex-wrap items-center gap-1.5"
                        >
                            <span
                                class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700"
                            >
                                {{ categoryLabel(row.category) }}
                            </span>
                            <span
                                class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                                :class="
                                    row.is_public
                                        ? 'border-emerald-200 bg-[#ECFDF5] text-[#047857]'
                                        : 'border-slate-200 bg-slate-100 text-slate-700'
                                "
                            >
                                {{ row.is_public ? 'Publik' : 'Privat' }}
                            </span>
                        </div>

                        <StatusBadge module="pengaduan" :status="row.status" />
                    </div>

                    <div class="min-w-0 space-y-1.5">
                        <h2
                            class="text-base font-semibold break-words text-slate-900"
                        >
                            {{ row.title }}
                        </h2>
                        <p
                            class="flex items-start gap-1.5 text-xs text-slate-600"
                        >
                            <MapPin
                                class="mt-0.5 size-3.5 shrink-0 text-slate-500"
                                aria-hidden="true"
                            />
                            <span class="min-w-0 break-words">{{
                                row.location
                            }}</span>
                        </p>
                        <p class="text-xs text-slate-500">
                            Dilaporkan
                            <DateLabel :value="row.created_at" show-time />
                        </p>
                        <p
                            class="pt-1 text-sm leading-relaxed break-words whitespace-pre-line text-slate-700"
                        >
                            {{ row.description }}
                        </p>
                    </div>

                    <ReusePhotoThumbnails :photos="row.photos" :grid="true" />

                    <div
                        class="space-y-2 rounded-xl border border-slate-200 bg-slate-50 p-3"
                    >
                        <p
                            class="flex items-start gap-1.5 text-xs font-semibold text-slate-900"
                        >
                            <User
                                class="mt-0.5 size-3.5 shrink-0 text-slate-500"
                                aria-hidden="true"
                            />
                            <span class="min-w-0 break-words">
                                Pelapor: {{ row.reporter.display_name }}
                            </span>
                        </p>
                        <p
                            class="text-xs leading-relaxed break-words text-slate-600"
                        >
                            {{ row.reporter.household_address }}
                        </p>
                        <Link
                            :href="
                                showHousehold(row.reporter.household_public_id)
                                    .url
                            "
                            class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-xs font-medium text-[#047857] transition-colors hover:border-[#047857] hover:bg-emerald-50/40 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                        >
                            <span>Lihat Profil KK</span>
                            <ExternalLink class="size-3.5" aria-hidden="true" />
                        </Link>
                    </div>

                    <div class="space-y-2 border-t border-slate-100 pt-3">
                        <p class="text-xs font-semibold text-slate-900">
                            Riwayat Tanggapan
                        </p>
                        <ReuseUpdateHistory :updates="row.updates" />
                    </div>

                    <div class="border-t border-slate-100 pt-3">
                        <ReuseRowActions :row="row" />
                    </div>
                </div>
            </template>
        </DataTable>

        <Dialog
            :open="statusDialogOpen"
            @update:open="handleStatusDialogOpenChange"
        >
            <DialogContent
                class="max-h-[90dvh] overflow-y-auto p-5 sm:max-w-xl sm:p-6"
            >
                <DialogHeader>
                    <DialogTitle class="text-slate-900">
                        Ubah Status &amp; Tanggapi Pengaduan
                    </DialogTitle>
                    <DialogDescription
                        v-if="statusTarget"
                        class="text-slate-600"
                    >
                        {{ statusTarget.title }}
                    </DialogDescription>
                </DialogHeader>

                <div
                    v-if="statusTarget"
                    class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs"
                >
                    <span class="font-medium text-slate-600">
                        Status saat ini:
                    </span>
                    <StatusBadge
                        module="pengaduan"
                        :status="statusTarget.status"
                    />
                    <span class="text-slate-600">
                        - Pelapor: {{ statusTarget.reporter.display_name }}
                    </span>
                </div>

                <form
                    v-if="statusTarget"
                    class="space-y-4"
                    @submit.prevent="submitStatusUpdate"
                >
                    <FormField
                        id="status"
                        label="Status Baru"
                        :error="statusErrors.status"
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Select
                                v-model="statusForm.status"
                                :disabled="statusForm.processing"
                            >
                                <SelectTrigger
                                    :id="id"
                                    class="min-h-11 w-full rounded-xl bg-white"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                >
                                    <SelectValue
                                        placeholder="Pilih status tindak lanjut"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="nextStatus in statusTarget.allowed_next_statuses"
                                        :key="nextStatus"
                                        :value="nextStatus"
                                    >
                                        {{ statusLabel(nextStatus) }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </template>
                    </FormField>

                    <FormField
                        id="response"
                        label="Tanggapan Pengurus"
                        :error="statusErrors.response"
                        hint="Wajib diisi minimal 3 karakter. Ditampilkan kepada pelapor dan pada pengaduan publik."
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Textarea
                                :id="id"
                                v-model="statusForm.response"
                                name="response"
                                rows="4"
                                minlength="3"
                                maxlength="5000"
                                placeholder="Tuliskan langkah penanganan atau alasan keputusan pengurus..."
                                class="rounded-xl"
                                :disabled="statusForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                                required
                            />
                        </template>
                    </FormField>

                    <div class="grid gap-1.5" data-field="photo">
                        <Label
                            for="status-resolution-photo"
                            class="text-sm font-medium text-slate-900"
                        >
                            Foto Penyelesaian (Opsional)
                        </Label>

                        <FileUpload
                            id="status-resolution-photo"
                            v-model="resolutionPhotos"
                            :rules="props.upload_rules"
                            :accept-capture="true"
                            :progress="statusForm.progress?.percentage ?? null"
                            :disabled="statusForm.processing"
                            :error="statusErrors.photo"
                        />
                    </div>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="secondary"
                            class="min-h-11 rounded-xl"
                            :disabled="statusForm.processing"
                            @click="handleStatusDialogOpenChange(false)"
                        >
                            Batal
                        </Button>

                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] px-5 text-white hover:bg-[#065F46]"
                            :disabled="statusForm.processing"
                        >
                            <Spinner v-if="statusForm.processing" />
                            <span>Simpan Tanggapan</span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDialog
            :open="visibilityDialogOpen"
            :title="visibilityDialogTitle"
            :description="visibilityDialogDescription"
            :confirm-label="visibilityConfirmLabel"
            :processing="visibilityProcessing"
            @update:open="handleVisibilityDialogOpenChange"
            @confirm="confirmVisibilityToggle"
        />

        <Dialog :open="previewOpen" @update:open="handlePreviewOpenChange">
            <DialogContent
                class="max-h-[92dvh] overflow-y-auto p-4 sm:max-w-3xl sm:p-6"
            >
                <DialogHeader class="pr-8">
                    <DialogTitle class="text-slate-900">
                        Pratinjau Foto
                    </DialogTitle>
                    <DialogDescription
                        v-if="activePreviewPhoto"
                        class="text-slate-600"
                    >
                        {{ activePreviewPhoto.caption }} ({{
                            previewIndex + 1
                        }}
                        dari {{ previewItems.length }})
                    </DialogDescription>
                </DialogHeader>

                <div
                    v-if="activePreviewPhoto"
                    class="aspect-[4/3] w-full overflow-hidden rounded-xl border border-slate-200 bg-slate-100"
                >
                    <img
                        :src="activePreviewPhoto.url"
                        :alt="activePreviewPhoto.alt"
                        :width="activePreviewPhoto.width ?? undefined"
                        :height="activePreviewPhoto.height ?? undefined"
                        loading="lazy"
                        class="h-full w-full object-contain"
                    />
                </div>

                <DialogFooter
                    class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div
                        v-if="previewItems.length > 1"
                        class="flex items-center gap-2"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200 sm:flex-none"
                            @click="showPreviousPhoto"
                        >
                            <ChevronLeft class="size-4" aria-hidden="true" />
                            <span>Sebelumnya</span>
                        </Button>

                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200 sm:flex-none"
                            @click="showNextPhoto"
                        >
                            <span>Berikutnya</span>
                            <ChevronRight class="size-4" aria-hidden="true" />
                        </Button>
                    </div>

                    <Button
                        type="button"
                        variant="secondary"
                        class="min-h-11 w-full rounded-xl sm:ml-auto sm:w-auto"
                        @click="closePreview"
                    >
                        Tutup
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
