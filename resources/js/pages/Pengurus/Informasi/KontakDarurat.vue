<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    CalendarClock,
    Megaphone,
    Pencil,
    PhoneCall,
    Plus,
    Trash2,
} from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import { ConfirmDialog, EmptyState, FormField } from '@/components/shared';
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
import { Spinner } from '@/components/ui/spinner';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { focusFirstError } from '@/lib/form';
import { index as indexKegiatan } from '@/routes/pengurus/kegiatan';
import {
    destroy as destroyKontakDarurat,
    index as indexKontakDarurat,
    store as storeKontakDarurat,
    update as updateKontakDarurat,
} from '@/routes/pengurus/kontak-darurat';
import { index as indexPengumuman } from '@/routes/pengurus/pengumuman';
import type {
    EmergencyContactCategory,
    PengurusEmergencyContactRow,
    PengurusInformasiKontakDaruratProps,
} from '@/types/pages/Informasi';
import { useRtLabel } from '@/lib/rtLabel';

const rtLabel = useRtLabel();

const props = defineProps<PengurusInformasiKontakDaruratProps>();

const CATEGORY_CLASS_MAP: Record<EmergencyContactCategory, string> = {
    puskesmas: 'border-emerald-200 bg-[#ECFDF5] text-[#047857]',
    damkar: 'border-red-200 bg-red-100 text-red-700',
    polisi: 'border-blue-200 bg-blue-50 text-blue-700',
    ambulans: 'border-amber-200 bg-amber-100 text-amber-800',
    lainnya: 'border-slate-200 bg-slate-100 text-slate-700',
};

const categoryLabelMap = computed(() => {
    const map = new Map<EmergencyContactCategory, string>();

    for (const option of props.categories) {
        map.set(option.value, option.label);
    }

    return map;
});

function categoryLabel(category: EmergencyContactCategory): string {
    return categoryLabelMap.value.get(category) ?? category;
}

function categoryBadgeClass(category: EmergencyContactCategory): string {
    return (
        CATEGORY_CLASS_MAP[category] ??
        'border-slate-200 bg-slate-100 text-slate-700'
    );
}

const activeCategory = ref<'semua' | EmergencyContactCategory>(
    props.filters.category,
);

watch(
    () => props.filters.category,
    (nextCategory) => {
        activeCategory.value = nextCategory;
    },
);

const hasActiveFilter = computed(() => props.filters.category !== 'semua');

const emptyTitle = computed(() =>
    hasActiveFilter.value
        ? 'Tidak ada kontak pada kategori ini'
        : 'Belum ada kontak darurat',
);

const emptyDescription = computed(() =>
    hasActiveFilter.value
        ? 'Pilih kategori lain atau tampilkan semua kontak darurat yang tersedia.'
        : 'Tambahkan kontak darurat seperti Puskesmas, Damkar, Polisi, atau Ambulans agar mudah diakses warga.',
);

function selectCategory(category: 'semua' | EmergencyContactCategory): void {
    activeCategory.value = category;
    const query = category === 'semua' ? {} : { category };

    router.get(indexKontakDarurat().url, query, {
        preserveState: true,
        replace: true,
    });
}

const formDialogOpen = ref(false);
const editingContact = ref<PengurusEmergencyContactRow | null>(null);

const contactForm = useForm<{
    category: EmergencyContactCategory | '';
    name: string;
    phone: string;
    address: string;
    sort_order: string;
}>({
    category: '',
    name: '',
    phone: '',
    address: '',
    sort_order: '0',
});

const isEditing = computed(() => editingContact.value !== null);

function openCreateDialog(): void {
    editingContact.value = null;
    contactForm.clearErrors();
    contactForm.reset();
    contactForm.category = '';
    contactForm.name = '';
    contactForm.phone = '';
    contactForm.address = '';
    contactForm.sort_order = '0';
    formDialogOpen.value = true;
}

function openEditDialog(row: PengurusEmergencyContactRow): void {
    editingContact.value = row;
    contactForm.clearErrors();
    contactForm.category = row.category;
    contactForm.name = row.name;
    contactForm.phone = row.phone;
    contactForm.address = row.address ?? '';
    contactForm.sort_order = String(row.sort_order);
    formDialogOpen.value = true;
}

