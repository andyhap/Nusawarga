<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    CalendarClock,
    ExternalLink,
    Megaphone,
    Pencil,
    PhoneCall,
    Pin,
    Plus,
    RotateCcw,
    Search,
    Trash2,
} from '@lucide/vue';
import { computed, nextTick, reactive, ref, watch } from 'vue';
import {
    ConfirmDialog,
    DataTable,
    DateLabel,
    FileUpload,
    FormField,
    RichTextEditor,
} from '@/components/shared';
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
import { Switch } from '@/components/ui/switch';
import { focusFirstError } from '@/lib/form';
import { show as showAnnouncement } from '@/routes/pengumuman';
import { index as indexKegiatan } from '@/routes/pengurus/kegiatan';
import { index as indexKontakDarurat } from '@/routes/pengurus/kontak-darurat';
import {
    destroy as destroyPengumuman,
    index as indexPengumuman,
    store as storePengumuman,
    update as updatePengumuman,
} from '@/routes/pengurus/pengumuman';
import type {
    AnnouncementStatus,
    PengurusAnnouncementRow,
    PengurusInformasiPengumumanProps,
} from '@/types/pages/Informasi';
import type { DataTableColumn, ExistingUploadFile } from '@/types/shared';
import { useRtLabel } from '@/lib/rtLabel';

const rtLabel = useRtLabel();

const props = defineProps<PengurusInformasiPengumumanProps>();

const STATUS_BADGE_MAP: Record<
    AnnouncementStatus,
    { label: string; className: string }
> = {
    aktif: {
        label: 'Aktif',
        className: 'border-emerald-200 bg-[#ECFDF5] text-[#047857]',
    },
    terjadwal: {
        label: 'Terjadwal',
        className: 'border-blue-200 bg-blue-50 text-blue-700',
    },
    kedaluwarsa: {
        label: 'Kedaluwarsa',
        className: 'border-slate-200 bg-slate-100 text-slate-700',
    },
};

const witaDateTimePartsFormatter = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Makassar',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
});

function toWitaDateTimeLocal(isoValue: string | null | undefined): string {
    if (!isoValue) {
        return '';
    }

    const parsed = new Date(isoValue);

    if (Number.isNaN(parsed.getTime())) {
        return '';
    }

    const parts = witaDateTimePartsFormatter.formatToParts(parsed);
    const getPart = (type: Intl.DateTimeFormatPartTypes): string =>
        parts.find((part) => part.type === type)?.value ?? '';

    const year = getPart('year');
    const month = getPart('month');
    const day = getPart('day');
    const rawHour = getPart('hour');
    const hour = rawHour === '24' ? '00' : rawHour;
    const minute = getPart('minute');

    if (!year || !month || !day || !hour || !minute) {
        return '';
    }

    return `${year}-${month}-${day}T${hour}:${minute}`;
}

function fromWitaDateTimeLocal(localValue: string): string {
    const trimmed = localValue.trim();

    if (trimmed === '') {
        return '';
    }

    if (/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/.test(trimmed)) {
        return `${trimmed}:00+08:00`;
    }

    if (/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}$/.test(trimmed)) {
        return `${trimmed}+08:00`;
    }

    return trimmed;
}

function statusMeta(status: AnnouncementStatus): {
    label: string;
    className: string;
} {
    return (
        STATUS_BADGE_MAP[status] ?? {
            label: status,
            className: 'border-slate-200 bg-slate-100 text-slate-700',
        }
    );
}

const columns: DataTableColumn[] = [
    {
        key: 'announcement',
        label: 'Pengumuman',
        class: 'align-top whitespace-normal',
    },
    {
        key: 'status',
        label: 'Status',
        class: 'align-top whitespace-nowrap',
    },
    {
        key: 'schedule',
        label: 'Jadwal Tayang',
        class: 'align-top whitespace-normal',
    },
    {
        key: 'created_by_name',
        label: 'Dibuat Oleh',
        class: 'align-top whitespace-normal',
    },
    {
        key: 'actions',
        label: 'Aksi',
        align: 'right',
        class: 'align-top whitespace-normal',
    },
];

const filterForm = reactive<{
    q: string;
    status: 'semua' | AnnouncementStatus;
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
        ? 'Pengumuman tidak ditemukan'
        : 'Belum ada pengumuman',
);

