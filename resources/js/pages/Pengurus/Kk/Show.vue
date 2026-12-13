<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { createReusableTemplate } from '@vueuse/core';
import {
    AlertTriangle,
    ArrowLeft,
    ArrowLeftRight,
    Calendar,
    Check,
    Copy,
    Info,
    Pencil,
    UserPlus,
    Users,
} from '@lucide/vue';
import { computed, nextTick, onBeforeUnmount, ref } from 'vue';
import {
    DateLabel,
    EmptyState,
    FormField,
    MaskedId,
    Money,
    MonthLabel,
    SecretRevealDialog,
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { focusFirstError } from '@/lib/form';
import {
    familyRelationshipLabel,
    genderLabel,
    maritalStatusLabel,
    populationEventTypeLabel,
    religionLabel,
    residencyStatusLabel,
} from '@/lib/warga-labels';
import {
    index as kkIndex,
    revealKk,
    transferAccount,
    update as kkUpdate,
} from '@/routes/pengurus/kk';
import { update as billingStartUpdate } from '@/routes/pengurus/kk/billing-start';
import { store as kkMutationStore } from '@/routes/pengurus/kk/mutations';
import { store as residentStore } from '@/routes/pengurus/kk/residents';
import {
    revealNik,
    update as residentUpdate,
} from '@/routes/pengurus/residents';
import { store as residentMutationStore } from '@/routes/pengurus/residents/mutations';
import type {
    BloodType,
    Citizenship,
    FamilyRelationship,
    Gender,
    HouseholdStatus,
    MaritalStatus,
    PengurusKkShowProps,
    Religion,
    ResidencyStatus,
    ResidentItem,
} from '@/types/pages/Warga';

const props = defineProps<PengurusKkShowProps>();

function todayWitaDate(): string {
    try {
        return new Intl.DateTimeFormat('en-CA', {
            timeZone: 'Asia/Makassar',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
        }).format(new Date());
    } catch {
        return new Date().toISOString().slice(0, 10);
    }
}

const RESIDENCY_OPTIONS: { value: ResidencyStatus; label: string }[] = [
    { value: 'tetap', label: residencyStatusLabel('tetap') },
    { value: 'pendatang', label: residencyStatusLabel('pendatang') },
];

const HOUSEHOLD_STATUS_OPTIONS: { value: HouseholdStatus; label: string }[] = [
    { value: 'aktif', label: 'Aktif' },
    { value: 'pindah', label: 'Pindah' },
    { value: 'nonaktif', label: 'Nonaktif' },
];

const GENDER_OPTIONS: { value: Gender; label: string }[] = [
    { value: 'L', label: 'Laki-laki' },
    { value: 'P', label: 'Perempuan' },
];

const RELIGION_VALUES: Religion[] = [
    'islam',
    'kristen',
    'katolik',
    'hindu',
    'buddha',
    'konghucu',
    'kepercayaan',
];

const MARITAL_STATUS_VALUES: MaritalStatus[] = [
    'belum_kawin',
    'kawin',
    'cerai_hidup',
    'cerai_mati',
];

const CITIZENSHIP_VALUES: Citizenship[] = ['WNI', 'WNA'];

const BLOOD_TYPE_OPTIONS: { value: BloodType; label: string }[] = [
    { value: 'A', label: 'A' },
    { value: 'B', label: 'B' },
    { value: 'AB', label: 'AB' },
    { value: 'O', label: 'O' },
    { value: '-', label: 'Tidak diketahui' },
];

const FAMILY_RELATIONSHIP_VALUES: FamilyRelationship[] = [
    'kepala_keluarga',
    'suami',
    'istri',
    'anak',
    'menantu',
    'cucu',
    'orang_tua',
    'mertua',
    'famili_lain',
    'lainnya',
];

const NON_HEAD_RELATIONSHIP_VALUES: FamilyRelationship[] =
    FAMILY_RELATIONSHIP_VALUES.filter((rel) => rel !== 'kepala_keluarga');

interface ResidentBiodataModel {
    nik: string;
    full_name: string;
    birth_place: string;
    birth_date: string;
    gender: string;
    religion: string;
    marital_status: string;
    education: string;
    occupation: string;
    citizenship: string;
    blood_type: string;
    family_relationship: string;
    father_name: string;
    mother_name: string;
}

const [DefineResidentFields, ReuseResidentFields] = createReusableTemplate<{
    form: ResidentBiodataModel;
    errors: Record<string, string | undefined>;
    idPrefix: string;
    nikOptional?: boolean;
}>();

const copiedHouseholdId = ref(false);
let copyHouseholdIdTimer: number | null = null;

async function copyHouseholdPublicId(): Promise<void> {
    const valueToCopy = props.household.public_id;
    let success = false;

    if (typeof navigator !== 'undefined' && navigator.clipboard?.writeText) {
        try {
            await navigator.clipboard.writeText(valueToCopy);
            success = true;
        } catch {
            success = false;
        }
    }

    if (!success && typeof document !== 'undefined') {
        const textarea = document.createElement('textarea');
        textarea.value = valueToCopy;
        textarea.setAttribute('readonly', 'true');
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.select();

        try {
            success = document.execCommand('copy');
        } catch {
            success = false;
        } finally {
            document.body.removeChild(textarea);
        }
    }

    if (success) {
        copiedHouseholdId.value = true;
        if (copyHouseholdIdTimer !== null) {
            window.clearTimeout(copyHouseholdIdTimer);
        }
        copyHouseholdIdTimer = window.setTimeout(() => {
            copiedHouseholdId.value = false;
        }, 2500);
    }
}

onBeforeUnmount(() => {
    if (copyHouseholdIdTimer !== null) {
        window.clearTimeout(copyHouseholdIdTimer);
    }
});

const editHouseholdDialogOpen = ref(false);

const householdForm = useForm({
    kk_number: '',
    address: props.household.address,
    rt: props.household.rt,
    rw: props.household.rw,
    village: props.household.village,
    district: props.household.district,
    regency: props.household.regency,
    province: props.household.province,
    postal_code: props.household.postal_code ?? '',
    residency_status: props.household.residency_status as string,
    whatsapp_number: props.household.whatsapp_number ?? '',
    registered_on: props.household.registered_on,
    status: props.household.status as string,
});

function openEditHouseholdDialog(): void {
    householdForm.clearErrors();
    householdForm.kk_number = '';
    householdForm.address = props.household.address;
    householdForm.rt = props.household.rt;
    householdForm.rw = props.household.rw;
    householdForm.village = props.household.village;
    householdForm.district = props.household.district;
    householdForm.regency = props.household.regency;
    householdForm.province = props.household.province;
    householdForm.postal_code = props.household.postal_code ?? '';
    householdForm.residency_status = props.household.residency_status;
    householdForm.whatsapp_number = props.household.whatsapp_number ?? '';
    householdForm.registered_on = props.household.registered_on;
    householdForm.status = props.household.status;
    editHouseholdDialogOpen.value = true;
}

function submitUpdateHousehold(): void {
    householdForm.put(kkUpdate({ household: props.household.public_id }).url, {
        preserveScroll: true,
        onSuccess: () => {
            editHouseholdDialogOpen.value = false;
            householdForm.kk_number = '';
        },
        onError: () => {
            void nextTick(() =>
                focusFirstError(
                    householdForm.errors as Record<string, string | undefined>,
                ),
            );
        },
    });
}

const residentDialogMode = ref<'create' | 'edit' | null>(null);
const editingResident = ref<ResidentItem | null>(null);

const residentDialogOpen = computed({
    get: () => residentDialogMode.value !== null,
    set: (nextOpen: boolean) => {
        if (!nextOpen) {
            residentDialogMode.value = null;
            editingResident.value = null;
        }
    },
});

const residentForm = useForm({
    nik: '',
    full_name: '',
    birth_place: '',
    birth_date: '',
    gender: 'L',
    religion: 'islam',
    marital_status: 'belum_kawin',
    education: '',
    occupation: '',
    citizenship: 'WNI',
    blood_type: '-',
    family_relationship: 'anak',
    father_name: '',
    mother_name: '',
});

function openCreateResidentDialog(): void {
    residentDialogMode.value = 'create';
    editingResident.value = null;
    residentForm.clearErrors();
    residentForm.reset();
}

function openEditResidentDialog(resident: ResidentItem): void {
    residentDialogMode.value = 'edit';
    editingResident.value = resident;
    residentForm.clearErrors();
    residentForm.nik = '';
    residentForm.full_name = resident.full_name;
    residentForm.birth_place = resident.birth_place;
    residentForm.birth_date = resident.birth_date;
    residentForm.gender = resident.gender;
    residentForm.religion = resident.religion;
    residentForm.marital_status = resident.marital_status;
    residentForm.education = resident.education;
    residentForm.occupation = resident.occupation;
    residentForm.citizenship = resident.citizenship;
    residentForm.blood_type = resident.blood_type;
    residentForm.family_relationship = resident.family_relationship;
    residentForm.father_name = resident.father_name;
    residentForm.mother_name = resident.mother_name;
}

function submitResidentForm(): void {
    if (residentDialogMode.value === 'create') {
        residentForm.post(
            residentStore({ household: props.household.public_id }).url,
            {
                preserveScroll: true,
                onSuccess: () => {
                    residentDialogMode.value = null;
                    residentForm.reset();
                },
                onError: () => {
                    void nextTick(() =>
                        focusFirstError(
                            residentForm.errors as Record<
                                string,
                                string | undefined
                            >,
                        ),
                    );
                },
            },
        );

        return;
    }

    if (residentDialogMode.value === 'edit' && editingResident.value) {
        residentForm.put(
            residentUpdate({ resident: editingResident.value.public_id }).url,
            {
                preserveScroll: true,
                onSuccess: () => {
                    residentDialogMode.value = null;
                    editingResident.value = null;
                    residentForm.reset();
                },
                onError: () => {
                    void nextTick(() =>
                        focusFirstError(
                            residentForm.errors as Record<
                                string,
                                string | undefined
                            >,
                        ),
                    );
                },
            },
        );
    }
}

const householdMutationDialogOpen = ref(false);

const householdMutationForm = useForm({
    type: 'lahir',
    occurred_on: todayWitaDate(),
    note: '',
    nik: '',
    full_name: '',
    birth_place: '',
    birth_date: '',
    gender: 'L',
    religion: 'islam',
    marital_status: 'belum_kawin',
    education: '',
    occupation: '',
    citizenship: 'WNI',
    blood_type: '-',
    family_relationship: 'anak',
    father_name: '',
    mother_name: '',
});

function openHouseholdMutationDialog(): void {
    householdMutationForm.clearErrors();
    householdMutationForm.reset();
    householdMutationForm.type = 'lahir';
    householdMutationForm.occurred_on = todayWitaDate();
    householdMutationDialogOpen.value = true;
}

function submitHouseholdMutation(): void {
    householdMutationForm.post(
        kkMutationStore({ household: props.household.public_id }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                householdMutationDialogOpen.value = false;
                householdMutationForm.reset();
                householdMutationForm.occurred_on = todayWitaDate();
            },
            onError: () => {
                void nextTick(() =>
                    focusFirstError(
                        householdMutationForm.errors as Record<
                            string,
                            string | undefined
                        >,
                    ),
                );
            },
        },
    );
}

