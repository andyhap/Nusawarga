<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as auditIndex } from '@/routes/pengurus/audit';
import type { PengurusAuditIndexProps } from '@/types/pages/Audit';

const props = defineProps<PengurusAuditIndexProps>();

const filterForm = reactive({
    date_from: props.filters.date_from,
    date_to: props.filters.date_to,
    module: props.filters.module,
    actor: props.filters.actor,
});

const applyFilters = () => {
    const query: Record<string, string> = {};

    if (filterForm.date_from !== '') {
        query.date_from = filterForm.date_from;
    }

    if (filterForm.date_to !== '') {
        query.date_to = filterForm.date_to;
    }

    if (filterForm.module !== '') {
        query.module = filterForm.module;
    }

    if (filterForm.actor.trim() !== '') {
        query.actor = filterForm.actor.trim();
    }

    router.get(auditIndex().url, query, {
        preserveState: true,
        replace: true,
    });
};

const resetFilters = () => {
    filterForm.date_from = '';
    filterForm.date_to = '';
    filterForm.module = '';
    filterForm.actor = '';

    router.get(
        auditIndex().url,
        {},
        {
            preserveState: true,
            replace: true,
        },
    );
};

const formatDateTime = (iso: string): string => {
    const date = new Date(iso);

    if (Number.isNaN(date.getTime())) {
        return iso;
    }

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'medium',
        timeZone: 'Asia/Makassar',
    }).format(date);
};
</script>