const emptyDescription = computed(() =>
    hasActiveFilters.value
        ? 'Ubah kata kunci pencarian atau pilih status lain untuk melihat pengumuman.'
        : 'Buat pengumuman pertama agar informasi penting tampil di beranda warga.',
);

function applyFilters(): void {
    const query: Record<string, string> = {};

    if (filterForm.q.trim() !== '') {
        query.q = filterForm.q.trim();
    }

    if (filterForm.status !== 'semua') {
        query.status = filterForm.status;
    }

    router.get(indexPengumuman().url, query, {
        preserveState: true,
        replace: true,
    });
}

function resetFilters(): void {
    filterForm.q = '';
    filterForm.status = 'semua';

    router.get(
        indexPengumuman().url,
        {},
        {
            preserveState: true,
            replace: true,
        },
    );
}

const formDialogOpen = ref(false);
const editingAnnouncement = ref<PengurusAnnouncementRow | null>(null);
const imageFiles = ref<File[]>([]);

const announcementForm = useForm<{
    title: string;
    body_html: string;
    image: File | null;
    remove_image: boolean;
    is_pinned: boolean;
    published_at: string;
    expires_at: string;
}>({
    title: '',
    body_html: '',
    image: null,
    remove_image: false,
    is_pinned: false,
    published_at: '',
    expires_at: '',
});

const isEditing = computed(() => editingAnnouncement.value !== null);

const existingImageFiles = computed<ExistingUploadFile[]>(() => {
    if (!editingAnnouncement.value?.image_url) {
        return [];
    }

    return [
        {
            id: 'current-image',
            name: 'Gambar pengumuman saat ini',
            url: editingAnnouncement.value.image_url,
        },
    ];
});

const removedImageIds = computed<string[]>({
    get: () => (announcementForm.remove_image ? ['current-image'] : []),
    set: (ids) => {
        announcementForm.remove_image = ids.includes('current-image');
    },
});

function handleRemoveImageToggle(checked: boolean | 'indeterminate'): void {
    const shouldRemove = checked === true;

    if (!shouldRemove && imageFiles.value.length > 0) {
        return;
    }

    announcementForm.remove_image = shouldRemove;
}

function openCreateDialog(): void {
    editingAnnouncement.value = null;
    announcementForm.clearErrors();
    announcementForm.reset();
    announcementForm.title = '';
    announcementForm.body_html = '';
    announcementForm.image = null;
    announcementForm.remove_image = false;
    announcementForm.is_pinned = false;
    announcementForm.published_at = '';
    announcementForm.expires_at = '';
    imageFiles.value = [];
    formDialogOpen.value = true;
}

function openEditDialog(row: PengurusAnnouncementRow): void {
    editingAnnouncement.value = row;
    announcementForm.clearErrors();
    announcementForm.title = row.title;
    announcementForm.body_html = row.body_html;
    announcementForm.image = null;
    announcementForm.remove_image = false;
    announcementForm.is_pinned = row.is_pinned;
    announcementForm.published_at = toWitaDateTimeLocal(row.published_at);
    announcementForm.expires_at = toWitaDateTimeLocal(row.expires_at);
    imageFiles.value = [];
    formDialogOpen.value = true;
}

function handleFormDialogOpenChange(nextOpen: boolean): void {
    if (announcementForm.processing && !nextOpen) {
        return;
    }

    formDialogOpen.value = nextOpen;

    if (!nextOpen) {
        announcementForm.clearErrors();
    }
}

function submitAnnouncement(): void {
    if (announcementForm.processing) {
        return;
    }

    const selectedImage = imageFiles.value[0] ?? null;

    if (editingAnnouncement.value) {
        const targetId = editingAnnouncement.value.public_id;

        announcementForm
            .transform((data) => {
                const payload: Record<string, unknown> = {
                    _method: 'put',
                    title: data.title,
                    body_html: data.body_html,
                    is_pinned: data.is_pinned,
                    published_at: fromWitaDateTimeLocal(data.published_at),
                    expires_at: fromWitaDateTimeLocal(data.expires_at),
                    remove_image: selectedImage ? false : data.remove_image,
                };

                if (selectedImage) {
                    payload.image = selectedImage;
                }

                return payload;
            })
            .post(updatePengumuman(targetId).url, {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    formDialogOpen.value = false;
                    editingAnnouncement.value = null;
                    imageFiles.value = [];
                    announcementForm.reset();
                },
                onError: (errors) => {
                    void nextTick(() => focusFirstError(errors));
                },
            });

        return;
    }

    announcementForm
        .transform((data) => {
            const payload: Record<string, unknown> = {
                title: data.title,
                body_html: data.body_html,
                is_pinned: data.is_pinned,
                published_at: fromWitaDateTimeLocal(data.published_at),
                expires_at: fromWitaDateTimeLocal(data.expires_at),
            };

            if (selectedImage) {
                payload.image = selectedImage;
            }

            return payload;
        })
        .post(storePengumuman().url, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                formDialogOpen.value = false;
                imageFiles.value = [];
                announcementForm.reset();
            },
            onError: (errors) => {
                void nextTick(() => focusFirstError(errors));
            },
        });
}

