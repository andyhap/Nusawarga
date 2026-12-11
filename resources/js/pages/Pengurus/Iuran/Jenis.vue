<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { PengurusIuranJenisProps } from '@/types/pages/Keuangan';

defineProps<PengurusIuranJenisProps>();
</script>

<template>
    <Head title="Jenis Iuran & Tarif" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold">Jenis Iuran &amp; Tarif</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Daftar jenis iuran (pos kas) dan riwayat tarif bulanan per
                    KK. Bulan berjalan: {{ current_month }}.
                </p>
            </div>
            <p class="text-sm text-muted-foreground">
                Menunggu persetujuan: {{ pending_rates_total }}
            </p>
        </div>

        <div
            v-if="dues_types.length === 0"
            class="rounded-md border p-6 text-center text-sm text-muted-foreground"
        >
            Belum ada jenis iuran terdaftar.
        </div>

        <div v-else class="flex flex-col gap-4">
            <div
                v-for="type in dues_types"
                :key="type.public_id"
                class="flex flex-col gap-3 rounded-md border p-4"
            >
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="font-medium">
                            {{ type.name }}
                            <span class="text-xs text-muted-foreground">
                                ({{ type.is_active ? 'Aktif' : 'Nonaktif' }})
                            </span>
                        </p>
                        <p
                            v-if="type.description"
                            class="mt-1 text-sm text-muted-foreground"
                        >
                            {{ type.description }}
                        </p>
                    </div>
                    <p class="text-sm font-medium">
                        <template v-if="type.current_rate">
                            Rp
                            {{
                                type.current_rate.amount.toLocaleString('id-ID')
                            }}
                            (sejak {{ type.current_rate.effective_from }})
                        </template>
                        <template v-else>Belum ada tarif berlaku</template>
                    </p>
                </div>

                <ul
                    v-if="type.rates.length > 0"
                    class="flex flex-col gap-1 border-t pt-2 text-xs text-muted-foreground"
                >
                    <li
                        v-for="rate in type.rates"
                        :key="rate.public_id"
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <span>
                            {{ rate.effective_from }} · Rp
                            {{ rate.amount.toLocaleString('id-ID') }} ·
                            {{ rate.status }}
                        </span>
                        <span>Usulan: {{ rate.proposed_by_name }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</template>
