<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    CalendarDays,
    ChevronLeft,
    ChevronRight,
    List,
    MapPin,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { DateLabel, EmptyState, MonthLabel } from '@/components/shared';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import type {
    KegiatanIndexProps,
    UpcomingEventItem,
} from '@/types/pages/Informasi';
import { useRtLabel } from '@/lib/rtLabel';

const rtLabel = useRtLabel();

type ScopeValue = 'mendatang' | 'selesai' | 'semua';

interface CalendarDayCell {
    key: string;
    dateKey: string | null;
    day: number | null;
    isToday: boolean;
    events: UpcomingEventItem[];
}

const WEEKDAY_LABELS = [
    'Sen',
    'Sel',
    'Rab',
    'Kam',
    'Jum',
    'Sab',
    'Min',
] as const;

const SCOPE_OPTIONS: ReadonlyArray<{ value: ScopeValue; label: string }> = [
    { value: 'mendatang', label: 'Mendatang' },
    { value: 'selesai', label: 'Selesai' },
    { value: 'semua', label: 'Semua' },
];

const makassarDateFormatter = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Makassar',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
});

const props = defineProps<KegiatanIndexProps>();

const viewMode = ref<'daftar' | 'kalender'>('daftar');
const loading = ref(false);

function toMakassarDateKey(isoString: string): string {
    const trimmed = isoString.trim();

    if (/^\d{4}-\d{2}-\d{2}$/.test(trimmed)) {
        return trimmed;
    }

    const parsed = new Date(trimmed);

    if (Number.isNaN(parsed.getTime())) {
        return trimmed.slice(0, 10);
    }

    return makassarDateFormatter.format(parsed);
}

function parseYearMonth(monthValue: string): { year: number; month: number } {
    const match = /^(\d{4})-(\d{2})$/.exec(monthValue.trim());

    if (match) {
        const year = Number(match[1]);
        const month = Number(match[2]);

        if (month >= 1 && month <= 12) {
            return { year, month };
        }
    }

    const fallbackParts = makassarDateFormatter.format(new Date()).split('-');

    return {
        year: Number(fallbackParts[0]),
        month: Number(fallbackParts[1]),
    };
}

function formatYearMonth(year: number, month: number): string {
    return `${String(year).padStart(4, '0')}-${String(month).padStart(2, '0')}`;
}

function shiftYearMonth(monthValue: string, delta: number): string {
    const { year, month } = parseYearMonth(monthValue);
    const shifted = new Date(Date.UTC(year, month - 1 + delta, 1));

    return formatYearMonth(shifted.getUTCFullYear(), shifted.getUTCMonth() + 1);
}

function resolveDefaultSelectedDate(
    monthValue: string,
    calendarEvents: UpcomingEventItem[],
): string {
    const { year, month } = parseYearMonth(monthValue);
    const monthPrefix = `${formatYearMonth(year, month)}-`;
    const todayKey = makassarDateFormatter.format(new Date());
    const daysInMonth = new Date(Date.UTC(year, month, 0)).getUTCDate();
    const monthStartKey = `${monthPrefix}01`;
    const monthEndKey = `${monthPrefix}${String(daysInMonth).padStart(2, '0')}`;

    const firstEventDay = calendarEvents
        .map((ev) => {
            const startKey = toMakassarDateKey(ev.starts_at);
            const endKey = toMakassarDateKey(ev.ends_at);

            if (endKey < monthStartKey || startKey > monthEndKey) {
                return null;
            }

            return startKey < monthStartKey ? monthStartKey : startKey;
        })
        .filter((value): value is string => value !== null)
        .sort()[0];

    if (todayKey.startsWith(monthPrefix)) {
        const todayHasEvent = calendarEvents.some((ev) => {
            const startKey = toMakassarDateKey(ev.starts_at);
            const endKey = toMakassarDateKey(ev.ends_at);

            return todayKey >= startKey && todayKey <= endKey;
        });

        if (todayHasEvent || !firstEventDay) {
            return todayKey;
        }
    }

    return firstEventDay ?? monthStartKey;
}

const selectedDateKey = ref<string>(
    resolveDefaultSelectedDate(props.filters.month, props.calendar_events),
);

watch(
    () => [props.filters.month, props.calendar_events] as const,
    ([nextMonth, nextEvents]) => {
        if (!selectedDateKey.value.startsWith(`${nextMonth}-`)) {
            selectedDateKey.value = resolveDefaultSelectedDate(
                nextMonth,
                nextEvents,
            );
        }
    },
);

