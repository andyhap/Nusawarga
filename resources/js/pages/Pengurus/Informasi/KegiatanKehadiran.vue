<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CalendarClock,
    Camera,
    CheckCircle2,
    MapPin,
    Users,
    UserX,
} from '@lucide/vue';
import { computed } from 'vue';
import { DateLabel, EmptyState } from '@/components/shared';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { show as showPublicEvent } from '@/routes/kegiatan';
import { index as indexKegiatan } from '@/routes/pengurus/kegiatan';
import type { PengurusInformasiKegiatanKehadiranProps } from '@/types/pages/Informasi';

const props = defineProps<PengurusInformasiKegiatanKehadiranProps>();

const eventStatus = computed(() => {
    if (props.event.has_ended) {
        return {
            label: 'Selesai',
            className: 'border-slate-200 bg-slate-100 text-slate-700',
        };
    }

    if (props.event.has_started) {
        return {
            label: 'Berlangsung',
            className: 'border-amber-200 bg-amber-100 text-amber-800',
        };
    }

    return {
        label: 'Mendatang',
        className: 'border-emerald-200 bg-[#ECFDF5] text-[#047857]',
    };
});
</script>

<template>
    <Head :title="`Rekap Kehadiran - ${props.event.title}`" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <Link
                :href="indexKegiatan().url"
                class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
            >
                <ArrowLeft class="size-4" aria-hidden="true" />
                <span>Kembali ke Kelola Kegiatan</span>
            </Link>

            <Link
                v-if="props.event.has_ended"
                :href="showPublicEvent(props.event.public_id).url"
                class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-[#047857] px-4 text-sm font-medium text-white transition-colors hover:bg-[#065F46] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:ring-offset-2 focus-visible:outline-none"
            >
                <Camera class="size-4" aria-hidden="true" />
                <span>Buka Halaman &amp; Dokumentasi Kegiatan</span>
            </Link>
        </div>

        <section
            class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"
        >
            <div class="flex flex-wrap items-center gap-2">
                <span
                    class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                    :class="eventStatus.className"
                >
                    {{ eventStatus.label }}
                </span>
            </div>

            <h1
                class="text-xl font-bold tracking-tight break-words text-slate-900 sm:text-2xl"
            >
                Rekap Kehadiran: {{ props.event.title }}
            </h1>

            <div
                class="flex flex-col gap-2 text-sm text-slate-600 sm:flex-row sm:flex-wrap sm:items-center sm:gap-5"
            >
                <div class="flex items-start gap-2">
                    <MapPin
                        class="mt-0.5 size-4 shrink-0 text-slate-500"
                        aria-hidden="true"
                    />
                    <span class="break-words">{{ props.event.location }}</span>
                </div>

                <div class="flex items-start gap-2">
                    <CalendarClock
                        class="mt-0.5 size-4 shrink-0 text-slate-500"
                        aria-hidden="true"
                    />
                    <span class="break-words">
                        <DateLabel :value="props.event.starts_at" show-time />
                        <span> - </span>
                        <DateLabel :value="props.event.ends_at" show-time />
                    </span>
                </div>
            </div>
        </section>

        <section
            aria-label="Ringkasan konfirmasi kehadiran"
            class="grid grid-cols-2 gap-3 lg:grid-cols-4"
        >
            <div
                class="rounded-2xl border border-emerald-200 bg-[#ECFDF5] p-4 sm:p-5"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-medium text-[#047857] sm:text-sm">
                        KK Hadir
                    </p>
                    <CheckCircle2
                        class="size-4 shrink-0 text-[#047857]"
                        aria-hidden="true"
                    />
                </div>
                <p
                    class="mt-2 text-2xl font-bold text-[#047857] tabular-nums sm:text-3xl"
                >
                    {{ props.summary.attending_households }}
                </p>
            </div>

            <div
                class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-medium text-slate-600 sm:text-sm">
                        Perkiraan Orang
                    </p>
                    <Users
                        class="size-4 shrink-0 text-slate-500"
                        aria-hidden="true"
                    />
                </div>
                <p
                    class="mt-2 text-2xl font-bold text-slate-900 tabular-nums sm:text-3xl"
                >
                    {{ props.summary.total_headcount }}
                </p>
            </div>

            <div
                class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-medium text-slate-600 sm:text-sm">
                        Tidak Hadir
                    </p>
                    <UserX
                        class="size-4 shrink-0 text-slate-500"
                        aria-hidden="true"
                    />
                </div>
                <p
                    class="mt-2 text-2xl font-bold text-slate-900 tabular-nums sm:text-3xl"
                >
                    {{ props.summary.not_attending_households }}
                </p>
            </div>

            <div
                class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-medium text-slate-600 sm:text-sm">
                        Total Konfirmasi
                    </p>
                    <CalendarClock
                        class="size-4 shrink-0 text-slate-500"
                        aria-hidden="true"
                    />
                </div>
                <p
                    class="mt-2 text-2xl font-bold text-slate-900 tabular-nums sm:text-3xl"
                >
                    {{ props.summary.total_responses }}
                </p>
            </div>
        </section>

        <section class="space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-semibold text-slate-900">
                    Daftar Konfirmasi per KK
                </h2>
                <span class="text-xs font-medium text-slate-600 tabular-nums">
                    {{ props.rsvps.length }} konfirmasi
                </span>
            </div>

            <EmptyState
                v-if="props.rsvps.length === 0"
                title="Belum ada konfirmasi kehadiran"
                description="Belum ada kepala keluarga yang mengisi konfirmasi kehadiran untuk kegiatan ini."
                :icon="Users"
            />

            <template v-else>
                <div
                    class="hidden overflow-hidden rounded-2xl border border-slate-200 bg-white lg:block"
                >
                    <Table>
                        <TableHeader>
                            <TableRow class="hover:bg-transparent">
                                <TableHead>Kepala Keluarga</TableHead>
                                <TableHead>Alamat</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead class="text-right">
                                    Perkiraan Orang
                                </TableHead>
                                <TableHead>Diperbarui</TableHead>
                            </TableRow>
                        </TableHeader>

                        <TableBody>
                            <TableRow
                                v-for="row in props.rsvps"
                                :key="row.household_public_id"
                            >
                                <TableCell
                                    class="font-medium whitespace-normal text-slate-900"
                                >
                                    {{ row.head_name }}
                                </TableCell>
                                <TableCell
                                    class="whitespace-normal text-slate-700"
                                >
                                    {{ row.address }}
                                </TableCell>
                                <TableCell class="whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                                        :class="
                                            row.attending
                                                ? 'border-emerald-200 bg-[#ECFDF5] text-[#047857]'
                                                : 'border-slate-200 bg-slate-100 text-slate-700'
                                        "
                                    >
                                        {{
                                            row.attending
                                                ? 'Hadir'
                                                : 'Tidak Hadir'
                                        }}
                                    </span>
                                </TableCell>
                                <TableCell
                                    class="text-right font-medium text-slate-900 tabular-nums"
                                >
                                    {{
                                        row.attending
                                            ? `${row.headcount} orang`
                                            : '-'
                                    }}
                                </TableCell>
                                <TableCell
                                    class="text-xs whitespace-nowrap text-slate-600"
                                >
                                    <DateLabel
                                        :value="row.updated_at"
                                        show-time
                                    />
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>

                <div class="space-y-3 lg:hidden">
                    <div
                        v-for="row in props.rsvps"
                        :key="row.household_public_id"
                        class="space-y-2.5 rounded-2xl border border-slate-200 bg-white p-4"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <p
                                class="min-w-0 text-sm font-semibold break-words text-slate-900"
                            >
                                {{ row.head_name }}
                            </p>
                            <span
                                class="inline-flex shrink-0 items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                                :class="
                                    row.attending
                                        ? 'border-emerald-200 bg-[#ECFDF5] text-[#047857]'
                                        : 'border-slate-200 bg-slate-100 text-slate-700'
                                "
                            >
                                {{ row.attending ? 'Hadir' : 'Tidak Hadir' }}
                            </span>
                        </div>

                        <p
                            class="text-xs leading-relaxed break-words text-slate-600"
                        >
                            {{ row.address }}
                        </p>

                        <dl
                            class="grid grid-cols-1 gap-1.5 border-t border-slate-100 pt-2.5 text-xs"
                        >
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <dt class="text-slate-500">Perkiraan Orang</dt>
                                <dd
                                    class="font-medium text-slate-900 tabular-nums"
                                >
                                    {{
                                        row.attending
                                            ? `${row.headcount} orang`
                                            : '0 orang'
                                    }}
                                </dd>
                            </div>
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <dt class="text-slate-500">Diperbarui</dt>
                                <dd class="font-medium text-slate-700">
                                    <DateLabel
                                        :value="row.updated_at"
                                        show-time
                                    />
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </template>
        </section>
    </div>
</template>
