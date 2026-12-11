<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { revealKk } from '@/routes/keluarga';
import { store as storeChangeRequest } from '@/routes/keluarga/change-requests';
import { revealNik } from '@/routes/keluarga/residents';
import type {
    BloodType,
    KeluargaShowProps,
    MaritalStatus,
    ResidentItem,
} from '@/types/pages/Warga';

const props = defineProps<KeluargaShowProps>();

const revealedKk = ref<string | null>(null);
const revealedNikMap = ref<Record<string, string>>({});
const revealError = ref<string | null>(null);
const timers: number[] = [];

const getCsrfToken = (): string => {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
};

const requestReveal = async (
    url: string,
    onSuccess: (value: string, expiresInSeconds: number) => void,
) => {
    revealError.value = null;

    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-XSRF-TOKEN': getCsrfToken(),
            },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            revealError.value = 'Gagal membuka nomor identitas.';

            return;
        }

        const payload = (await response.json()) as {
            value: string;
            expires_in_seconds?: number;
        };
        onSuccess(payload.value, payload.expires_in_seconds ?? 30);
    } catch {
        revealError.value = 'Gagal membuka nomor identitas.';
    }
};

const handleRevealKk = async () => {
    await requestReveal(revealKk().url, (value, seconds) => {
        revealedKk.value = value;
        const timer = window.setTimeout(() => {
            revealedKk.value = null;
        }, seconds * 1000);
        timers.push(timer);
    });
};

const handleRevealNik = async (residentPublicId: string) => {
    await requestReveal(
        revealNik({ resident: residentPublicId }).url,
        (value, seconds) => {
            revealedNikMap.value = {
                ...revealedNikMap.value,
                [residentPublicId]: value,
            };
            const timer = window.setTimeout(() => {
                const copy = { ...revealedNikMap.value };
                delete copy[residentPublicId];
                revealedNikMap.value = copy;
            }, seconds * 1000);
            timers.push(timer);
        },
    );
};

const fieldLabels: Record<string, string> = {
    address: 'Alamat',
    whatsapp_number: 'Nomor WhatsApp',
    education: 'Pendidikan',
    occupation: 'Pekerjaan',
    marital_status: 'Status Perkawinan',
    blood_type: 'Golongan Darah',
};

const statusLabels: Record<string, string> = {
    menunggu: 'Menunggu',
    disetujui: 'Disetujui',
    ditolak: 'Ditolak',
};

const maritalStatusOptions: { value: MaritalStatus; label: string }[] = [
    { value: 'belum_kawin', label: 'Belum Kawin' },
    { value: 'kawin', label: 'Kawin' },
    { value: 'cerai_hidup', label: 'Cerai Hidup' },
    { value: 'cerai_mati', label: 'Cerai Mati' },
];

const bloodTypeOptions: BloodType[] = ['A', 'B', 'AB', 'O', '-'];

const activeTarget = ref<
    | { scope: 'household' }
    | { scope: 'resident'; resident: ResidentItem }
    | null
>(null);

const changeForm = useForm<{
    resident_public_id: string | null;
    changes: Record<string, string | null>;
    note: string;
}>({
    resident_public_id: null,
    changes: {},
    note: '',
});

const pendingResidentSet = computed(
    () => new Set(props.pending_targets.resident_public_ids),
);

const openHouseholdChangeForm = () => {
    if (!props.household) {
        return;
    }

    activeTarget.value = { scope: 'household' };
    changeForm.clearErrors();
    changeForm.resident_public_id = null;
    changeForm.changes = {
        address: props.household.address,
        whatsapp_number: props.household.whatsapp_number ?? '',
    };
    changeForm.note = '';
};

const openResidentChangeForm = (resident: ResidentItem) => {
    activeTarget.value = { scope: 'resident', resident };
    changeForm.clearErrors();
    changeForm.resident_public_id = resident.public_id;
    changeForm.changes = {
        education: resident.education,
        occupation: resident.occupation,
        marital_status: resident.marital_status,
        blood_type: resident.blood_type,
    };
    changeForm.note = '';
};

const closeChangeForm = () => {
    activeTarget.value = null;
    changeForm.reset();
    changeForm.clearErrors();
};

const submitChangeForm = () => {
    changeForm.post(storeChangeRequest().url, {
        preserveScroll: true,
        onSuccess: () => {
            closeChangeForm();
        },
    });
};

onBeforeUnmount(() => {
    for (const timer of timers) {
        window.clearTimeout(timer);
    }
});
</script>

