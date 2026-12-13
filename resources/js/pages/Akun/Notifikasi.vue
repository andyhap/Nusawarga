<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Bell, CheckCheck, ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed, ref } from 'vue';
import { DateLabel, EmptyState } from '@/components/shared';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import {
    index as notificationsIndex,
    read as markNotificationRead,
    readAll as markAllNotificationsRead,
} from '@/routes/notifications';
import type { AkunNotifikasiProps, NotificationItem } from '@/types/pages/Akun';

const props = defineProps<AkunNotifikasiProps>();

const filterOptions: {
    value: 'semua' | 'belum_dibaca';
    label: string;
}[] = [
    { value: 'semua', label: 'Semua' },
    { value: 'belum_dibaca', label: 'Belum Dibaca' },
];

const processingId = ref<string | null>(null);
const markingAll = ref(false);

const isAnyActionRunning = computed(
    () => markingAll.value || processingId.value !== null,
);

const isUnreadFilter = computed(() => props.filters.status === 'belum_dibaca');

const unreadSummaryText = computed(() =>
    props.unread_count > 0
        ? `${props.unread_count} belum dibaca`
        : 'Semua notifikasi telah dibaca',
);

const emptyTitle = computed(() =>
    isUnreadFilter.value
        ? 'Tidak ada notifikasi belum dibaca'
        : 'Belum ada notifikasi',
);

const emptyDescription = computed(() =>
    isUnreadFilter.value
        ? 'Semua notifikasi Anda sudah dibaca. Buka filter Semua untuk melihat riwayat sebelumnya.'
        : 'Notifikasi aktivitas surat, iuran, pengaduan, dan peminjaman akan muncul di sini.',
);

function isSafeRelativeUrl(url: string | null): url is string {
    return (
        typeof url === 'string' && url.startsWith('/') && !url.startsWith('//')
    );
}

