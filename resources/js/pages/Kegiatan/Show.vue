<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowLeft,
    CalendarDays,
    Check,
    ChevronLeft,
    ChevronRight,
    ClipboardList,
    ImagePlus,
    Images,
    Lock,
    MapPin,
    Minus,
    Plus,
    X,
} from '@lucide/vue';
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import {
    DateLabel,
    EmptyState,
    FileUpload,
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
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { focusFirstError } from '@/lib/form';
import type { KegiatanShowProps } from '@/types/pages/Informasi';
import type { ExistingUploadFile } from '@/types/shared';

const props = defineProps<KegiatanShowProps>();

function resolveInitialAttending(): boolean {
    return props.my_rsvp ? props.my_rsvp.attending : true;
}

function resolveInitialHeadcount(): number {
    if (props.my_rsvp) {
        return props.my_rsvp.attending
            ? Math.max(1, props.my_rsvp.headcount)
            : 0;
    }

    return props.max_headcount > 0 ? 1 : 0;
}

const form = useForm({
    attending: resolveInitialAttending(),
    headcount: resolveInitialHeadcount(),
});

watch(
    () => [props.event.public_id, props.my_rsvp, props.max_headcount] as const,
    () => {
        form.attending = resolveInitialAttending();
        form.headcount = resolveInitialHeadcount();
        form.clearErrors();
    },
);

function chooseAttending(value: boolean): void {
    form.attending = value;
    form.clearErrors('attending', 'headcount');

    if (!value) {
        form.headcount = 0;

        return;
    }

    if (form.headcount < 1) {
        form.headcount = 1;
    } else if (
        props.max_headcount > 0 &&
        form.headcount > props.max_headcount
    ) {
        form.headcount = props.max_headcount;
    }
}

function adjustHeadcount(delta: number): void {
    if (!form.attending || props.max_headcount < 1 || form.processing) {
        return;
    }

    const current = Number.isFinite(form.headcount) ? form.headcount : 1;
    const next = Math.min(props.max_headcount, Math.max(1, current + delta));
    form.headcount = next;
    form.clearErrors('headcount');
}

function submitRsvp(): void {
    if (!props.can.rsvp || form.processing) {
        return;
    }

    if (!form.attending) {
        form.headcount = 0;
    }

    form.put(`/kegiatan/${props.event.public_id}/kehadiran`, {
        preserveScroll: true,
        onError: () => {
            void nextTick(() =>
                focusFirstError(
                    form.errors as Record<string, string | undefined>,
                ),
            );
        },
    });
}

const documentationPhotos = computed(() => props.documentation?.photos ?? []);

const documentationNotes = computed(() => {
    const raw = props.documentation?.notes;

    return typeof raw === 'string' && raw.trim() !== '' ? raw : null;
});

const hasDocumentationContent = computed(
    () =>
        documentationNotes.value !== null ||
        documentationPhotos.value.length > 0,
);

const showDocumentationSection = computed(
    () =>
        props.event.has_ended ||
        props.documentation !== null ||
        props.can.manage_documentation,
);

const lightboxIndex = ref<number | null>(null);

const activePhoto = computed(() => {
    if (lightboxIndex.value === null) {
        return null;
    }

    return documentationPhotos.value[lightboxIndex.value] ?? null;
});

const lightboxOpen = computed(
    () => lightboxIndex.value !== null && activePhoto.value !== null,
);

const canGoPrev = computed(
    () => lightboxIndex.value !== null && lightboxIndex.value > 0,
);

const canGoNext = computed(
    () =>
        lightboxIndex.value !== null &&
        lightboxIndex.value < documentationPhotos.value.length - 1,
);

function openLightbox(index: number): void {
    if (index < 0 || index >= documentationPhotos.value.length) {
        return;
    }

    lightboxIndex.value = index;
}

function closeLightbox(): void {
    lightboxIndex.value = null;
}

function handleLightboxOpenChange(nextOpen: boolean): void {
    if (!nextOpen) {
        closeLightbox();
    }
}

function showPreviousPhoto(): void {
    if (!canGoPrev.value || lightboxIndex.value === null) {
        return;
    }

    lightboxIndex.value -= 1;
}

function showNextPhoto(): void {
    if (!canGoNext.value || lightboxIndex.value === null) {
        return;
    }

    lightboxIndex.value += 1;
}

function handleLightboxKeydown(event: KeyboardEvent): void {
    if (!lightboxOpen.value) {
        return;
    }

    if (event.key === 'Escape') {
        event.preventDefault();
        closeLightbox();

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
    }
}

function attachLightboxKeydown(): void {
    if (typeof window === 'undefined') {
        return;
    }

    window.addEventListener('keydown', handleLightboxKeydown);
}

function detachLightboxKeydown(): void {
    if (typeof window === 'undefined') {
        return;
    }

    window.removeEventListener('keydown', handleLightboxKeydown);
}

watch(lightboxOpen, (isOpen) => {
    if (isOpen) {
        attachLightboxKeydown();
    } else {
        detachLightboxKeydown();
    }
});

onBeforeUnmount(() => {
    detachLightboxKeydown();
});

const docDialogOpen = ref(false);
const newPhotos = ref<File[]>([]);
const removePhotoIds = ref<string[]>([]);

const docForm = useForm<{
    notes: string;
    photos: File[];
    remove_photo_ids: string[];
}>({
    notes: props.documentation?.notes ?? '',
    photos: [],
    remove_photo_ids: [],
});

const docFormErrors = computed(
    () => docForm.errors as Record<string, string | undefined>,
);

const existingPhotoFiles = computed<ExistingUploadFile[]>(() =>
    documentationPhotos.value.map((photo) => ({
        id: photo.public_id,
        name: photo.original_name || 'Foto dokumentasi',
        url: photo.url,
    })),
);

const allPhotoErrors = computed<string[]>(() => {
    const entries = Object.entries(docFormErrors.value);
    const messages: string[] = [];

    if (
        typeof docFormErrors.value.photos === 'string' &&
        docFormErrors.value.photos.trim() !== ''
    ) {
        messages.push(docFormErrors.value.photos);
    }

    const nestedPhotoEntries = entries.filter(
        ([key, value]) =>
            key.startsWith('photos.') &&
            typeof value === 'string' &&
            value.trim() !== '',
    );

    for (const [key, value] of nestedPhotoEntries) {
        if (!value) {
            continue;
        }

        const rawIndex = key.slice('photos.'.length);
        const parsedIndex = Number.parseInt(rawIndex, 10);

        if (nestedPhotoEntries.length > 1 && Number.isFinite(parsedIndex)) {
            messages.push(`Foto ${parsedIndex + 1}: ${value}`);
        } else {
            messages.push(value);
        }
    }

    if (
        typeof docFormErrors.value.remove_photo_ids === 'string' &&
        docFormErrors.value.remove_photo_ids.trim() !== ''
    ) {
        messages.push(docFormErrors.value.remove_photo_ids);
    }

    for (const [key, value] of entries) {
        if (
            key.startsWith('remove_photo_ids.') &&
            typeof value === 'string' &&
            value.trim() !== ''
        ) {
            messages.push(value);
        }
    }

    return Array.from(new Set(messages));
});

const photoError = computed(() => allPhotoErrors.value[0]);

const extraPhotoErrors = computed(() => allPhotoErrors.value.slice(1));

function normalizeDocumentationErrorKeys(
    errors: Record<string, string | undefined>,
): Record<string, string | undefined> {
    const normalized: Record<string, string | undefined> = { ...errors };

    if (!normalized.photos) {
        const nestedEntry = Object.entries(errors).find(
            ([key, value]) =>
                (key.startsWith('photos.') ||
                    key === 'remove_photo_ids' ||
                    key.startsWith('remove_photo_ids.')) &&
                typeof value === 'string' &&
                value.trim() !== '',
        );

        if (nestedEntry?.[1]) {
            normalized.photos = nestedEntry[1];
        }
    }

    return normalized;
}

function clearDocumentationPhotoErrors(): void {
    const photoErrorKeys = Object.keys(docFormErrors.value).filter(
        (key) =>
            key === 'photos' ||
            key.startsWith('photos.') ||
            key === 'remove_photo_ids' ||
            key.startsWith('remove_photo_ids.') ||
            key === 'event',
    );

    if (photoErrorKeys.length > 0) {
        (docForm.clearErrors as (...fields: string[]) => void)(
            ...photoErrorKeys,
        );
    }
}

watch([newPhotos, removePhotoIds], () => {
    if (!docDialogOpen.value) {
        return;
    }

    clearDocumentationPhotoErrors();

    if (newPhotos.value.length > 0 && docForm.notes.trim() === '') {
        docForm.clearErrors('notes');
    }
});

watch(
    () => [props.event.public_id, props.documentation] as const,
    () => {
        if (!docDialogOpen.value) {
            docForm.notes = props.documentation?.notes ?? '';
            newPhotos.value = [];
            removePhotoIds.value = [];
            docForm.clearErrors();
        }

        if (
            lightboxIndex.value !== null &&
            lightboxIndex.value >= documentationPhotos.value.length
        ) {
            lightboxIndex.value = null;
        }
    },
);

function openDocumentationDialog(): void {
    if (!props.can.manage_documentation) {
        return;
    }

    docForm.clearErrors();
    docForm.notes = props.documentation?.notes ?? '';
    newPhotos.value = [];
    removePhotoIds.value = [];
    docDialogOpen.value = true;
}

function handleDocDialogOpenChange(nextOpen: boolean): void {
    if (docForm.processing && !nextOpen) {
        return;
    }

    docDialogOpen.value = nextOpen;

    if (!nextOpen) {
        newPhotos.value = [];
        removePhotoIds.value = [];
        docForm.clearErrors();
    }
}

function submitDocumentation(): void {
    if (!props.can.manage_documentation || docForm.processing) {
        return;
    }

    docForm
        .transform((data) => ({
            notes: data.notes,
            photos: newPhotos.value,
            remove_photo_ids: removePhotoIds.value,
        }))
        .post(`/pengurus/kegiatan/${props.event.public_id}/dokumentasi`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                docDialogOpen.value = false;
                newPhotos.value = [];
                removePhotoIds.value = [];
                docForm.clearErrors();
            },
            onError: (errors) => {
                void nextTick(() =>
                    focusFirstError(normalizeDocumentationErrorKeys(errors)),
                );
            },
        });
}
</script>