const todayKey = computed(() => makassarDateFormatter.format(new Date()));

const calendarRanges = computed(() =>
    props.calendar_events.map((event) => ({
        event,
        startKey: toMakassarDateKey(event.starts_at),
        endKey: toMakassarDateKey(event.ends_at),
    })),
);

const calendarCells = computed<CalendarDayCell[]>(() => {
    const { year, month } = parseYearMonth(props.filters.month);
    const monthPrefix = formatYearMonth(year, month);
    const firstDayUtc = new Date(Date.UTC(year, month - 1, 1));
    const leadingEmpty = (firstDayUtc.getUTCDay() + 6) % 7;
    const daysInMonth = new Date(Date.UTC(year, month, 0)).getUTCDate();

    const cells: CalendarDayCell[] = [];

    for (let i = 0; i < leadingEmpty; i++) {
        cells.push({
            key: `empty-start-${i}`,
            dateKey: null,
            day: null,
            isToday: false,
            events: [],
        });
    }

    for (let day = 1; day <= daysInMonth; day++) {
        const dateKey = `${monthPrefix}-${String(day).padStart(2, '0')}`;
        const events = calendarRanges.value
            .filter(
                (range) => dateKey >= range.startKey && dateKey <= range.endKey,
            )
            .map((range) => range.event);

        cells.push({
            key: dateKey,
            dateKey,
            day,
            isToday: dateKey === todayKey.value,
            events,
        });
    }

    const remainder = cells.length % 7;

    if (remainder !== 0) {
        const trailingEmpty = 7 - remainder;

        for (let i = 0; i < trailingEmpty; i++) {
            cells.push({
                key: `empty-end-${i}`,
                dateKey: null,
                day: null,
                isToday: false,
                events: [],
            });
        }
    }

    return cells;
});

const selectedDayEvents = computed<UpcomingEventItem[]>(() => {
    const selected = calendarCells.value.find(
        (cell) => cell.dateKey === selectedDateKey.value,
    );

    return selected?.events ?? [];
});

const previousMonth = computed(() => shiftYearMonth(props.filters.month, -1));
const nextMonth = computed(() => shiftYearMonth(props.filters.month, 1));

const hasPagination = computed(
    () =>
        props.events.meta.last_page > 1 ||
        props.events.links.prev !== null ||
        props.events.links.next !== null,
);

const emptyListTitle = computed(() => {
    if (props.filters.scope === 'mendatang') {
        return 'Belum ada kegiatan mendatang';
    }

    if (props.filters.scope === 'selesai') {
        return 'Belum ada kegiatan yang selesai';
    }

    return 'Belum ada kegiatan terdaftar';
});

function visitFilter(params: { month?: string; scope?: ScopeValue }): void {
    if (loading.value) {
        return;
    }

    router.get(
        '/kegiatan',
        {
            month: params.month ?? props.filters.month,
            scope: params.scope ?? props.filters.scope,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => {
                loading.value = true;
            },
            onFinish: () => {
                loading.value = false;
            },
        },
    );
}

function applyScope(scope: ScopeValue): void {
    if (scope === props.filters.scope) {
        return;
    }

    visitFilter({ scope });
}

function navigateMonth(targetMonth: string): void {
    visitFilter({ month: targetMonth });
}

function selectDay(dateKey: string | null): void {
    if (!dateKey) {
        return;
    }

    selectedDateKey.value = dateKey;
}

function goToPage(url: string | null): void {
    if (!url || loading.value) {
        return;
    }

    router.get(
        url,
        {},
        {
            preserveState: true,
            preserveScroll: true,
            onStart: () => {
                loading.value = true;
            },
            onFinish: () => {
                loading.value = false;
            },
        },
    );
}
</script>