function applyStatusFilter(status: 'semua' | 'belum_dibaca'): void {
    router.get(
        notificationsIndex().url,
        { status },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function markAsRead(id: string): void {
    if (isAnyActionRunning.value) {
        return;
    }

    router.post(
        markNotificationRead(id).url,
        {},
        {
            preserveScroll: true,
            onStart: () => {
                processingId.value = id;
            },
            onFinish: () => {
                processingId.value = null;
            },
        },
    );
}

function openNotificationTarget(item: NotificationItem): void {
    if (!isSafeRelativeUrl(item.url) || isAnyActionRunning.value) {
        return;
    }

    const targetUrl = item.url;

    if (item.is_read) {
        router.visit(targetUrl);
        return;
    }

    router.post(
        markNotificationRead(item.id).url,
        {},
        {
            preserveScroll: true,
            onStart: () => {
                processingId.value = item.id;
            },
            onFinish: () => {
                processingId.value = null;
            },
            onSuccess: () => {
                router.visit(targetUrl);
            },
        },
    );
}

function markAllAsRead(): void {
    if (isAnyActionRunning.value) {
        return;
    }

    router.post(
        markAllNotificationsRead().url,
        {},
        {
            preserveScroll: true,
            onStart: () => {
                markingAll.value = true;
            },
            onFinish: () => {
                markingAll.value = false;
            },
        },
    );
}

function goToPage(url: string | null): void {
    if (!url) {
        return;
    }

    router.get(url, {}, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <Head title="Notifikasi" />

    <div class="mx-auto w-full max-w-4xl space-y-6 px-4 py-6 sm:px-6">
        <header
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="min-w-0">
                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                >
                    Notifikasi
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    {{ unreadSummaryText }}
                </p>
            </div>

            <Button
                v-if="props.can.mark_all_read"
                type="button"
                variant="outline"
                class="min-h-11 w-full gap-2 rounded-xl border-slate-200 bg-white px-4 text-slate-800 hover:bg-slate-50 sm:w-auto"
                :disabled="isAnyActionRunning"
                @click="markAllAsRead"
            >
                <Spinner v-if="markingAll" />
                <CheckCheck
                    v-else
                    class="size-4 text-[#047857]"
                    aria-hidden="true"
                />
                <span>Tandai Semua Dibaca</span>
            </Button>
        </header>

        <div
            role="group"
            aria-label="Filter status notifikasi"
            class="flex flex-wrap items-center gap-2"
        >
            <Button
                v-for="option in filterOptions"
                :key="option.value"
                type="button"
                :variant="
                    props.filters.status === option.value
                        ? 'default'
                        : 'outline'
                "
                :aria-pressed="props.filters.status === option.value"
                class="min-h-11 rounded-xl px-4 text-sm font-medium"
                :class="
                    props.filters.status === option.value
                        ? 'border-[#047857] bg-[#047857] text-white hover:bg-[#065F46]'
                        : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 hover:text-slate-900'
                "
                @click="applyStatusFilter(option.value)"
            >
                <span>{{ option.label }}</span>
                <span
                    v-if="
                        option.value === 'belum_dibaca' &&
                        props.unread_count > 0
                    "
                    class="tabular-nums"
                >
                    ({{ props.unread_count }})
                </span>
            </Button>
        </div>

        <EmptyState
            v-if="props.notifications.data.length === 0"
            :icon="Bell"
            :title="emptyTitle"
            :description="emptyDescription"
        >
            <template v-if="isUnreadFilter" #action>
                <Button
                    type="button"
                    variant="outline"
                    class="min-h-11 rounded-xl border-slate-200 bg-white"
                    @click="applyStatusFilter('semua')"
                >
                    Lihat Semua Notifikasi
                </Button>
            </template>
        </EmptyState>

        <template v-else>
            <ul class="space-y-3" aria-label="Daftar notifikasi">
                <li v-for="item in props.notifications.data" :key="item.id">
                    <article
                        class="rounded-2xl border p-4 transition-colors sm:p-5"
                        :class="
                            !item.is_read
                                ? 'border-emerald-200 bg-emerald-50/50'
                                : 'border-slate-200 bg-white'
                        "
                    >
                        <div
                            class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between"
                        >
                            <div class="min-w-0 flex-1 space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        v-if="!item.is_read"
                                        class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-white px-2.5 py-0.5 text-xs font-semibold text-[#047857]"
                                    >
                                        <span
                                            class="size-2 rounded-full bg-[#047857]"
                                            aria-hidden="true"
                                        />
                                        <span>Belum dibaca</span>
                                    </span>

                                    <h2
                                        class="text-sm font-semibold break-words text-slate-900 sm:text-base"
                                    >
                                        {{ item.title }}
                                    </h2>
                                </div>

                                <p
                                    v-if="item.body"
                                    class="text-sm leading-relaxed break-words text-slate-700"
                                >
                                    {{ item.body }}
                                </p>

                                <p class="text-xs text-slate-600">
                                    <DateLabel
                                        :value="item.created_at"
                                        show-time
                                    />
                                </p>
                            </div>

                            <div
                                v-if="
                                    isSafeRelativeUrl(item.url) || !item.is_read
                                "
                                class="flex flex-col gap-2 sm:flex-row sm:flex-wrap lg:shrink-0 lg:justify-end"
                            >
                                <template v-if="isSafeRelativeUrl(item.url)">
                                    <Link
                                        v-if="item.is_read"
                                        :href="item.url"
                                        class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-[#047857] focus-visible:outline-none sm:w-auto"
                                    >
                                        Buka Halaman Terkait
                                    </Link>
                                    <Button
                                        v-else
                                        type="button"
                                        class="min-h-11 w-full rounded-xl bg-[#047857] px-4 text-white hover:bg-[#065F46] sm:w-auto"
                                        :disabled="isAnyActionRunning"
                                        @click="openNotificationTarget(item)"
                                    >
                                        <Spinner
                                            v-if="processingId === item.id"
                                        />
                                        <span>Buka Halaman Terkait</span>
                                    </Button>
                                </template>

                                <Button
                                    v-if="!item.is_read"
                                    type="button"
                                    variant="outline"
                                    class="min-h-11 w-full rounded-xl border-slate-200 bg-white px-4 text-slate-700 hover:bg-slate-50 hover:text-slate-900 sm:w-auto"
                                    :disabled="isAnyActionRunning"
                                    @click="markAsRead(item.id)"
                                >
                                    <Spinner v-if="processingId === item.id" />
                                    <span>Tandai Dibaca</span>
                                </Button>
                            </div>
                        </div>
                    </article>
                </li>
            </ul>

            <div
                class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <p class="text-xs text-slate-600 sm:text-sm">
                    Menampilkan halaman
                    {{ props.notifications.meta.current_page }} dari
                    {{ props.notifications.meta.last_page }} ({{
                        props.notifications.meta.total
                    }}
                    data)
                </p>

                <div class="flex items-center gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200 sm:flex-none"
                        :disabled="!props.notifications.links.prev"
                        @click="goToPage(props.notifications.links.prev)"
                    >
                        <ChevronLeft class="size-4" aria-hidden="true" />
                        <span>Sebelumnya</span>
                    </Button>

                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-11 flex-1 gap-1.5 rounded-xl border-slate-200 sm:flex-none"
                        :disabled="!props.notifications.links.next"
                        @click="goToPage(props.notifications.links.next)"
                    >
                        <span>Berikutnya</span>
                        <ChevronRight class="size-4" aria-hidden="true" />
                    </Button>
                </div>
            </div>
        </template>
    </div>
</template>
