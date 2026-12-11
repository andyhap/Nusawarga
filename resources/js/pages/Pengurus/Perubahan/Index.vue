<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    decide as decideChangeRequest,
    index as changeRequestsIndex,
} from '@/routes/pengurus/perubahan';
import type {
    DataChangeRequestStatus,
    PengurusDataChangeRequestRow,
    PengurusPerubahanIndexProps,
} from '@/types/pages/Warga';

const props = defineProps<PengurusPerubahanIndexProps>();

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

const filterOptions: {
    value: 'semua' | DataChangeRequestStatus;
    label: string;
}[] = [
    { value: 'menunggu', label: 'Menunggu' },
    { value: 'disetujui', label: 'Disetujui' },
    { value: 'ditolak', label: 'Ditolak' },
    { value: 'semua', label: 'Semua' },
];

const rejectingPublicId = ref<string | null>(null);
const decisionForm = useForm<{
    decision: 'disetujui' | 'ditolak';
    review_note: string;
}>({
    decision: 'disetujui',
    review_note: '',
});

const applyFilter = (status: 'semua' | DataChangeRequestStatus) => {
    router.get(
        changeRequestsIndex().url,
        { status },
        { preserveState: true, replace: true },
    );
};

const approve = (row: PengurusDataChangeRequestRow) => {
    decisionForm.clearErrors();
    decisionForm.decision = 'disetujui';
    decisionForm.review_note = '';
    decisionForm.post(
        decideChangeRequest({ changeRequest: row.public_id }).url,
        { preserveScroll: true },
    );
};

const startReject = (row: PengurusDataChangeRequestRow) => {
    rejectingPublicId.value = row.public_id;
    decisionForm.clearErrors();
    decisionForm.decision = 'ditolak';
    decisionForm.review_note = '';
};

const submitReject = (row: PengurusDataChangeRequestRow) => {
    decisionForm.decision = 'ditolak';
    decisionForm.post(
        decideChangeRequest({ changeRequest: row.public_id }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                rejectingPublicId.value = null;
                decisionForm.reset();
            },
        },
    );
};
</script>

<template>
    <Head title="Pengajuan Perubahan Data" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold">Pengajuan Perubahan Data</h1>
            <p class="text-sm text-muted-foreground">
                Antrian usulan perubahan data warga untuk diperiksa Sekretaris.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <Button
                v-for="option in filterOptions"
                :key="option.value"
                type="button"
                size="sm"
                :variant="
                    props.filters.status === option.value
                        ? 'default'
                        : 'outline'
                "
                @click="applyFilter(option.value)"
            >
                {{ option.label }}
            </Button>
        </div>

        <div
            v-if="props.requests.data.length === 0"
            class="rounded-lg border p-6 text-center text-sm text-muted-foreground"
        >
            Tidak ada pengajuan perubahan data pada status ini.
        </div>

        <div v-else class="flex flex-col gap-3">
            <article
                v-for="row in props.requests.data"
                :key="row.public_id"
                class="flex flex-col gap-3 rounded-lg border p-4 text-sm"
            >
                <div
                    class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between"
                >
                    <div>
                        <p class="font-medium">
                            {{
                                row.scope === 'household'
                                    ? `Data KK — ${row.household_head_name ?? row.requested_by_username}`
                                    : `${row.resident_name ?? 'Anggota'} (KK ${row.household_head_name ?? row.requested_by_username})`
                            }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ row.household_address }} · Diajukan oleh
                            {{ row.requested_by_username }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            v-if="row.is_own_household"
                            class="rounded-md bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800"
                        >
                            KK Sendiri
                        </span>
                        <span
                            class="rounded-md bg-muted px-2 py-0.5 text-xs font-medium"
                        >
                            {{ statusLabels[row.status] ?? row.status }}
                        </span>
                    </div>
                </div>

                <ul class="flex flex-col gap-1 text-xs text-muted-foreground">
                    <li v-for="(newValue, field) in row.changes" :key="field">
                        <span class="font-medium text-foreground">
                            {{ fieldLabels[field] ?? field }}:
                        </span>
                        {{ row.current_values[field] ?? '—' }} →
                        {{ newValue ?? '—' }}
                    </li>
                </ul>

                <p v-if="row.note" class="text-xs text-muted-foreground">
                    Catatan warga: {{ row.note }}
                </p>

                <p v-if="row.review_note" class="text-xs text-muted-foreground">
                    Catatan keputusan ({{ row.reviewed_by_username ?? '—' }}):
                    {{ row.review_note }}
                </p>

                <div
                    v-if="row.can.decide"
                    class="flex flex-col gap-2 border-t pt-3"
                >
                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            size="sm"
                            :disabled="decisionForm.processing"
                            @click="approve(row)"
                        >
                            Setujui
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            size="sm"
                            :disabled="decisionForm.processing"
                            @click="startReject(row)"
                        >
                            Tolak
                        </Button>
                    </div>

                    <form
                        v-if="rejectingPublicId === row.public_id"
                        class="flex flex-col gap-2"
                        @submit.prevent="submitReject(row)"
                    >
                        <textarea
                            v-model="decisionForm.review_note"
                            rows="2"
                            class="rounded-md border px-3 py-2 text-sm"
                            placeholder="Alasan penolakan (wajib)"
                            maxlength="500"
                        />
                        <p
                            v-if="decisionForm.errors.review_note"
                            class="text-xs text-destructive"
                        >
                            {{ decisionForm.errors.review_note }}
                        </p>
                        <div class="flex gap-2">
                            <Button
                                type="submit"
                                variant="destructive"
                                size="sm"
                                :disabled="decisionForm.processing"
                            >
                                Konfirmasi Tolak
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                @click="rejectingPublicId = null"
                            >
                                Batal
                            </Button>
                        </div>
                    </form>
                </div>
            </article>
        </div>
    </div>
</template>
