<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { AlertCircle, CheckCircle2, Home } from '@lucide/vue';
import { computed, ref } from 'vue';
import {
    DateLabel,
    EmptyState,
    Money,
    MonthLabel,
    StatusBadge,
} from '@/components/shared';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { index as iuranIndex } from '@/routes/iuran';
import type { IuranIndexProps } from '@/types/pages/Keuangan';

const SHORT_MONTHS = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'Mei',
    'Jun',
    'Jul',
    'Agu',
    'Sep',
    'Okt',
    'Nov',
    'Des',
] as const;

const props = defineProps<IuranIndexProps>();

const isLoadingYear = ref(false);

const selectedYearValue = computed(() => String(props.year));

function shortMonthLabel(periodMonth: string): string {
    const match = /^(\d{4})-(\d{2})$/.exec(periodMonth.trim());

    if (!match) {
        return periodMonth;
    }

    const monthIndex = Number(match[2]) - 1;

    return SHORT_MONTHS[monthIndex] ?? periodMonth;
}

function handleYearChange(value: unknown): void {
    if (typeof value !== 'string' || value.trim() === '') {
        return;
    }

    const nextYear = Number(value);

    if (!Number.isInteger(nextYear) || nextYear === props.year) {
        return;
    }

    router.get(
        iuranIndex().url,
        { year: nextYear },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => {
                isLoadingYear.value = true;
            },
            onFinish: () => {
                isLoadingYear.value = false;
            },
        },
    );
}
</script>

