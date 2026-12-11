<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { onBeforeUnmount, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    index as kkIndex,
    revealKk,
    transferAccount,
    update as kkUpdate,
} from '@/routes/pengurus/kk';
import { store as residentStore } from '@/routes/pengurus/kk/residents';
import { revealNik } from '@/routes/pengurus/residents';
import type { PengurusKkShowProps } from '@/types/pages/Warga';

const props = defineProps<PengurusKkShowProps>();

const revealedKk = ref<string | null>(null);
const revealedNikMap = ref<Record<string, string>>({});
const revealError = ref<string | null>(null);
const showEditHousehold = ref(false);
const showAddResident = ref(false);
const showTransferAccount = ref(false);
const timers: number[] = [];

const transferForm = useForm({
    old_head_reason: 'meninggal',
    occurred_on: new Date().toISOString().slice(0, 10),
    new_head_public_id: '',
    whatsapp_number: props.household.whatsapp_number ?? '',
    username: '',
    note: '',
});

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
    residency_status: props.household.residency_status,
    whatsapp_number: props.household.whatsapp_number ?? '',
    registered_on: props.household.registered_on,
    status: props.household.status,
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
    await requestReveal(
        revealKk({ household: props.household.public_id }).url,
        (value, seconds) => {
            revealedKk.value = value;
            const timer = window.setTimeout(() => {
                revealedKk.value = null;
            }, seconds * 1000);
            timers.push(timer);
        },
    );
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

const submitUpdateHousehold = () => {
    householdForm.put(kkUpdate({ household: props.household.public_id }).url, {
        preserveScroll: true,
        onSuccess: () => {
            showEditHousehold.value = false;
            householdForm.kk_number = '';
        },
    });
};

const submitCreateResident = () => {
    residentForm.post(
        residentStore({ household: props.household.public_id }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                showAddResident.value = false;
                residentForm.reset();
            },
        },
    );
};

const submitTransferAccount = () => {
    transferForm.post(
        transferAccount({ household: props.household.public_id }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                showTransferAccount.value = false;
                transferForm.reset('new_head_public_id', 'username', 'note');
            },
        },
    );
};

onBeforeUnmount(() => {
    for (const timer of timers) {
        window.clearTimeout(timer);
    }
});
</script>

