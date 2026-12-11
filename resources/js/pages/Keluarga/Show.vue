<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { onBeforeUnmount, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { revealKk } from '@/routes/keluarga';
import { revealNik } from '@/routes/keluarga/residents';
import type { KeluargaShowProps } from '@/types/pages/Warga';

const props = defineProps<KeluargaShowProps>();

const revealedKk = ref<string | null>(null);
const revealedNikMap = ref<Record<string, string>>({});
const revealError = ref<string | null>(null);
const timers: number[] = [];

const getCsrfToken = (): string => {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
};

const requestReveal = async (
    url: string,
    onSuccess: (value: string, expiresInSeconds: number) => void,
) => {
    revealError.value = null;

    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-XSRF-TOKEN': getCsrfToken(),
            },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            revealError.value = 'Gagal membuka nomor identitas.';

            return;
        }

        const payload = (await response.json()) as {
            value: string;
            expires_in_seconds?: number;
        };
        onSuccess(payload.value, payload.expires_in_seconds ?? 30);
    } catch {
        revealError.value = 'Gagal membuka nomor identitas.';
    }
};

const handleRevealKk = async () => {
    await requestReveal(revealKk().url, (value, seconds) => {
        revealedKk.value = value;
        const timer = window.setTimeout(() => {
            revealedKk.value = null;
        }, seconds * 1000);
        timers.push(timer);
    });
};

const handleRevealNik = async (residentPublicId: string) => {
    await requestReveal(
        revealNik({ resident: residentPublicId }).url,
        (value, seconds) => {
            revealedNikMap.value = {
                ...revealedNikMap.value,
                [residentPublicId]: value,
            };
            const timer = window.setTimeout(() => {
                const copy = { ...revealedNikMap.value };
                delete copy[residentPublicId];
                revealedNikMap.value = copy;
            }, seconds * 1000);
            timers.push(timer);
        },
    );
};

onBeforeUnmount(() => {
    for (const timer of timers) {
        window.clearTimeout(timer);
    }
});
</script>

<template>
    <Head title="Keluarga Saya" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold">Keluarga Saya</h1>
            <p class="text-sm text-muted-foreground">
                Data Kartu Keluarga dan anggota yang tercatat di RT 66.
            </p>
        </div>

        <p
            v-if="revealError"
            class="rounded-md border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive"
        >
            {{ revealError }}
        </p>

        <div
            v-if="props.household === null"
            class="rounded-lg border p-6 text-center text-sm text-muted-foreground"
        >
            Akun Anda belum terhubung dengan data Kartu Keluarga. Hubungi
            Sekretaris RT.
        </div>

        <template v-else>
            <section class="rounded-lg border p-4">
                <div
                    class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <p class="text-xs text-muted-foreground">Nomor KK</p>
                        <p class="font-mono text-base font-medium">
                            {{ revealedKk ?? props.household.kk_number.masked }}
                        </p>
                    </div>
                    <Button
                        v-if="props.can.reveal_kk && !revealedKk"
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="handleRevealKk"
                    >
                        Lihat lengkap
                    </Button>
                </div>

                <dl class="mt-4 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-muted-foreground">Alamat</dt>
                        <dd>{{ props.household.address }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">RT / RW</dt>
                        <dd>
                            RT {{ props.household.rt }} / RW
                            {{ props.household.rw }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">Wilayah</dt>
                        <dd>
                            {{ props.household.village }},
                            {{ props.household.district }},
                            {{ props.household.regency }},
                            {{ props.household.province }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            Status Domisili / KK
                        </dt>
                        <dd>
                            {{ props.household.residency_status }} ·
                            {{ props.household.status }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            WhatsApp Kepala Keluarga
                        </dt>
                        <dd>{{ props.household.whatsapp_number ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            Tanggal Terdaftar
                        </dt>
                        <dd>{{ props.household.registered_on }}</dd>
                    </div>
                </dl>
            </section>

            <section class="flex flex-col gap-3">
                <h2 class="text-base font-semibold">
                    Anggota Keluarga ({{ props.residents.length }})
                </h2>

                <div
                    v-if="props.residents.length === 0"
                    class="rounded-lg border p-6 text-center text-sm text-muted-foreground"
                >
                    Belum ada anggota keluarga tercatat.
                </div>

                <div v-else class="flex flex-col gap-3">
                    <article
                        v-for="resident in props.residents"
                        :key="resident.public_id"
                        class="flex flex-col gap-2 rounded-lg border p-4 text-sm"
                    >
                        <div
                            class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div>
                                <p class="font-medium">
                                    {{ resident.full_name }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ resident.family_relationship }} ·
                                    {{ resident.status }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs">
                                    {{
                                        revealedNikMap[resident.public_id] ??
                                        resident.nik.masked
                                    }}
                                </span>
                                <Button
                                    v-if="
                                        resident.can.reveal_nik &&
                                        !revealedNikMap[resident.public_id]
                                    "
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="handleRevealNik(resident.public_id)"
                                >
                                    Lihat lengkap
                                </Button>
                            </div>
                        </div>

                        <div
                            class="grid grid-cols-1 gap-1 text-xs text-muted-foreground sm:grid-cols-2"
                        >
                            <p>
                                TTL: {{ resident.birth_place }},
                                {{ resident.birth_date }}
                            </p>
                            <p>
                                Jenis kelamin: {{ resident.gender }} · Gol.
                                darah: {{ resident.blood_type }}
                            </p>
                            <p>
                                Agama: {{ resident.religion }} · Status:
                                {{ resident.marital_status }}
                            </p>
                            <p>
                                Pendidikan: {{ resident.education }} ·
                                Pekerjaan: {{ resident.occupation }}
                            </p>
                        </div>
                    </article>
                </div>
            </section>
        </template>
    </div>
</template>