<template>
    <Head title="Keluarga Saya" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold">Keluarga Saya</h1>
            <p class="text-sm text-muted-foreground">
                Data Kartu Keluarga dan anggota yang tercatat di RT 66.
            </p>
        </div>

        <p
            v-if="revealError"
            class="rounded-md border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive"
        >
            {{ revealError }}
        </p>

        <div
            v-if="props.household === null"
            class="rounded-lg border p-6 text-center text-sm text-muted-foreground"
        >
            Akun Anda belum terhubung dengan data Kartu Keluarga. Hubungi
            Sekretaris RT.
        </div>

        <template v-else>
            <section class="rounded-lg border p-4">
                <div
                    class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <p class="text-xs text-muted-foreground">Nomor KK</p>
                        <p class="font-mono text-base font-medium">
                            {{ revealedKk ?? props.household.kk_number.masked }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <Button
                            v-if="props.can.reveal_kk && !revealedKk"
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="handleRevealKk"
                        >
                            Lihat lengkap
                        </Button>
                        <Button
                            v-if="
                                props.can.submit_change_request &&
                                !props.pending_targets.household
                            "
                            type="button"
                            variant="secondary"
                            size="sm"
                            @click="openHouseholdChangeForm"
                        >
                            Ajukan perubahan KK
                        </Button>
                        <span
                            v-else-if="props.pending_targets.household"
                            class="rounded-md bg-amber-100 px-2 py-1 text-xs font-medium text-amber-800"
                        >
                            Perubahan KK menunggu
                        </span>
                    </div>
                </div>

                <dl class="mt-4 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-muted-foreground">Alamat</dt>
                        <dd>{{ props.household.address }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">RT / RW</dt>
                        <dd>
                            RT {{ props.household.rt }} / RW
                            {{ props.household.rw }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">Wilayah</dt>
                        <dd>
                            {{ props.household.village }},
                            {{ props.household.district }},
                            {{ props.household.regency }},
                            {{ props.household.province }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            Status Domisili / KK
                        </dt>
                        <dd>
                            {{ props.household.residency_status }} ·
                            {{ props.household.status }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            WhatsApp Kepala Keluarga
                        </dt>
                        <dd>{{ props.household.whatsapp_number ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            Tanggal Terdaftar
                        </dt>
                        <dd>{{ props.household.registered_on }}</dd>
                    </div>
                </dl>
            </section>

            <section class="flex flex-col gap-3">
                <h2 class="text-base font-semibold">
                    Anggota Keluarga ({{ props.residents.length }})
                </h2>

                <div
                    v-if="props.residents.length === 0"
                    class="rounded-lg border p-6 text-center text-sm text-muted-foreground"
                >
                    Belum ada anggota keluarga tercatat.
                </div>

                <div v-else class="flex flex-col gap-3">
                    <article
                        v-for="resident in props.residents"
                        :key="resident.public_id"
                        class="flex flex-col gap-2 rounded-lg border p-4 text-sm"
                    >
                        <div
                            class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div>
                                <p class="font-medium">
                                    {{ resident.full_name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ resident.family_relationship }} ·
                                    {{ resident.status }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs">
                                    {{
                                        revealedNikMap[resident.public_id] ??
                                        resident.nik.masked
                                    }}
                                </span>
                                <Button
                                    v-if="
                                        resident.can.reveal_nik &&
                                        !revealedNikMap[resident.public_id]
                                    "
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="handleRevealNik(resident.public_id)"
                                >
                                    Lihat lengkap
                                </Button>
                                <Button
                                    v-if="
                                        props.can.submit_change_request &&
                                        resident.status === 'aktif' &&
                                        !pendingResidentSet.has(
                                            resident.public_id,
                                        )
                                    "
                                    type="button"
                                    variant="secondary"
                                    size="sm"
                                    @click="openResidentChangeForm(resident)"
                                >
                                    Ajukan perubahan
                                </Button>
                                <span
                                    v-else-if="
                                        pendingResidentSet.has(
                                            resident.public_id,
                                        )
                                    "
                                    class="rounded-md bg-amber-100 px-2 py-1 text-xs font-medium text-amber-800"
                                >
                                    Menunggu keputusan
                                </span>
                            </div>
                        </div>

                        <div
                            class="grid grid-cols-1 gap-1 text-xs text-muted-foreground sm:grid-cols-2"
                        >
                            <p>
                                TTL: {{ resident.birth_place }},
                                {{ resident.birth_date }}
                            </p>
                            <p>
                                Jenis kelamin: {{ resident.gender }} · Gol.
                                darah: {{ resident.blood_type }}
                            </p>
                            <p>
                                Agama: {{ resident.religion }} · Status:
                                {{ resident.marital_status }}
                            </p>
                            <p>
                                Pendidikan: {{ resident.education }} ·
                                Pekerjaan: {{ resident.occupation }}
                            </p>
                        </div>
                    </article>
                </div>
            </section>
            <section
                v-if="activeTarget !== null"
                class="flex flex-col gap-3 rounded-lg border p-4"
            >
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-semibold">
                        {{
                            activeTarget.scope === 'household'
                                ? 'Ajukan Perubahan Data KK'
                                : `Ajukan Perubahan Data — ${activeTarget.resident.full_name}`
                        }}
                    </h2>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        @click="closeChangeForm"
                    >
                        Batal
                    </Button>
                </div>

                <p
                    v-if="changeForm.errors.changes"
                    class="rounded-md border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive"
                >
                    {{ changeForm.errors.changes }}
                </p>

                <form
                    class="flex flex-col gap-3"
                    @submit.prevent="submitChangeForm"
                >
                    <template v-if="activeTarget.scope === 'household'">
                        <label class="flex flex-col gap-1 text-sm">
                            <span class="font-medium">Alamat</span>
                            <input
                                v-model="changeForm.changes.address"
                                type="text"
                                class="rounded-md border px-3 py-2 text-sm"
                                maxlength="500"
                            />
                        </label>
                        <label class="flex flex-col gap-1 text-sm">
                            <span class="font-medium">Nomor WhatsApp</span>
                            <input
                                v-model="changeForm.changes.whatsapp_number"
                                type="text"
                                class="rounded-md border px-3 py-2 text-sm"
                                placeholder="62812..."
                            />
                        </label>
                    </template>

                    <template v-else>
                        <label class="flex flex-col gap-1 text-sm">
                            <span class="font-medium">Pendidikan</span>
                            <input
                                v-model="changeForm.changes.education"
                                type="text"
                                class="rounded-md border px-3 py-2 text-sm"
                                maxlength="50"
                            />
                        </label>
                        <label class="flex flex-col gap-1 text-sm">
                            <span class="font-medium">Pekerjaan</span>
                            <input
                                v-model="changeForm.changes.occupation"
                                type="text"
                                class="rounded-md border px-3 py-2 text-sm"
                                maxlength="100"
                            />
                        </label>
                        <label class="flex flex-col gap-1 text-sm">
                            <span class="font-medium">Status Perkawinan</span>
                            <select
                                v-model="changeForm.changes.marital_status"
                                class="rounded-md border px-3 py-2 text-sm"
                            >
                                <option
                                    v-for="option in maritalStatusOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </option>
                            </select>
                        </label>
                        <label class="flex flex-col gap-1 text-sm">
                            <span class="font-medium">Golongan Darah</span>
                            <select
                                v-model="changeForm.changes.blood_type"
                                class="rounded-md border px-3 py-2 text-sm"
                            >
                                <option
                                    v-for="option in bloodTypeOptions"
                                    :key="option"
                                    :value="option"
                                >
                                    {{ option }}
                                </option>
                            </select>
                        </label>
                    </template>

                    <label class="flex flex-col gap-1 text-sm">
                        <span class="font-medium">Catatan (opsional)</span>
                        <textarea
                            v-model="changeForm.note"
                            rows="2"
                            class="rounded-md border px-3 py-2 text-sm"
                            maxlength="500"
                        />
                    </label>

                    <div class="flex justify-end gap-2">
                        <Button type="submit" :disabled="changeForm.processing">
                            Kirim Pengajuan
                        </Button>
                    </div>
                </form>
            </section>

            <section class="flex flex-col gap-3">
                <h2 class="text-base font-semibold">
                    Riwayat Pengajuan Perubahan ({{
                        props.change_requests.length
                    }})
                </h2>

                <div
                    v-if="props.change_requests.length === 0"
                    class="rounded-lg border p-6 text-center text-sm text-muted-foreground"
                >
                    Belum ada pengajuan perubahan data.
                </div>

                <div v-else class="flex flex-col gap-3">
                    <article
                        v-for="item in props.change_requests"
                        :key="item.public_id"
                        class="flex flex-col gap-2 rounded-lg border p-4 text-sm"
                    >
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <p class="font-medium">
                                {{
                                    item.scope === 'household'
                                        ? 'Data Kartu Keluarga'
                                        : (item.resident_name ?? 'Anggota')
                                }}
                            </p>
                            <span
                                class="rounded-md bg-muted px-2 py-0.5 text-xs font-medium"
                            >
                                {{ statusLabels[item.status] ?? item.status }}
                            </span>
                        </div>

                        <ul
                            class="flex flex-col gap-1 text-xs text-muted-foreground"
                        >
                            <li
                                v-for="(newValue, field) in item.changes"
                                :key="field"
                            >
                                <span class="font-medium text-foreground">
                                    {{ fieldLabels[field] ?? field }}:
                                </span>
                                {{ item.current_values[field] ?? '—' }} →
                                {{ newValue ?? '—' }}
                            </li>
                        </ul>

                        <p
                            v-if="item.note"
                            class="text-xs text-muted-foreground"
                        >
                            Catatan Anda: {{ item.note }}
                        </p>
                        <p
                            v-if="item.review_note"
                            class="text-xs text-muted-foreground"
                        >
                            Catatan Sekretaris: {{ item.review_note }}
                        </p>
                    </article>
                </div>
            </section>
        </template>
    </div>
</template>
