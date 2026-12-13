<script setup lang="ts">
import { Camera, FileText, RotateCcw, Trash2, Upload } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, useId, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import type { ExistingUploadFile, UploadRules } from '@/types/shared';

const props = withDefaults(
    defineProps<{
        modelValue: File[];
        id?: string;
        rules: UploadRules;
        existingFiles?: ExistingUploadFile[];
        removedExistingIds?: string[];
        progress?: number | null;
        disabled?: boolean;
        acceptCapture?: boolean;
        error?: string;
    }>(),
    {
        id: undefined,
        existingFiles: () => [],
        removedExistingIds: () => [],
        progress: null,
        disabled: false,
        acceptCapture: false,
        error: undefined,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', files: File[]): void;
    (e: 'update:removedExistingIds', ids: string[]): void;
}>();

const EXT_TO_MIMES: Record<string, string[]> = {
    jpg: ['image/jpeg', 'image/jpg'],
    jpeg: ['image/jpeg', 'image/jpg'],
    png: ['image/png'],
    webp: ['image/webp'],
    pdf: ['application/pdf'],
    csv: ['text/csv', 'application/csv', 'application/vnd.ms-excel'],
    xlsx: ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
};

const MIME_TO_EXTS: Record<string, string[]> = {
    'image/jpeg': ['jpg', 'jpeg'],
    'image/jpg': ['jpg', 'jpeg'],
    'image/png': ['png'],
    'image/webp': ['webp'],
    'application/pdf': ['pdf'],
    'text/csv': ['csv'],
    'application/csv': ['csv'],
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet': [
        'xlsx',
    ],
};

const fallbackId = useId();
const inputId = computed(() => props.id ?? `file-upload-${fallbackId}`);
const fileInputRef = ref<HTMLInputElement | null>(null);
const cameraInputRef = ref<HTMLInputElement | null>(null);
const localError = ref<string | null>(null);
const previewUrls = ref<Map<File, string>>(new Map());

const normalizedRules = computed(() => {
    const allowedMimes = new Set<string>();
    const allowedExts = new Set<string>();
    const acceptTokens = new Set<string>();
    const cameraTokens = new Set<string>();
    const displayLabels = new Set<string>();

    for (const rawRule of props.rules.mimes) {
        const token = rawRule.trim().toLowerCase().replace(/^\./, '');

        if (!token) {
            continue;
        }

        if (token.includes('/')) {
            allowedMimes.add(token);
            acceptTokens.add(token);

            if (token === 'image/jpeg') {
                allowedMimes.add('image/jpg');
            }

            if (token.startsWith('image/')) {
                cameraTokens.add(token);
            }

            const mappedExts = MIME_TO_EXTS[token] ?? [];

            for (const ext of mappedExts) {
                allowedExts.add(ext);
                acceptTokens.add(`.${ext}`);
                displayLabels.add(ext.toUpperCase());
            }

            if (mappedExts.length === 0) {
                const sub = token.split('/')[1] ?? token;
                displayLabels.add(sub.toUpperCase());
            }
        } else {
            allowedExts.add(token);
            acceptTokens.add(`.${token}`);
            displayLabels.add(token.toUpperCase());

            const mappedMimes = EXT_TO_MIMES[token] ?? [];

            for (const mime of mappedMimes) {
                allowedMimes.add(mime);
                acceptTokens.add(mime);

                if (mime.startsWith('image/')) {
                    cameraTokens.add(mime);
                }
            }
        }
    }

    return {
        allowedMimes,
        allowedExts,
        acceptAttr: Array.from(acceptTokens).join(','),
        cameraAcceptAttr: Array.from(cameraTokens).join(','),
        allowsImages: cameraTokens.size > 0,
        formatLabel: Array.from(displayLabels).join(', '),
    };
});

const removedSet = computed(() => new Set(props.removedExistingIds));

const activeExistingCount = computed(
    () =>
        props.existingFiles.filter((file) => !removedSet.value.has(file.id))
            .length,
);

const remainingSlots = computed(() =>
    Math.max(
        0,
        props.rules.max_files -
            activeExistingCount.value -
            props.modelValue.length,
    ),
);

const maxSizeLabel = computed(() => formatSizeFromKb(props.rules.max_kb));

const combinedError = computed(() => localError.value ?? props.error);

const normalizedProgress = computed(() => {
    if (props.progress === null || props.progress === undefined) {
        return null;
    }

    return Math.min(100, Math.max(0, Math.round(props.progress)));
});

function formatSizeFromKb(kb: number): string {
    if (kb >= 1024 && kb % 1024 === 0) {
        return `${kb / 1024} MB`;
    }

    if (kb >= 1024) {
        return `${(kb / 1024).toFixed(1).replace('.', ',')} MB`;
    }

    return `${kb} KB`;
}

function formatFileSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    const kb = bytes / 1024;

    if (kb < 1024) {
        return `${Math.round(kb)} KB`;
    }

    return `${(kb / 1024).toFixed(1).replace('.', ',')} MB`;
}

