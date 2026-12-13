<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    CalendarClock,
    Camera,
    MapPin,
    Megaphone,
    Pencil,
    PhoneCall,
    Plus,
    Trash2,
    Users,
} from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import {
    ConfirmDialog,
    DataTable,
    DateLabel,
    FormField,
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
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { focusFirstError } from '@/lib/form';
import { show as showPublicEvent } from '@/routes/kegiatan';
import {
    destroy as destroyKegiatan,
    index as indexKegiatan,
    recap as recapKegiatan,
    store as storeKegiatan,
    update as updateKegiatan,
} from '@/routes/pengurus/kegiatan';
import { index as indexKontakDarurat } from '@/routes/pengurus/kontak-darurat';
import { index as indexPengumuman } from '@/routes/pengurus/pengumuman';
import type {
    PengurusEventRow,
    PengurusInformasiKegiatanProps,
} from '@/types/pages/Informasi';
import type { DataTableColumn } from '@/types/shared';
import { useRtLabel } from '@/lib/rtLabel';

const rtLabel = useRtLabel();

type EventScope = 'semua' | 'mendatang' | 'selesai';

const props = defineProps<PengurusInformasiKegiatanProps>();

const SCOPE_OPTIONS: readonly { value: EventScope; label: string }[] = [
    { value: 'semua', label: 'Semua Kegiatan' },
    { value: 'mendatang', label: 'Mendatang' },
    { value: 'selesai', label: 'Selesai' },
];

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

function eventStatusMeta(row: PengurusEventRow): {
    label: string;
    className: string;
} {
    if (row.has_ended) {
        return {
            label: 'Selesai',
            className: 'border-slate-200 bg-slate-100 text-slate-700',
        };
    }

    if (row.has_started) {
        return {
            label: 'Berlangsung',
            className: 'border-amber-200 bg-amber-100 text-amber-800',
        };
    }

    return {
        label: 'Mendatang',
        className: 'border-emerald-200 bg-[#ECFDF5] text-[#047857]',
    };
}

const columns: DataTableColumn[] = [
    {
        key: 'title',
        label: 'Kegiatan',
        class: 'align-top whitespace-normal',
    },
    {
        key: 'location',
        label: 'Lokasi',
        class: 'align-top whitespace-normal',
    },
    {
        key: 'schedule',
        label: 'Jadwal',
        class: 'align-top whitespace-normal',
    },
    {
        key: 'recap',
        label: 'Kehadiran',
        class: 'align-top whitespace-nowrap',
    },
    {
        key: 'actions',
        label: 'Aksi',
        align: 'right',
        class: 'align-top whitespace-normal',
    },
];

const activeScope = ref<EventScope>(props.filters.scope);

watch(
    () => props.filters.scope,
    (nextScope) => {
        activeScope.value = nextScope;
    },
);

const hasActiveFilter = computed(() => props.filters.scope !== 'semua');

const emptyTitle = computed(() => {
    if (props.filters.scope === 'mendatang') {
        return 'Belum ada kegiatan mendatang';
    }

    if (props.filters.scope === 'selesai') {
        return 'Belum ada kegiatan yang selesai';
    }

    return 'Belum ada kegiatan';
});

const emptyDescription = computed(() =>
    hasActiveFilter.value
        ? `Ubah filter cakupan untuk melihat seluruh jadwal kegiatan ${rtLabel.value}.`
        : 'Tambahkan jadwal kegiatan warga agar dapat dikonfirmasi kehadirannya oleh setiap KK.',
);

function selectScope(scope: EventScope): void {
    activeScope.value = scope;
    const query = scope === 'semua' ? {} : { scope };

    router.get(indexKegiatan().url, query, {
        preserveState: true,
        replace: true,
    });
}

const formDialogOpen = ref(false);
const editingEvent = ref<PengurusEventRow | null>(null);

const eventForm = useForm<{
    title: string;
    location: string;
    starts_at: string;
    ends_at: string;
    description: string;
}>({
    title: '',
    location: '',
    starts_at: '',
    ends_at: '',
    description: '',
});

const isEditing = computed(() => editingEvent.value !== null);

function openCreateDialog(): void {
    editingEvent.value = null;
    eventForm.clearErrors();
    eventForm.reset();
    eventForm.title = '';
    eventForm.location = '';
    eventForm.starts_at = '';
    eventForm.ends_at = '';
    eventForm.description = '';
    formDialogOpen.value = true;
}

function openEditDialog(row: PengurusEventRow): void {
    editingEvent.value = row;
    eventForm.clearErrors();
    eventForm.title = row.title;
    eventForm.location = row.location;
    eventForm.starts_at = toWitaDateTimeLocal(row.starts_at);
    eventForm.ends_at = toWitaDateTimeLocal(row.ends_at);
    eventForm.description = row.description ?? '';
    formDialogOpen.value = true;
}

function handleFormDialogOpenChange(nextOpen: boolean): void {
    if (eventForm.processing && !nextOpen) {
        return;
    }

    formDialogOpen.value = nextOpen;

    if (!nextOpen) {
        eventForm.clearErrors();
    }
}

function submitEvent(): void {
    if (eventForm.processing) {
        return;
    }

    const transformed = eventForm.transform((data) => ({
        title: data.title,
        location: data.location,
        starts_at: fromWitaDateTimeLocal(data.starts_at),
        ends_at: fromWitaDateTimeLocal(data.ends_at),
        description: data.description.trim() !== '' ? data.description : null,
    }));

    if (editingEvent.value) {
        transformed.put(updateKegiatan(editingEvent.value.public_id).url, {
            preserveScroll: true,
            onSuccess: () => {
                formDialogOpen.value = false;
                editingEvent.value = null;
                eventForm.reset();
            },
            onError: (errors) => {
                void nextTick(() => focusFirstError(errors));
            },
        });

        return;
    }

    transformed.post(storeKegiatan().url, {
        preserveScroll: true,
        onSuccess: () => {
            formDialogOpen.value = false;
            eventForm.reset();
        },
        onError: (errors) => {
            void nextTick(() => focusFirstError(errors));
        },
    });
}

const deleteTarget = ref<PengurusEventRow | null>(null);
const deleteProcessing = ref(false);

const deleteDescription = computed(() => {
    if (!deleteTarget.value) {
        return '';
    }

    return `Kegiatan "${deleteTarget.value.title}" beserta seluruh data konfirmasi kehadiran warga akan dihapus permanen.`;
});

function requestDelete(row: PengurusEventRow): void {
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

    router.delete(destroyKegiatan(deleteTarget.value.public_id).url, {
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
    <Head title="Kelola Kegiatan" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="min-w-0 space-y-1">
                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                >
                    Kelola Kegiatan
                </h1>
                <p class="text-sm text-slate-600">
                    Atur jadwal kegiatan warga {{ rtLabel }}, pantau konfirmasi
                    kehadiran KK, dan akses dokumentasi.
                </p>
            </div>

            <Button
                v-if="props.can.create"
                type="button"
                class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] sm:w-auto"
                @click="openCreateDialog"
            >
                <Plus class="size-4" aria-hidden="true" />
                <span>Buat Kegiatan</span>
            </Button>
        </header>

        <nav
            aria-label="Navigasi kelola informasi"
            class="flex flex-wrap gap-1.5 rounded-2xl border border-slate-200 bg-white p-1.5 sm:w-fit"
        >
            <Link
                :href="indexPengumuman().url"
                class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl px-4 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-100 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none sm:flex-initial"
            >
                <Megaphone class="size-4 shrink-0" aria-hidden="true" />
                <span>Pengumuman</span>
            </Link>
            <Link
                :href="indexKegiatan().url"
                aria-current="page"
                class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-[#ECFDF5] px-4 text-sm font-semibold text-[#047857] transition-colors focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none sm:flex-initial"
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
            :items="props.events"
            :columns="columns"
            row-key="public_id"
            :empty-title="emptyTitle"
            :empty-description="emptyDescription"
        >
            <template #toolbar>
                <div
                    role="group"
                    aria-label="Filter cakupan kegiatan"
                    class="flex flex-wrap gap-2 rounded-2xl border border-slate-200 bg-white p-3"
                >
                    <Button
                        v-for="option in SCOPE_OPTIONS"
                        :key="option.value"
                        type="button"
                        variant="outline"
                        class="min-h-11 flex-1 rounded-xl px-4 text-sm sm:flex-initial"
                        :class="
                            activeScope === option.value
                                ? 'border-emerald-300 bg-[#ECFDF5] font-semibold text-[#047857] hover:bg-emerald-100'
                                : 'border-slate-200 bg-white font-medium text-slate-700 hover:bg-slate-50'
                        "
                        :aria-pressed="activeScope === option.value"
                        @click="selectScope(option.value)"
                    >
                        {{ option.label }}
                    </Button>
                </div>
            </template>

            <template #empty-action>
                <Button
                    v-if="hasActiveFilter"
                    type="button"
                    variant="outline"
                    class="min-h-11 rounded-xl border-slate-200"
                    @click="selectScope('semua')"
                >
                    Tampilkan Semua Kegiatan
                </Button>
                <Button
                    v-else-if="props.can.create"
                    type="button"
                    class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                    @click="openCreateDialog"
                >
                    Buat Kegiatan
                </Button>
            </template>

            <template #cell-title="{ row }">
                <div class="min-w-0 space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                            :class="eventStatusMeta(row).className"
                        >
                            {{ eventStatusMeta(row).label }}
                        </span>
                    </div>
                    <p class="font-semibold break-words text-slate-900">
                        {{ row.title }}
                    </p>
                    <p
                        v-if="row.description"
                        class="line-clamp-2 text-xs leading-relaxed break-words text-slate-600"
                    >
                        {{ row.description }}
                    </p>
                </div>
            </template>

            <template #cell-location="{ row }">
                <div class="flex items-start gap-1.5 text-sm text-slate-700">
                    <MapPin
                        class="mt-0.5 size-4 shrink-0 text-slate-400"
                        aria-hidden="true"
                    />
                    <span class="break-words">{{ row.location }}</span>
                </div>
            </template>

            <template #cell-schedule="{ row }">
                <div class="space-y-1 text-xs text-slate-600">
                    <p>
                        <span class="font-medium text-slate-700">Mulai: </span>
                        <DateLabel :value="row.starts_at" show-time />
                    </p>
                    <p>
                        <span class="font-medium text-slate-700"
                            >Selesai:
                        </span>
                        <DateLabel :value="row.ends_at" show-time />
                    </p>
                </div>
            </template>

            <template #cell-recap="{ row }">
                <div class="space-y-0.5">
                    <p class="text-sm font-medium text-slate-900 tabular-nums">
                        {{ row.attending_households_count }} KK hadir /
                        {{ row.total_headcount }} orang
                    </p>
                    <p class="text-xs text-slate-500 tabular-nums">
                        {{ row.not_attending_households_count }} KK tidak hadir
                    </p>
                </div>
            </template>

            <template #cell-actions="{ row }">
                <div class="flex flex-wrap items-center justify-end gap-2">
                    <Link
                        v-if="row.can.view_recap"
                        :href="recapKegiatan(row.public_id).url"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-emerald-200 bg-[#ECFDF5] px-3 text-sm font-medium text-[#047857] transition-colors hover:bg-emerald-100 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                    >
                        <Users class="size-3.5" aria-hidden="true" />
                        <span>Rekap Hadir</span>
                    </Link>

                    <Link
                        v-if="row.has_ended"
                        :href="showPublicEvent(row.public_id).url"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                    >
                        <Camera class="size-3.5" aria-hidden="true" />
                        <span>Dokumentasi</span>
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
                    <div class="space-y-1.5">
                        <span
                            class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                            :class="eventStatusMeta(row).className"
                        >
                            {{ eventStatusMeta(row).label }}
                        </span>
                        <p
                            class="text-sm font-semibold break-words text-slate-900"
                        >
                            {{ row.title }}
                        </p>
                        <p
                            v-if="row.description"
                            class="text-xs leading-relaxed break-words text-slate-600"
                        >
                            {{ row.description }}
                        </p>
                    </div>

                    <dl
                        class="grid grid-cols-1 gap-2 border-t border-slate-100 pt-3 text-xs"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <dt class="shrink-0 text-slate-500">Lokasi</dt>
                            <dd
                                class="text-right font-medium break-words text-slate-800"
                            >
                                {{ row.location }}
                            </dd>
                        </div>
                        <div class="flex items-start justify-between gap-2">
                            <dt class="shrink-0 text-slate-500">Mulai</dt>
                            <dd
                                class="text-right font-medium break-words text-slate-800"
                            >
                                <DateLabel :value="row.starts_at" show-time />
                            </dd>
                        </div>
                        <div class="flex items-start justify-between gap-2">
                            <dt class="shrink-0 text-slate-500">Selesai</dt>
                            <dd
                                class="text-right font-medium break-words text-slate-800"
                            >
                                <DateLabel :value="row.ends_at" show-time />
                            </dd>
                        </div>
                        <div class="flex items-start justify-between gap-2">
                            <dt class="shrink-0 text-slate-500">Kehadiran</dt>
                            <dd
                                class="text-right font-medium text-slate-900 tabular-nums"
                            >
                                {{ row.attending_households_count }} KK hadir /
                                {{ row.total_headcount }} orang
                            </dd>
                        </div>
                    </dl>

                    <div
                        class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3"
                    >
                        <Link
                            v-if="row.can.view_recap"
                            :href="recapKegiatan(row.public_id).url"
                            class="inline-flex min-h-11 flex-1 items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-[#ECFDF5] px-3 text-sm font-medium text-[#047857] transition-colors hover:bg-emerald-100 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                        >
                            <Users class="size-4" aria-hidden="true" />
                            <span>Rekap Hadir</span>
                        </Link>

                        <Link
                            v-if="row.has_ended"
                            :href="showPublicEvent(row.public_id).url"
                            class="inline-flex min-h-11 flex-1 items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                        >
                            <Camera class="size-4" aria-hidden="true" />
                            <span>Dokumentasi</span>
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
            <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-lg">
                <form class="grid gap-4" @submit.prevent="submitEvent">
                    <DialogHeader class="pr-10 text-left">
                        <DialogTitle class="text-slate-900">
                            {{
                                isEditing
                                    ? 'Ubah Jadwal Kegiatan'
                                    : 'Buat Kegiatan Baru'
                            }}
                        </DialogTitle>
                        <DialogDescription class="text-slate-600">
                            {{
                                isEditing
                                    ? `Perbarui detail kegiatan warga ${rtLabel}.`
                                    : 'Jadwal kegiatan baru akan muncul di kalender dan daftar kegiatan warga.'
                            }}
                        </DialogDescription>
                    </DialogHeader>

                    <FormField
                        id="title"
                        label="Judul Kegiatan"
                        :error="eventForm.errors.title"
                        hint="Maksimal 200 karakter."
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                v-model="eventForm.title"
                                name="title"
                                type="text"
                                maxlength="200"
                                placeholder="Contoh: Kerja Bakti Saluran Air"
                                :disabled="eventForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <FormField
                        id="location"
                        label="Lokasi Kegiatan"
                        :error="eventForm.errors.location"
                        hint="Maksimal 200 karakter."
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                v-model="eventForm.location"
                                name="location"
                                type="text"
                                maxlength="200"
                                placeholder="Contoh: Balai warga"
                                :disabled="eventForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="starts_at"
                            label="Waktu Mulai (WITA)"
                            :error="eventForm.errors.starts_at"
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model="eventForm.starts_at"
                                    name="starts_at"
                                    type="datetime-local"
                                    :disabled="eventForm.processing"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>

                        <FormField
                            id="ends_at"
                            label="Waktu Selesai (WITA)"
                            :error="eventForm.errors.ends_at"
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model="eventForm.ends_at"
                                    name="ends_at"
                                    type="datetime-local"
                                    :disabled="eventForm.processing"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>
                    </div>

                    <FormField
                        id="description"
                        label="Deskripsi / Catatan (Opsional)"
                        :error="eventForm.errors.description"
                        hint="Tuliskan perlengkapan atau agenda singkat kegiatan."
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Textarea
                                :id="id"
                                v-model="eventForm.description"
                                name="description"
                                maxlength="5000"
                                rows="4"
                                placeholder="Contoh: Warga diharapkan membawa peralatan kebersihan masing-masing."
                                :disabled="eventForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="secondary"
                            class="min-h-11 rounded-xl"
                            :disabled="eventForm.processing"
                            @click="handleFormDialogOpenChange(false)"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="eventForm.processing"
                        >
                            <Spinner v-if="eventForm.processing" />
                            <span>
                                {{
                                    isEditing
                                        ? 'Simpan Perubahan'
                                        : 'Simpan Kegiatan'
                                }}
                            </span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDialog
            :open="deleteTarget !== null"
            title="Hapus Kegiatan?"
            :description="deleteDescription"
            confirm-label="Hapus Kegiatan"
            cancel-label="Batal"
            variant="destructive"
            :processing="deleteProcessing"
            @update:open="handleDeleteDialogOpenChange"
            @confirm="confirmDelete"
        />
    </div>
</template>