function handleFormDialogOpenChange(nextOpen: boolean): void {
    if (contactForm.processing && !nextOpen) {
        return;
    }

    formDialogOpen.value = nextOpen;

    if (!nextOpen) {
        contactForm.clearErrors();
    }
}

function submitContact(): void {
    if (contactForm.processing) {
        return;
    }

    const transformed = contactForm.transform((data) => {
        const trimmedSort = String(data.sort_order ?? '').trim();

        return {
            category: data.category,
            name: data.name,
            phone: data.phone,
            address: data.address.trim() !== '' ? data.address : null,
            sort_order: trimmedSort === '' ? null : Number(trimmedSort),
        };
    });

    if (editingContact.value) {
        transformed.put(
            updateKontakDarurat(editingContact.value.public_id).url,
            {
                preserveScroll: true,
                onSuccess: () => {
                    formDialogOpen.value = false;
                    editingContact.value = null;
                    contactForm.reset();
                },
                onError: (errors) => {
                    void nextTick(() => focusFirstError(errors));
                },
            },
        );

        return;
    }

    transformed.post(storeKontakDarurat().url, {
        preserveScroll: true,
        onSuccess: () => {
            formDialogOpen.value = false;
            contactForm.reset();
        },
        onError: (errors) => {
            void nextTick(() => focusFirstError(errors));
        },
    });
}

const deleteTarget = ref<PengurusEmergencyContactRow | null>(null);
const deleteProcessing = ref(false);

const deleteDescription = computed(() => {
    if (!deleteTarget.value) {
        return '';
    }

    return `Kontak darurat "${deleteTarget.value.name}" (${deleteTarget.value.phone}) akan dihapus dari daftar layanan darurat warga.`;
});

