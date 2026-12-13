<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CalendarDays,
    Check,
    ClipboardList,
    Lock,
    MapPin,
    Minus,
    Plus,
    X,
} from '@lucide/vue';
import { nextTick, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { DateLabel, FormField } from '@/components/shared';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { focusFirstError } from '@/lib/form';
import type { KegiatanShowProps } from '@/types/pages/Informasi';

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
            id="event-documentation"
            aria-labelledby="event-documentation-heading"
            class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-7"
        >
            <h2
                id="event-documentation-heading"
                class="text-base font-semibold text-slate-900 sm:text-lg"
            >
                Dokumentasi Kegiatan
            </h2>

            <div v-if="props.documentation" class="mt-3 space-y-2">
                <p
                    v-if="props.documentation.notes"
                    class="text-sm leading-relaxed break-words whitespace-pre-line text-slate-700"
                >
                    {{ props.documentation.notes }}
                </p>
                <p class="text-xs text-slate-600 sm:text-sm">
                    Foto dokumentasi tersedia:
                    <span class="font-semibold text-slate-800 tabular-nums">{{
                        props.documentation.photos.length
                    }}</span>
                    <template v-if="props.documentation.updated_at">
                        - Diperbarui
                        <DateLabel
                            :value="props.documentation.updated_at"
                            show-time
                        />
                    </template>
                </p>
            </div>

            <p v-else class="mt-2 text-sm leading-relaxed text-slate-600">
                <template v-if="props.event.has_ended">
                    Dokumentasi kegiatan belum diunggah oleh pengurus RT.
                </template>
                <template v-else>
                    Dokumentasi dan catatan hasil kegiatan akan ditampilkan di
                    bagian ini setelah kegiatan selesai.
                </template>
            </p>
        </section>
    </div>
</template>