const mutatingResident = ref<ResidentItem | null>(null);

const residentMutationDialogOpen = computed({
    get: () => mutatingResident.value !== null,
    set: (nextOpen: boolean) => {
        if (!nextOpen) {
            mutatingResident.value = null;
        }
    },
});

const residentMutationForm = useForm({
    type: 'pindah_keluar',
    occurred_on: todayWitaDate(),
    to_household_public_id: '',
    new_family_relationship: '__keep__',
    previous_head_relationship: 'famili_lain',
    note: '',
});

const residentMutationTypeOptions = computed(() => {
    const base = [
        { value: 'meninggal', label: 'Kematian' },
        { value: 'pindah_keluar', label: 'Pindah Keluar' },
        { value: 'pindah_kk', label: 'Pindah KK' },
    ];

    if (mutatingResident.value?.family_relationship !== 'kepala_keluarga') {
        base.push({
            value: 'ganti_kepala',
            label: 'Penggantian Kepala Keluarga',
        });
    }

    return base;
});

const isMutatingCurrentHead = computed(
    () => mutatingResident.value?.family_relationship === 'kepala_keluarga',
);

const residentMutationWarningText = computed(() => {
    switch (residentMutationForm.type) {
        case 'meninggal':
            return 'Status anggota akan diubah menjadi Meninggal. Data anggota tetap tersimpan di arsip penduduk tanpa dihapus.';
        case 'pindah_keluar':
            return 'Status anggota akan diubah menjadi Pindah. Data anggota tetap tersimpan di arsip penduduk tanpa dihapus.';
        case 'pindah_kk':
            return 'Anggota akan dipindahkan ke KK tujuan yang aktif dan tercatat pada riwayat mutasi. Data anggota tetap tersimpan di arsip penduduk tanpa dihapus.';
        case 'ganti_kepala':
            return 'Anggota ini akan menjadi Kepala Keluarga baru dan hubungan kepala keluarga lama diperbarui. Data anggota tetap tersimpan di arsip penduduk tanpa dihapus.';
        default:
            return 'Data anggota tetap tersimpan di arsip penduduk tanpa dihapus.';
    }
});

function openResidentMutationDialog(resident: ResidentItem): void {
    mutatingResident.value = resident;
    residentMutationForm.clearErrors();
    residentMutationForm.type = 'pindah_keluar';
    residentMutationForm.occurred_on = todayWitaDate();
    residentMutationForm.to_household_public_id = '';
    residentMutationForm.new_family_relationship = '__keep__';
    residentMutationForm.previous_head_relationship = 'famili_lain';
    residentMutationForm.note = '';
}

function submitResidentMutation(): void {
    if (!mutatingResident.value) {
        return;
    }

    residentMutationForm
        .transform((data) => ({
            type: data.type,
            occurred_on: data.occurred_on,
            note: data.note,
            to_household_public_id:
                data.type === 'pindah_kk'
                    ? data.to_household_public_id.trim()
                    : '',
            new_family_relationship:
                data.type === 'pindah_kk' &&
                data.new_family_relationship !== '__keep__'
                    ? data.new_family_relationship
                    : '',
            previous_head_relationship:
                data.type === 'ganti_kepala'
                    ? data.previous_head_relationship
                    : '',
        }))
        .post(
            residentMutationStore({
                resident: mutatingResident.value.public_id,
            }).url,
            {
                preserveScroll: true,
                onSuccess: () => {
                    mutatingResident.value = null;
                    residentMutationForm.reset();
                    residentMutationForm.occurred_on = todayWitaDate();
                },
                onError: () => {
                    void nextTick(() =>
                        focusFirstError(
                            residentMutationForm.errors as Record<
                                string,
                                string | undefined
                            >,
                        ),
                    );
                },
            },
        );
}

const transferDialogOpen = ref(false);

const transferCandidates = computed(() =>
    props.residents.filter(
        (resident) =>
            resident.status === 'aktif' &&
            resident.family_relationship !== 'kepala_keluarga',
    ),
);

const transferForm = useForm({
    old_head_reason: 'meninggal',
    occurred_on: todayWitaDate(),
    new_head_public_id: '',
    whatsapp_number: props.household.whatsapp_number ?? '',
    username: '',
    note: '',
});

const transferGeneralError = computed(() => {
    const errors = transferForm.errors as Record<string, string | undefined>;

    return errors.account ?? errors.household ?? null;
});