<template>
    <Head title="Audit Log" />

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold">Audit Log</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Catatan aktivitas sistem yang hanya dapat dibaca oleh Ketua RT.
            </p>
        </div>

        <form
            @submit.prevent="applyFilters"
            class="grid grid-cols-1 gap-3 rounded-lg border p-4 sm:grid-cols-2 lg:grid-cols-5 lg:items-end"
        >
            <div class="grid gap-1.5">
                <Label for="audit-date-from">Dari Tanggal</Label>
                <Input
                    id="audit-date-from"
                    v-model="filterForm.date_from"
                    type="date"
                />
            </div>

            <div class="grid gap-1.5">
                <Label for="audit-date-to">Sampai Tanggal</Label>
                <Input
                    id="audit-date-to"
                    v-model="filterForm.date_to"
                    type="date"
                />
            </div>

            <div class="grid gap-1.5">
                <Label for="audit-module">Modul</Label>
                <select
                    id="audit-module"
                    v-model="filterForm.module"
                    class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs transition-colors focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <option value="">Semua modul</option>
                    <option
                        v-for="mod in available_modules"
                        :key="mod"
                        :value="mod"
                    >
                        {{ mod }}
                    </option>
                </select>
            </div>

            <div class="grid gap-1.5">
                <Label for="audit-actor">Pelaku</Label>
                <Input
                    id="audit-actor"
                    v-model="filterForm.actor"
                    type="text"
                    placeholder="username atau artisan"
                />
            </div>

            <div class="flex flex-wrap gap-2">
                <Button type="submit" class="min-h-9 flex-1">Terapkan</Button>
                <Button
                    type="button"
                    variant="outline"
                    class="min-h-9"
                    @click="resetFilters"
                >
                    Reset
                </Button>
            </div>
        </form>

        <div
            v-if="logs.data.length === 0"
            class="rounded-lg border p-6 text-center text-sm text-muted-foreground"
        >
            Belum ada catatan audit yang sesuai dengan filter.
        </div>

        <div v-else class="flex flex-col gap-3">
            <!-- Tampilan kartu untuk layar kecil -->
            <div class="flex flex-col gap-3 md:hidden">
                <article
                    v-for="item in logs.data"
                    :key="item.id"
                    class="rounded-lg border p-4 text-sm"
                >
                    <div class="flex items-start justify-between gap-2">
                        <span class="font-mono font-medium">{{
                            item.action
                        }}</span>
                        <span
                            class="rounded bg-muted px-2 py-0.5 text-xs text-muted-foreground"
                        >
                            {{ item.module }}
                        </span>
                    </div>
                    <dl class="mt-2 grid gap-1 text-xs text-muted-foreground">
                        <div>
                            <dt class="inline font-medium text-foreground">
                                Waktu:
                            </dt>
                            <dd class="inline">
                                {{ formatDateTime(item.occurred_at) }} WITA
                            </dd>
                        </div>
                        <div>
                            <dt class="inline font-medium text-foreground">
                                Pelaku:
                            </dt>
                            <dd class="inline">
                                {{ item.actor_label ?? 'sistem' }}
                            </dd>
                        </div>
                        <div v-if="item.subject_type || item.subject_id">
                            <dt class="inline font-medium text-foreground">
                                Objek:
                            </dt>
                            <dd class="inline break-all">
                                {{ item.subject_type ?? '-' }}
                                <span v-if="item.subject_id"
                                    >#{{ item.subject_id }}</span
                                >
                            </dd>
                        </div>
                        <div v-if="item.ip">
                            <dt class="inline font-medium text-foreground">
                                IP:
                            </dt>
                            <dd class="inline font-mono">{{ item.ip }}</dd>
                        </div>
                    </dl>
                    <details
                        v-if="item.before || item.after"
                        class="mt-2 rounded bg-muted/50 p-2 text-xs"
                    >
                        <summary class="cursor-pointer font-medium">
                            Lihat perubahan
                        </summary>
                        <div class="mt-2 flex flex-col gap-2">
                            <div v-if="item.before">
                                <p class="font-medium text-muted-foreground">
                                    Sebelum
                                </p>
                                <pre
                                    class="mt-1 overflow-x-auto font-mono text-[11px]"
                                    >{{
                                        JSON.stringify(item.before, null, 2)
                                    }}</pre>
                            </div>
                            <div v-if="item.after">
                                <p class="font-medium text-muted-foreground">
                                    Sesudah
                                </p>
                                <pre
                                    class="mt-1 overflow-x-auto font-mono text-[11px]"
                                    >{{
                                        JSON.stringify(item.after, null, 2)
                                    }}</pre>
                            </div>
                        </div>
                    </details>
                </article>
            </div>

            <!-- Tampilan tabel untuk desktop -->
            <div class="hidden overflow-x-auto rounded-lg border md:block">
                <table class="w-full text-left text-sm">
                    <thead class="border-b bg-muted/40 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-3 font-medium">Waktu (WITA)</th>
                            <th class="px-4 py-3 font-medium">Pelaku</th>
                            <th class="px-4 py-3 font-medium">Aksi</th>
                            <th class="px-4 py-3 font-medium">Objek</th>
                            <th class="px-4 py-3 font-medium">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="item in logs.data" :key="item.id">
                            <td class="px-4 py-3 text-xs whitespace-nowrap">
                                {{ formatDateTime(item.occurred_at) }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium">
                                    {{ item.actor_label ?? 'sistem' }}
                                </div>
                                <div
                                    v-if="item.ip"
                                    class="font-mono text-xs text-muted-foreground"
                                >
                                    {{ item.ip }}
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs font-medium">
                                    {{ item.action }}
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    {{ item.module }}
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <span v-if="item.subject_type">
                                    {{ item.subject_type }}
                                </span>
                                <span
                                    v-if="item.subject_id"
                                    class="font-mono text-muted-foreground"
                                >
                                    #{{ item.subject_id }}
                                </span>
                                <span
                                    v-if="
                                        !item.subject_type && !item.subject_id
                                    "
                                    class="text-muted-foreground"
                                >
                                    -
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <details v-if="item.before || item.after">
                                    <summary
                                        class="cursor-pointer font-medium text-primary"
                                    >
                                        Perubahan
                                    </summary>
                                    <div
                                        class="mt-2 flex max-w-md flex-col gap-2"
                                    >
                                        <div v-if="item.before">
                                            <p
                                                class="font-medium text-muted-foreground"
                                            >
                                                Sebelum
                                            </p>
                                            <pre
                                                class="mt-1 overflow-x-auto rounded bg-muted p-2 font-mono text-[11px]"
                                                >{{
                                                    JSON.stringify(
                                                        item.before,
                                                        null,
                                                        2,
                                                    )
                                                }}</pre>
                                        </div>
                                        <div v-if="item.after">
                                            <p
                                                class="font-medium text-muted-foreground"
                                            >
                                                Sesudah
                                            </p>
                                            <pre
                                                class="mt-1 overflow-x-auto rounded bg-muted p-2 font-mono text-[11px]"
                                                >{{
                                                    JSON.stringify(
                                                        item.after,
                                                        null,
                                                        2,
                                                    )
                                                }}</pre>
                                        </div>
                                    </div>
                                </details>
                                <span v-else class="text-muted-foreground"
                                    >-</span
                                >
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                class="flex flex-wrap items-center justify-between gap-2 text-sm text-muted-foreground"
            >
                <p>
                    Halaman {{ logs.meta.current_page }} dari
                    {{ logs.meta.last_page }} (total {{ logs.meta.total }}
                    catatan)
                </p>
                <div class="flex gap-2">
                    <Link
                        v-if="logs.links.prev"
                        :href="logs.links.prev"
                        preserve-state
                        class="inline-flex min-h-9 items-center rounded-md border px-3 text-sm font-medium text-foreground hover:bg-muted"
                    >
                        Sebelumnya
                    </Link>
                    <Link
                        v-if="logs.links.next"
                        :href="logs.links.next"
                        preserve-state
                        class="inline-flex min-h-9 items-center rounded-md border px-3 text-sm font-medium text-foreground hover:bg-muted"
                    >
                        Berikutnya
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