<template>
    <Head title="Kegiatan Warga" />

    <div class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-6">
        <header
            class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
        >
            <div class="min-w-0 space-y-1">
                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                >
                    Kegiatan Warga
                </h1>
                <p class="text-sm text-slate-600">
                    Jadwal kegiatan {{ rtLabel }} serta konfirmasi kehadiran
                    warga.
                </p>
            </div>

            <div
                role="group"
                aria-label="Mode tampilan kegiatan"
                class="grid grid-cols-2 gap-2 rounded-xl border border-slate-200 bg-white p-1 sm:inline-flex"
            >
                <Button
                    type="button"
                    :variant="viewMode === 'daftar' ? 'default' : 'ghost'"
                    :aria-pressed="viewMode === 'daftar'"
                    class="min-h-11 gap-2 rounded-lg px-4 text-sm font-medium"
                    :class="
                        viewMode === 'daftar'
                            ? 'bg-[#047857] text-white hover:bg-[#065F46]'
                            : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900'
                    "
                    @click="viewMode = 'daftar'"
                >
                    <List class="size-4 shrink-0" aria-hidden="true" />
                    <span>Daftar</span>
                </Button>

                <Button
                    type="button"
                    :variant="viewMode === 'kalender' ? 'default' : 'ghost'"
                    :aria-pressed="viewMode === 'kalender'"
                    class="min-h-11 gap-2 rounded-lg px-4 text-sm font-medium"
                    :class="
                        viewMode === 'kalender'
                            ? 'bg-[#047857] text-white hover:bg-[#065F46]'
                            : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900'
                    "
                    @click="viewMode = 'kalender'"
                >
                    <CalendarDays class="size-4 shrink-0" aria-hidden="true" />
                    <span>Kalender Bulan</span>
                </Button>
            </div>
        </header>

        <template v-if="viewMode === 'daftar'">
            <div class="flex flex-wrap items-center gap-2">
                <div
                    role="group"
                    aria-label="Filter status kegiatan"
                    class="flex flex-wrap items-center gap-2"
                >
                    <Button
                        v-for="option in SCOPE_OPTIONS"
                        :key="option.value"
                        type="button"
                        :variant="
                            props.filters.scope === option.value
                                ? 'default'
                                : 'outline'
                        "
                        :aria-pressed="props.filters.scope === option.value"
                        :disabled="loading"
                        class="min-h-11 rounded-xl px-4 text-sm font-medium"
                        :class="
                            props.filters.scope === option.value
                                ? 'border-[#047857] bg-[#047857] text-white hover:bg-[#065F46]'
                                : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 hover:text-slate-900'
                        "
                        @click="applyScope(option.value)"
                    >
                        {{ option.label }}
                    </Button>
                </div>

                <Spinner
                    v-if="loading"
                    class="size-4 shrink-0 text-[#047857]"
                />
            </div>

            <EmptyState
                v-if="props.events.data.length === 0"
                :icon="CalendarDays"
                :title="emptyListTitle"
                description="Jadwal kegiatan RT yang sesuai filter akan ditampilkan di sini."
            >
                <template v-if="props.filters.scope !== 'semua'" #action>
                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-11 rounded-xl border-slate-200 bg-white px-4 text-slate-800"
                        @click="applyScope('semua')"
                    >
                        Tampilkan Semua Kegiatan
                    </Button>
                </template>
            </EmptyState>

            <template v-else>
                <ul class="space-y-3" aria-label="Daftar kegiatan warga">
                    <li
                        v-for="event in props.events.data"
                        :key="event.public_id"
                    >
                        <article
                            class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5"
                        >
                            <div
                                class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div class="min-w-0 flex-1 space-y-2">
                                    <div
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        <span
                                            v-if="event.has_ended"
                                            class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700"
                                        >
                                            Selesai
                                        </span>
                                        <span
                                            v-else-if="event.has_started"
                                            class="inline-flex items-center rounded-full border border-amber-200 bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800"
                                        >
                                            Berlangsung
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center rounded-full border border-emerald-200 bg-[#ECFDF5] px-2.5 py-0.5 text-xs font-medium text-[#047857]"
                                        >
                                            Mendatang
                                        </span>

                                        <span
                                            v-if="event.my_rsvp !== null"
                                            class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                                            :class="
                                                event.my_rsvp.attending
                                                    ? 'border-blue-200 bg-blue-50 text-blue-700'
                                                    : 'border-slate-200 bg-slate-100 text-slate-700'
                                            "
                                        >
                                            {{
                                                event.my_rsvp.attending
                                                    ? `RSVP: Hadir (${event.my_rsvp.headcount} orang)`
                                                    : 'RSVP: Tidak Hadir'
                                            }}
                                        </span>
                                    </div>

                                    <h2
                                        class="text-base font-semibold break-words text-slate-900 sm:text-lg"
                                    >
                                        <Link
                                            :href="`/kegiatan/${event.public_id}`"
                                            class="rounded-sm hover:text-[#047857] focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none"
                                        >
                                            {{ event.title }}
                                        </Link>
                                    </h2>

                                    <div
                                        class="flex flex-col gap-1 text-xs text-slate-600 sm:flex-row sm:flex-wrap sm:items-center sm:gap-x-4 sm:text-sm"
                                    >
                                        <p class="flex items-start gap-1.5">
                                            <CalendarDays
                                                class="mt-0.5 size-4 shrink-0 text-[#047857]"
                                                aria-hidden="true"
                                            />
                                            <span class="min-w-0 break-words">
                                                <DateLabel
                                                    :value="event.starts_at"
                                                    show-time
                                                />
                                                -
                                                <DateLabel
                                                    :value="event.ends_at"
                                                    show-time
                                                />
                                            </span>
                                        </p>

                                        <p class="flex items-start gap-1.5">
                                            <MapPin
                                                class="mt-0.5 size-4 shrink-0 text-slate-500"
                                                aria-hidden="true"
                                            />
                                            <span class="min-w-0 break-words">{{
                                                event.location
                                            }}</span>
                                        </p>
                                    </div>
                                </div>

                                <Button
                                    as-child
                                    variant="outline"
                                    class="min-h-11 w-full shrink-0 rounded-xl border-emerald-200 bg-[#ECFDF5] px-4 text-[#047857] hover:bg-[#D1FAE5] hover:text-[#065F46] sm:w-auto"
                                >
                                    <Link
                                        :href="`/kegiatan/${event.public_id}`"
                                    >
                                        {{
                                            event.has_started
                                                ? 'Lihat Detail'
                                                : 'Detail & RSVP'
                                        }}
                                    </Link>
                                </Button>
                            </div>
                        </article>
                    </li>
                </ul>

                <div
                    v-if="hasPagination"
                    class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <p class="text-xs text-slate-600 sm:text-sm">
                        Menampilkan halaman
                        {{ props.events.meta.current_page }} dari
                        {{ props.events.meta.last_page }} ({{
                            props.events.meta.total
                        }}
                        kegiatan)
                    </p>

                    <div class="flex items-center gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200 sm:flex-none"
                            :disabled="!props.events.links.prev || loading"
                            @click="goToPage(props.events.links.prev)"
                        >
                            <ChevronLeft class="size-4" aria-hidden="true" />
                            <span>Sebelumnya</span>
                        </Button>

                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200 sm:flex-none"
                            :disabled="!props.events.links.next || loading"
                            @click="goToPage(props.events.links.next)"
                        >
                            <span>Berikutnya</span>
                            <ChevronRight class="size-4" aria-hidden="true" />
                        </Button>
                    </div>
                </div>
            </template>
        </template>

        <div v-else class="grid items-start gap-6 lg:grid-cols-12">
            <section
                aria-label="Kalender bulanan kegiatan"
                class="rounded-2xl border border-slate-200 bg-white p-3 sm:p-5 lg:col-span-7"
            >
                <div class="flex items-center justify-between gap-2 pb-4">
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        aria-label="Bulan sebelumnya"
                        :disabled="loading"
                        class="min-h-11 min-w-11 rounded-xl border-slate-200 bg-white text-slate-800 hover:bg-slate-50"
                        @click="navigateMonth(previousMonth)"
                    >
                        <ChevronLeft class="size-4" aria-hidden="true" />
                    </Button>

                    <div class="flex items-center gap-2 text-center">
                        <h2
                            class="text-base font-semibold text-slate-900 sm:text-lg"
                        >
                            <MonthLabel :value="props.filters.month" />
                        </h2>
                        <Spinner
                            v-if="loading"
                            class="size-4 shrink-0 text-[#047857]"
                        />
                    </div>

                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        aria-label="Bulan berikutnya"
                        :disabled="loading"
                        class="min-h-11 min-w-11 rounded-xl border-slate-200 bg-white text-slate-800 hover:bg-slate-50"
                        @click="navigateMonth(nextMonth)"
                    >
                        <ChevronRight class="size-4" aria-hidden="true" />
                    </Button>
                </div>

                <div
                    class="grid grid-cols-7 gap-1 border-b border-slate-100 pb-2 text-center"
                >
                    <span
                        v-for="weekday in WEEKDAY_LABELS"
                        :key="weekday"
                        class="text-xs font-semibold text-slate-600"
                    >
                        {{ weekday }}
                    </span>
                </div>

                <div class="mt-2 grid grid-cols-7 gap-1">
                    <template v-for="cell in calendarCells" :key="cell.key">
                        <div
                            v-if="cell.day === null"
                            class="min-h-11 sm:min-h-14"
                            aria-hidden="true"
                        />

                        <button
                            v-else
                            type="button"
                            :aria-pressed="selectedDateKey === cell.dateKey"
                            :aria-label="`Tanggal ${cell.day}, ${cell.events.length} kegiatan`"
                            class="flex min-h-11 flex-col items-center justify-center gap-1 rounded-xl border p-1 text-sm transition-colors focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none sm:min-h-14"
                            :class="
                                selectedDateKey === cell.dateKey
                                    ? 'border-[#047857] bg-[#ECFDF5] font-bold text-[#047857]'
                                    : cell.isToday
                                      ? 'border-slate-300 bg-slate-50 font-semibold text-slate-900 hover:bg-slate-100'
                                      : 'border-transparent bg-white font-medium text-slate-800 hover:border-slate-200 hover:bg-slate-50'
                            "
                            @click="selectDay(cell.dateKey)"
                        >
                            <span class="tabular-nums">{{ cell.day }}</span>
                            <span
                                v-if="cell.events.length > 0"
                                class="size-1.5 rounded-full bg-[#047857]"
                                aria-hidden="true"
                            />
                        </button>
                    </template>
                </div>

                <p class="mt-4 flex items-center gap-2 text-xs text-slate-600">
                    <span
                        class="inline-block size-2 rounded-full bg-[#047857]"
                        aria-hidden="true"
                    />
                    <span
                        >Tanggal bertanda titik hijau memiliki jadwal kegiatan
                        ({{ props.calendar_events.length }} kegiatan pada bulan
                        ini).</span
                    >
                </p>
            </section>

            <section
                aria-labelledby="selected-day-events-heading"
                class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-5"
            >
                <h2
                    id="selected-day-events-heading"
                    class="text-base font-semibold text-slate-900"
                >
                    Agenda
                    <DateLabel :value="selectedDateKey" :show-time="false" />
                </h2>

                <div
                    v-if="selectedDayEvents.length === 0"
                    class="mt-3 rounded-xl border border-dashed border-slate-200 bg-slate-50 p-4 text-sm leading-relaxed text-slate-600"
                >
                    <p>Tidak ada kegiatan terjadwal pada tanggal ini.</p>
                    <p
                        v-if="props.calendar_events.length > 0"
                        class="mt-1 text-xs text-slate-600"
                    >
                        Pilih tanggal bertanda titik hijau pada kalender untuk
                        melihat detail kegiatan.
                    </p>
                </div>

                <ul v-else class="mt-4 space-y-3">
                    <li
                        v-for="event in selectedDayEvents"
                        :key="event.public_id"
                        class="rounded-xl border border-slate-200 bg-slate-50/70 p-4"
                    >
                        <div class="space-y-2">
                            <h3
                                class="text-sm font-semibold break-words text-slate-900 sm:text-base"
                            >
                                {{ event.title }}
                            </h3>

                            <p
                                class="flex items-start gap-1.5 text-xs text-slate-600 sm:text-sm"
                            >
                                <CalendarDays
                                    class="mt-0.5 size-4 shrink-0 text-[#047857]"
                                    aria-hidden="true"
                                />
                                <span class="min-w-0 break-words">
                                    <DateLabel
                                        :value="event.starts_at"
                                        show-time
                                    />
                                    -
                                    <DateLabel
                                        :value="event.ends_at"
                                        show-time
                                    />
                                </span>
                            </p>

                            <p
                                class="flex items-start gap-1.5 text-xs text-slate-600 sm:text-sm"
                            >
                                <MapPin
                                    class="mt-0.5 size-4 shrink-0 text-slate-500"
                                    aria-hidden="true"
                                />
                                <span class="min-w-0 break-words">{{
                                    event.location
                                }}</span>
                            </p>

                            <div class="pt-1">
                                <Button
                                    as-child
                                    class="min-h-11 w-full rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46]"
                                >
                                    <Link
                                        :href="`/kegiatan/${event.public_id}`"
                                    >
                                        Lihat Detail &amp; RSVP
                                    </Link>
                                </Button>
                            </div>
                        </div>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