function openTransferDialog(): void {
    transferForm.clearErrors();
    transferForm.old_head_reason = 'meninggal';
    transferForm.occurred_on = todayWitaDate();
    transferForm.new_head_public_id = '';
    transferForm.whatsapp_number = props.household.whatsapp_number ?? '';
    transferForm.username = '';
    transferForm.note = '';
    transferDialogOpen.value = true;
}

function submitTransferAccount(): void {
    transferForm.post(
        transferAccount({ household: props.household.public_id }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                transferDialogOpen.value = false;
                transferForm.reset('new_head_public_id', 'username', 'note');
            },
            onError: () => {
                void nextTick(() =>
                    focusFirstError(
                        transferForm.errors as Record<
                            string,
                            string | undefined
                        >,
                    ),
                );
            },
        },
    );
}

const billingStartDialogOpen = ref(false);

const billingStartForm = useForm({
    billing_start_month: props.dues_summary.billing_start_month,
});

function openBillingStartDialog(): void {
    billingStartForm.clearErrors();
    billingStartForm.billing_start_month =
        props.dues_summary.billing_start_month;
    billingStartDialogOpen.value = true;
}

function handleBillingStartDialogOpenChange(nextOpen: boolean): void {
    if (billingStartForm.processing && !nextOpen) {
        return;
    }

    billingStartDialogOpen.value = nextOpen;

    if (!nextOpen) {
        billingStartForm.clearErrors();
    }
}

function submitBillingStart(): void {
    billingStartForm.put(
        billingStartUpdate({ household: props.household.public_id }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                billingStartDialogOpen.value = false;
            },
            onError: () => {
                void nextTick(() =>
                    focusFirstError(
                        billingStartForm.errors as Record<
                            string,
                            string | undefined
                        >,
                    ),
                );
            },
        },
    );
}
</script>