function isImageFile(file: File): boolean {
    if (file.type.toLowerCase().startsWith('image/')) {
        return true;
    }

    const ext = file.name.split('.').pop()?.toLowerCase() ?? '';

    return ['jpg', 'jpeg', 'png', 'webp'].includes(ext);
}

function isAllowedFile(file: File): boolean {
    const ext = file.name.split('.').pop()?.toLowerCase() ?? '';
    const mime = file.type.trim().toLowerCase();
    const { allowedExts, allowedMimes } = normalizedRules.value;

    if (allowedExts.size === 0 && allowedMimes.size === 0) {
        return true;
    }

    if (mime !== '') {
        return allowedMimes.has(mime);
    }

    return ext !== '' && allowedExts.has(ext);
}

function syncPreviewUrls(files: File[]): void {
    const nextSet = new Set(files);

    for (const [file, url] of previewUrls.value.entries()) {
        if (!nextSet.has(file)) {
            URL.revokeObjectURL(url);
            previewUrls.value.delete(file);
        }
    }

    for (const file of files) {
        if (isImageFile(file) && !previewUrls.value.has(file)) {
            previewUrls.value.set(file, URL.createObjectURL(file));
        }
    }
}

function getPreviewUrl(file: File): string | null {
    return previewUrls.value.get(file) ?? null;
}

function handleFileChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const selected = Array.from(input.files ?? []);
    input.value = '';

    if (selected.length === 0) {
        return;
    }

    localError.value = null;

    const maxBytes = props.rules.max_kb * 1024;
    const errors: string[] = [];
    const accepted: File[] = [];
    let available = remainingSlots.value;

    for (const file of selected) {
        if (available <= 0) {
            errors.push(
                `Maksimal ${props.rules.max_files} berkas yang dapat diunggah.`,
            );
            break;
        }

        if (!isAllowedFile(file)) {
            errors.push(
                `Format berkas "${file.name}" tidak didukung. Gunakan ${normalizedRules.value.formatLabel}.`,
            );
            continue;
        }

        if (file.size > maxBytes) {
            errors.push(
                `Ukuran "${file.name}" melebihi batas maksimal ${maxSizeLabel.value}.`,
            );
            continue;
        }

        accepted.push(file);
        available -= 1;
    }

    if (errors.length > 0) {
        localError.value = errors[0];
    }

    if (accepted.length > 0) {
        emit('update:modelValue', [...props.modelValue, ...accepted]);
    }
}

function removeNewFile(index: number): void {
    localError.value = null;
    const next = props.modelValue.filter((_, idx) => idx !== index);
    emit('update:modelValue', next);
}

function toggleRemoveExisting(existingId: string): void {
    if (props.disabled) {
        return;
    }

    if (removedSet.value.has(existingId)) {
        if (
            activeExistingCount.value + props.modelValue.length >=
            props.rules.max_files
        ) {
            localError.value = `Maksimal ${props.rules.max_files} berkas. Hapus berkas baru terlebih dahulu sebelum membatalkan penghapusan.`;

            return;
        }

        localError.value = null;
        emit(
            'update:removedExistingIds',
            props.removedExistingIds.filter((item) => item !== existingId),
        );

        return;
    }

    localError.value = null;
    emit('update:removedExistingIds', [
        ...props.removedExistingIds,
        existingId,
    ]);
}

function openFilePicker(): void {
    if (props.disabled || remainingSlots.value <= 0) {
        return;
    }

    fileInputRef.value?.click();
}

function openCameraPicker(): void {
    if (props.disabled || remainingSlots.value <= 0) {
        return;
    }

    cameraInputRef.value?.click();
}

watch(
    () => props.modelValue,
    (files) => {
        syncPreviewUrls(files);
    },
    { immediate: true, deep: false },
);

onBeforeUnmount(() => {
    for (const url of previewUrls.value.values()) {
        URL.revokeObjectURL(url);
    }

    previewUrls.value.clear();
});
</script>

