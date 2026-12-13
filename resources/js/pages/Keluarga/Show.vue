<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowRight,
    Clock,
    Home,
    Info,
    Pencil,
    Users,
} from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import {
    DateLabel,
    EmptyState,
    FormField,
    MaskedId,
    StatusBadge,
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
import { Input } from '@/components/ui/input';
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
import {
    changeFieldLabel,
    familyRelationshipLabel,
    formatChangeFieldValue,
    genderLabel,
    maritalStatusLabel,
    religionLabel,
    residencyStatusLabel,
} from '@/lib/warga-labels';
import { home } from '@/routes';
import { revealKk, show as showKeluarga } from '@/routes/keluarga';
import { store as storeChangeRequest } from '@/routes/keluarga/change-requests';
import { revealNik } from '@/routes/keluarga/residents';
import type {
    BloodType,
    HouseholdAllowlistField,
    KeluargaShowProps,
    MaritalStatus,
    ResidentAllowlistField,
    ResidentItem,
} from '@/types/pages/Warga';
import { useRtLabel } from '@/lib/rtLabel';

const rtLabel = useRtLabel();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Beranda', href: home() },
            { title: 'Keluarga Saya', href: showKeluarga() },
        ],
    },
});

const props = defineProps<KeluargaShowProps>();

type ChangeAllowlistField = HouseholdAllowlistField | ResidentAllowlistField;

const MARITAL_STATUS_VALUES: readonly MaritalStatus[] = [
    'belum_kawin',
    'kawin',
    'cerai_hidup',
    'cerai_mati',
];

const BLOOD_TYPE_VALUES: readonly BloodType[] = ['A', 'B', 'AB', 'O', '-'];

const maritalStatusOptions = MARITAL_STATUS_VALUES.map((value) => ({
    value,
    label: maritalStatusLabel(value),
}));

const bloodTypeOptions = BLOOD_TYPE_VALUES.map((value) => ({
    value,
    label: value === '-' ? 'Tidak diketahui' : value,
}));

const activeTarget = ref<
    | { scope: 'household' }
    | { scope: 'resident'; resident: ResidentItem }
    | null
>(null);

const changeForm = useForm<{
    resident_public_id: string | null;
    changes: Record<string, string>;
    note: string;
}>({
    resident_public_id: null,
    changes: {},
    note: '',
});

const pendingResidentSet = computed(
    () => new Set(props.pending_targets.resident_public_ids),
);

const householdRegion = computed(() => {
    if (!props.household) {
        return '-';
    }

    const parts = [
        props.household.village,
        props.household.district,
        props.household.regency,
        props.household.province,
    ].filter((part) => part.trim() !== '');

    const base = parts.join(', ');
    const postal = props.household.postal_code?.trim();

    if (!base) {
        return postal || '-';
    }

    return postal ? `${base} (${postal})` : base;
});

const householdWhatsappDisplay = computed(() => {
    const number = props.household?.whatsapp_number?.trim();

    return number ? number : 'Belum diisi';
});

const activeAllowlistFields = computed<readonly ChangeAllowlistField[]>(() => {
    if (!activeTarget.value) {
        return [];
    }

    return activeTarget.value.scope === 'household'
        ? props.allowlist.household
        : props.allowlist.resident;
});

const formErrors = computed(
    () => changeForm.errors as Record<string, string | undefined>,
);

const formBannerError = computed(
    () => formErrors.value.changes ?? formErrors.value.resident_public_id,
);

function normalizeWhatsAppForCompare(
    value: string | null | undefined,
): string | null {
    if (value === null || value === undefined) {
        return null;
    }

    const digits = value.trim().replace(/\D+/g, '');

    if (digits === '') {
        return null;
    }

    if (digits.startsWith('0')) {
        return `62${digits.slice(1)}`;
    }

    if (digits.startsWith('8')) {
        return `62${digits}`;
    }

    return digits;
}

