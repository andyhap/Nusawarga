<script setup lang="ts">
import DateLabel from '@/components/shared/DateLabel.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import type { StatusModule } from '@/lib/status';
import type { TimelineItem } from '@/types/shared';

const props = withDefaults(
    defineProps<{
        items: TimelineItem[];
        statusModule?: StatusModule;
        emptyText?: string;
    }>(),
    {
        statusModule: undefined,
        emptyText: 'Belum ada riwayat aktivitas.',
    },
);

const ACTION_LABELS: Record<string, string> = {
    diajukan: 'Pengajuan dikirim',
    dikirim_ulang: 'Pengajuan dikirim ulang',
    perlu_perbaikan: 'Diminta perbaikan',
    diverifikasi: 'Diverifikasi',
    disetujui: 'Disetujui',
    ditolak: 'Ditolak',
    dibatalkan: 'Dibatalkan',
    cetak: 'Surat dicetak',
    cetak_ulang: 'Surat dicetak ulang',
    siap_diambil: 'Siap diambil',
    diambil: 'Telah diambil',
    diteruskan_rw: 'Diteruskan ke RW/Desa',
    diterima: 'Diterima',
    diproses: 'Sedang diproses',
    selesai: 'Selesai',
    dipinjam: 'Barang dipinjam',
    dikembalikan: 'Barang dikembalikan',
};

function formatActionLabel(action: string): string {
    if (ACTION_LABELS[action]) {
        return ACTION_LABELS[action];
    }

    return action
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (char) => char.toUpperCase());
}
</script>

<template>
    <p v-if="items.length === 0" class="text-sm text-slate-500">
        {{ emptyText }}
    </p>

    <ol v-else class="relative space-y-5 border-l-2 border-slate-200 pl-5">
        <li
            v-for="(item, index) in items"
            :key="`${item.at}-${item.action}-${index}`"
            class="relative"
        >
            <span
                class="absolute top-1.5 -left-[1.6875rem] flex size-3.5 items-center justify-center rounded-full border-2 border-white"
                :class="index === 0 ? 'bg-[#047857]' : 'bg-slate-400'"
                aria-hidden="true"
            />

            <div class="flex flex-wrap items-center gap-2">
                <span class="text-sm font-semibold text-slate-900">
                    {{ formatActionLabel(item.action) }}
                </span>

                <StatusBadge
                    v-if="props.statusModule && item.to_status"
                    :module="props.statusModule"
                    :status="item.to_status"
                />
            </div>

            <div
                class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-slate-500"
            >
                <span>Oleh: {{ item.actor_label }}</span>
                <DateLabel :value="item.at" />
            </div>

            <p
                v-if="item.note && item.note.trim() !== ''"
                class="mt-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm leading-relaxed text-slate-700"
            >
                {{ item.note }}
            </p>
        </li>
    </ol>
</template>