<template>
    <Head title="Detail Kartu Keluarga" />

    <SecretRevealDialog />

    <DefineResidentFields v-slot="{ form, errors, idPrefix, nikOptional }">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <FormField
                :id="`${idPrefix}-nik`"
                :label="
                    nikOptional
                        ? 'NIK Baru (opsional, 16 digit)'
                        : 'NIK (16 digit)'
                "
                :error="errors.nik"
                :required="!nikOptional"
            >
                <template #default="{ id, describedBy, invalid }">
                    <Input
                        :id="id"
                        v-model="form.nik"
                        name="nik"
                        type="text"
                        inputmode="numeric"
                        maxlength="16"
                        autocomplete="off"
                        :placeholder="
                            nikOptional
                                ? 'Kosongkan bila tidak berubah'
                                : '16 digit angka sesuai KK/KTP'
                        "
                        :required="!nikOptional"
                        :aria-describedby="describedBy"
                        :aria-invalid="invalid ? 'true' : undefined"
                    />
                </template>
            </FormField>

            <FormField
                :id="`${idPrefix}-full-name`"
                label="Nama Lengkap"
                :error="errors.full_name"
                required
            >
                <template #default="{ id, describedBy, invalid }">
                    <Input
                        :id="id"
                        v-model="form.full_name"
                        name="full_name"
                        type="text"
                        maxlength="150"
                        placeholder="Nama lengkap sesuai KTP"
                        required
                        :aria-describedby="describedBy"
                        :aria-invalid="invalid ? 'true' : undefined"
                    />
                </template>
            </FormField>

            <FormField
                :id="`${idPrefix}-birth-place`"
                label="Tempat Lahir"
                :error="errors.birth_place"
                required
            >
                <template #default="{ id, describedBy, invalid }">
                    <Input
                        :id="id"
                        v-model="form.birth_place"
                        name="birth_place"
                        type="text"
                        maxlength="100"
                        placeholder="Kota atau kabupaten tempat lahir"
                        required
                        :aria-describedby="describedBy"
                        :aria-invalid="invalid ? 'true' : undefined"
                    />
                </template>
            </FormField>

            <FormField
                :id="`${idPrefix}-birth-date`"
                label="Tanggal Lahir"
                :error="errors.birth_date"
                required
            >
                <template #default="{ id, describedBy, invalid }">
                    <Input
                        :id="id"
                        v-model="form.birth_date"
                        name="birth_date"
                        type="date"
                        required
                        :aria-describedby="describedBy"
                        :aria-invalid="invalid ? 'true' : undefined"
                    />
                </template>
            </FormField>

            <FormField
                :id="`${idPrefix}-gender`"
                label="Jenis Kelamin"
                :error="errors.gender"
                required
            >
                <template #default="{ id, describedBy, invalid }">
                    <Select v-model="form.gender">
                        <SelectTrigger
                            :id="id"
                            name="gender"
                            class="min-h-11 w-full"
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid ? 'true' : undefined"
                        >
                            <SelectValue placeholder="Pilih jenis kelamin" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="option in GENDER_OPTIONS"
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
                :id="`${idPrefix}-religion`"
                label="Agama"
                :error="errors.religion"
                required
            >
                <template #default="{ id, describedBy, invalid }">
                    <Select v-model="form.religion">
                        <SelectTrigger
                            :id="id"
                            name="religion"
                            class="min-h-11 w-full"
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid ? 'true' : undefined"
                        >
                            <SelectValue placeholder="Pilih agama" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="religion in RELIGION_VALUES"
                                :key="religion"
                                :value="religion"
                            >
                                {{ religionLabel(religion) }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </template>
            </FormField>

            <FormField
                :id="`${idPrefix}-marital-status`"
                label="Status Perkawinan"
                :error="errors.marital_status"
                required
            >
                <template #default="{ id, describedBy, invalid }">
                    <Select v-model="form.marital_status">
                        <SelectTrigger
                            :id="id"
                            name="marital_status"
                            class="min-h-11 w-full"
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid ? 'true' : undefined"
                        >
                            <SelectValue
                                placeholder="Pilih status perkawinan"
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="status in MARITAL_STATUS_VALUES"
                                :key="status"
                                :value="status"
                            >
                                {{ maritalStatusLabel(status) }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </template>
            </FormField>

            <FormField
                :id="`${idPrefix}-blood-type`"
                label="Golongan Darah"
                :error="errors.blood_type"
                required
            >
                <template #default="{ id, describedBy, invalid }">
                    <Select v-model="form.blood_type">
                        <SelectTrigger
                            :id="id"
                            name="blood_type"
                            class="min-h-11 w-full"
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid ? 'true' : undefined"
                        >
                            <SelectValue placeholder="Pilih golongan darah" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="option in BLOOD_TYPE_OPTIONS"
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
                :id="`${idPrefix}-education`"
                label="Pendidikan Terakhir"
                :error="errors.education"
                required
            >
                <template #default="{ id, describedBy, invalid }">
                    <Input
                        :id="id"
                        v-model="form.education"
                        name="education"
                        type="text"
                        maxlength="50"
                        placeholder="Contoh: SLTA/Sederajat atau S1"
                        required
                        :aria-describedby="describedBy"
                        :aria-invalid="invalid ? 'true' : undefined"
                    />
                </template>
            </FormField>

            <FormField
                :id="`${idPrefix}-occupation`"
                label="Pekerjaan"
                :error="errors.occupation"
                required
            >
                <template #default="{ id, describedBy, invalid }">
                    <Input
                        :id="id"
                        v-model="form.occupation"
                        name="occupation"
                        type="text"
                        maxlength="100"
                        placeholder="Jenis pekerjaan sesuai KTP"
                        required
                        :aria-describedby="describedBy"
                        :aria-invalid="invalid ? 'true' : undefined"
                    />
                </template>
            </FormField>

            <FormField
                :id="`${idPrefix}-citizenship`"
                label="Kewarganegaraan"
                :error="errors.citizenship"
                required
            >
                <template #default="{ id, describedBy, invalid }">
                    <Select v-model="form.citizenship">
                        <SelectTrigger
                            :id="id"
                            name="citizenship"
                            class="min-h-11 w-full"
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid ? 'true' : undefined"
                        >
                            <SelectValue placeholder="Pilih kewarganegaraan" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="citizenship in CITIZENSHIP_VALUES"
                                :key="citizenship"
                                :value="citizenship"
                            >
                                {{ citizenship }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </template>
            </FormField>

            <FormField
                :id="`${idPrefix}-family-relationship`"
                label="Hubungan dalam Keluarga"
                :error="errors.family_relationship"
                required
            >
                <template #default="{ id, describedBy, invalid }">
                    <Select v-model="form.family_relationship">
                        <SelectTrigger
                            :id="id"
                            name="family_relationship"
                            class="min-h-11 w-full"
                            :aria-describedby="describedBy"
                            :aria-invalid="invalid ? 'true' : undefined"
                        >
                            <SelectValue
                                placeholder="Pilih hubungan dalam keluarga"
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="rel in FAMILY_RELATIONSHIP_VALUES"
                                :key="rel"
                                :value="rel"
                            >
                                {{ familyRelationshipLabel(rel) }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </template>
            </FormField>

            <FormField
                :id="`${idPrefix}-father-name`"
                label="Nama Ayah"
                :error="errors.father_name"
                required
            >
                <template #default="{ id, describedBy, invalid }">
                    <Input
                        :id="id"
                        v-model="form.father_name"
                        name="father_name"
                        type="text"
                        maxlength="150"
                        placeholder="Nama lengkap ayah kandung"
                        required
                        :aria-describedby="describedBy"
                        :aria-invalid="invalid ? 'true' : undefined"
                    />
                </template>
            </FormField>

            <FormField
                :id="`${idPrefix}-mother-name`"
                label="Nama Ibu"
                :error="errors.mother_name"
                required
            >
                <template #default="{ id, describedBy, invalid }">
                    <Input
                        :id="id"
                        v-model="form.mother_name"
                        name="mother_name"
                        type="text"
                        maxlength="150"
                        placeholder="Nama lengkap ibu kandung"
                        required
                        :aria-describedby="describedBy"
                        :aria-invalid="invalid ? 'true' : undefined"
                    />
                </template>
            </FormField>
        </div>
    </DefineResidentFields>

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header class="space-y-4">
            <div>
                <Link
                    :href="kkIndex().url"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-xl px-1 text-sm font-medium text-slate-600 transition-colors hover:text-[#047857] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                >
                    <ArrowLeft class="size-4" aria-hidden="true" />
                    <span>Kembali ke Data Kartu Keluarga</span>
                </Link>
            </div>

            <div
                class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between"
            >
                <div class="min-w-0 space-y-2">
                    <h1
                        class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                    >
                        Detail Kartu Keluarga
                    </h1>

                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex max-w-full items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-600"
                        >
                            <span>ID KK:</span>
                            <code
                                class="font-mono font-semibold break-all text-slate-900"
                            >
                                {{ props.household.public_id }}
                            </code>
                        </span>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="min-h-11 gap-1.5 rounded-xl border-slate-200 sm:min-h-9"
                            @click="copyHouseholdPublicId"
                        >
                            <Check
                                v-if="copiedHouseholdId"
                                class="size-3.5 text-[#047857]"
                                aria-hidden="true"
                            />
                            <Copy v-else class="size-3.5" aria-hidden="true" />
                            <span>
                                {{
                                    copiedHouseholdId
                                        ? 'ID KK Tersalin'
                                        : 'Salin ID KK'
                                }}
                            </span>
                        </Button>
                    </div>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                    <Button
                        v-if="props.can.update_household"
                        type="button"
                        variant="outline"
                        class="min-h-11 w-full gap-2 rounded-xl border-slate-200 sm:w-auto"
                        @click="openEditHouseholdDialog"
                    >
                        <Pencil class="size-4" aria-hidden="true" />
                        <span>Ubah KK</span>
                    </Button>

                    <Button
                        v-if="props.can.create_resident"
                        type="button"
                        class="min-h-11 w-full gap-2 rounded-xl bg-[#047857] text-white hover:bg-[#065F46] sm:w-auto"
                        @click="openCreateResidentDialog"
                    >
                        <UserPlus class="size-4" aria-hidden="true" />
                        <span>Tambah Anggota</span>
                    </Button>

                    <Button
                        v-if="props.can.record_mutation"
                        type="button"
                        variant="outline"
                        class="min-h-11 w-full gap-2 rounded-xl border-slate-200 sm:w-auto"
                        @click="openHouseholdMutationDialog"
                    >
                        <Users class="size-4" aria-hidden="true" />
                        <span>Catat Mutasi Masuk/Lahir</span>
                    </Button>

                    <Button
                        v-if="props.can.transfer_account"
                        type="button"
                        variant="outline"
                        class="min-h-11 w-full gap-2 rounded-xl border-slate-200 sm:w-auto"
                        @click="openTransferDialog"
                    >
                        <ArrowLeftRight class="size-4" aria-hidden="true" />
                        <span>Alihkan Akun KK</span>
                    </Button>
                </div>
            </div>
        </header>

        <section
            aria-labelledby="household-info-heading"
            class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6"
        >
            <div
                class="flex flex-col gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="space-y-1">
                    <h2
                        id="household-info-heading"
                        class="text-xs font-medium text-slate-600"
                    >
                        Nomor Kartu Keluarga
                    </h2>
                    <MaskedId
                        :value="props.household.kk_number"
                        :can-reveal="props.can.reveal_kk"
                        :reveal-url="
                            revealKk({ household: props.household.public_id })
                                .url
                        "
                        label="Nomor KK"
                    />
                </div>

                <div class="self-start sm:self-center">
                    <StatusBadge module="kk" :status="props.household.status" />
                </div>
            </div>

            <dl
                class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3"
            >
                <div class="min-w-0 sm:col-span-2 lg:col-span-1">
                    <dt class="text-xs font-medium text-slate-500">Alamat</dt>
                    <dd class="mt-1 break-words text-slate-900">
                        {{ props.household.address }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-slate-500">RT / RW</dt>
                    <dd class="mt-1 text-slate-900">
                        RT {{ props.household.rt }} / RW
                        {{ props.household.rw }}
                    </dd>
                </div>

                <div class="min-w-0">
                    <dt class="text-xs font-medium text-slate-500">Wilayah</dt>
                    <dd class="mt-1 break-words text-slate-900">
                        {{ props.household.village }},
                        {{ props.household.district }},
                        {{ props.household.regency }},
                        {{ props.household.province }}
                        <span v-if="props.household.postal_code">
                            ({{ props.household.postal_code }})
                        </span>
                    </dd>
                </div>

                <div>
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

                <div>
                    <dt class="text-xs font-medium text-slate-500">
                        Nomor WhatsApp
                    </dt>
                    <dd class="mt-1 font-mono text-slate-900 tabular-nums">
                        {{ props.household.whatsapp_number ?? '-' }}
                    </dd>
                </div>

                <div>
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

                <div class="min-w-0 sm:col-span-2 lg:col-span-3">
                    <dt class="text-xs font-medium text-slate-500">
                        Akun Login KK
                    </dt>
                    <dd class="mt-1.5 space-y-2">
                        <div
                            v-if="props.household.account"
                            class="flex flex-wrap items-center gap-2"
                        >
                            <span
                                class="font-mono text-sm font-medium text-slate-900"
                            >
                                @{{ props.household.account.username }}
                            </span>
                            <span
                                class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                                :class="
                                    props.household.account.is_active
                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                        : 'border-slate-200 bg-slate-100 text-slate-700'
                                "
                            >
                                {{
                                    props.household.account.is_active
                                        ? 'Akun Aktif'
                                        : 'Akun Nonaktif'
                                }}
                            </span>
                            <span
                                v-if="props.household.account.is_ketua"
                                class="inline-flex items-center rounded-full border border-amber-200 bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800"
                            >
                                Ketua RT
                            </span>
                            <span
                                v-else-if="
                                    props.household.account.has_pengurus_role
                                "
                                class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700"
                            >
                                Pengurus
                            </span>
                        </div>
                        <span v-else class="text-sm text-slate-600">
                            Belum ada akun
                        </span>

                        <div
                            v-if="
                                props.household.account?.is_ketua &&
                                !props.can.transfer_account
                            "
                            class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs leading-relaxed text-amber-900"
                        >
                            <Info
                                class="mt-0.5 size-4 shrink-0 text-amber-700"
                                aria-hidden="true"
                            />
                            <p>
                                Akun ini sedang menjabat sebagai Ketua RT. Serah
                                terima jabatan Ketua harus dilakukan lebih dulu
                                di halaman
                                <span class="font-mono font-semibold"
                                    >/pengurus/akun</span
                                >
                                sebelum pengalihan akun KK dapat dilakukan.
                            </p>
                        </div>
                    </dd>
                </div>
            </dl>
        </section>

        <section
            aria-labelledby="dues-summary-heading"
            class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6"
        >
            <div
                class="flex flex-col gap-1 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <h2
                    id="dues-summary-heading"
                    class="text-base font-semibold text-slate-900"
                >
                    Ringkasan Iuran
                </h2>
                <p class="text-xs text-slate-600">
                    Posisi hingga
                    <MonthLabel :value="props.dues_summary.as_of_month" />
                </p>
            </div>

            <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <dt class="text-xs font-medium text-slate-600">
                        Bulan Mulai Tagihan
                    </dt>
                    <dd class="mt-1 text-base font-semibold text-slate-900">
                        <MonthLabel
                            :value="props.dues_summary.billing_start_month"
                        />
                    </dd>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <dt class="text-xs font-medium text-slate-600">
                        Total Tunggakan
                    </dt>
                    <dd
                        class="mt-1 flex flex-wrap items-baseline gap-2 text-base font-semibold text-slate-900"
                    >
                        <Money
                            :amount="props.dues_summary.total_arrears_amount"
                        />
                        <span class="text-xs font-normal text-slate-600">
                            ({{ props.dues_summary.total_arrears_months }}
                            tagihan)
                        </span>
                    </dd>
                </div>
            </dl>

            <div
                v-if="props.dues_summary.by_type.length > 0"
                class="mt-4 space-y-2"
            >
                <p class="text-xs font-semibold text-slate-600">
                    Rincian per Jenis Iuran
                </p>
                <div
                    class="divide-y divide-slate-100 rounded-xl border border-slate-200"
                >
                    <div
                        v-for="item in props.dues_summary.by_type"
                        :key="item.dues_type_public_id"
                        class="flex flex-col gap-1 px-4 py-3 text-sm sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0">
                            <p class="font-medium text-slate-900">
                                {{ item.dues_type_name }}
                            </p>
                            <p class="text-xs text-slate-600">
                                {{
                                    item.unpaid_count > 0
                                        ? `${item.unpaid_count} bulan belum lunas`
                                        : 'Tidak ada tunggakan'
                                }}
                            </p>
                        </div>
                        <Money
                            :amount="item.arrears_amount"
                            class="font-semibold text-slate-900"
                        />
                    </div>
                </div>
            </div>

            <div
                v-if="props.can.update_billing_start"
                class="mt-4 flex flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="min-w-0 space-y-0.5">
                    <p class="text-sm font-medium text-slate-900">
                        Pengaturan Mulai Tagihan Iuran
                    </p>
                    <p class="text-xs leading-relaxed text-slate-600">
                        Bulan sebelum bulan mulai tagihan ditandai Tidak
                        Ditagih. Anda dapat memundurkan bulan untuk mencatat
                        tunggakan lama.
                    </p>
                </div>
                <Button
                    type="button"
                    variant="outline"
                    class="min-h-11 shrink-0 gap-1.5 rounded-xl border-slate-200 bg-white text-slate-900 hover:bg-slate-100"
                    @click="openBillingStartDialog"
                >
                    <Calendar class="size-4" aria-hidden="true" />
                    <span>Ubah Bulan Mulai Tagihan</span>
                </Button>
            </div>
        </section>

        <section aria-labelledby="residents-heading" class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <h2
                    id="residents-heading"
                    class="text-base font-semibold text-slate-900"
                >
                    Anggota Keluarga ({{ props.residents.length }})
                </h2>
            </div>

            <EmptyState
                v-if="props.residents.length === 0"
                title="Belum ada anggota keluarga"
                description="Belum ada warga yang terdaftar pada Kartu Keluarga ini."
            >
                <template v-if="props.can.create_resident" #action>
                    <Button
                        type="button"
                        class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                        @click="openCreateResidentDialog"
                    >
                        Tambah Anggota Pertama
                    </Button>
                </template>
            </EmptyState>

            <div v-else class="space-y-3">
                <article
                    v-for="resident in props.residents"
                    :key="resident.public_id"
                    class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5"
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
                                    class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-xs font-medium text-slate-700"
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

                            <MaskedId
                                :value="resident.nik"
                                :can-reveal="resident.can.reveal_nik"
                                :reveal-url="
                                    revealNik({ resident: resident.public_id })
                                        .url
                                "
                                :label="`NIK ${resident.full_name}`"
                            />
                        </div>

                        <div
                            v-if="
                                resident.can.update ||
                                (props.can.record_mutation &&
                                    resident.can.mutate)
                            "
                            class="flex flex-wrap gap-2"
                        >
                            <Button
                                v-if="resident.can.update"
                                type="button"
                                variant="outline"
                                class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200 sm:flex-none"
                                @click="openEditResidentDialog(resident)"
                            >
                                <Pencil class="size-3.5" aria-hidden="true" />
                                <span>Ubah</span>
                            </Button>

                            <Button
                                v-if="
                                    props.can.record_mutation &&
                                    resident.can.mutate
                                "
                                type="button"
                                variant="outline"
                                class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200 sm:flex-none"
                                @click="openResidentMutationDialog(resident)"
                            >
                                <ArrowLeftRight
                                    class="size-3.5"
                                    aria-hidden="true"
                                />
                                <span>Catat Mutasi</span>
                            </Button>
                        </div>
                    </div>

                    <dl
                        class="mt-4 grid grid-cols-1 gap-x-4 gap-y-3 text-xs sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <div>
                            <dt class="text-slate-500">
                                Tempat, Tanggal Lahir
                            </dt>
                            <dd class="mt-0.5 font-medium text-slate-900">
                                {{ resident.birth_place }},
                                <DateLabel
                                    :value="resident.birth_date"
                                    :show-time="false"
                                />
                            </dd>
                        </div>

                        <div>
                            <dt class="text-slate-500">Jenis Kelamin</dt>
                            <dd class="mt-0.5 font-medium text-slate-900">
                                {{ genderLabel(resident.gender) }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-slate-500">Agama</dt>
                            <dd class="mt-0.5 font-medium text-slate-900">
                                {{ religionLabel(resident.religion) }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-slate-500">Status Perkawinan</dt>
                            <dd class="mt-0.5 font-medium text-slate-900">
                                {{
                                    maritalStatusLabel(resident.marital_status)
                                }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-slate-500">Golongan Darah</dt>
                            <dd class="mt-0.5 font-medium text-slate-900">
                                {{
                                    resident.blood_type === '-'
                                        ? 'Tidak diketahui'
                                        : resident.blood_type
                                }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-slate-500">Pendidikan</dt>
                            <dd class="mt-0.5 font-medium text-slate-900">
                                {{ resident.education }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-slate-500">Pekerjaan</dt>
                            <dd class="mt-0.5 font-medium text-slate-900">
                                {{ resident.occupation }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-slate-500">Kewarganegaraan</dt>
                            <dd class="mt-0.5 font-medium text-slate-900">
                                {{ resident.citizenship }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-slate-500">
                                Orang Tua (Ayah / Ibu)
                            </dt>
                            <dd
                                class="mt-0.5 font-medium break-words text-slate-900"
                            >
                                {{ resident.father_name }} /
                                {{ resident.mother_name }}
                            </dd>
                        </div>

                        <div
                            v-if="
                                resident.status !== 'aktif' &&
                                resident.status_changed_on
                            "
                        >
                            <dt class="text-slate-500">
                                Tanggal Perubahan Status
                            </dt>
                            <dd class="mt-0.5 font-medium text-slate-900">
                                <DateLabel
                                    :value="resident.status_changed_on"
                                    :show-time="false"
                                />
                            </dd>
                        </div>
                    </dl>
                </article>
            </div>
        </section>

        <section aria-labelledby="mutations-history-heading" class="space-y-4">
            <h2
                id="mutations-history-heading"
                class="text-base font-semibold text-slate-900"
            >
                Riwayat Mutasi ({{ props.population_events.length }})
            </h2>

            <EmptyState
                v-if="props.population_events.length === 0"
                title="Belum ada riwayat mutasi"
                description="Catatan kelahiran, kematian, pindah masuk, pindah keluar, pindah KK, dan penggantian kepala keluarga akan tampil di sini."
            />

            <div v-else class="space-y-3">
                <article
                    v-for="event in props.population_events"
                    :key="event.id"
                    class="rounded-2xl border border-slate-200 bg-white p-4"
                >
                    <div
                        class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between"
                    >
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-[#047857]"
                                >
                                    {{ populationEventTypeLabel(event.type) }}
                                </span>
                                <h3
                                    class="text-sm font-semibold break-words text-slate-900"
                                >
                                    {{ event.resident_name }}
                                </h3>
                            </div>

                            <p
                                v-if="
                                    event.from_household_public_id ||
                                    event.to_household_public_id
                                "
                                class="font-mono text-xs break-all text-slate-600"
                            >
                                <span v-if="event.from_household_public_id">
                                    Dari KK:
                                    {{ event.from_household_public_id }}
                                </span>
                                <span
                                    v-if="
                                        event.from_household_public_id &&
                                        event.to_household_public_id
                                    "
                                >
                                    ,
                                </span>
                                <span v-if="event.to_household_public_id">
                                    Ke KK: {{ event.to_household_public_id }}
                                </span>
                            </p>

                            <p
                                v-if="event.note"
                                class="text-xs leading-relaxed break-words text-slate-700"
                            >
                                {{ event.note }}
                            </p>
                        </div>

                        <div
                            class="shrink-0 text-xs text-slate-600 sm:text-right"
                        >
                            <p class="font-medium text-slate-800">
                                <DateLabel
                                    :value="event.occurred_on"
                                    :show-time="false"
                                />
                            </p>
                            <p class="mt-0.5">
                                Dicatat oleh
                                {{ event.recorded_by_username ?? 'Sistem' }}
                            </p>
                        </div>
                    </div>
                </article>
            </div>
        </section>

        <!-- Dialog Ubah KK -->
        <Dialog
            v-if="props.can.update_household"
            v-model:open="editHouseholdDialogOpen"
        >
            <DialogContent class="max-h-[85dvh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader class="pr-10 text-left">
                    <DialogTitle class="text-slate-900">
                        Ubah Data Kartu Keluarga
                    </DialogTitle>
                    <DialogDescription class="text-slate-600">
                        Perbarui alamat, wilayah, status domisili, nomor
                        WhatsApp, atau nomor Kartu Keluarga.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitUpdateHousehold">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="edit-kk-number"
                            label="Nomor KK Baru (opsional)"
                            :error="householdForm.errors.kk_number"
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model="householdForm.kk_number"
                                    name="kk_number"
                                    type="text"
                                    inputmode="numeric"
                                    maxlength="16"
                                    autocomplete="off"
                                    placeholder="Kosongkan bila tidak berubah"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>

                        <FormField
                            id="edit-kk-status"
                            label="Status KK"
                            :error="householdForm.errors.status"
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Select v-model="householdForm.status">
                                    <SelectTrigger
                                        :id="id"
                                        name="status"
                                        class="min-h-11 w-full"
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    >
                                        <SelectValue
                                            placeholder="Pilih status KK"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="option in HOUSEHOLD_STATUS_OPTIONS"
                                            :key="option.value"
                                            :value="option.value"
                                        >
                                            {{ option.label }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </template>
                        </FormField>

                        <div class="sm:col-span-2">
                            <FormField
                                id="edit-kk-address"
                                label="Alamat Lengkap"
                                :error="householdForm.errors.address"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="householdForm.address"
                                        name="address"
                                        type="text"
                                        maxlength="500"
                                        required
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>
                        </div>

                        <FormField
                            id="edit-kk-rt"
                            label="RT"
                            :error="householdForm.errors.rt"
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model="householdForm.rt"
                                    name="rt"
                                    type="text"
                                    maxlength="3"
                                    required
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>

                        <FormField
                            id="edit-kk-rw"
                            label="RW"
                            :error="householdForm.errors.rw"
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model="householdForm.rw"
                                    name="rw"
                                    type="text"
                                    maxlength="3"
                                    required
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>

                        <FormField
                            id="edit-kk-village"
                            label="Kelurahan / Desa"
                            :error="householdForm.errors.village"
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model="householdForm.village"
                                    name="village"
                                    type="text"
                                    maxlength="100"
                                    required
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>

                        <FormField
                            id="edit-kk-district"
                            label="Kecamatan"
                            :error="householdForm.errors.district"
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model="householdForm.district"
                                    name="district"
                                    type="text"
                                    maxlength="100"
                                    required
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>

                        <FormField
                            id="edit-kk-regency"
                            label="Kabupaten / Kota"
                            :error="householdForm.errors.regency"
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model="householdForm.regency"
                                    name="regency"
                                    type="text"
                                    maxlength="100"
                                    required
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>

                        <FormField
                            id="edit-kk-province"
                            label="Provinsi"
                            :error="householdForm.errors.province"
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model="householdForm.province"
                                    name="province"
                                    type="text"
                                    maxlength="100"
                                    required
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>

                        <FormField
                            id="edit-kk-postal-code"
                            label="Kode Pos (opsional)"
                            :error="householdForm.errors.postal_code"
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model="householdForm.postal_code"
                                    name="postal_code"
                                    type="text"
                                    inputmode="numeric"
                                    maxlength="10"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>

                        <FormField
                            id="edit-kk-residency-status"
                            label="Status Domisili"
                            :error="householdForm.errors.residency_status"
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Select
                                    v-model="householdForm.residency_status"
                                >
                                    <SelectTrigger
                                        :id="id"
                                        name="residency_status"
                                        class="min-h-11 w-full"
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    >
                                        <SelectValue
                                            placeholder="Pilih status domisili"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="option in RESIDENCY_OPTIONS"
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
                            id="edit-kk-whatsapp"
                            label="Nomor WhatsApp (opsional)"
                            :error="householdForm.errors.whatsapp_number"
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model="householdForm.whatsapp_number"
                                    name="whatsapp_number"
                                    type="text"
                                    inputmode="tel"
                                    maxlength="20"
                                    placeholder="628..."
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>

                        <FormField
                            id="edit-kk-registered-on"
                            label="Tanggal Terdaftar"
                            :error="householdForm.errors.registered_on"
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model="householdForm.registered_on"
                                    name="registered_on"
                                    type="date"
                                    required
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>
                    </div>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-11 rounded-xl border-slate-200"
                            :disabled="householdForm.processing"
                            @click="editHouseholdDialogOpen = false"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="householdForm.processing"
                        >
                            {{
                                householdForm.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Perubahan'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Dialog Tambah / Ubah Anggota -->
        <Dialog v-model:open="residentDialogOpen">
            <DialogContent class="max-h-[85dvh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader class="pr-10 text-left">
                    <DialogTitle class="text-slate-900">
                        {{
                            residentDialogMode === 'edit'
                                ? `Ubah Data Anggota (${editingResident?.full_name ?? ''})`
                                : 'Tambah Anggota Keluarga'
                        }}
                    </DialogTitle>
                    <DialogDescription class="text-slate-600">
                        {{
                            residentDialogMode === 'edit'
                                ? 'Perbarui biodata anggota sesuai dokumen kependudukan. Kosongkan NIK bila tidak ada perubahan.'
                                : 'Lengkapi seluruh biodata anggota baru yang tercatat dalam Kartu Keluarga ini.'
                        }}
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitResidentForm">
                    <ReuseResidentFields
                        :form="residentForm"
                        :errors="residentForm.errors"
                        id-prefix="resident-crud"
                        :nik-optional="residentDialogMode === 'edit'"
                    />

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-11 rounded-xl border-slate-200"
                            :disabled="residentForm.processing"
                            @click="residentDialogOpen = false"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="residentForm.processing"
                        >
                            {{
                                residentForm.processing
                                    ? 'Menyimpan...'
                                    : residentDialogMode === 'edit'
                                      ? 'Simpan Perubahan'
                                      : 'Simpan Anggota'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Dialog Mutasi KK (Kelahiran / Pindah Masuk) -->
        <Dialog
            v-if="props.can.record_mutation"
            v-model:open="householdMutationDialogOpen"
        >
            <DialogContent class="max-h-[85dvh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader class="pr-10 text-left">
                    <DialogTitle class="text-slate-900">
                        Catat Mutasi Masuk / Kelahiran
                    </DialogTitle>
                    <DialogDescription class="text-slate-600">
                        Tambahkan anggota baru akibat kelahiran atau pindah
                        masuk sekaligus mencatat riwayat mutasi kependudukan.
                    </DialogDescription>
                </DialogHeader>

                <form
                    class="space-y-5"
                    @submit.prevent="submitHouseholdMutation"
                >
                    <div
                        class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:grid-cols-2"
                    >
                        <FormField
                            id="kk-mutation-type"
                            label="Jenis Mutasi"
                            :error="householdMutationForm.errors.type"
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Select v-model="householdMutationForm.type">
                                    <SelectTrigger
                                        :id="id"
                                        name="type"
                                        class="min-h-11 w-full bg-white"
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    >
                                        <SelectValue
                                            placeholder="Pilih jenis mutasi"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="lahir">
                                            Kelahiran
                                        </SelectItem>
                                        <SelectItem value="pindah_masuk">
                                            Pindah Masuk
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </template>
                        </FormField>

                        <FormField
                            id="kk-mutation-occurred-on"
                            label="Tanggal Peristiwa"
                            :error="householdMutationForm.errors.occurred_on"
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model="householdMutationForm.occurred_on"
                                    name="occurred_on"
                                    type="date"
                                    required
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>

                        <div class="sm:col-span-2">
                            <FormField
                                id="kk-mutation-note"
                                label="Catatan Peristiwa (opsional)"
                                :error="householdMutationForm.errors.note"
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Textarea
                                        :id="id"
                                        v-model="householdMutationForm.note"
                                        name="note"
                                        rows="2"
                                        maxlength="500"
                                        placeholder="Keterangan tambahan mutasi (maks. 500 karakter)"
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>
                        </div>
                    </div>

                    <ReuseResidentFields
                        :form="householdMutationForm"
                        :errors="householdMutationForm.errors"
                        id-prefix="kk-mutation"
                        :nik-optional="false"
                    />

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-11 rounded-xl border-slate-200"
                            :disabled="householdMutationForm.processing"
                            @click="householdMutationDialogOpen = false"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="householdMutationForm.processing"
                        >
                            {{
                                householdMutationForm.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Mutasi'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Dialog Mutasi Anggota -->
        <Dialog
            v-if="props.can.record_mutation"
            v-model:open="residentMutationDialogOpen"
        >
            <DialogContent class="max-h-[85dvh] overflow-y-auto sm:max-w-lg">
                <DialogHeader class="pr-10 text-left">
                    <DialogTitle class="text-slate-900">
                        Catat Mutasi Anggota
                    </DialogTitle>
                    <DialogDescription class="text-slate-600">
                        Anggota:
                        <span class="font-semibold text-slate-900">
                            {{ mutatingResident?.full_name }}
                        </span>
                    </DialogDescription>
                </DialogHeader>

                <form
                    class="space-y-4"
                    @submit.prevent="submitResidentMutation"
                >
                    <div
                        v-if="isMutatingCurrentHead"
                        class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs leading-relaxed text-amber-900"
                    >
                        <AlertTriangle
                            class="mt-0.5 size-4 shrink-0 text-amber-700"
                            aria-hidden="true"
                        />
                        <p>
                            Anggota ini berstatus Kepala Keluarga. Jika KK ini
                            masih memiliki anggota aktif lain, mutasi kematian
                            atau pindah keluar harus melalui fitur
                            <strong>Alihkan Akun KK</strong> agar kepala
                            keluarga baru ditetapkan terlebih dahulu.
                        </p>
                    </div>

                    <FormField
                        id="resident-mutation-type"
                        label="Jenis Mutasi"
                        :error="residentMutationForm.errors.type"
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Select v-model="residentMutationForm.type">
                                <SelectTrigger
                                    :id="id"
                                    name="type"
                                    class="min-h-11 w-full"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                >
                                    <SelectValue
                                        placeholder="Pilih jenis mutasi"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in residentMutationTypeOptions"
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
                        id="resident-mutation-occurred-on"
                        label="Tanggal Peristiwa"
                        :error="residentMutationForm.errors.occurred_on"
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                v-model="residentMutationForm.occurred_on"
                                name="occurred_on"
                                type="date"
                                required
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <template v-if="residentMutationForm.type === 'pindah_kk'">
                        <FormField
                            id="resident-mutation-to-kk"
                            label="ID KK Tujuan"
                            :error="
                                residentMutationForm.errors
                                    .to_household_public_id
                            "
                            hint="Buka halaman detail KK tujuan lalu tekan tombol Salin ID KK untuk menyalin ID KK tujuan."
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model="
                                        residentMutationForm.to_household_public_id
                                    "
                                    name="to_household_public_id"
                                    type="text"
                                    autocomplete="off"
                                    placeholder="Masukkan ID KK tujuan (ULID)"
                                    required
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>

                        <FormField
                            id="resident-mutation-new-rel"
                            label="Hubungan di KK Tujuan (opsional)"
                            :error="
                                residentMutationForm.errors
                                    .new_family_relationship
                            "
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Select
                                    v-model="
                                        residentMutationForm.new_family_relationship
                                    "
                                >
                                    <SelectTrigger
                                        :id="id"
                                        name="new_family_relationship"
                                        class="min-h-11 w-full"
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    >
                                        <SelectValue
                                            placeholder="Pertahankan hubungan saat ini"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="__keep__">
                                            Pertahankan hubungan saat ini
                                        </SelectItem>
                                        <SelectItem
                                            v-for="rel in FAMILY_RELATIONSHIP_VALUES"
                                            :key="rel"
                                            :value="rel"
                                        >
                                            {{ familyRelationshipLabel(rel) }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </template>
                        </FormField>
                    </template>

                    <FormField
                        v-if="residentMutationForm.type === 'ganti_kepala'"
                        id="resident-mutation-prev-head-rel"
                        label="Hubungan Baru untuk Kepala Keluarga Lama"
                        :error="
                            residentMutationForm.errors
                                .previous_head_relationship
                        "
                        hint="Kepala keluarga lama tetap aktif dalam KK ini dengan hubungan keluarga yang dipilih."
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Select
                                v-model="
                                    residentMutationForm.previous_head_relationship
                                "
                            >
                                <SelectTrigger
                                    :id="id"
                                    name="previous_head_relationship"
                                    class="min-h-11 w-full"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                >
                                    <SelectValue
                                        placeholder="Pilih hubungan baru"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="rel in NON_HEAD_RELATIONSHIP_VALUES"
                                        :key="rel"
                                        :value="rel"
                                    >
                                        {{ familyRelationshipLabel(rel) }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </template>
                    </FormField>

                    <FormField
                        id="resident-mutation-note"
                        label="Catatan (opsional)"
                        :error="residentMutationForm.errors.note"
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Textarea
                                :id="id"
                                v-model="residentMutationForm.note"
                                name="note"
                                rows="2"
                                maxlength="500"
                                placeholder="Keterangan peristiwa mutasi"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <div
                        class="flex items-start gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs leading-relaxed text-slate-700"
                    >
                        <Info
                            class="mt-0.5 size-4 shrink-0 text-slate-600"
                            aria-hidden="true"
                        />
                        <p>{{ residentMutationWarningText }}</p>
                    </div>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-11 rounded-xl border-slate-200"
                            :disabled="residentMutationForm.processing"
                            @click="residentMutationDialogOpen = false"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="residentMutationForm.processing"
                        >
                            {{
                                residentMutationForm.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Mutasi'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Dialog Pengalihan Akun KK -->
        <Dialog
            v-if="props.can.transfer_account"
            v-model:open="transferDialogOpen"
        >
            <DialogContent class="max-h-[85dvh] overflow-y-auto sm:max-w-lg">
                <DialogHeader class="pr-10 text-left">
                    <DialogTitle class="text-slate-900">
                        Alihkan Akun Kartu Keluarga
                    </DialogTitle>
                    <DialogDescription class="text-slate-600">
                        Tandai kepala keluarga lama dan tetapkan anggota aktif
                        lain sebagai Kepala Keluarga baru.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitTransferAccount">
                    <div
                        v-if="transferGeneralError"
                        role="alert"
                        class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs font-medium text-red-700"
                    >
                        {{ transferGeneralError }}
                    </div>

                    <div
                        v-if="props.household.account?.has_pengurus_role"
                        class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs leading-relaxed text-amber-900"
                    >
                        <AlertTriangle
                            class="mt-0.5 size-4 shrink-0 text-amber-700"
                            aria-hidden="true"
                        />
                        <p>
                            Perhatian: akun KK ini memegang peran pengurus.
                            Semua peran pengurus pada akun akan dicabut secara
                            otomatis saat pengalihan akun disimpan.
                        </p>
                    </div>

                    <div
                        class="flex items-start gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs leading-relaxed text-slate-700"
                    >
                        <Info
                            class="mt-0.5 size-4 shrink-0 text-slate-600"
                            aria-hidden="true"
                        />
                        <p>
                            Kata sandi sementara baru akan dibuat dan
                            ditampilkan satu kali setelah selesai, serta seluruh
                            sesi login sebelumnya akan dicabut.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="transfer-old-head-reason"
                            label="Alasan Kepala Lama"
                            :error="transferForm.errors.old_head_reason"
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Select v-model="transferForm.old_head_reason">
                                    <SelectTrigger
                                        :id="id"
                                        name="old_head_reason"
                                        class="min-h-11 w-full"
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    >
                                        <SelectValue
                                            placeholder="Pilih alasan"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="meninggal">
                                            Meninggal
                                        </SelectItem>
                                        <SelectItem value="pindah">
                                            Pindah
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </template>
                        </FormField>

                        <FormField
                            id="transfer-occurred-on"
                            label="Tanggal Peristiwa"
                            :error="transferForm.errors.occurred_on"
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model="transferForm.occurred_on"
                                    name="occurred_on"
                                    type="date"
                                    required
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>
                    </div>

                    <FormField
                        id="transfer-new-head"
                        label="Kepala Keluarga Baru"
                        :error="transferForm.errors.new_head_public_id"
                        required
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Select v-model="transferForm.new_head_public_id">
                                <SelectTrigger
                                    :id="id"
                                    name="new_head_public_id"
                                    class="min-h-11 w-full"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                >
                                    <SelectValue
                                        placeholder="Pilih anggota aktif"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="member in transferCandidates"
                                        :key="member.public_id"
                                        :value="member.public_id"
                                    >
                                        {{ member.full_name }} ({{
                                            familyRelationshipLabel(
                                                member.family_relationship,
                                            )
                                        }})
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </template>
                    </FormField>

                    <p
                        v-if="transferCandidates.length === 0"
                        class="text-xs text-amber-800"
                    >
                        Belum ada anggota aktif lain dalam KK ini yang dapat
                        diangkat sebagai Kepala Keluarga baru.
                    </p>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="transfer-whatsapp-number"
                            label="Nomor WhatsApp Baru (opsional)"
                            :error="transferForm.errors.whatsapp_number"
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model="transferForm.whatsapp_number"
                                    name="whatsapp_number"
                                    type="text"
                                    inputmode="tel"
                                    maxlength="20"
                                    placeholder="628..."
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>

                        <FormField
                            id="transfer-username"
                            label="Username Baru (opsional)"
                            :error="transferForm.errors.username"
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model="transferForm.username"
                                    name="username"
                                    type="text"
                                    autocomplete="off"
                                    placeholder="Kosongkan bila tetap"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>
                    </div>

                    <FormField
                        id="transfer-note"
                        label="Catatan (opsional)"
                        :error="transferForm.errors.note"
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Textarea
                                :id="id"
                                v-model="transferForm.note"
                                name="note"
                                rows="2"
                                maxlength="500"
                                placeholder="Catatan pengalihan akun KK"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-11 rounded-xl border-slate-200"
                            :disabled="transferForm.processing"
                            @click="transferDialogOpen = false"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="transferForm.processing"
                        >
                            {{
                                transferForm.processing
                                    ? 'Memproses...'
                                    : 'Konfirmasi Alihkan Akun'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog
            :open="billingStartDialogOpen"
            @update:open="handleBillingStartDialogOpenChange"
        >
            <DialogContent class="sm:max-w-md">
                <form class="grid gap-4" @submit.prevent="submitBillingStart">
                    <DialogHeader>
                        <DialogTitle class="text-slate-900">
                            Ubah Bulan Mulai Tagihan
                        </DialogTitle>
                        <DialogDescription class="text-slate-600">
                            Atur awal bulan penagihan iuran untuk KK di
                            {{ props.household.address }}.
                        </DialogDescription>
                    </DialogHeader>

                    <FormField
                        id="kk-billing-start-month"
                        label="Bulan Mulai Tagihan"
                        :error="billingStartForm.errors.billing_start_month"
                        required
                        hint="Bulan sebelum bulan mulai tagihan ditandai Tidak Ditagih. Tidak dapat dimajukan melewati pembayaran aktif yang sudah tercatat."
                    >
                        <template #default="{ id, describedBy, invalid }">
                            <Input
                                :id="id"
                                v-model="billingStartForm.billing_start_month"
                                name="billing_start_month"
                                type="month"
                                required
                                :disabled="billingStartForm.processing"
                                :aria-describedby="describedBy"
                                :aria-invalid="invalid ? 'true' : undefined"
                            />
                        </template>
                    </FormField>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-11 rounded-xl border-slate-200"
                            :disabled="billingStartForm.processing"
                            @click="handleBillingStartDialogOpenChange(false)"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            class="min-h-11 rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                            :disabled="billingStartForm.processing"
                        >
                            {{
                                billingStartForm.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Perubahan'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