const deleteTarget = ref<PengurusAnnouncementRow | null>(null);
const deleteProcessing = ref(false);

const deleteDescription = computed(() => {
    if (!deleteTarget.value) {
        return '';
    }

    return `Pengumuman "${deleteTarget.value.title}" beserta gambar lampirannya akan dihapus permanen dan tidak lagi muncul di beranda warga.`;
});

function requestDelete(row: PengurusAnnouncementRow): void {
    if (!row.can.delete) {
        return;
    }

    deleteTarget.value = row;
}

function handleDeleteDialogOpenChange(nextOpen: boolean): void {
    if (deleteProcessing.value && !nextOpen) {
        return;
    }

    if (!nextOpen) {
        deleteTarget.value = null;
    }
}

function confirmDelete(): void {
    if (!deleteTarget.value || deleteProcessing.value) {
        return;
    }

    router.delete(destroyPengumuman(deleteTarget.value.public_id).url, {
        preserveScroll: true,
        onStart: () => {
            deleteProcessing.value = true;
        },
        onSuccess: () => {
            deleteTarget.value = null;
        },
        onFinish: () => {
            deleteProcessing.value = false;
        },
    });
}
</script>

<template>
    <Head title="Kelola Pengumuman" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="min-w-0 space-y-1">
                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                >
                    Kelola Pengumuman
                </h1>
                <p class="text-sm text-slate-600">
                    Buat, jadwalkan, sematkan, dan perbarui pengumuman resmi
                    untuk warga {{ rtLabel }}.
                </p>
            </div>

            <Button
                v-if="props.can.create"
                type="button"
                class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] sm:w-auto"
                @click="openCreateDialog"
            >
                <Plus class="size-4" aria-hidden="true" />
                <span>Buat Pengumuman</span>
            </Button>
        </header>

        <nav
            aria-label="Navigasi kelola informasi"
            class="flex flex-wrap gap-1.5 rounded-2xl border border-slate-200 bg-white p-1.5 sm:w-fit"
        >
            <Link
                :href="indexPengumuman().url"
                aria-current="page"
                class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-[#ECFDF5] px-4 text-sm font-semibold text-[#047857] transition-colors focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none sm:flex-initial"
            >
                <Megaphone class="size-4 shrink-0" aria-hidden="true" />
                <span>Pengumuman</span>
            </Link>
            <Link
                :href="indexKegiatan().url"
                class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl px-4 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-100 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none sm:flex-initial"
            >
                <CalendarClock class="size-4 shrink-0" aria-hidden="true" />
                <span>Kegiatan</span>
            </Link>
            <Link
                :href="indexKontakDarurat().url"
                class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl px-4 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-100 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none sm:flex-initial"
            >
                <PhoneCall class="size-4 shrink-0" aria-hidden="true" />
                <span>Kontak Darurat</span>
            </Link>
        </nav>

        <DataTable
            :items="props.announcements"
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
                                for="pengumuman-filter-q"
                                class="text-sm font-medium text-slate-900"
                            >
                                Cari Pengumuman
                            </Label>
                            <div class="relative">
                                <Search
                                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
                                    aria-hidden="true"
                                />
                                <Input
                                    id="pengumuman-filter-q"
                                    v-model="filterForm.q"
                                    type="search"
                                    placeholder="Ketik judul pengumuman"
                                    class="min-h-11 rounded-xl pl-9"
                                />
                            </div>
                        </div>

                        <div class="grid gap-1.5 lg:col-span-3">
                            <Label
                                for="pengumuman-filter-status"
                                class="text-sm font-medium text-slate-900"
                            >
                                Status Tayang
                            </Label>
                            <Select v-model="filterForm.status">
                                <SelectTrigger
                                    id="pengumuman-filter-status"
                                    class="min-h-11 w-full rounded-xl bg-white"
                                >
                                    <SelectValue placeholder="Pilih status" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="semua">
                                        Semua Status
                                    </SelectItem>
                                    <SelectItem value="aktif">
                                        Aktif
                                    </SelectItem>
                                    <SelectItem value="terjadwal">
                                        Terjadwal
                                    </SelectItem>
                                    <SelectItem value="kedaluwarsa">
                                        Kedaluwarsa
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
                                <RotateCcw class="size-4" aria-hidden="true" />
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
                    Buat Pengumuman
                </Button>
            </template>

            <template #cell-announcement="{ row }">
                <div class="flex items-start gap-3">
                    <img
                        v-if="row.image_url"
                        :src="row.image_url"
                        :alt="row.title"
                        width="64"
                        height="48"
                        loading="lazy"
                        class="h-12 w-16 shrink-0 rounded-lg border border-slate-200 object-cover"
                    />
                    <div class="min-w-0 space-y-1.5">
                        <p class="font-semibold break-words text-slate-900">
                            {{ row.title }}
                        </p>
                        <div
                            v-if="row.is_pinned"
                            class="flex flex-wrap items-center gap-1.5"
                        >
                            <span
                                class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-[#ECFDF5] px-2.5 py-0.5 text-xs font-medium text-[#047857]"
                            >
                                <Pin class="size-3" aria-hidden="true" />
                                <span>Disematkan</span>
                            </span>
                        </div>
                    </div>
                </div>
            </template>

            <template #cell-status="{ row }">
                <span
                    class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                    :class="statusMeta(row.status).className"
                >
                    {{ statusMeta(row.status).label }}
                </span>
            </template>

            <template #cell-schedule="{ row }">
                <div class="space-y-1 text-xs text-slate-600">
                    <p>
                        <span class="font-medium text-slate-700">Terbit: </span>
                        <DateLabel :value="row.published_at" show-time />
                    </p>
                    <p>
                        <span class="font-medium text-slate-700"
                            >Kedaluwarsa:
                        </span>
                        <DateLabel
                            v-if="row.expires_at"
                            :value="row.expires_at"
                            show-time
                        />
                        <span v-else>Tanpa batas waktu</span>
                    </p>
                </div>
            </template>

            <template #cell-created_by_name="{ row }">
                <span class="text-sm text-slate-700">
                    {{ row.created_by_name }}
                </span>
            </template>

            <template #cell-actions="{ row }">
                <div class="flex flex-wrap items-center justify-end gap-2">
                    <Link
                        :href="showAnnouncement(row.public_id).url"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                    >
                        <ExternalLink class="size-3.5" aria-hidden="true" />
                        <span>Pratinjau</span>
                    </Link>

                    <Button
                        v-if="row.can.update"
                        type="button"
                        variant="outline"
                        class="min-h-11 gap-1.5 rounded-xl border-slate-200 px-3 text-slate-700"
                        @click="openEditDialog(row)"
                    >
                        <Pencil class="size-3.5" aria-hidden="true" />
                        <span>Ubah</span>
                    </Button>

                    <Button
                        v-if="row.can.delete"
                        type="button"
                        variant="outline"
                        class="min-h-11 gap-1.5 rounded-xl border-red-200 bg-red-50/70 px-3 text-[#DC2626] hover:bg-red-100 hover:text-red-800"
                        @click="requestDelete(row)"
                    >
                        <Trash2 class="size-3.5" aria-hidden="true" />
                        <span>Hapus</span>
                    </Button>
                </div>
            </template>

            <template #mobile-card="{ row }">
                <div class="space-y-3">
                    <div class="flex items-start gap-3">
                        <img
                            v-if="row.image_url"
                            :src="row.image_url"
                            :alt="row.title"
                            width="80"
                            height="60"
                            loading="lazy"
                            class="h-15 w-20 shrink-0 rounded-xl border border-slate-200 object-cover"
                        />
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span
                                    class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                                    :class="statusMeta(row.status).className"
                                >
                                    {{ statusMeta(row.status).label }}
                                </span>
                                <span
                                    v-if="row.is_pinned"
                                    class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-[#ECFDF5] px-2.5 py-0.5 text-xs font-medium text-[#047857]"
                                >
                                    <Pin class="size-3" aria-hidden="true" />
                                    <span>Disematkan</span>
                                </span>
                            </div>
                            <p
                                class="text-sm font-semibold break-words text-slate-900"
                            >
                                {{ row.title }}
                            </p>
                        </div>
                    </div>

                    <dl
                        class="grid grid-cols-1 gap-2 border-t border-slate-100 pt-3 text-xs"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <dt class="shrink-0 text-slate-500">Terbit</dt>
                            <dd
                                class="text-right font-medium break-words text-slate-800"
                            >
                                <DateLabel
                                    :value="row.published_at"
                                    show-time
                                />
                            </dd>
                        </div>
                        <div class="flex items-start justify-between gap-2">
                            <dt class="shrink-0 text-slate-500">Kedaluwarsa</dt>
                            <dd
                                class="text-right font-medium break-words text-slate-800"
                            >
                                <DateLabel
                                    v-if="row.expires_at"
                                    :value="row.expires_at"
                                    show-time
                                />
                                <span v-else>Tanpa batas waktu</span>
                            </dd>
                        </div>
                        <div class="flex items-start justify-between gap-2">
                            <dt class="shrink-0 text-slate-500">Dibuat oleh</dt>
                            <dd
                                class="text-right font-medium break-words text-slate-800"
                            >
                                {{ row.created_by_name }}
                            </dd>
                        </div>
                    </dl>

                    <div
                        class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3"
                    >
                        <Link
                            :href="showAnnouncement(row.public_id).url"
                            class="inline-flex min-h-11 flex-1 items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                        >
                            <ExternalLink class="size-4" aria-hidden="true" />
                            <span>Pratinjau</span>
                        </Link>

                        <Button
                            v-if="row.can.update"
                            type="button"
                            variant="outline"
                            class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200 px-3 text-slate-700"
                            @click="openEditDialog(row)"
                        >
                            <Pencil class="size-4" aria-hidden="true" />
                            <span>Ubah</span>
                        </Button>

                        <Button
                            v-if="row.can.delete"
                            type="button"
                            variant="outline"
                            class="min-h-11 flex-1 gap-1.5 rounded-xl border-red-200 bg-red-50/70 px-3 text-[#DC2626] hover:bg-red-100 hover:text-red-800"
                            @click="requestDelete(row)"
                        >
                            <Trash2 class="size-4" aria-hidden="true" />
                            <span>Hapus</span>
                        </Button>
                    </div>
                </div>
            </template>
        </DataTable>

        <Dialog
            :open="formDialogOpen"
            @update:open="handleFormDialogOpenChange"
        >
            <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-2xl">
                <form class="grid gap-4" @submit.prevent="submitAnnouncement">
                    <DialogHeader class="pr-10 text-left">
                        <DialogTitle class="text-slate-900">
                            {{
                                isEditing
                                    ? 'Ubah Pengumuman'
                                    : 'Buat Pengumuman Baru'
                            }}
                        </DialogTitle>
                        <DialogDescription class="text-slate-600">
                            {{
                                isEditing
                                    ? 'Perbarui isi, gambar, jadwal tayang, atau status sematan pengumuman.'
                                    : 'Pengumuman aktif akan langsung tampil di beranda warga sesuai jadwal terbit.'
                            }}
                        </DialogDescription>
                    </DialogHeader>

                    <FormField
                        id="title"
                        label="Judul Pengumuman"
                        :error="announcementForm.errors.title"
                        hint="Maksimal 200 karakter."
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                v-model="announcementForm.title"
                                name="title"
                                type="text"
                                maxlength="200"
                                placeholder="Contoh: Jadwal Kerja Bakti Minggu Ini"
                                :disabled="announcementForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <FormField
                        id="body_html"
                        label="Isi Pengumuman"
                        :error="announcementForm.errors.body_html"
                        hint="Gunakan subjudul, daftar, atau tabel sederhana agar mudah dibaca di layar HP."
                        required
                    >
                        <template #default="{ id }">
                            <RichTextEditor
                                :id="id"
                                :key="
                                    editingAnnouncement?.public_id ?? 'create'
                                "
                                v-model="announcementForm.body_html"
                                :disabled="announcementForm.processing"
                                min-height-class="min-h-52"
                            />
                        </template>
                    </FormField>

                    <div class="grid gap-2" data-field="image">
                        <Label
                            for="announcement-image"
                            class="text-sm font-medium text-slate-900"
                        >
                            Gambar Pengumuman (Opsional)
                        </Label>

                        <div
                            v-if="isEditing && editingAnnouncement?.image_url"
                            class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3 sm:flex-row sm:items-center"
                        >
                            <img
                                :src="editingAnnouncement.image_url"
                                :alt="editingAnnouncement.title"
                                width="128"
                                height="80"
                                loading="lazy"
                                class="h-20 w-32 shrink-0 rounded-lg border border-slate-200 object-cover"
                            />

                            <div class="min-w-0 flex-1 space-y-2">
                                <p class="text-xs text-slate-700">
                                    <template v-if="imageFiles.length > 0">
                                        Gambar baru dipilih untuk menggantikan
                                        gambar lama.
                                    </template>
                                    <template
                                        v-else-if="
                                            announcementForm.remove_image
                                        "
                                    >
                                        Gambar lama ditandai untuk dihapus saat
                                        perubahan disimpan.
                                    </template>
                                    <template v-else>
                                        Gambar lama masih terpasang pada
                                        pengumuman ini.
                                    </template>
                                </p>

                                <label
                                    for="announcement-remove-image"
                                    class="inline-flex min-h-11 cursor-pointer items-center gap-2.5 text-sm font-medium text-slate-800"
                                >
                                    <Checkbox
                                        id="announcement-remove-image"
                                        :model-value="
                                            announcementForm.remove_image
                                        "
                                        :disabled="
                                            announcementForm.processing ||
                                            imageFiles.length > 0
                                        "
                                        @update:model-value="
                                            handleRemoveImageToggle
                                        "
                                    />
                                    <span>Hapus gambar lama</span>
                                </label>
                            </div>
                        </div>

                        <FileUpload
                            id="announcement-image"
                            v-model="imageFiles"
                            v-model:removed-existing-ids="removedImageIds"
                            :rules="props.upload_rules"
                            :existing-files="existingImageFiles"
                            :progress="
                                announcementForm.progress?.percentage ?? null
                            "
                            :disabled="announcementForm.processing"
                            :error="announcementForm.errors.image"
                            :accept-capture="true"
                        />
                    </div>

                    <div
                        class="flex items-center justify-between gap-4 rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3"
                    >
                        <div class="min-w-0 space-y-0.5">
                            <Label
                                for="is_pinned"
                                class="text-sm font-medium text-slate-900"
                            >
                                Sematkan di atas Beranda
                            </Label>
                            <p class="text-xs text-slate-600">
                                Pengumuman tersemat tampil di urutan teratas
                                selama masih aktif.
                            </p>
                        </div>

                        <Switch
                            id="is_pinned"
                            v-model="announcementForm.is_pinned"
                            :disabled="announcementForm.processing"
                        />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="published_at"
                            label="Waktu Terbit (WITA)"
                            :error="announcementForm.errors.published_at"
                            hint="Kosongkan untuk terbit langsung saat disimpan."
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model="announcementForm.published_at"
                                    name="published_at"
                                    type="datetime-local"
                                    :disabled="announcementForm.processing"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>

                        <FormField
                            id="expires_at"
                            label="Waktu Kedaluwarsa (WITA)"
                            :error="announcementForm.errors.expires_at"
                            hint="Opsional. Kosongkan jika berlaku tanpa batas waktu."
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model="announcementForm.expires_at"
                                    name="expires_at"
                                    type="datetime-local"
                                    :disabled="announcementForm.processing"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>
                    </div>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="secondary"
                            class="min-h-11 rounded-xl"
                            :disabled="announcementForm.processing"
                            @click="handleFormDialogOpenChange(false)"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="announcementForm.processing"
                        >
                            <Spinner v-if="announcementForm.processing" />
                            <span>
                                {{
                                    isEditing
                                        ? 'Simpan Perubahan'
                                        : 'Terbitkan Pengumuman'
                                }}
                            </span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDialog
            :open="deleteTarget !== null"
            title="Hapus Pengumuman?"
            :description="deleteDescription"
            confirm-label="Hapus Pengumuman"
            cancel-label="Batal"
            variant="destructive"
            :processing="deleteProcessing"
            @update:open="handleDeleteDialogOpenChange"
            @confirm="confirmDelete"
        />
    </div>
</template>