function getCurrentFieldValue(field: ChangeAllowlistField): string | null {
    if (!activeTarget.value) {
        return null;
    }

    if (activeTarget.value.scope === 'household') {
        if (!props.household) {
            return null;
        }

        if (field === 'address') {
            return props.household.address;
        }

        if (field === 'whatsapp_number') {
            return props.household.whatsapp_number;
        }

        return null;
    }

    const resident = activeTarget.value.resident;

    if (
        field === 'education' ||
        field === 'occupation' ||
        field === 'marital_status' ||
        field === 'blood_type'
    ) {
        return resident[field];
    }

    return null;
}

function normalizeForComparison(
    field: ChangeAllowlistField,
    value: string | null | undefined,
): string | null {
    if (field === 'whatsapp_number') {
        return normalizeWhatsAppForCompare(value);
    }

    return (value ?? '').trim();
}

function isFieldChanged(field: ChangeAllowlistField): boolean {
    const currentNormalized = normalizeForComparison(
        field,
        getCurrentFieldValue(field),
    );
    const nextNormalized = normalizeForComparison(
        field,
        changeForm.changes[field] ?? '',
    );

    return currentNormalized !== nextNormalized;
}

const changedPayload = computed<Record<string, string | null>>(() => {
    const payload: Record<string, string | null> = {};

    for (const field of activeAllowlistFields.value) {
        if (!isFieldChanged(field)) {
            continue;
        }

        const trimmed = (changeForm.changes[field] ?? '').trim();

        if (field === 'whatsapp_number') {
            payload[field] = trimmed === '' ? null : trimmed;
        } else {
            payload[field] = trimmed;
        }
    }

    return payload;
});

const hasChanges = computed(() => Object.keys(changedPayload.value).length > 0);

function buildInitialChanges(
    fields: readonly ChangeAllowlistField[],
    source: Partial<Record<ChangeAllowlistField, string | null | undefined>>,
): Record<string, string> {
    const initial: Record<string, string> = {};

    for (const field of fields) {
        initial[field] = source[field] ?? '';
    }

    return initial;
}

function openHouseholdChangeForm(): void {
    if (
        !props.household ||
        !props.can.submit_change_request ||
        props.pending_targets.household ||
        props.allowlist.household.length === 0
    ) {
        return;
    }

    activeTarget.value = { scope: 'household' };
    changeForm.clearErrors();
    changeForm.resident_public_id = null;
    changeForm.changes = buildInitialChanges(props.allowlist.household, {
        address: props.household.address,
        whatsapp_number: props.household.whatsapp_number,
    });
    changeForm.note = '';
}

function openResidentChangeForm(resident: ResidentItem): void {
    if (
        !props.can.submit_change_request ||
        resident.status !== 'aktif' ||
        pendingResidentSet.value.has(resident.public_id) ||
        props.allowlist.resident.length === 0
    ) {
        return;
    }

    activeTarget.value = { scope: 'resident', resident };
    changeForm.clearErrors();
    changeForm.resident_public_id = resident.public_id;
    changeForm.changes = buildInitialChanges(props.allowlist.resident, {
        education: resident.education,
        occupation: resident.occupation,
        marital_status: resident.marital_status,
        blood_type: resident.blood_type,
    });
    changeForm.note = '';
}

function closeChangeForm(): void {
    activeTarget.value = null;
    changeForm.reset();
    changeForm.clearErrors();
}

function handleDialogOpenChange(nextOpen: boolean): void {
    if (!nextOpen) {
        if (changeForm.processing) {
            return;
        }

        closeChangeForm();
    }
}

function submitChangeForm(): void {
    if (!hasChanges.value || changeForm.processing) {
        return;
    }

    changeForm
        .transform((data) => ({
            resident_public_id: data.resident_public_id,
            changes: changedPayload.value,
            note: data.note.trim() !== '' ? data.note.trim() : null,
        }))
        .post(storeChangeRequest().url, {
            preserveScroll: true,
            onSuccess: () => {
                closeChangeForm();
            },
            onError: (errors) => {
                void nextTick(() => {
                    focusFirstError(
                        errors as Record<string, string | undefined>,
                    );
                });
            },
        });
}

function getFieldError(field: ChangeAllowlistField): string | undefined {
    return formErrors.value[`changes.${field}`];
}