<template>
    <div class="space-y-3">
        <input
            :id="inputId"
            ref="fileInputRef"
            type="file"
            class="sr-only"
            :accept="normalizedRules.acceptAttr"
            :multiple="rules.max_files > 1"
            :disabled="disabled || remainingSlots <= 0"
            @change="handleFileChange"
        />

        <input
            v-if="acceptCapture && normalizedRules.allowsImages"
            ref="cameraInputRef"
            type="file"
            class="sr-only"
            :accept="normalizedRules.cameraAcceptAttr"
            capture="environment"
            :disabled="disabled || remainingSlots <= 0"
            @change="handleFileChange"
        />

        <div
            class="rounded-2xl border border-dashed border-slate-300 bg-white p-4"
        >
            <div class="flex flex-wrap items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    class="min-h-11 gap-2 rounded-xl border-slate-200 bg-white text-slate-900 hover:bg-slate-50"
                    :disabled="disabled || remainingSlots <= 0"
                    @click="openFilePicker"
                >
                    <Upload class="size-4 text-[#047857]" aria-hidden="true" />
                    <span>Pilih Berkas</span>
                </Button>

                <Button
                    v-if="acceptCapture && normalizedRules.allowsImages"
                    type="button"
                    variant="outline"
                    class="min-h-11 gap-2 rounded-xl border-slate-200 bg-white text-slate-900 hover:bg-slate-50"
                    :disabled="disabled || remainingSlots <= 0"
                    @click="openCameraPicker"
                >
                    <Camera class="size-4 text-[#047857]" aria-hidden="true" />
                    <span>Ambil Foto</span>
                </Button>
            </div>

            <p class="mt-2.5 text-xs leading-relaxed text-slate-500">
                Format: {{ normalizedRules.formatLabel || 'Sesuai aturan' }}.
                Maksimal {{ maxSizeLabel }} per berkas, total maksimal
                {{ rules.max_files }} berkas.
            </p>
        </div>

        <div
            v-if="normalizedProgress !== null"
            class="space-y-1.5 rounded-xl border border-slate-200 bg-white p-3"
        >
            <div class="flex items-center justify-between text-xs">
                <span class="font-medium text-slate-700">
                    Mengunggah berkas...
                </span>
                <span class="font-semibold text-[#047857] tabular-nums">
                    {{ normalizedProgress }}%
                </span>
            </div>
            <div
                role="progressbar"
                :aria-valuenow="normalizedProgress"
                aria-valuemin="0"
                aria-valuemax="100"
                class="h-2 w-full overflow-hidden rounded-full bg-slate-100"
            >
                <div
                    class="h-full rounded-full bg-[#047857] transition-all"
                    :style="{ width: `${normalizedProgress}%` }"
                />
            </div>
        </div>

        <InputError :message="combinedError" />

        <ul
            v-if="existingFiles.length > 0 || modelValue.length > 0"
            class="space-y-2"
        >
            <li
                v-for="existing in existingFiles"
                :key="`existing-${existing.id}`"
                class="flex items-center justify-between gap-3 rounded-xl border p-3"
                :class="
                    removedSet.has(existing.id)
                        ? 'border-red-200 bg-red-50/50'
                        : 'border-slate-200 bg-white'
                "
            >
                <div class="flex min-w-0 items-center gap-3">
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600"
                        aria-hidden="true"
                    >
                        <FileText class="size-5" />
                    </div>

                    <div class="min-w-0">
                        <a
                            v-if="existing.url && !removedSet.has(existing.id)"
                            :href="existing.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="block truncate text-sm font-medium text-[#047857] hover:underline"
                        >
                            {{ existing.name }}
                        </a>
                        <p
                            v-else
                            class="truncate text-sm font-medium"
                            :class="
                                removedSet.has(existing.id)
                                    ? 'text-slate-500 line-through'
                                    : 'text-slate-900'
                            "
                        >
                            {{ existing.name }}
                        </p>

                        <p class="text-xs text-slate-500">
                            <span v-if="removedSet.has(existing.id)">
                                Ditandai untuk dihapus
                            </span>
                            <span v-else-if="existing.sizeLabel">
                                Berkas tersimpan ({{ existing.sizeLabel }})
                            </span>
                            <span v-else>Berkas tersimpan</span>
                        </p>
                    </div>
                </div>

                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    class="min-h-11 shrink-0 gap-1.5 rounded-lg px-3 text-xs sm:min-h-9"
                    :class="
                        removedSet.has(existing.id)
                            ? 'text-slate-700 hover:bg-slate-100'
                            : 'text-red-700 hover:bg-red-50 hover:text-red-800'
                    "
                    :disabled="disabled"
                    @click="toggleRemoveExisting(existing.id)"
                >
                    <RotateCcw
                        v-if="removedSet.has(existing.id)"
                        class="size-3.5"
                        aria-hidden="true"
                    />
                    <Trash2 v-else class="size-3.5" aria-hidden="true" />
                    <span>
                        {{ removedSet.has(existing.id) ? 'Batalkan' : 'Hapus' }}
                    </span>
                </Button>
            </li>

            <li
                v-for="(file, index) in modelValue"
                :key="`${file.name}-${file.size}-${index}`"
                class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <img
                        v-if="getPreviewUrl(file)"
                        :src="getPreviewUrl(file) ?? undefined"
                        :alt="file.name"
                        class="size-12 shrink-0 rounded-lg border border-slate-200 object-cover"
                    />
                    <div
                        v-else
                        class="flex size-12 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600"
                        aria-hidden="true"
                    >
                        <FileText class="size-5" />
                    </div>

                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-slate-900">
                            {{ file.name }}
                        </p>
                        <p class="text-xs text-slate-500">
                            {{ formatFileSize(file.size) }}
                        </p>
                    </div>
                </div>

                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    class="min-h-11 shrink-0 gap-1.5 rounded-lg px-3 text-xs text-red-700 hover:bg-red-50 hover:text-red-800 sm:min-h-9"
                    :disabled="disabled"
                    :aria-label="`Hapus ${file.name}`"
                    @click="removeNewFile(index)"
                >
                    <Trash2 class="size-3.5" aria-hidden="true" />
                    <span>Hapus</span>
                </Button>
            </li>
        </ul>
    </div>
</template>
