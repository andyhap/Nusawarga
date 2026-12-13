<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    Camera,
    Info,
    MapPin,
    MessageSquare,
    Plus,
    RotateCcw,
} from '@lucide/vue';
import { computed, nextTick, reactive, ref, watch } from 'vue';
import {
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
import { getStatusMeta } from '@/lib/status';
import {
    index as indexPengaduan,
    show as showPengaduan,
    store as storePengaduan,
} from '@/routes/pengaduan';
import type {
    ComplaintCategory,
    ComplaintStatus,
    PengaduanIndexProps,
} from '@/types/pages/Pengaduan';
import type { DataTableColumn } from '@/types/shared';
import { useRtLabel } from '@/lib/rtLabel';

const rtLabel = useRtLabel();

type ComplaintTab = 'saya' | 'publik';
type StatusFilter = 'semua' | ComplaintStatus;
type CategoryFilter = 'semua' | ComplaintCategory;

const CATEGORY_LABELS: Record<ComplaintCategory, string> = {
    kebersihan: 'Kebersihan',
    keamanan: 'Keamanan',
    infrastruktur: 'Infrastruktur',
    sosial: 'Sosial',
    lainnya: 'Lainnya',
};

const COLUMNS: DataTableColumn[] = [
    {
        key: 'complaint',
        label: 'Pengaduan',
        class: 'w-[42%] align-top whitespace-normal',
    },
    {
        key: 'status',
        label: 'Status',
        class: 'w-[16%] align-top whitespace-nowrap',
    },
    {
        key: 'summary',
        label: 'Lampiran & Tanggapan',
        class: 'w-[18%] align-top whitespace-nowrap',
    },
    {
        key: 'created_at',
        label: 'Dilaporkan',
        class: 'w-[14%] align-top whitespace-nowrap',
    },
    {
        key: 'actions',
        label: 'Aksi',
        align: 'right',
        class: 'w-[10%] align-top whitespace-nowrap',
    },
];

const props = defineProps<PengaduanIndexProps>();

const filtering = ref(false);
const createDialogOpen = ref(false);

const filterState = reactive<{
    tab: ComplaintTab;
    status: StatusFilter;
    category: CategoryFilter;
}>({
    tab: props.filters.tab,
    status: props.filters.status,
    category: props.filters.category,
});

watch(
    () => props.filters,
    (next) => {
        filterState.tab = next.tab;
        filterState.status = next.status;
        filterState.category = next.category;
    },
    { deep: true },
);

const createForm = useForm<{
    category: string;
    title: string;
    location: string;
    description: string;
    photos: File[];
}>({
    category: '',
    title: '',
    location: '',
    description: '',
    photos: [],
});

const createErrors = computed(
    () => createForm.errors as Record<string, string | undefined>,
);

const photoError = computed(() => {
    if (createErrors.value.photos) {
        return createErrors.value.photos;
    }

    const nested = Object.entries(createErrors.value).find(
        ([key, value]) =>
            key.startsWith('photos.') &&
            typeof value === 'string' &&
            value.trim() !== '',
    );

    return nested?.[1];
});

const hasActiveFilters = computed(
    () =>
        props.filters.status !== 'semua' || props.filters.category !== 'semua',
);

const emptyTitle = computed(() => {
    if (hasActiveFilters.value) {
        return 'Tidak ada pengaduan yang cocok';
    }

    return props.filters.tab === 'publik'
        ? 'Belum ada pengaduan publik'
        : 'Belum ada pengaduan dari KK Anda';
});

const emptyDescription = computed(() => {
    if (hasActiveFilters.value) {
        return 'Ubah atau atur ulang filter status dan kategori untuk melihat pengaduan lainnya.';
    }

    return props.filters.tab === 'publik'
        ? 'Pengaduan warga yang ditandai publik oleh pengurus RT akan tampil di sini tanpa identitas pelapor.'
        : 'Kirim pengaduan terkait kebersihan, keamanan, atau fasilitas lingkungan agar segera ditindaklanjuti pengurus RT.';
});

function categoryLabel(category: ComplaintCategory): string {
    return CATEGORY_LABELS[category] ?? category;
}

function statusLabel(status: ComplaintStatus): string {
    return getStatusMeta('pengaduan', status).label;
}

function visitFilters(next: {
    tab?: ComplaintTab;
    status?: StatusFilter;
    category?: CategoryFilter;
}): void {
    const tab = next.tab ?? filterState.tab;
    const status = next.status ?? filterState.status;
    const category = next.category ?? filterState.category;

    filterState.tab = tab;
    filterState.status = status;
    filterState.category = category;

    const query: Record<string, string> = { tab };

    if (status !== 'semua') {
        query.status = status;
    }

    if (category !== 'semua') {
        query.category = category;
    }

    router.get(indexPengaduan().url, query, {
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

function selectTab(tab: ComplaintTab): void {
    if (filtering.value || tab === props.filters.tab) {
        return;
    }

    visitFilters({ tab });
}

function handleTabKeydown(event: KeyboardEvent): void {
    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') {
        return;
    }

    event.preventDefault();
    const nextTab: ComplaintTab =
        props.filters.tab === 'saya' ? 'publik' : 'saya';
    selectTab(nextTab);
}

function handleStatusChange(value: unknown): void {
    if (typeof value !== 'string') {
        return;
    }

    visitFilters({ status: value as StatusFilter });
}

function handleCategoryChange(value: unknown): void {
    if (typeof value !== 'string') {
        return;
    }

    visitFilters({ category: value as CategoryFilter });
}

function resetFilters(): void {
    visitFilters({ status: 'semua', category: 'semua' });
}

function openCreateDialog(): void {
    if (!props.can.create) {
        return;
    }

    createForm.clearErrors();
    createForm.reset();
    createForm.category = '';
    createForm.photos = [];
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

function normalizePhotoErrors(
    errors: Record<string, string | undefined>,
): Record<string, string | undefined> {
    const normalized: Record<string, string | undefined> = { ...errors };

    if (!normalized.photos) {
        const nested = Object.entries(errors).find(
            ([key, value]) =>
                key.startsWith('photos.') &&
                typeof value === 'string' &&
                value.trim() !== '',
        );

        if (nested?.[1]) {
            normalized.photos = nested[1];
        }
    }

    return normalized;
}

function submitComplaint(): void {
    if (!props.can.create || createForm.processing) {
        return;
    }

    createForm.post(storePengaduan().url, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            createDialogOpen.value = false;
            createForm.reset();
            createForm.photos = [];
        },
        onError: (errors) => {
            void nextTick(() => focusFirstError(normalizePhotoErrors(errors)));
        },
    });
}
</script>

<template>
    <Head title="Pengaduan Warga" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="min-w-0 space-y-1">
                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                >
                    Pengaduan Warga
                </h1>
                <p class="text-sm text-slate-600">
                    Kirim laporan kendala lingkungan {{ rtLabel }} dan pantau
                    tindak lanjut dari pengurus.
                </p>
            </div>

            <Button
                v-if="props.can.create"
                type="button"
                class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] sm:w-auto"
                @click="openCreateDialog"
            >
                <Plus class="size-4" aria-hidden="true" />
                <span>Kirim Pengaduan</span>
            </Button>
        </header>

        <div
            v-if="!props.can.create"
            role="status"
            class="flex items-start gap-3 rounded-2xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-950"
        >
            <Info
                class="mt-0.5 size-5 shrink-0 text-blue-700"
                aria-hidden="true"
            />
            <div class="min-w-0 space-y-0.5">
                <p class="font-semibold">Pengiriman Pengaduan Belum Tersedia</p>
                <p class="leading-relaxed text-blue-900">
                    Akun Anda belum terhubung ke Kartu Keluarga. Anda tetap
                    dapat membaca pengaduan publik yang ditandai pengurus RT.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div
                role="tablist"
                aria-label="Sumber daftar pengaduan"
                class="inline-flex w-full items-center gap-1 rounded-xl border border-slate-200 bg-slate-200/70 p-1 sm:w-fit"
                @keydown="handleTabKeydown"
            >
                <button
                    id="tab-pengaduan-saya"
                    type="button"
                    role="tab"
                    :aria-selected="props.filters.tab === 'saya'"
                    aria-controls="pengaduan-tabpanel"
                    :disabled="filtering"
                    class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg px-4 py-2 text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none disabled:opacity-60 sm:flex-initial"
                    :class="
                        props.filters.tab === 'saya'
                            ? 'bg-white font-semibold text-[#047857] shadow-xs'
                            : 'text-slate-700 hover:text-slate-900'
                    "
                    @click="selectTab('saya')"
                >
                    Pengaduan Saya
                </button>

                <button
                    id="tab-pengaduan-publik"
                    type="button"
                    role="tab"
                    :aria-selected="props.filters.tab === 'publik'"
                    aria-controls="pengaduan-tabpanel"
                    :disabled="filtering"
                    class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg px-4 py-2 text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none disabled:opacity-60 sm:flex-initial"
                    :class="
                        props.filters.tab === 'publik'
                            ? 'bg-white font-semibold text-[#047857] shadow-xs'
                            : 'text-slate-700 hover:text-slate-900'
                    "
                    @click="selectTab('publik')"
                >
                    Pengaduan Publik
                </button>
            </div>

            <div
                v-if="filtering"
                class="flex items-center gap-2 text-xs font-medium text-slate-600"
            >
                <Spinner class="size-4 text-[#047857]" />
                <span>Memuat daftar...</span>
            </div>
        </div>

        <div
            v-if="props.filters.tab === 'publik'"
            role="status"
            class="flex items-start gap-2.5 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-xs leading-relaxed text-slate-600 sm:text-sm"
        >
            <Info
                class="mt-0.5 size-4 shrink-0 text-[#047857]"
                aria-hidden="true"
            />
            <p>
                Daftar ini menampilkan pengaduan yang ditandai publik oleh
                pengurus RT agar warga mengetahui tindak lanjut lingkungan.
                Identitas pelapor tidak ditampilkan.
            </p>
        </div>

        <div
            id="pengaduan-tabpanel"
            role="tabpanel"
            :aria-labelledby="
                props.filters.tab === 'saya'
                    ? 'tab-pengaduan-saya'
                    : 'tab-pengaduan-publik'
            "
        >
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
                            <div class="grid w-full gap-1.5 sm:w-52">
                                <Label
                                    for="pengaduan-status-filter"
                                    class="text-sm font-medium text-slate-900"
                                >
                                    Status
                                </Label>
                                <Select
                                    :model-value="filterState.status"
                                    :disabled="filtering"
                                    @update:model-value="handleStatusChange"
                                >
                                    <SelectTrigger
                                        id="pengaduan-status-filter"
                                        class="min-h-11 w-full rounded-xl bg-white"
                                    >
                                        <SelectValue
                                            placeholder="Semua status"
                                        />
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

                            <div class="grid w-full gap-1.5 sm:w-52">
                                <Label
                                    for="pengaduan-category-filter"
                                    class="text-sm font-medium text-slate-900"
                                >
                                    Kategori
                                </Label>
                                <Select
                                    :model-value="filterState.category"
                                    :disabled="filtering"
                                    @update:model-value="handleCategoryChange"
                                >
                                    <SelectTrigger
                                        id="pengaduan-category-filter"
                                        class="min-h-11 w-full rounded-xl bg-white"
                                    >
                                        <SelectValue
                                            placeholder="Semua kategori"
                                        />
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
                        </div>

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
                    <Button
                        v-else-if="
                            props.filters.tab === 'saya' && props.can.create
                        "
                        type="button"
                        class="min-h-11 gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46]"
                        @click="openCreateDialog"
                    >
                        <Plus class="size-4" aria-hidden="true" />
                        <span>Kirim Pengaduan</span>
                    </Button>
                </template>

                <template #cell-complaint="{ row }">
                    <div class="min-w-0 space-y-1.5">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span
                                class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700"
                            >
                                {{ categoryLabel(row.category) }}
                            </span>
                            <span
                                v-if="row.is_public"
                                class="inline-flex items-center rounded-full border border-emerald-200 bg-[#ECFDF5] px-2.5 py-0.5 text-xs font-medium text-[#047857]"
                            >
                                Publik
                            </span>
                        </div>

                        <p class="font-semibold break-words text-slate-900">
                            <Link
                                :href="showPengaduan(row.public_id).url"
                                class="rounded-sm hover:text-[#047857] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                            >
                                {{ row.title }}
                            </Link>
                        </p>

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
                    </div>
                </template>

                <template #cell-status="{ row }">
                    <StatusBadge module="pengaduan" :status="row.status" />
                </template>

                <template #cell-summary="{ row }">
                    <div
                        class="flex flex-col gap-1 text-xs text-slate-700 tabular-nums"
                    >
                        <span class="inline-flex items-center gap-1.5">
                            <Camera
                                class="size-3.5 shrink-0 text-slate-500"
                                aria-hidden="true"
                            />
                            <span>{{ row.photos_count }} foto</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <MessageSquare
                                class="size-3.5 shrink-0 text-slate-500"
                                aria-hidden="true"
                            />
                            <span>{{ row.updates_count }} tanggapan</span>
                        </span>
                    </div>
                </template>

                <template #cell-created_at="{ row }">
                    <DateLabel
                        :value="row.created_at"
                        show-time
                        class="text-xs text-slate-600"
                    />
                </template>

                <template #cell-actions="{ row }">
                    <Link
                        :href="showPengaduan(row.public_id).url"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 transition-colors hover:border-[#047857] hover:bg-emerald-50/40 hover:text-[#047857] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                    >
                        Detail
                    </Link>
                </template>

                <template #mobile-card="{ row }">
                    <div class="min-w-0 space-y-3">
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
                                    v-if="row.is_public"
                                    class="inline-flex items-center rounded-full border border-emerald-200 bg-[#ECFDF5] px-2.5 py-0.5 text-xs font-medium text-[#047857]"
                                >
                                    Publik
                                </span>
                            </div>

                            <StatusBadge
                                module="pengaduan"
                                :status="row.status"
                            />
                        </div>

                        <div class="min-w-0 space-y-1">
                            <h2
                                class="text-base font-semibold break-words text-slate-900"
                            >
                                {{ row.title }}
                            </h2>
                            <p
                                class="flex items-start gap-1.5 text-xs leading-relaxed text-slate-600"
                            >
                                <MapPin
                                    class="mt-0.5 size-3.5 shrink-0 text-slate-500"
                                    aria-hidden="true"
                                />
                                <span class="min-w-0 break-words">{{
                                    row.location
                                }}</span>
                            </p>
                        </div>

                        <div
                            class="flex flex-wrap items-center gap-x-4 gap-y-1.5 border-t border-slate-100 pt-3 text-xs text-slate-600 tabular-nums"
                        >
                            <span class="inline-flex items-center gap-1.5">
                                <Camera
                                    class="size-3.5 shrink-0 text-slate-500"
                                    aria-hidden="true"
                                />
                                <span>{{ row.photos_count }} foto</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <MessageSquare
                                    class="size-3.5 shrink-0 text-slate-500"
                                    aria-hidden="true"
                                />
                                <span>{{ row.updates_count }} tanggapan</span>
                            </span>
                            <DateLabel
                                :value="row.created_at"
                                show-time
                                class="text-slate-600"
                            />
                        </div>

                        <div class="border-t border-slate-100 pt-3">
                            <Link
                                :href="showPengaduan(row.public_id).url"
                                class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors hover:border-[#047857] hover:bg-emerald-50/40 hover:text-[#047857] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                            >
                                Lihat Detail
                            </Link>
                        </div>
                    </div>
                </template>
            </DataTable>
        </div>

        <Dialog
            :open="createDialogOpen"
            @update:open="handleCreateDialogOpenChange"
        >
            <DialogContent
                class="max-h-[90dvh] overflow-y-auto p-5 sm:max-w-xl sm:p-6"
            >
                <DialogHeader>
                    <DialogTitle class="text-slate-900">
                        Kirim Pengaduan Baru
                    </DialogTitle>
                    <DialogDescription class="text-slate-600">
                        Pengaduan tercatat atas akun Anda dan hanya dapat
                        dilihat oleh Anda serta pengurus RT, kecuali bila
                        ditandai publik oleh pengurus tanpa nama pelapor.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitComplaint">
                    <FormField
                        id="category"
                        label="Kategori Pengaduan"
                        :error="createErrors.category"
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Select
                                v-model="createForm.category"
                                :disabled="createForm.processing"
                            >
                                <SelectTrigger
                                    :id="id"
                                    class="min-h-11 w-full rounded-xl bg-white"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                >
                                    <SelectValue
                                        placeholder="Pilih kategori pengaduan"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="category in props.categories"
                                        :key="category"
                                        :value="category"
                                    >
                                        {{ categoryLabel(category) }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </template>
                    </FormField>

                    <FormField
                        id="title"
                        label="Judul Pengaduan"
                        :error="createErrors.title"
                        hint="Ringkas dan jelas, minimal 3 dan maksimal 150 karakter."
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                v-model="createForm.title"
                                name="title"
                                type="text"
                                maxlength="150"
                                placeholder="Contoh: Lampu jalan padam di depan pos kamling"
                                class="min-h-11 rounded-xl"
                                :disabled="createForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                                required
                            />
                        </template>
                    </FormField>

                    <FormField
                        id="location"
                        label="Lokasi Kejadian"
                        :error="createErrors.location"
                        hint="Sebutkan gang, blok, atau patokan lokasi yang mudah dikenali pengurus."
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                v-model="createForm.location"
                                name="location"
                                type="text"
                                maxlength="255"
                                placeholder="Contoh: Gang Mawar Blok B dekat pos kamling"
                                class="min-h-11 rounded-xl"
                                :disabled="createForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                                required
                            />
                        </template>
                    </FormField>

                    <FormField
                        id="description"
                        label="Uraian Pengaduan"
                        :error="createErrors.description"
                        hint="Jelaskan kondisi yang terjadi minimal 10 karakter."
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Textarea
                                :id="id"
                                v-model="createForm.description"
                                name="description"
                                rows="4"
                                maxlength="5000"
                                placeholder="Jelaskan kronologi singkat atau kendala yang perlu ditindaklanjuti..."
                                class="rounded-xl"
                                :disabled="createForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                                required
                            />
                        </template>
                    </FormField>

                    <div class="grid gap-1.5" data-field="photos">
                        <Label
                            for="complaint-photos-input"
                            class="text-sm font-medium text-slate-900"
                        >
                            Foto Laporan (Opsional)
                        </Label>

                        <FileUpload
                            id="complaint-photos-input"
                            v-model="createForm.photos"
                            :rules="props.upload_rules"
                            :accept-capture="true"
                            :progress="createForm.progress?.percentage ?? null"
                            :disabled="createForm.processing"
                            :error="photoError"
                        />
                    </div>

                    <DialogFooter class="gap-2 pt-2">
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
                            class="min-h-11 rounded-xl bg-[#047857] px-5 text-white hover:bg-[#065F46]"
                            :disabled="createForm.processing"
                        >
                            <Spinner v-if="createForm.processing" />
                            <span>Kirim Pengaduan</span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