<template>
    <Head :title="props.event.title" />

    <div class="mx-auto w-full max-w-4xl space-y-6 px-4 py-6 sm:px-6">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <Button
                as-child
                variant="outline"
                class="min-h-11 w-full justify-center gap-2 rounded-xl border-slate-200 bg-white px-4 text-slate-800 hover:bg-slate-50 hover:text-slate-900 sm:w-auto"
            >
                <Link href="/kegiatan">
                    <ArrowLeft class="size-4" aria-hidden="true" />
                    <span>Kembali ke Daftar Kegiatan</span>
                </Link>
            </Button>

            <Button
                v-if="props.can.view_recap"
                as-child
                variant="outline"
                class="min-h-11 w-full justify-center gap-2 rounded-xl border-emerald-200 bg-[#ECFDF5] px-4 text-[#047857] hover:bg-[#D1FAE5] hover:text-[#065F46] sm:w-auto"
            >
                <Link
                    :href="`/pengurus/kegiatan/${props.event.public_id}/kehadiran`"
                >
                    <ClipboardList class="size-4" aria-hidden="true" />
                    <span>Lihat Rekap Kehadiran</span>
                </Link>
            </Button>
        </div>

        <article
            class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-7"
        >
            <div class="mb-3 flex flex-wrap items-center gap-2">
                <span
                    v-if="props.event.has_ended"
                    class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700"
                >
                    Selesai
                </span>
                <span
                    v-else-if="props.event.has_started"
                    class="inline-flex items-center rounded-full border border-amber-200 bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800"
                >
                    Berlangsung
                </span>
                <span
                    v-else
                    class="inline-flex items-center rounded-full border border-emerald-200 bg-[#ECFDF5] px-3 py-1 text-xs font-semibold text-[#047857]"
                >
                    Mendatang
                </span>
            </div>

            <h1
                class="text-xl font-bold tracking-tight break-words text-slate-900 sm:text-2xl"
            >
                {{ props.event.title }}
            </h1>

            <dl
                class="mt-4 space-y-2.5 border-t border-slate-100 pt-4 text-sm text-slate-700"
            >
                <div class="flex items-start gap-2.5">
                    <dt class="sr-only">Waktu</dt>
                    <CalendarDays
                        class="mt-0.5 size-4 shrink-0 text-[#047857]"
                        aria-hidden="true"
                    />
                    <dd class="min-w-0 flex-1 break-words">
                        <DateLabel :value="props.event.starts_at" show-time />
                        -
                        <DateLabel :value="props.event.ends_at" show-time />
                    </dd>
                </div>

                <div class="flex items-start gap-2.5">
                    <dt class="sr-only">Lokasi</dt>
                    <MapPin
                        class="mt-0.5 size-4 shrink-0 text-slate-500"
                        aria-hidden="true"
                    />
                    <dd class="min-w-0 flex-1 break-words">
                        {{ props.event.location }}
                    </dd>
                </div>
            </dl>

            <p
                v-if="props.event.description"
                class="mt-5 border-t border-slate-100 pt-5 text-sm leading-relaxed break-words whitespace-pre-line text-slate-700 sm:text-base"
            >
                {{ props.event.description }}
            </p>
        </article>

        <section
            aria-labelledby="event-rsvp-heading"
            class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-7"
        >
            <div class="space-y-1">
                <h2
                    id="event-rsvp-heading"
                    class="text-base font-semibold text-slate-900 sm:text-lg"
                >
                    Konfirmasi Kehadiran KK
                </h2>
                <p class="text-sm text-slate-600">
                    Beri tahu pengurus RT perkiraan jumlah anggota keluarga yang
                    akan hadir pada kegiatan ini.
                </p>
            </div>

            <form
                v-if="props.can.rsvp"
                class="mt-5 space-y-5"
                @submit.prevent="submitRsvp"
            >
                <div class="space-y-2" data-field="attending">
                    <p
                        id="rsvp-attending-label"
                        class="text-sm font-medium text-slate-900"
                    >
                        Status Kehadiran
                    </p>

                    <div
                        id="attending"
                        role="group"
                        aria-labelledby="rsvp-attending-label"
                        class="grid grid-cols-1 gap-3 sm:grid-cols-2"
                    >
                        <button
                            type="button"
                            :aria-pressed="form.attending === true"
                            :disabled="form.processing"
                            class="flex min-h-12 items-center justify-center gap-2 rounded-xl border px-4 py-3 text-sm font-semibold transition-colors focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                            :class="
                                form.attending === true
                                    ? 'border-[#047857] bg-[#ECFDF5] text-[#047857]'
                                    : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                            "
                            @click="chooseAttending(true)"
                        >
                            <Check class="size-4 shrink-0" aria-hidden="true" />
                            <span>Hadir</span>
                        </button>

                        <button
                            type="button"
                            :aria-pressed="form.attending === false"
                            :disabled="form.processing"
                            class="flex min-h-12 items-center justify-center gap-2 rounded-xl border px-4 py-3 text-sm font-semibold transition-colors focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                            :class="
                                form.attending === false
                                    ? 'border-slate-700 bg-slate-100 text-slate-900'
                                    : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                            "
                            @click="chooseAttending(false)"
                        >
                            <X class="size-4 shrink-0" aria-hidden="true" />
                            <span>Tidak Hadir</span>
                        </button>
                    </div>

                    <InputError :message="form.errors.attending" />
                </div>

                <FormField
                    id="headcount"
                    label="Jumlah Anggota yang Hadir"
                    :error="form.errors.headcount"
                    :hint="
                        form.attending
                            ? `Masukkan 1 sampai ${props.max_headcount} orang sesuai anggota aktif KK Anda.`
                            : 'Jumlah kehadiran diatur ke 0 saat memilih Tidak Hadir.'
                    "
                    :required="form.attending"
                >
                    <template #default="{ id, ariaDescribedby, ariaInvalid }">
                        <div class="flex items-center gap-2 sm:max-w-xs">
                            <Button
                                type="button"
                                variant="outline"
                                size="icon"
                                aria-label="Kurangi jumlah hadir"
                                :disabled="
                                    !form.attending ||
                                    form.headcount <= 1 ||
                                    form.processing
                                "
                                class="min-h-11 min-w-11 shrink-0 rounded-xl border-slate-200 bg-white"
                                @click="adjustHeadcount(-1)"
                            >
                                <Minus class="size-4" aria-hidden="true" />
                            </Button>

                            <Input
                                :id="id"
                                name="headcount"
                                type="number"
                                inputmode="numeric"
                                :min="form.attending ? 1 : 0"
                                :max="props.max_headcount"
                                :disabled="!form.attending || form.processing"
                                :aria-describedby="ariaDescribedby"
                                :aria-invalid="ariaInvalid"
                                v-model.number="form.headcount"
                                class="min-h-11 text-center font-semibold tabular-nums"
                            />

                            <Button
                                type="button"
                                variant="outline"
                                size="icon"
                                aria-label="Tambah jumlah hadir"
                                :disabled="
                                    !form.attending ||
                                    form.headcount >= props.max_headcount ||
                                    form.processing
                                "
                                class="min-h-11 min-w-11 shrink-0 rounded-xl border-slate-200 bg-white"
                                @click="adjustHeadcount(1)"
                            >
                                <Plus class="size-4" aria-hidden="true" />
                            </Button>
                        </div>
                    </template>
                </FormField>

                <div
                    class="flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <p
                        v-if="props.my_rsvp?.updated_at"
                        class="text-xs text-slate-600"
                    >
                        Terakhir diperbarui:
                        <DateLabel
                            :value="props.my_rsvp.updated_at"
                            show-time
                            class="font-medium text-slate-800"
                        />
                    </p>
                    <p v-else class="text-xs text-slate-600">
                        Anda dapat memperbarui konfirmasi hingga kegiatan
                        dimulai.
                    </p>

                    <Button
                        type="submit"
                        :disabled="form.processing"
                        class="min-h-11 w-full rounded-xl bg-[#047857] px-5 text-white hover:bg-[#065F46] sm:w-auto"
                    >
                        <Spinner v-if="form.processing" />
                        <span>Simpan Konfirmasi</span>
                    </Button>
                </div>
            </form>

            <div
                v-else
                class="mt-5 space-y-4 rounded-xl border border-slate-200 bg-slate-50 p-4"
            >
                <div class="flex items-start gap-2.5 text-sm text-slate-700">
                    <Lock
                        class="mt-0.5 size-4 shrink-0 text-slate-600"
                        aria-hidden="true"
                    />
                    <p class="min-w-0 flex-1 leading-relaxed">
                        <template v-if="props.event.has_started">
                            Konfirmasi kehadiran sudah ditutup karena kegiatan
                            telah dimulai.
                        </template>
                        <template v-else-if="props.max_headcount <= 0">
                            Konfirmasi kehadiran hanya tersedia untuk akun yang
                            terhubung dengan Kartu Keluarga aktif.
                        </template>
                        <template v-else>
                            Konfirmasi kehadiran tidak tersedia saat ini.
                        </template>
                    </p>
                </div>

                <div
                    class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-3"
                >
                    <template v-if="props.my_rsvp !== null">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-medium text-slate-600">
                                Status terakhir KK Anda:
                            </span>
                            <span
                                class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold"
                                :class="
                                    props.my_rsvp.attending
                                        ? 'border-emerald-200 bg-[#ECFDF5] text-[#047857]'
                                        : 'border-slate-200 bg-white text-slate-700'
                                "
                            >
                                {{
                                    props.my_rsvp.attending
                                        ? `Hadir (${props.my_rsvp.headcount} orang)`
                                        : 'Tidak Hadir'
                                }}
                            </span>
                        </div>

                        <p
                            v-if="props.my_rsvp.updated_at"
                            class="text-xs text-slate-600"
                        >
                            Diperbarui:
                            <DateLabel
                                :value="props.my_rsvp.updated_at"
                                show-time
                            />
                        </p>
                    </template>

                    <p v-else class="text-xs text-slate-600">
                        KK Anda belum mengisi konfirmasi kehadiran untuk
                        kegiatan ini.
                    </p>
                </div>
            </div>
        </section>

        <section
            v-if="showDocumentationSection"
            id="event-documentation"
            aria-labelledby="event-documentation-heading"
            class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-7"
        >
            <div
                class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
            >
                <div class="min-w-0 space-y-1">
                    <h2
                        id="event-documentation-heading"
                        class="text-base font-semibold text-slate-900 sm:text-lg"
                    >
                        Dokumentasi Kegiatan
                    </h2>

                    <p
                        v-if="props.documentation?.updated_at"
                        class="text-xs text-slate-600"
                    >
                        Terakhir diperbarui:
                        <DateLabel
                            :value="props.documentation.updated_at"
                            show-time
                            class="font-medium text-slate-800"
                        />
                    </p>
                </div>

                <Button
                    v-if="props.can.manage_documentation"
                    type="button"
                    class="min-h-11 w-full shrink-0 gap-2 rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] sm:w-auto"
                    @click="openDocumentationDialog"
                >
                    <ImagePlus class="size-4" aria-hidden="true" />
                    <span>{{
                        props.documentation
                            ? 'Perbarui Dokumentasi'
                            : 'Unggah Dokumentasi'
                    }}</span>
                </Button>
            </div>

            <div v-if="hasDocumentationContent" class="mt-5 space-y-5">
                <div
                    v-if="documentationNotes"
                    class="rounded-xl border border-slate-200 bg-slate-50/70 p-4"
                >
                    <h3 class="text-sm font-semibold text-slate-900">
                        Catatan Pelaksanaan
                    </h3>
                    <p
                        class="mt-1.5 text-sm leading-relaxed break-words whitespace-pre-line text-slate-700 sm:text-base"
                    >
                        {{ documentationNotes }}
                    </p>
                </div>

                <div v-if="documentationPhotos.length > 0" class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-semibold text-slate-900">
                            Galeri Foto
                        </h3>
                        <span
                            class="text-xs font-medium text-slate-600 tabular-nums"
                        >
                            {{ documentationPhotos.length }} foto
                        </span>
                    </div>

                    <div
                        class="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-4"
                    >
                        <button
                            v-for="(photo, index) in documentationPhotos"
                            :key="photo.public_id"
                            type="button"
                            class="group relative aspect-[4/3] w-full overflow-hidden rounded-xl border border-slate-200 bg-slate-100 transition-colors hover:border-[#047857] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:ring-offset-2 focus-visible:outline-none active:opacity-90"
                            :aria-label="`Lihat foto ${index + 1} dari ${documentationPhotos.length}: ${photo.original_name || 'Foto dokumentasi kegiatan'}`"
                            @click="openLightbox(index)"
                        >
                            <img
                                :src="photo.url"
                                :alt="
                                    photo.original_name ||
                                    'Foto dokumentasi kegiatan'
                                "
                                :width="photo.width ?? undefined"
                                :height="photo.height ?? undefined"
                                loading="lazy"
                                class="h-full w-full object-cover"
                            />
                        </button>
                    </div>
                </div>
            </div>

            <EmptyState
                v-else-if="props.event.has_ended"
                class="mt-5"
                :icon="Images"
                title="Belum ada dokumentasi kegiatan"
                :description="
                    props.can.manage_documentation
                        ? 'Unggah catatan pelaksanaan atau foto dokumentasi agar warga dapat melihat arsip kegiatan ini.'
                        : 'Dokumentasi kegiatan belum diunggah oleh pengurus RT.'
                "
            >
                <template v-if="props.can.manage_documentation" #action>
                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-11 gap-2 rounded-xl border-emerald-200 bg-[#ECFDF5] px-4 text-[#047857] hover:bg-[#D1FAE5] hover:text-[#065F46]"
                        @click="openDocumentationDialog"
                    >
                        <ImagePlus class="size-4" aria-hidden="true" />
                        <span>Unggah Dokumentasi</span>
                    </Button>
                </template>
            </EmptyState>

            <p v-else class="mt-4 text-sm leading-relaxed text-slate-600">
                Dokumentasi dan catatan hasil kegiatan akan ditampilkan di
                bagian ini setelah kegiatan selesai.
            </p>
        </section>

        <Dialog :open="lightboxOpen" @update:open="handleLightboxOpenChange">
            <DialogContent
                v-if="activePhoto"
                :show-close-button="false"
                class="flex max-h-[95dvh] w-[calc(100%-1rem)] max-w-5xl flex-col gap-0 overflow-hidden rounded-2xl border border-slate-200 bg-white p-0 sm:w-[calc(100%-2rem)]"
            >
                <div
                    class="flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3 sm:px-5"
                >
                    <div class="min-w-0 flex-1">
                        <DialogTitle
                            class="truncate text-sm font-semibold text-slate-900 sm:text-base"
                        >
                            {{
                                activePhoto.original_name ||
                                'Foto dokumentasi kegiatan'
                            }}
                        </DialogTitle>
                        <DialogDescription
                            class="mt-0.5 text-xs text-slate-600 tabular-nums"
                        >
                            Foto {{ (lightboxIndex ?? 0) + 1 }} dari
                            {{ documentationPhotos.length }}
                        </DialogDescription>
                    </div>

                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-11 shrink-0 gap-1.5 rounded-xl border-slate-200 bg-white px-3.5 text-slate-800 hover:bg-slate-50"
                        @click="closeLightbox"
                    >
                        <X class="size-4" aria-hidden="true" />
                        <span>Tutup</span>
                    </Button>
                </div>

                <div
                    class="flex min-h-0 flex-1 items-center justify-center overflow-auto bg-slate-100 p-3 sm:p-5"
                >
                    <img
                        :src="activePhoto.url"
                        :alt="
                            activePhoto.original_name ||
                            'Foto dokumentasi kegiatan'
                        "
                        :width="activePhoto.width ?? undefined"
                        :height="activePhoto.height ?? undefined"
                        loading="lazy"
                        class="h-auto max-h-[65dvh] w-auto max-w-full rounded-lg object-contain sm:max-h-[72dvh]"
                    />
                </div>

                <div
                    class="flex items-center justify-between gap-3 border-t border-slate-200 bg-white px-4 py-3 sm:px-5"
                >
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="!canGoPrev"
                        class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200 bg-white px-4 text-slate-800 hover:bg-slate-50 sm:flex-initial"
                        @click="showPreviousPhoto"
                    >
                        <ChevronLeft class="size-4" aria-hidden="true" />
                        <span>Sebelumnya</span>
                    </Button>

                    <Button
                        type="button"
                        variant="outline"
                        :disabled="!canGoNext"
                        class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200 bg-white px-4 text-slate-800 hover:bg-slate-50 sm:flex-initial"
                        @click="showNextPhoto"
                    >
                        <span>Berikutnya</span>
                        <ChevronRight class="size-4" aria-hidden="true" />
                    </Button>
                </div>
            </DialogContent>
        </Dialog>

        <Dialog
            v-if="props.can.manage_documentation"
            :open="docDialogOpen"
            @update:open="handleDocDialogOpenChange"
        >
            <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-2xl">
                <form class="grid gap-4" @submit.prevent="submitDocumentation">
                    <DialogHeader class="pr-10 text-left">
                        <DialogTitle class="text-slate-900">
                            {{
                                props.documentation
                                    ? 'Perbarui Dokumentasi Kegiatan'
                                    : 'Unggah Dokumentasi Kegiatan'
                            }}
                        </DialogTitle>
                        <DialogDescription class="text-slate-600">
                            Tambahkan catatan pelaksanaan dan foto dokumentasi
                            kegiatan untuk dilihat seluruh warga RT.
                        </DialogDescription>
                    </DialogHeader>

                    <div
                        v-if="docFormErrors.event"
                        id="event"
                        tabindex="-1"
                        role="alert"
                        class="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm text-red-900"
                    >
                        <AlertCircle
                            class="mt-0.5 size-4 shrink-0 text-red-700"
                            aria-hidden="true"
                        />
                        <p class="min-w-0 flex-1">{{ docFormErrors.event }}</p>
                    </div>

                    <FormField
                        id="notes"
                        label="Catatan Pelaksanaan"
                        :error="docFormErrors.notes"
                        hint="Opsional jika mengunggah foto. Maksimal 5.000 karakter."
                    >
                        <template
                            #default="{ id, ariaDescribedby, ariaInvalid }"
                        >
                            <Textarea
                                :id="id"
                                v-model="docForm.notes"
                                name="notes"
                                rows="4"
                                maxlength="5000"
                                placeholder="Tuliskan ringkasan pelaksanaan, hasil kegiatan, atau tindak lanjut"
                                class="rounded-xl"
                                :disabled="docForm.processing"
                                :aria-describedby="ariaDescribedby"
                                :aria-invalid="ariaInvalid"
                                @update:model-value="
                                    docForm.clearErrors('notes')
                                "
                            />
                        </template>
                    </FormField>

                    <div class="grid gap-1.5" data-field="photos">
                        <Label
                            for="documentation-photos-input"
                            class="text-sm font-medium text-slate-900"
                        >
                            Foto Dokumentasi
                        </Label>

                        <p class="text-xs leading-relaxed text-slate-600">
                            Pilih foto dari galeri atau ambil langsung dari
                            kamera. Anda juga dapat menandai foto tersimpan
                            untuk dihapus.
                        </p>

                        <FileUpload
                            id="documentation-photos-input"
                            v-model="newPhotos"
                            v-model:removed-existing-ids="removePhotoIds"
                            :rules="props.upload_rules"
                            :existing-files="existingPhotoFiles"
                            :accept-capture="true"
                            :progress="docForm.progress?.percentage ?? null"
                            :disabled="docForm.processing"
                            :error="photoError"
                        />

                        <ul
                            v-if="extraPhotoErrors.length > 0"
                            class="space-y-1 text-sm text-red-600"
                            role="alert"
                        >
                            <li
                                v-for="(message, errIndex) in extraPhotoErrors"
                                :key="errIndex"
                            >
                                {{ message }}
                            </li>
                        </ul>
                    </div>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="secondary"
                            class="min-h-11 rounded-xl"
                            :disabled="docForm.processing"
                            @click="handleDocDialogOpenChange(false)"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="docForm.processing"
                        >
                            <Spinner v-if="docForm.processing" />
                            <span>
                                {{
                                    docForm.processing
                                        ? 'Menyimpan...'
                                        : 'Simpan Dokumentasi'
                                }}
                            </span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