<template>
    <Head title="Iuran Saya" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header
            class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
        >
            <div class="min-w-0 space-y-1">
                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                >
                    Iuran Saya
                </h1>
                <p class="text-sm text-slate-600">
                    Status pembayaran iuran KK per bulan. Posisi saat ini:
                    <MonthLabel
                        :value="props.current_month"
                        class="font-medium text-slate-900"
                    />.
                </p>
            </div>

            <div
                v-if="
                    props.household !== null && props.available_years.length > 0
                "
                class="flex items-center gap-2.5"
            >
                <Label
                    for="iuran-year-select"
                    class="shrink-0 text-sm font-medium text-slate-700"
                >
                    Tahun
                </Label>
                <Select
                    :model-value="selectedYearValue"
                    @update:model-value="handleYearChange"
                >
                    <SelectTrigger id="iuran-year-select" class="min-h-11 w-32">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="yr in props.available_years"
                            :key="yr"
                            :value="String(yr)"
                        >
                            {{ yr }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <Spinner
                    v-if="isLoadingYear"
                    class="size-4 shrink-0 text-[#047857]"
                />
            </div>
        </header>

        <EmptyState
            v-if="props.household === null"
            :icon="Home"
            title="Akun belum terhubung ke Kartu Keluarga"
            description="Data status iuran akan tampil setelah akun Anda ditautkan ke Kartu Keluarga oleh Sekretaris RT."
        />

        <template v-else>
            <section
                aria-labelledby="my-dues-summary-heading"
                class="rounded-2xl border p-4 sm:p-6"
                :class="
                    props.summary.is_up_to_date
                        ? 'border-emerald-200 bg-[#ECFDF5]'
                        : 'border-amber-200 bg-amber-50'
                "
            >
                <div
                    class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex items-start gap-3">
                        <div
                            class="flex size-10 shrink-0 items-center justify-center rounded-xl"
                            :class="
                                props.summary.is_up_to_date
                                    ? 'bg-emerald-100 text-[#047857]'
                                    : 'bg-amber-100 text-amber-800'
                            "
                            aria-hidden="true"
                        >
                            <CheckCircle2
                                v-if="props.summary.is_up_to_date"
                                class="size-5"
                            />
                            <AlertCircle v-else class="size-5" />
                        </div>

                        <div class="min-w-0 space-y-1">
                            <h2
                                id="my-dues-summary-heading"
                                class="text-base font-bold sm:text-lg"
                                :class="
                                    props.summary.is_up_to_date
                                        ? 'text-[#047857]'
                                        : 'text-amber-900'
                                "
                            >
                                <template v-if="props.summary.is_up_to_date">
                                    Tidak ada tunggakan
                                </template>
                                <template v-else>
                                    {{ props.summary.total_arrears_months }}
                                    tagihan belum lunas
                                </template>
                            </h2>
                            <p
                                class="text-xs leading-relaxed sm:text-sm"
                                :class="
                                    props.summary.is_up_to_date
                                        ? 'text-[#065F46]'
                                        : 'text-amber-900'
                                "
                            >
                                {{ props.household.head_name }} -
                                {{ props.household.address }}. Mulai tagihan:
                                <MonthLabel
                                    :value="props.household.billing_start_month"
                                    class="font-semibold"
                                />.
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="!props.summary.is_up_to_date"
                        class="rounded-xl border border-amber-200 bg-white px-4 py-2.5 sm:text-right"
                    >
                        <p class="text-xs font-medium text-amber-800">
                            Total Tunggakan
                        </p>
                        <p class="text-lg font-bold text-amber-900">
                            <Money
                                :amount="props.summary.total_arrears_amount"
                            />
                        </p>
                    </div>
                </div>
            </section>

            <EmptyState
                v-if="props.dues_types.length === 0"
                title="Belum ada jenis iuran aktif"
                description="Jenis iuran dan rincian pembayaran bulanan akan tampil di sini setelah ditetapkan oleh pengurus RT."
            />

            <div v-else class="space-y-4">
                <section
                    v-for="card in props.dues_types"
                    :key="card.public_id"
                    :aria-labelledby="`dues-type-${card.public_id}`"
                    class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 sm:p-6"
                >
                    <div
                        class="flex flex-col gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-start sm:justify-between"
                    >
                        <div class="min-w-0 space-y-1">
                            <h2
                                :id="`dues-type-${card.public_id}`"
                                class="text-base font-semibold text-slate-900"
                            >
                                {{ card.name }}
                            </h2>
                            <p
                                v-if="card.description"
                                class="text-xs leading-relaxed text-slate-600"
                            >
                                {{ card.description }}
                            </p>
                            <p class="text-xs text-slate-600">
                                Tarif berlaku:
                                <Money
                                    v-if="card.current_rate_amount !== null"
                                    :amount="card.current_rate_amount"
                                    class="font-semibold text-slate-900"
                                />
                                <span v-else class="font-medium text-slate-500">
                                    Belum ada tarif
                                </span>
                            </p>
                        </div>

                        <div class="shrink-0">
                            <span
                                v-if="card.arrears_months_count === 0"
                                class="inline-flex items-center rounded-full border border-emerald-200 bg-[#ECFDF5] px-3 py-1 text-xs font-medium text-[#047857]"
                            >
                                Tidak ada tunggakan
                            </span>
                            <div
                                v-else
                                class="inline-flex flex-wrap items-center gap-1.5 rounded-xl border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-900"
                            >
                                <span
                                    >{{ card.arrears_months_count }} bulan belum
                                    lunas</span
                                >
                                <span>-</span>
                                <Money :amount="card.arrears_amount" />
                            </div>
                        </div>
                    </div>

                    <div
                        class="grid grid-cols-3 gap-2 sm:grid-cols-4 sm:gap-2.5 lg:grid-cols-6"
                    >
                        <div
                            v-for="m in card.months"
                            :key="m.period_month"
                            class="flex min-w-0 flex-col justify-between gap-1.5 rounded-xl border p-2 sm:p-2.5"
                            :class="
                                m.status === 'lunas'
                                    ? 'border-emerald-200 bg-emerald-50/40'
                                    : m.status === 'keringanan'
                                      ? 'border-purple-200 bg-purple-50/40'
                                      : m.status === 'belum'
                                        ? 'border-amber-200 bg-amber-50/30'
                                        : 'border-slate-200 bg-slate-50 text-slate-500'
                            "
                        >
                            <p class="text-xs font-semibold text-slate-900">
                                {{ shortMonthLabel(m.period_month) }}
                            </p>

                            <div class="flex flex-col gap-1">
                                <StatusBadge
                                    v-if="m.status === 'lunas'"
                                    module="pembayaran"
                                    status="aktif"
                                    sub-type="bayar"
                                    class="w-fit max-w-full !px-1.5 !text-[11px] leading-tight !whitespace-normal sm:!px-2.5 sm:!text-xs"
                                />
                                <StatusBadge
                                    v-else-if="m.status === 'keringanan'"
                                    module="pembayaran"
                                    status="aktif"
                                    sub-type="keringanan"
                                    class="w-fit max-w-full !px-1.5 !text-[11px] leading-tight !whitespace-normal sm:!px-2.5 sm:!text-xs"
                                />
                                <span
                                    v-else-if="m.status === 'belum'"
                                    class="inline-flex w-fit max-w-full items-center rounded-full border border-amber-200 bg-amber-100 px-1.5 py-0.5 text-[11px] leading-tight font-medium text-amber-800 sm:px-2.5 sm:text-xs"
                                >
                                    Belum
                                </span>
                                <span
                                    v-else
                                    class="inline-flex w-fit max-w-full items-center rounded-full border border-slate-200 bg-slate-100 px-1.5 py-0.5 text-[11px] leading-tight font-medium text-slate-600 sm:px-2.5 sm:text-xs"
                                >
                                    Tidak Ditagih
                                </span>

                                <Money
                                    v-if="m.amount !== null"
                                    :amount="m.amount"
                                    class="text-xs font-semibold text-slate-900"
                                />
                                <DateLabel
                                    v-if="m.paid_on"
                                    :value="m.paid_on"
                                    :show-time="false"
                                    class="text-[11px] leading-tight text-slate-600"
                                />
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </template>
    </div>
</template>
