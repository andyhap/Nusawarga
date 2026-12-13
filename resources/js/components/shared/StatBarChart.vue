<script setup lang="ts">
import { computed } from 'vue';
import type { StatisticBucket } from '@/types/pages/Informasi';

const props = defineProps<{
    title: string;
    subtitle?: string;
    items: StatisticBucket[];
}>();

const maxCount = computed(() => {
    let highest = 0;

    for (const item of props.items) {
        if (
            !item.is_suppressed &&
            typeof item.count === 'number' &&
            item.count > highest
        ) {
            highest = item.count;
        }
    }

    return highest;
});

function barWidthStyle(item: StatisticBucket): { width: string } {
    if (
        item.is_suppressed ||
        typeof item.count !== 'number' ||
        item.count <= 0 ||
        maxCount.value <= 0
    ) {
        return { width: '0%' };
    }

    const percentage = Math.max(
        4,
        Math.round((item.count / maxCount.value) * 100),
    );

    return { width: `${percentage}%` };
}
</script>

<template>
    <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
        <div class="space-y-1">
            <h2 class="text-base font-semibold text-slate-900 sm:text-lg">
                {{ title }}
            </h2>
            <p
                v-if="subtitle"
                class="text-xs leading-relaxed text-slate-600 sm:text-sm"
            >
                {{ subtitle }}
            </p>
        </div>

        <p
            v-if="items.length === 0"
            class="mt-4 rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-6 text-center text-sm text-slate-600"
        >
            Belum ada data statistik untuk ditampilkan.
        </p>

        <ul v-else class="mt-5 space-y-4">
            <li
                v-for="item in items"
                :key="item.key"
                class="space-y-1.5"
                :aria-label="
                    item.is_suppressed
                        ? `${item.label}: ${item.display}, disamarkan demi privasi`
                        : `${item.label}: ${item.display}`
                "
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="min-w-0 text-sm font-medium text-slate-800">
                        {{ item.label }}
                    </span>

                    <div class="flex shrink-0 items-center gap-2">
                        <span
                            v-if="item.is_suppressed"
                            class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-700"
                        >
                            Disamarkan
                        </span>
                        <span
                            class="text-sm font-semibold tabular-nums"
                            :class="
                                item.is_suppressed
                                    ? 'text-slate-700'
                                    : 'text-slate-900'
                            "
                        >
                            {{ item.display }}
                        </span>
                    </div>
                </div>

                <div
                    v-if="item.is_suppressed"
                    class="flex items-center gap-2.5 py-0.5"
                    aria-hidden="true"
                >
                    <div
                        class="h-2.5 w-14 shrink-0 rounded-full border border-dashed border-slate-400 bg-slate-100"
                    />
                    <span class="text-xs text-slate-600">
                        Disamarkan untuk melindungi privasi
                    </span>
                </div>

                <div
                    v-else
                    class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100"
                    aria-hidden="true"
                >
                    <div
                        class="h-full rounded-full bg-[#047857] transition-[width] duration-300 motion-reduce:transition-none"
                        :style="barWidthStyle(item)"
                    />
                </div>
            </li>
        </ul>
    </section>
</template>
