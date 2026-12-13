<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { AlertCircle, ArrowLeft, CalendarDays, Info } from '@lucide/vue';
import { computed, nextTick, reactive, ref, watch } from 'vue';
import {
    DateLabel,
    EmptyState,
    FormField,
    StatusBadge,
} from '@/components/shared';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { focusFirstError } from '@/lib/form';
import {
    index as indexInventaris,
    show as showInventaris,
} from '@/routes/inventaris';
import { store as storeLoan } from '@/routes/peminjaman';
import type { InventarisShowProps } from '@/types/pages/Inventaris';

const props = defineProps<InventarisShowProps>();

const checkingDates = ref(false);
const scheduleFilter = reactive({
    start_date: props.filters.start_date,
    end_date: props.filters.end_date,
});

const loanForm = useForm({
    item_public_id: props.item.public_id,
    start_date: props.filters.start_date,
    end_date: props.filters.end_date,
    quantity: 1,
    purpose: '',
});

watch(
    () => [props.filters.start_date, props.filters.end_date] as const,
    ([nextStart, nextEnd]) => {
        scheduleFilter.start_date = nextStart;
        scheduleFilter.end_date = nextEnd;
        loanForm.start_date = nextStart;
        loanForm.end_date = nextEnd;
    },
);

watch(
    () => props.item.public_id,
    (nextId) => {
        loanForm.item_public_id = nextId;
    },
);

watch(
    () => scheduleFilter.start_date,
    (nextStart) => {
        if (
            nextStart &&
            scheduleFilter.end_date &&
            scheduleFilter.end_date < nextStart
        ) {
            scheduleFilter.end_date = nextStart;
        }
    },
);

const formErrors = computed(
    () => loanForm.errors as Record<string, string | undefined>,
);

const serverConflictMessages = computed(() => {
    const keys = [
        'item_public_id',
        'quantity',
        'start_date',
        'end_date',
    ] as const;

    return keys
        .map((key) => formErrors.value[key])
        .filter(
            (msg): msg is string =>
                typeof msg === 'string' && msg.trim() !== '',
        );
});

function checkScheduleAvailability(): void {
    if (checkingDates.value) {
        return;
    }

    router.get(
        showInventaris(props.item.public_id).url,
        {
            start_date: scheduleFilter.start_date || props.filters.start_date,
            end_date: scheduleFilter.end_date || props.filters.end_date,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => {
                checkingDates.value = true;
            },
            onFinish: () => {
                checkingDates.value = false;
            },
        },
    );
}

function submitLoan(): void {
    if (!props.can.borrow || loanForm.processing) {
        return;
    }

    loanForm.item_public_id = props.item.public_id;

    loanForm.post(storeLoan().url, {
        preserveScroll: true,
        onError: (errors) => {
            void nextTick(() => focusFirstError(errors));
        },
    });
}
</script>