function isSelectField(field: ChangeAllowlistField): boolean {
    return field === 'marital_status' || field === 'blood_type';
}

function getSelectOptions(
    field: ChangeAllowlistField,
): { value: string; label: string }[] {
    if (field === 'marital_status') {
        return maritalStatusOptions;
    }

    if (field === 'blood_type') {
        return bloodTypeOptions;
    }

    return [];
}

function getFieldMaxLength(field: ChangeAllowlistField): number | undefined {
    if (field === 'address') {
        return 500;
    }

    if (field === 'whatsapp_number') {
        return 20;
    }

    if (field === 'education') {
        return 50;
    }

    if (field === 'occupation') {
        return 100;
    }

    return undefined;
}

function getFieldPlaceholder(field: ChangeAllowlistField): string {
    if (field === 'address') {
        return 'Contoh: Jl. Yos Sudarso No. 10';
    }

    if (field === 'whatsapp_number') {
        return 'Contoh: 081234567890';
    }

    if (field === 'education') {
        return 'Contoh: SMA, D3, S1';
    }

    if (field === 'occupation') {
        return 'Contoh: Karyawan Swasta, Wiraswasta';
    }

    return '';
}

function getFieldHint(field: ChangeAllowlistField): string | undefined {
    if (field === 'whatsapp_number') {
        return 'Kosongkan jika nomor WhatsApp ingin dihapus.';
    }

    return undefined;
}
</script>