<template>
    <Head title="Detail Kartu Keluarga" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <Link
                    :href="kkIndex().url"
                    class="text-xs text-muted-foreground hover:underline"
                >
                    ← Kembali ke Daftar KK
                </Link>
                <h1 class="text-xl font-semibold">Detail Kartu Keluarga</h1>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button
                    v-if="props.can.update_household"
                    type="button"
                    variant="outline"
                    @click="showEditHousehold = !showEditHousehold"
                >
                    {{ showEditHousehold ? 'Batal Ubah KK' : 'Ubah KK' }}
                </Button>
                <Button
                    v-if="props.can.create_resident"
                    type="button"
                    @click="showAddResident = !showAddResident"
                >
                    {{
                        showAddResident
                            ? 'Tutup Form Anggota'
                            : 'Tambah Anggota'
                    }}
                </Button>
                <Button
                    v-if="props.can.transfer_account"
                    type="button"
                    variant="outline"
                    @click="showTransferAccount = !showTransferAccount"
                >
                    {{
                        showTransferAccount
                            ? 'Batal Alihkan Akun'
                            : 'Alihkan Akun KK'
                    }}
                </Button>
            </div>
        </div>

        <p
            v-if="revealError"
            class="rounded-md border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive"
        >
            {{ revealError }}
        </p>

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
                <Button
                    v-if="props.can.reveal_kk && !revealedKk"
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="handleRevealKk"
                >
                    Lihat lengkap
                </Button>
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
                    <dt class="text-xs text-muted-foreground">
                        Status Domisili / KK
                    </dt>
                    <dd>
                        {{ props.household.residency_status }} ·
                        {{ props.household.status }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">Akun KK</dt>
                    <dd>
                        {{
                            props.household.account
                                ? props.household.account.username
                                : 'Belum ada akun'
                        }}
                    </dd>
                </div>
            </dl>
        </section>

        <form
            v-if="props.can.update_household && showEditHousehold"
            class="flex flex-col gap-3 rounded-lg border p-4"
            @submit.prevent="submitUpdateHousehold"
        >
            <h2 class="text-base font-semibold">Ubah Data KK</h2>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="flex flex-col gap-1 sm:col-span-2">
                    <Label for="edit-address">Alamat</Label>
                    <Input
                        id="edit-address"
                        v-model="householdForm.address"
                        required
                    />
                </div>
                <div class="flex flex-col gap-1">
                    <Label for="edit-wa">WhatsApp Kepala Keluarga</Label>
                    <Input
                        id="edit-wa"
                        v-model="householdForm.whatsapp_number"
                    />
                </div>
                <div class="flex flex-col gap-1">
                    <Label for="edit-kk">No. KK Baru (opsional)</Label>
                    <Input
                        id="edit-kk"
                        v-model="householdForm.kk_number"
                        placeholder="Kosongkan bila tidak berubah"
                    />
                </div>
            </div>
            <div>
                <Button type="submit" :disabled="householdForm.processing"
                    >Simpan Perubahan</Button
                >
            </div>
        </form>

        <form
            v-if="props.can.create_resident && showAddResident"
            class="flex flex-col gap-3 rounded-lg border p-4"
            @submit.prevent="submitCreateResident"
        >
            <h2 class="text-base font-semibold">Tambah Anggota Keluarga</h2>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="flex flex-col gap-1">
                    <Label for="new-nik">NIK (16 digit)</Label>
                    <Input id="new-nik" v-model="residentForm.nik" required />
                    <p
                        v-if="residentForm.errors.nik"
                        class="text-xs text-destructive"
                    >
                        {{ residentForm.errors.nik }}
                    </p>
                </div>
                <div class="flex flex-col gap-1">
                    <Label for="new-name">Nama Lengkap</Label>
                    <Input
                        id="new-name"
                        v-model="residentForm.full_name"
                        required
                    />
                </div>
            </div>
            <div>
                <Button type="submit" :disabled="residentForm.processing"
                    >Simpan Anggota</Button
                >
            </div>
        </form>

        <form
            v-if="props.can.transfer_account && showTransferAccount"
            class="flex flex-col gap-3 rounded-lg border p-4"
            @submit.prevent="submitTransferAccount"
        >
            <h2 class="text-base font-semibold">Pengalihan Akun KK</h2>
            <p
                v-if="props.household.account?.has_pengurus_role"
                class="rounded-md border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-xs text-amber-800"
            >
                Perhatian: akun KK ini memegang peran pengurus. Peran pengurus
                akan otomatis dicabut saat pengalihan akun.
            </p>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="flex flex-col gap-1">
                    <Label for="transfer-reason">Alasan Kepala Lama</Label>
                    <select
                        id="transfer-reason"
                        v-model="transferForm.old_head_reason"
                        class="h-10 rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="meninggal">Meninggal</option>
                        <option value="pindah">Pindah</option>
                    </select>
                </div>
                <div class="flex flex-col gap-1">
                    <Label for="transfer-date">Tanggal Peristiwa</Label>
                    <Input
                        id="transfer-date"
                        v-model="transferForm.occurred_on"
                        type="date"
                        required
                    />
                </div>
                <div class="flex flex-col gap-1">
                    <Label for="transfer-new-head">Kepala Keluarga Baru</Label>
                    <select
                        id="transfer-new-head"
                        v-model="transferForm.new_head_public_id"
                        class="h-10 rounded-md border bg-background px-3 text-sm"
                        required
                    >
                        <option value="" disabled>Pilih anggota aktif</option>
                        <option
                            v-for="member in props.residents.filter(
                                (r) =>
                                    r.status === 'aktif' &&
                                    r.family_relationship !== 'kepala_keluarga',
                            )"
                            :key="member.public_id"
                            :value="member.public_id"
                        >
                            {{ member.full_name }} ({{
                                member.family_relationship
                            }})
                        </option>
                    </select>
                    <p
                        v-if="transferForm.errors.new_head_public_id"
                        class="text-xs text-destructive"
                    >
                        {{ transferForm.errors.new_head_public_id }}
                    </p>
                </div>
                <div class="flex flex-col gap-1">
                    <Label for="transfer-wa">Nomor WhatsApp Baru</Label>
                    <Input
                        id="transfer-wa"
                        v-model="transferForm.whatsapp_number"
                    />
                </div>
                <div class="flex flex-col gap-1">
                    <Label for="transfer-username"
                        >Username Baru (opsional)</Label
                    >
                    <Input
                        id="transfer-username"
                        v-model="transferForm.username"
                        placeholder="Kosongkan bila tetap"
                    />
                </div>
                <div class="flex flex-col gap-1">
                    <Label for="transfer-note">Catatan</Label>
                    <Input id="transfer-note" v-model="transferForm.note" />
                </div>
            </div>
            <div>
                <Button type="submit" :disabled="transferForm.processing"
                    >Konfirmasi Alihkan Akun</Button
                >
            </div>
        </form>

        <section class="flex flex-col gap-3">
            <h2 class="text-base font-semibold">
                Anggota Keluarga ({{ props.residents.length }})
            </h2>

            <div class="flex flex-col gap-3">
                <article
                    v-for="resident in props.residents"
                    :key="resident.public_id"
                    class="flex flex-col gap-2 rounded-lg border p-4 text-sm"
                >
                    <div
                        class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div>
                            <p class="font-medium">{{ resident.full_name }}</p>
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
                            Jenis kelamin: {{ resident.gender }} · Gol. darah:
                            {{ resident.blood_type }}
                        </p>
                        <p>
                            Agama: {{ resident.religion }} · Status:
                            {{ resident.marital_status }}
                        </p>
                        <p>
                            Pendidikan: {{ resident.education }} · Pekerjaan:
                            {{ resident.occupation }}
                        </p>
                    </div>
                </article>
            </div>
        </section>
        <section class="flex flex-col gap-3">
            <h2 class="text-base font-semibold">
                Riwayat Mutasi ({{ props.population_events.length }})
            </h2>

            <div
                v-if="props.population_events.length === 0"
                class="rounded-lg border p-4 text-sm text-muted-foreground"
            >
                Belum ada riwayat mutasi tercatat.
            </div>

            <div v-else class="flex flex-col gap-2">
                <article
                    v-for="event in props.population_events"
                    :key="event.id"
                    class="flex flex-col gap-1 rounded-lg border p-3 text-sm sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <p class="font-medium">
                            {{ event.type }} · {{ event.resident_name }}
                        </p>
                        <p
                            v-if="event.note"
                            class="text-xs text-muted-foreground"
                        >
                            {{ event.note }}
                        </p>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ event.occurred_on }} · oleh
                        {{ event.recorded_by_username ?? '—' }}
                    </p>
                </article>
            </div>
        </section>
    </div>
</template>