<template>
    <Head :title="props.item.name" />

    <div class="mx-auto w-full max-w-5xl space-y-6 px-4 py-6 sm:px-6">
        <div>
            <Link
                :href="
                    indexInventaris({
                        query: {
                            start_date: props.filters.start_date,
                            end_date: props.filters.end_date,
                        },
                    }).url
                "
                class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
            >
                <ArrowLeft class="size-4" aria-hidden="true" />
                <span>Kembali ke Katalog Inventaris</span>
            </Link>
        </div>

        <section
            class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
        >
            <div
                class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
            >
                <div class="min-w-0 space-y-1.5">
                    <h1
                        class="text-xl font-bold tracking-tight break-words text-slate-900 sm:text-2xl"
                    >
                        {{ props.item.name }}
                    </h1>
                    <p
                        v-if="props.item.description"
                        class="text-sm leading-relaxed break-words text-slate-600"
                    >
                        {{ props.item.description }}
                    </p>
                    <p v-else class="text-sm text-slate-600">
                        Tidak ada deskripsi tambahan untuk barang ini.
                    </p>
                </div>

                <StatusBadge
                    module="kondisi_barang"
                    :status="props.item.condition"
                    class="w-fit shrink-0"
                />
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div
                    class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3"
                >
                    <p class="text-xs font-medium text-slate-600">Total Unit</p>
                    <p
                        class="mt-1 text-lg font-bold text-slate-900 tabular-nums"
                    >
                        {{ props.item.total_units }} unit
                    </p>
                </div>

                <div
                    class="rounded-xl border px-4 py-3"
                    :class="
                        props.item.available_units > 0
                            ? 'border-emerald-200 bg-[#ECFDF5]'
                            : 'border-red-200 bg-red-50'
                    "
                >
                    <p
                        class="text-xs font-medium"
                        :class="
                            props.item.available_units > 0
                                ? 'text-[#065F46]'
                                : 'text-red-800'
                        "
                    >
                        Tersedia pada Tanggal Terpilih
                    </p>
                    <p
                        class="mt-1 text-lg font-bold tabular-nums"
                        :class="
                            props.item.available_units > 0
                                ? 'text-[#047857]'
                                : 'text-[#DC2626]'
                        "
                    >
                        {{ props.item.available_units }} unit
                    </p>
                </div>

                <div
                    class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3"
                >
                    <p class="text-xs font-medium text-slate-600">
                        Dipinjam / Dipesan
                    </p>
                    <p
                        class="mt-1 text-lg font-bold text-slate-900 tabular-nums"
                    >
                        {{ props.item.booked_units }} unit
                    </p>
                </div>
            </div>

            <p class="text-xs text-slate-600">
                Periode ketersediaan yang sedang dicek:
                <strong class="font-semibold text-slate-900">
                    <DateLabel
                        :value="props.filters.start_date"
                        :show-time="false"
                    />
                </strong>
                s.d.
                <strong class="font-semibold text-slate-900">
                    <DateLabel
                        :value="props.filters.end_date"
                        :show-time="false"
                    /> </strong
                >.
            </p>
        </section>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
            <div class="space-y-6 lg:col-span-7">
                <section
                    class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
                >
                    <div class="space-y-1">
                        <h2 class="text-base font-semibold text-slate-900">
                            Cek Jadwal Ketersediaan
                        </h2>
                        <p class="text-xs text-slate-600">
                            Pilih rentang tanggal untuk melihat sisa unit yang
                            tersedia dari server.
                        </p>
                    </div>

                    <form
                        class="grid grid-cols-1 gap-3 sm:grid-cols-12 sm:items-end"
                        @submit.prevent="checkScheduleAvailability"
                    >
                        <div class="grid min-w-0 gap-1.5 sm:col-span-4">
                            <Label
                                for="check-start-date"
                                class="text-sm font-medium text-slate-900"
                            >
                                Tanggal Mulai
                            </Label>
                            <Input
                                id="check-start-date"
                                v-model="scheduleFilter.start_date"
                                type="date"
                                class="min-h-11 rounded-xl sm:min-h-11"
                            />
                        </div>

                        <div class="grid min-w-0 gap-1.5 sm:col-span-4">
                            <Label
                                for="check-end-date"
                                class="text-sm font-medium text-slate-900"
                            >
                                Tanggal Selesai
                            </Label>
                            <Input
                                id="check-end-date"
                                v-model="scheduleFilter.end_date"
                                type="date"
                                :min="scheduleFilter.start_date"
                                class="min-h-11 rounded-xl sm:min-h-11"
                            />
                        </div>

                        <div class="sm:col-span-4">
                            <Button
                                type="submit"
                                variant="outline"
                                :disabled="checkingDates"
                                class="min-h-11 w-full gap-2 rounded-xl border-slate-200 text-slate-900"
                            >
                                <Spinner v-if="checkingDates" />
                                <span>Cek Tanggal</span>
                            </Button>
                        </div>
                    </form>
                </section>

                <section
                    class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
                >
                    <div class="space-y-1">
                        <h2 class="text-base font-semibold text-slate-900">
                            Jadwal Terpakai
                        </h2>
                        <p class="text-xs text-slate-600">
                            Daftar jadwal peminjaman yang sudah disetujui atau
                            sedang berlangsung (identitas peminjam
                            dirahasiakan).
                        </p>
                    </div>

                    <EmptyState
                        v-if="props.booked_schedules.length === 0"
                        :icon="CalendarDays"
                        title="Belum ada jadwal terpakai"
                        description="Belum ada jadwal peminjaman yang berstatus disetujui atau dipinjam mulai hari ini."
                    />

                    <ul
                        v-else
                        class="divide-y divide-slate-100 rounded-xl border border-slate-200"
                        aria-label="Jadwal terpakai"
                    >
                        <li
                            v-for="(schedule, idx) in props.booked_schedules"
                            :key="`${schedule.start_date}-${schedule.end_date}-${schedule.status}-${idx}`"
                            class="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="min-w-0 space-y-0.5">
                                <p class="text-sm font-medium text-slate-900">
                                    <DateLabel
                                        :value="schedule.start_date"
                                        :show-time="false"
                                    />
                                    <span> s.d. </span>
                                    <DateLabel
                                        :value="schedule.end_date"
                                        :show-time="false"
                                    />
                                </p>
                                <p class="text-xs text-slate-600 tabular-nums">
                                    {{ schedule.quantity }} unit terpakai
                                </p>
                            </div>

                            <StatusBadge
                                module="peminjaman"
                                :status="schedule.status"
                                class="w-fit shrink-0"
                            />
                        </li>
                    </ul>
                </section>
            </div>

            <div class="lg:col-span-5">
                <section
                    v-if="props.can.borrow"
                    class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
                >
                    <div class="space-y-1">
                        <h2 class="text-base font-semibold text-slate-900">
                            Ajukan Peminjaman
                        </h2>
                        <p class="text-xs text-slate-600">
                            Peminjaman inventaris RT gratis dan akan
                            diverifikasi terlebih dahulu oleh pengurus.
                        </p>
                    </div>

                    <div
                        v-if="serverConflictMessages.length > 0"
                        data-field="item_public_id"
                        tabindex="-1"
                        role="alert"
                        class="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm text-red-950 focus:outline-none"
                    >
                        <AlertCircle
                            class="mt-0.5 size-4 shrink-0 text-[#DC2626]"
                            aria-hidden="true"
                        />
                        <div class="min-w-0 space-y-1">
                            <p class="font-semibold">
                                Pengajuan tidak dapat diproses
                            </p>
                            <ul class="list-disc space-y-0.5 pl-4 text-xs">
                                <li
                                    v-for="(
                                        message, idx
                                    ) in serverConflictMessages"
                                    :key="idx"
                                >
                                    {{ message }}
                                </li>
                            </ul>
                        </div>
                    </div>

                    <form
                        class="grid gap-4"
                        novalidate
                        @submit.prevent="submitLoan"
                    >
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <FormField
                                id="start_date"
                                label="Tanggal Mulai"
                                :error="formErrors.start_date"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="loanForm.start_date"
                                        name="start_date"
                                        type="date"
                                        class="min-h-11 rounded-xl sm:min-h-11"
                                        :disabled="loanForm.processing"
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>

                            <FormField
                                id="end_date"
                                label="Tanggal Selesai"
                                :error="formErrors.end_date"
                                required
                            >
                                <template
                                    #default="{ id, describedBy, invalid }"
                                >
                                    <Input
                                        :id="id"
                                        v-model="loanForm.end_date"
                                        name="end_date"
                                        type="date"
                                        class="min-h-11 rounded-xl sm:min-h-11"
                                        :disabled="loanForm.processing"
                                        :aria-describedby="describedBy"
                                        :aria-invalid="
                                            invalid ? 'true' : undefined
                                        "
                                    />
                                </template>
                            </FormField>
                        </div>

                        <FormField
                            id="quantity"
                            label="Jumlah Unit"
                            :error="formErrors.quantity"
                            hint="Validasi ketersediaan stok akan diperiksa server saat pengajuan dikirim."
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input
                                    :id="id"
                                    v-model.number="loanForm.quantity"
                                    name="quantity"
                                    type="number"
                                    min="1"
                                    step="1"
                                    class="min-h-11 rounded-xl sm:min-h-11"
                                    :disabled="loanForm.processing"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>

                        <FormField
                            id="purpose"
                            label="Keperluan Peminjaman"
                            :error="formErrors.purpose"
                            hint="Minimal 3 karakter, maksimal 255 karakter."
                            required
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Textarea
                                    :id="id"
                                    v-model="loanForm.purpose"
                                    name="purpose"
                                    rows="3"
                                    maxlength="255"
                                    placeholder="Tuliskan kegiatan atau keperluan peminjaman..."
                                    class="rounded-xl"
                                    :disabled="loanForm.processing"
                                    :aria-describedby="describedBy"
                                    :aria-invalid="invalid ? 'true' : undefined"
                                />
                            </template>
                        </FormField>

                        <Button
                            type="submit"
                            :disabled="loanForm.processing"
                            class="min-h-11 w-full rounded-xl bg-[#047857] text-white hover:bg-[#065F46]"
                        >
                            <Spinner v-if="loanForm.processing" />
                            <span>Ajukan Peminjaman</span>
                        </Button>
                    </form>
                </section>

                <section
                    v-else
                    role="status"
                    class="flex items-start gap-3 rounded-2xl border border-blue-200 bg-blue-50 p-5 text-sm text-blue-950"
                >
                    <Info
                        class="mt-0.5 size-5 shrink-0 text-blue-700"
                        aria-hidden="true"
                    />
                    <div class="min-w-0 space-y-1">
                        <p class="font-semibold">
                            Form Peminjaman Tidak Tersedia
                        </p>
                        <p class="leading-relaxed text-blue-900">
                            Pengajuan peminjaman hanya tersedia untuk akun yang
                            terhubung dengan Kartu Keluarga.
                        </p>
                    </div>
                </section>
            </div>
        </div>
    </div>
</template>