function requestDelete(row: PengurusEmergencyContactRow): void {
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

    router.delete(destroyKontakDarurat(deleteTarget.value.public_id).url, {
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
    <Head title="Kelola Kontak Darurat" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="min-w-0 space-y-1">
                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                >
                    Kelola Kontak Darurat
                </h1>
                <p class="text-sm text-slate-600">
                    Kelola nomor penting dan layanan darurat yang tampil bagi
                    warga {{ rtLabel }}.
                </p>
            </div>

            <Button
                v-if="props.can.create"
                type="button"
                class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] sm:w-auto"
                @click="openCreateDialog"
            >
                <Plus class="size-4" aria-hidden="true" />
                <span>Tambah Kontak Darurat</span>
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
                class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl px-4 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-100 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none sm:flex-initial"
            >
                <CalendarClock class="size-4 shrink-0" aria-hidden="true" />
                <span>Kegiatan</span>
            </Link>
            <Link
                :href="indexKontakDarurat().url"
                aria-current="page"
                class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-[#ECFDF5] px-4 text-sm font-semibold text-[#047857] transition-colors focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none sm:flex-initial"
            >
                <PhoneCall class="size-4 shrink-0" aria-hidden="true" />
                <span>Kontak Darurat</span>
            </Link>
        </nav>

        <div
            role="group"
            aria-label="Filter kategori kontak darurat"
            class="flex flex-wrap gap-2 rounded-2xl border border-slate-200 bg-white p-3"
        >
            <Button
                type="button"
                variant="outline"
                class="min-h-11 rounded-xl px-4 text-sm"
                :class="
                    activeCategory === 'semua'
                        ? 'border-emerald-300 bg-[#ECFDF5] font-semibold text-[#047857] hover:bg-emerald-100'
                        : 'border-slate-200 bg-white font-medium text-slate-700 hover:bg-slate-50'
                "
                :aria-pressed="activeCategory === 'semua'"
                @click="selectCategory('semua')"
            >
                Semua
            </Button>

            <Button
                v-for="option in props.categories"
                :key="option.value"
                type="button"
                variant="outline"
                class="min-h-11 rounded-xl px-4 text-sm"
                :class="
                    activeCategory === option.value
                        ? 'border-emerald-300 bg-[#ECFDF5] font-semibold text-[#047857] hover:bg-emerald-100'
                        : 'border-slate-200 bg-white font-medium text-slate-700 hover:bg-slate-50'
                "
                :aria-pressed="activeCategory === option.value"
                @click="selectCategory(option.value)"
            >
                {{ option.label }}
            </Button>
        </div>

        <EmptyState
            v-if="props.contacts.length === 0"
            :title="emptyTitle"
            :description="emptyDescription"
            :icon="PhoneCall"
        >
            <template #action>
                <Button
                    v-if="hasActiveFilter"
                    type="button"
                    variant="outline"
                    class="min-h-11 rounded-xl border-slate-200"
                    @click="selectCategory('semua')"
                >
                    Tampilkan Semua Kategori
                </Button>
                <Button
                    v-else-if="props.can.create"
                    type="button"
                    class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                    @click="openCreateDialog"
                >
                    Tambah Kontak Darurat
                </Button>
            </template>
        </EmptyState>

        <template v-else>
            <div
                class="hidden overflow-hidden rounded-2xl border border-slate-200 bg-white lg:block"
            >
                <Table>
                    <TableHeader>
                        <TableRow class="hover:bg-transparent">
                            <TableHead>Urutan</TableHead>
                            <TableHead>Kategori</TableHead>
                            <TableHead>Nama Kontak</TableHead>
                            <TableHead>Nomor Telepon</TableHead>
                            <TableHead>Alamat</TableHead>
                            <TableHead class="text-right">Aksi</TableHead>
                        </TableRow>
                    </TableHeader>

                    <TableBody>
                        <TableRow
                            v-for="row in props.contacts"
                            :key="row.public_id"
                        >
                            <TableCell
                                class="font-medium whitespace-nowrap text-slate-700 tabular-nums"
                            >
                                {{ row.sort_order }}
                            </TableCell>
                            <TableCell class="whitespace-nowrap">
                                <span
                                    class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                                    :class="categoryBadgeClass(row.category)"
                                >
                                    {{ categoryLabel(row.category) }}
                                </span>
                            </TableCell>
                            <TableCell
                                class="font-semibold whitespace-normal text-slate-900"
                            >
                                {{ row.name }}
                            </TableCell>
                            <TableCell
                                class="font-mono text-sm font-medium whitespace-nowrap text-slate-900"
                            >
                                {{ row.phone }}
                            </TableCell>
                            <TableCell class="whitespace-normal text-slate-600">
                                {{ row.address || '-' }}
                            </TableCell>
                            <TableCell class="text-right">
                                <div
                                    class="flex flex-wrap items-center justify-end gap-2"
                                >
                                    <Button
                                        v-if="row.can.update"
                                        type="button"
                                        variant="outline"
                                        class="min-h-11 gap-1.5 rounded-xl border-slate-200 px-3 text-slate-700"
                                        @click="openEditDialog(row)"
                                    >
                                        <Pencil
                                            class="size-3.5"
                                            aria-hidden="true"
                                        />
                                        <span>Ubah</span>
                                    </Button>

                                    <Button
                                        v-if="row.can.delete"
                                        type="button"
                                        variant="outline"
                                        class="min-h-11 gap-1.5 rounded-xl border-red-200 bg-red-50/70 px-3 text-[#DC2626] hover:bg-red-100 hover:text-red-800"
                                        @click="requestDelete(row)"
                                    >
                                        <Trash2
                                            class="size-3.5"
                                            aria-hidden="true"
                                        />
                                        <span>Hapus</span>
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <div class="space-y-3 lg:hidden">
                <div
                    v-for="row in props.contacts"
                    :key="row.public_id"
                    class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4"
                >
                    <div class="flex items-start justify-between gap-2">
                        <span
                            class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                            :class="categoryBadgeClass(row.category)"
                        >
                            {{ categoryLabel(row.category) }}
                        </span>
                        <span
                            class="text-xs font-medium text-slate-500 tabular-nums"
                        >
                            Urutan {{ row.sort_order }}
                        </span>
                    </div>

                    <div class="space-y-1">
                        <p
                            class="text-sm font-semibold break-words text-slate-900"
                        >
                            {{ row.name }}
                        </p>
                        <p
                            class="font-mono text-sm font-medium break-all text-slate-900"
                        >
                            {{ row.phone }}
                        </p>
                        <p
                            v-if="row.address"
                            class="text-xs leading-relaxed break-words text-slate-600"
                        >
                            {{ row.address }}
                        </p>
                    </div>

                    <div
                        v-if="row.can.update || row.can.delete"
                        class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3"
                    >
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
            </div>
        </template>

        <Dialog
            :open="formDialogOpen"
            @update:open="handleFormDialogOpenChange"
        >
            <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-lg">
                <form class="grid gap-4" @submit.prevent="submitContact">
                    <DialogHeader class="pr-10 text-left">
                        <DialogTitle class="text-slate-900">
                            {{
                                isEditing
                                    ? 'Ubah Kontak Darurat'
                                    : 'Tambah Kontak Darurat'
                            }}
                        </DialogTitle>
                        <DialogDescription class="text-slate-600">
                            {{
                                isEditing
                                    ? `Perbarui informasi kontak darurat ${rtLabel}.`
                                    : 'Kontak baru akan langsung terlihat di halaman Kontak Darurat warga.'
                            }}
                        </DialogDescription>
                    </DialogHeader>

                    <FormField
                        id="category"
                        label="Kategori Kontak"
                        :error="contactForm.errors.category"
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Select
                                v-model="contactForm.category"
                                :disabled="contactForm.processing"
                            >
                                <SelectTrigger
                                    :id="id"
                                    class="min-h-11 w-full rounded-xl bg-white"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                >
                                    <SelectValue
                                        placeholder="Pilih kategori kontak"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in props.categories"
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
                        id="name"
                        label="Nama Layanan atau Kontak"
                        :error="contactForm.errors.name"
                        hint="Maksimal 150 karakter."
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                v-model="contactForm.name"
                                name="name"
                                type="text"
                                maxlength="150"
                                placeholder="Contoh: Puskesmas Sangatta Utara"
                                :disabled="contactForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <FormField
                        id="phone"
                        label="Nomor Telepon atau WhatsApp"
                        :error="contactForm.errors.phone"
                        hint="Isi angka dan tanda +, -, spasi, titik, atau kurung (contoh: 0812-3456-7890 atau 113)."
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                v-model="contactForm.phone"
                                name="phone"
                                type="tel"
                                maxlength="40"
                                placeholder="Contoh: 0812-3456-7890"
                                class="font-mono"
                                :disabled="contactForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <FormField
                        id="address"
                        label="Alamat atau Catatan Lokasi (Opsional)"
                        :error="contactForm.errors.address"
                        hint="Maksimal 500 karakter."
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Textarea
                                :id="id"
                                v-model="contactForm.address"
                                name="address"
                                maxlength="500"
                                rows="3"
                                placeholder="Contoh: Jl. Yos Sudarso, Sangatta Utara"
                                :disabled="contactForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <FormField
                        id="sort_order"
                        label="Urutan Tampil (Opsional)"
                        :error="contactForm.errors.sort_order"
                        hint="Angka lebih kecil tampil lebih atas (0 sampai 10000)."
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                v-model="contactForm.sort_order"
                                name="sort_order"
                                type="number"
                                min="0"
                                max="10000"
                                step="1"
                                :disabled="contactForm.processing"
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
                            :disabled="contactForm.processing"
                            @click="handleFormDialogOpenChange(false)"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="contactForm.processing"
                        >
                            <Spinner v-if="contactForm.processing" />
                            <span>
                                {{
                                    isEditing
                                        ? 'Simpan Perubahan'
                                        : 'Simpan Kontak'
                                }}
                            </span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDialog
            :open="deleteTarget !== null"
            title="Hapus Kontak Darurat?"
            :description="deleteDescription"
            confirm-label="Hapus Kontak"
            cancel-label="Batal"
            variant="destructive"
            :processing="deleteProcessing"
            @update:open="handleDeleteDialogOpenChange"
            @confirm="confirmDelete"
        />
    </div>
</template>