<template>
    <Head title="Keluarga Saya" />

    <div class="mx-auto w-full max-w-5xl space-y-6 px-4 py-6 sm:px-6">
        <header class="space-y-1">
            <h1 class="text-xl font-semibold text-slate-900 sm:text-2xl">
                Keluarga Saya
            </h1>
            <p class="text-sm leading-relaxed text-slate-600">
                Data Kartu Keluarga, anggota keluarga, dan riwayat pengajuan
                perubahan data Anda di {{ rtLabel }}.
            </p>
        </header>

        <EmptyState
            v-if="props.household === null"
            :icon="Home"
            title="Data KK Belum Terhubung"
            description="Akun Anda belum terhubung dengan data Kartu Keluarga. Hubungi Sekretaris RT untuk menghubungkan data KK Anda."
        />

        <template v-else>
            <section
                aria-labelledby="household-profile-heading"
                class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs sm:p-6"
            >
                <div
                    class="flex flex-col gap-4 border-b border-slate-100 pb-5 sm:flex-row sm:items-start sm:justify-between"
                >
                    <div class="min-w-0 space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2
                                id="household-profile-heading"
                                class="text-xs font-semibold tracking-wide text-slate-500 uppercase"
                            >
                                Kartu Keluarga
                            </h2>
                            <StatusBadge
                                module="kk"
                                :status="props.household.status"
                            />
                        </div>

                        <MaskedId
                            :value="props.household.kk_number"
                            :can-reveal="props.can.reveal_kk"
                            :reveal-url="revealKk().url"
                            label="Nomor KK"
                        />
                    </div>

                    <div
                        v-if="
                            props.can.submit_change_request ||
                            props.pending_targets.household
                        "
                        class="flex flex-col items-stretch gap-2 sm:items-end"
                    >
                        <span
                            v-if="props.pending_targets.household"
                            class="inline-flex items-center justify-center gap-1.5 rounded-full border border-amber-200 bg-amber-100 px-3 py-1 text-xs font-medium text-amber-800"
                        >
                            <Clock class="size-3.5" aria-hidden="true" />
                            <span>Perubahan menunggu keputusan</span>
                        </span>

                        <Button
                            v-if="props.can.submit_change_request"
                            type="button"
                            variant="outline"
                            class="min-h-11 rounded-xl border-emerald-700/30 bg-emerald-50/70 text-[#047857] hover:bg-emerald-100/80 hover:text-[#065F46]"
                            :disabled="
                                props.pending_targets.household ||
                                props.allowlist.household.length === 0
                            "
                            @click="openHouseholdChangeForm"
                        >
                            <Pencil class="size-4" aria-hidden="true" />
                            <span>Ajukan Perubahan Data KK</span>
                        </Button>
                    </div>
                </div>

                <dl
                    class="mt-5 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3"
                >
                    <div class="min-w-0">
                        <dt class="text-xs font-medium text-slate-500">
                            Alamat Lengkap
                        </dt>
                        <dd
                            class="mt-1 leading-relaxed font-medium break-words text-slate-900"
                        >
                            {{ props.household.address }}
                        </dd>
                    </div>

                    <div class="min-w-0">
                        <dt class="text-xs font-medium text-slate-500">
                            RT / RW
                        </dt>
                        <dd class="mt-1 font-medium text-slate-900">
                            RT {{ props.household.rt }} / RW
                            {{ props.household.rw }}
                        </dd>
                    </div>

                    <div class="min-w-0">
                        <dt class="text-xs font-medium text-slate-500">
                            Wilayah
                        </dt>
                        <dd
                            class="mt-1 leading-relaxed break-words text-slate-900"
                        >
                            {{ householdRegion }}
                        </dd>
                    </div>

                    <div class="min-w-0">
                        <dt class="text-xs font-medium text-slate-500">
                            Status Domisili
                        </dt>
                        <dd class="mt-1 text-slate-900">
                            {{
                                residencyStatusLabel(
                                    props.household.residency_status,
                                )
                            }}
                        </dd>
                    </div>

                    <div class="min-w-0">
                        <dt class="text-xs font-medium text-slate-500">
                            Nomor WhatsApp
                        </dt>
                        <dd
                            class="mt-1 break-words tabular-nums"
                            :class="
                                props.household.whatsapp_number
                                    ? 'text-slate-900'
                                    : 'text-slate-500'
                            "
                        >
                            {{ householdWhatsappDisplay }}
                        </dd>
                    </div>

                    <div class="min-w-0">
                        <dt class="text-xs font-medium text-slate-500">
                            Tanggal Terdaftar
                        </dt>
                        <dd class="mt-1 text-slate-900">
                            <DateLabel
                                :value="props.household.registered_on"
                                :show-time="false"
                            />
                        </dd>
                    </div>
                </dl>
            </section>

            <section aria-labelledby="residents-heading" class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2
                        id="residents-heading"
                        class="text-lg font-semibold text-slate-900"
                    >
                        Anggota Keluarga ({{ props.residents.length }})
                    </h2>
                </div>

                <EmptyState
                    v-if="props.residents.length === 0"
                    :icon="Users"
                    title="Belum Ada Anggota Keluarga"
                    description="Belum ada data anggota keluarga yang tercatat pada Kartu Keluarga ini."
                />

                <div v-else class="space-y-4">
                    <article
                        v-for="resident in props.residents"
                        :key="resident.public_id"
                        class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs"
                    >
                        <div
                            class="flex flex-col gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-start sm:justify-between"
                        >
                            <div class="min-w-0 space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3
                                        class="text-base font-semibold break-words text-slate-900"
                                    >
                                        {{ resident.full_name }}
                                    </h3>
                                    <span
                                        class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700"
                                    >
                                        {{
                                            familyRelationshipLabel(
                                                resident.family_relationship,
                                            )
                                        }}
                                    </span>
                                    <StatusBadge
                                        module="anggota"
                                        :status="resident.status"
                                    />
                                </div>

                                <div class="min-w-0">
                                    <p class="mb-1 text-xs text-slate-500">
                                        NIK
                                    </p>
                                    <MaskedId
                                        :value="resident.nik"
                                        :can-reveal="resident.can.reveal_nik"
                                        :reveal-url="
                                            revealNik({
                                                resident: resident.public_id,
                                            }).url
                                        "
                                        :label="`NIK ${resident.full_name}`"
                                    />
                                </div>
                            </div>

                            <div
                                v-if="
                                    (props.can.submit_change_request &&
                                        resident.status === 'aktif') ||
                                    pendingResidentSet.has(resident.public_id)
                                "
                                class="flex flex-col items-stretch gap-2 sm:shrink-0 sm:items-end"
                            >
                                <span
                                    v-if="
                                        pendingResidentSet.has(
                                            resident.public_id,
                                        )
                                    "
                                    class="inline-flex items-center justify-center gap-1.5 rounded-full border border-amber-200 bg-amber-100 px-3 py-1 text-xs font-medium text-amber-800"
                                >
                                    <Clock
                                        class="size-3.5"
                                        aria-hidden="true"
                                    />
                                    <span>Pengajuan menunggu keputusan</span>
                                </span>

                                <Button
                                    v-if="
                                        props.can.submit_change_request &&
                                        resident.status === 'aktif'
                                    "
                                    type="button"
                                    variant="outline"
                                    class="min-h-11 rounded-xl border-emerald-700/30 bg-emerald-50/70 text-[#047857] hover:bg-emerald-100/80 hover:text-[#065F46]"
                                    :disabled="
                                        pendingResidentSet.has(
                                            resident.public_id,
                                        ) ||
                                        props.allowlist.resident.length === 0
                                    "
                                    @click="openResidentChangeForm(resident)"
                                >
                                    <Pencil class="size-4" aria-hidden="true" />
                                    <span>Ajukan Perubahan</span>
                                </Button>
                            </div>
                        </div>

                        <dl
                            class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2 lg:grid-cols-3"
                        >
                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-slate-500">
                                    Tempat, Tanggal Lahir
                                </dt>
                                <dd class="mt-0.5 break-words text-slate-900">
                                    {{ resident.birth_place }},
                                    <DateLabel
                                        :value="resident.birth_date"
                                        :show-time="false"
                                    />
                                </dd>
                            </div>

                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-slate-500">
                                    Jenis Kelamin
                                </dt>
                                <dd class="mt-0.5 text-slate-900">
                                    {{ genderLabel(resident.gender) }}
                                </dd>
                            </div>

                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-slate-500">
                                    Agama
                                </dt>
                                <dd class="mt-0.5 text-slate-900">
                                    {{ religionLabel(resident.religion) }}
                                </dd>
                            </div>

                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-slate-500">
                                    Status Perkawinan
                                </dt>
                                <dd class="mt-0.5 text-slate-900">
                                    {{
                                        maritalStatusLabel(
                                            resident.marital_status,
                                        )
                                    }}
                                </dd>
                            </div>

                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-slate-500">
                                    Golongan Darah
                                </dt>
                                <dd class="mt-0.5 text-slate-900">
                                    {{
                                        resident.blood_type === '-'
                                            ? 'Tidak diketahui'
                                            : resident.blood_type
                                    }}
                                </dd>
                            </div>

                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-slate-500">
                                    Pendidikan
                                </dt>
                                <dd class="mt-0.5 break-words text-slate-900">
                                    {{ resident.education || 'Belum diisi' }}
                                </dd>
                            </div>

                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-slate-500">
                                    Pekerjaan
                                </dt>
                                <dd class="mt-0.5 break-words text-slate-900">
                                    {{ resident.occupation || 'Belum diisi' }}
                                </dd>
                            </div>

                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-slate-500">
                                    Kewarganegaraan
                                </dt>
                                <dd class="mt-0.5 text-slate-900">
                                    {{ resident.citizenship }}
                                </dd>
                            </div>

                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-slate-500">
                                    Nama Ayah &amp; Ibu
                                </dt>
                                <dd
                                    class="mt-0.5 space-y-0.5 break-words text-slate-900"
                                >
                                    <p>
                                        Ayah:
                                        {{
                                            resident.father_name ||
                                            'Belum diisi'
                                        }}
                                    </p>
                                    <p>
                                        Ibu:
                                        {{
                                            resident.mother_name ||
                                            'Belum diisi'
                                        }}
                                    </p>
                                </dd>
                            </div>
                        </dl>
                    </article>
                </div>
            </section>

            <section
                aria-labelledby="change-requests-heading"
                class="space-y-4"
            >
                <h2
                    id="change-requests-heading"
                    class="text-lg font-semibold text-slate-900"
                >
                    Riwayat Pengajuan Perubahan ({{
                        props.change_requests.length
                    }})
                </h2>

                <EmptyState
                    v-if="props.change_requests.length === 0"
                    :icon="Clock"
                    title="Belum Ada Pengajuan Perubahan"
                    description="Riwayat pengajuan perubahan data KK maupun anggota keluarga akan ditampilkan di sini."
                />

                <div v-else class="space-y-3">
                    <article
                        v-for="item in props.change_requests"
                        :key="item.public_id"
                        class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs"
                    >
                        <div
                            class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between"
                        >
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3
                                        class="text-base font-semibold break-words text-slate-900"
                                    >
                                        {{
                                            item.scope === 'household'
                                                ? 'Data Kartu Keluarga'
                                                : (item.resident_name ??
                                                  'Anggota Keluarga')
                                        }}
                                    </h3>
                                    <StatusBadge
                                        module="perubahan_data"
                                        :status="item.status"
                                    />
                                </div>

                                <p class="text-xs text-slate-500">
                                    Diajukan pada
                                    <DateLabel :value="item.created_at" />
                                </p>
                            </div>
                        </div>

                        <ul class="space-y-2">
                            <li
                                v-for="(newValue, field) in item.changes"
                                :key="field"
                                class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm"
                            >
                                <p class="text-xs font-medium text-slate-500">
                                    {{ changeFieldLabel(String(field)) }}
                                </p>
                                <div
                                    class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1"
                                >
                                    <span
                                        class="min-w-0 break-words text-slate-600"
                                    >
                                        {{
                                            formatChangeFieldValue(
                                                String(field),
                                                item.current_values[field],
                                            )
                                        }}
                                    </span>
                                    <ArrowRight
                                        class="size-3.5 shrink-0 text-slate-400"
                                        aria-hidden="true"
                                    />
                                    <span class="sr-only">menjadi</span>
                                    <span
                                        class="min-w-0 font-medium break-words text-slate-900"
                                    >
                                        {{
                                            formatChangeFieldValue(
                                                String(field),
                                                newValue,
                                            )
                                        }}
                                    </span>
                                </div>
                            </li>
                        </ul>

                        <div
                            v-if="item.note"
                            class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs leading-relaxed break-words text-slate-700"
                        >
                            <span class="font-semibold text-slate-900">
                                Catatan Anda:
                            </span>
                            {{ item.note }}
                        </div>

                        <div
                            v-if="
                                item.status === 'disetujui' ||
                                item.status === 'ditolak'
                            "
                            class="rounded-xl border px-3.5 py-2.5 text-xs leading-relaxed"
                            :class="
                                item.status === 'ditolak'
                                    ? 'border-red-200 bg-red-50/70 text-red-800'
                                    : 'border-emerald-200 bg-emerald-50/70 text-emerald-900'
                            "
                        >
                            <p class="font-medium">
                                {{
                                    item.status === 'ditolak'
                                        ? 'Ditolak pada'
                                        : 'Disetujui pada'
                                }}
                                <DateLabel :value="item.reviewed_at" />
                            </p>
                            <p v-if="item.review_note" class="mt-1 break-words">
                                <span class="font-semibold">
                                    Catatan Sekretaris:
                                </span>
                                {{ item.review_note }}
                            </p>
                        </div>
                    </article>
                </div>
            </section>
        </template>

        <Dialog
            :open="activeTarget !== null"
            @update:open="handleDialogOpenChange"
        >
            <DialogContent
                class="max-h-[90dvh] overflow-y-auto p-5 sm:max-w-xl sm:p-6"
            >
                <DialogHeader class="pr-8 text-left">
                    <DialogTitle class="text-slate-900">
                        {{
                            activeTarget?.scope === 'household'
                                ? 'Ajukan Perubahan Data KK'
                                : `Ajukan Perubahan Data: ${activeTarget?.resident.full_name ?? ''}`
                        }}
                    </DialogTitle>
                    <DialogDescription class="text-slate-600">
                        {{
                            activeTarget?.scope === 'household'
                                ? 'Periksa nilai saat ini lalu ubah kolom Kartu Keluarga yang perlu diperbarui.'
                                : 'Periksa nilai saat ini lalu ubah kolom data anggota yang perlu diperbarui.'
                        }}
                    </DialogDescription>
                </DialogHeader>

                <div
                    class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-xs leading-relaxed text-slate-700"
                >
                    <Info
                        class="mt-0.5 size-4 shrink-0 text-[#047857]"
                        aria-hidden="true"
                    />
                    <p>
                        Perubahan NIK, No. KK, nama lengkap, dan tanggal lahir
                        dilakukan langsung melalui Sekretaris RT dengan membawa
                        dokumen fisik.
                    </p>
                </div>

                <Alert
                    v-if="formBannerError"
                    :id="formErrors.changes ? 'changes' : 'resident_public_id'"
                    tabindex="-1"
                    variant="destructive"
                    class="rounded-xl border-red-200 bg-red-50 text-red-800"
                >
                    <AlertCircle class="size-4" aria-hidden="true" />
                    <AlertDescription class="text-red-800">
                        {{ formBannerError }}
                    </AlertDescription>
                </Alert>

                <form class="space-y-4" @submit.prevent="submitChangeForm">
                    <div
                        v-for="field in activeAllowlistFields"
                        :key="field"
                        class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/50 p-3.5"
                    >
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <span class="text-sm font-semibold text-slate-900">
                                {{ changeFieldLabel(field) }}
                            </span>
                            <span
                                v-if="isFieldChanged(field)"
                                class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-[#047857]"
                            >
                                Diubah
                            </span>
                        </div>

                        <div
                            class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs"
                        >
                            <span class="font-medium text-slate-500">
                                Nilai saat ini:
                            </span>
                            <span class="break-words text-slate-800">
                                {{
                                    formatChangeFieldValue(
                                        field,
                                        getCurrentFieldValue(field),
                                    )
                                }}
                            </span>
                        </div>

                        <FormField
                            :id="`changes.${field}`"
                            v-slot="{ id, describedBy, invalid }"
                            :label="`Nilai baru (${changeFieldLabel(field)})`"
                            :error="getFieldError(field)"
                            :hint="getFieldHint(field)"
                        >
                            <Select
                                v-if="isSelectField(field)"
                                v-model="changeForm.changes[field]"
                                :disabled="changeForm.processing"
                            >
                                <SelectTrigger
                                    :id="id"
                                    class="w-full"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                >
                                    <SelectValue
                                        :placeholder="`Pilih ${changeFieldLabel(field).toLowerCase()}`"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in getSelectOptions(
                                            field,
                                        )"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>

                            <Input
                                v-else
                                :id="id"
                                v-model="changeForm.changes[field]"
                                :type="
                                    field === 'whatsapp_number' ? 'tel' : 'text'
                                "
                                :inputmode="
                                    field === 'whatsapp_number'
                                        ? 'tel'
                                        : undefined
                                "
                                :maxlength="getFieldMaxLength(field)"
                                :placeholder="getFieldPlaceholder(field)"
                                :disabled="changeForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </FormField>
                    </div>

                    <FormField
                        id="note"
                        v-slot="{ id, describedBy, invalid }"
                        label="Catatan (opsional)"
                        :error="formErrors.note"
                        hint="Tambahkan keterangan pendukung jika diperlukan (maksimal 500 karakter)."
                    >
                        <Textarea
                            :id="id"
                            v-model="changeForm.note"
                            rows="2"
                            maxlength="500"
                            placeholder="Contoh: Pindah rumah ke blok baru atau pembaruan pekerjaan terbaru"
                            :disabled="changeForm.processing"
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid ? 'true' : undefined"
                        />
                    </FormField>

                    <p
                        v-if="!hasChanges"
                        class="rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs font-medium text-amber-800"
                    >
                        Ubah minimal satu kolom dari nilai saat ini untuk
                        mengirim pengajuan.
                    </p>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="secondary"
                            class="min-h-11 rounded-xl"
                            :disabled="changeForm.processing"
                            @click="closeChangeForm"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="changeForm.processing || !hasChanges"
                        >
                            <Spinner v-if="changeForm.processing" />
                            <span>Kirim Pengajuan</span>
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
