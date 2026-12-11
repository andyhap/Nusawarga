<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    index as kkIndex,
    searchIdentity,
    show as kkShow,
    store as kkStore,
} from '@/routes/pengurus/kk';
import type { PengurusKkIndexProps } from '@/types/pages/Warga';

const props = defineProps<PengurusKkIndexProps>();

const filterForm = reactive({
    q: props.filters.q,
    status: props.filters.status,
});

const identityForm = useForm({
    identity_number: '',
});

const showCreateForm = ref(false);

const createForm = useForm({
    kk_number: '',
    address: '',
    rt: '066',
    rw: '001',
    village: 'Sangatta Utara',
    district: 'Sangatta Utara',
    regency: 'Kutai Timur',
    province: 'Kalimantan Timur',
    postal_code: '75611',
    residency_status: 'tetap',
    whatsapp_number: '',
    registered_on: new Date().toISOString().slice(0, 10),
    username: '',
    head: {
        nik: '',
        full_name: '',
        birth_place: '',
        birth_date: '',
        gender: 'L',
        religion: 'islam',
        marital_status: 'kawin',
        education: '',
        occupation: '',
        citizenship: 'WNI',
        blood_type: '-',
        father_name: '',
        mother_name: '',
    },
});

const applyFilters = () => {
    const query: Record<string, string> = {};

    if (filterForm.q.trim() !== '') {
        query.q = filterForm.q.trim();
    }

    if (filterForm.status !== 'semua') {
        query.status = filterForm.status;
    }

    router.get(kkIndex().url, query, {
        preserveState: true,
        replace: true,
    });
};

const resetFilters = () => {
    filterForm.q = '';
    filterForm.status = 'semua';

    router.get(kkIndex().url, {}, { preserveState: true, replace: true });
};

const submitIdentitySearch = () => {
    identityForm.post(searchIdentity().url, {
        preserveScroll: true,
        onSuccess: () => {
            identityForm.reset('identity_number');
        },
    });
};

const submitCreateHousehold = () => {
    createForm.post(kkStore().url, {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Data Kartu Keluarga" />

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1 class="text-xl font-semibold">Data Kartu Keluarga</h1>
                <p class="text-sm text-muted-foreground">
                    {{
                        props.compact_mode
                            ? 'Daftar ringkas nama kepala keluarga dan alamat.'
                            : 'Kelola Kartu Keluarga dan anggota warga RT 66.'
                    }}
                </p>
            </div>
            <Button
                v-if="props.can.create"
                type="button"
                @click="showCreateForm = !showCreateForm"
            >
                {{ showCreateForm ? 'Tutup Form' : 'Tambah KK' }}
            </Button>
        </div>

        <form
            class="grid grid-cols-1 gap-3 rounded-lg border p-4 sm:grid-cols-4"
            @submit.prevent="applyFilters"
        >
            <div class="flex flex-col gap-1 sm:col-span-2">
                <Label for="filter-q">Cari Nama atau Alamat</Label>
                <Input
                    id="filter-q"
                    v-model="filterForm.q"
                    placeholder="Ketik sebagian nama atau alamat"
                />
            </div>

            <div class="flex flex-col gap-1">
                <Label for="filter-status">Status KK</Label>
                <select
                    id="filter-status"
                    v-model="filterForm.status"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="semua">Semua</option>
                    <option value="aktif">Aktif</option>
                    <option value="pindah">Pindah</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <Button type="submit" class="flex-1">Cari</Button>
                <Button type="button" variant="outline" @click="resetFilters"
                    >Reset</Button
                >
            </div>
        </form>

        <form
            v-if="props.can.search_identity"
            class="flex flex-col gap-3 rounded-lg border p-4 sm:flex-row sm:items-end"
            @submit.prevent="submitIdentitySearch"
        >
            <div class="flex flex-1 flex-col gap-1">
                <Label for="identity-number"
                    >Cari NIK / No. KK Lengkap (16 digit)</Label
                >
                <Input
                    id="identity-number"
                    v-model="identityForm.identity_number"
                    inputmode="numeric"
                    autocomplete="off"
                    placeholder="Masukkan 16 digit NIK atau No. KK"
                />
                <p
                    v-if="identityForm.errors.identity_number"
                    class="text-xs text-destructive"
                >
                    {{ identityForm.errors.identity_number }}
                </p>
            </div>
            <Button type="submit" :disabled="identityForm.processing"
                >Cari Identitas</Button
            >
        </form>

        <p
            v-if="props.identity_search.performed"
            class="text-sm text-muted-foreground"
        >
            {{
                props.identity_search.matched_by
                    ? `Hasil pencarian identitas (${props.identity_search.matched_by === 'kk_number' ? 'No. KK' : 'NIK'}).`
                    : 'Tidak ada KK yang cocok dengan NIK atau No. KK tersebut.'
            }}
        </p>

        <form
            v-if="props.can.create && showCreateForm"
            class="flex flex-col gap-4 rounded-lg border p-4"
            @submit.prevent="submitCreateHousehold"
        >
            <h2 class="text-base font-semibold">Tambah KK &amp; Akun KK</h2>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="flex flex-col gap-1">
                    <Label for="kk-number">No. KK (16 digit)</Label>
                    <Input
                        id="kk-number"
                        v-model="createForm.kk_number"
                        required
                    />
                    <p
                        v-if="createForm.errors.kk_number"
                        class="text-xs text-destructive"
                    >
                        {{ createForm.errors.kk_number }}
                    </p>
                </div>
                <div class="flex flex-col gap-1">
                    <Label for="kk-username">Username Akun KK</Label>
                    <Input
                        id="kk-username"
                        v-model="createForm.username"
                        required
                    />
                    <p
                        v-if="createForm.errors.username"
                        class="text-xs text-destructive"
                    >
                        {{ createForm.errors.username }}
                    </p>
                </div>
                <div class="flex flex-col gap-1 sm:col-span-2">
                    <Label for="kk-address">Alamat</Label>
                    <Input
                        id="kk-address"
                        v-model="createForm.address"
                        required
                    />
                </div>
                <div class="flex flex-col gap-1">
                    <Label for="head-nik">NIK Kepala Keluarga (16 digit)</Label>
                    <Input
                        id="head-nik"
                        v-model="createForm.head.nik"
                        required
                    />
                    <p
                        v-if="createForm.errors['head.nik']"
                        class="text-xs text-destructive"
                    >
                        {{ createForm.errors['head.nik'] }}
                    </p>
                </div>
                <div class="flex flex-col gap-1">
                    <Label for="head-name">Nama Kepala Keluarga</Label>
                    <Input
                        id="head-name"
                        v-model="createForm.head.full_name"
                        required
                    />
                </div>
            </div>

            <div>
                <Button type="submit" :disabled="createForm.processing"
                    >Simpan KK</Button
                >
            </div>
        </form>

        <div
            v-if="props.households.data.length === 0"
            class="rounded-lg border p-6 text-center text-sm text-muted-foreground"
        >
            Tidak ada data Kartu Keluarga.
        </div>

        <div v-else class="flex flex-col gap-3">
            <article
                v-for="row in props.households.data"
                :key="row.public_id"
                class="flex flex-col gap-2 rounded-lg border p-4 text-sm sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex flex-col gap-1">
                    <p class="font-medium">
                        {{ row.head_name ?? 'Belum ada kepala keluarga' }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ row.address }}
                    </p>
                    <p
                        v-if="!props.compact_mode && row.kk_number"
                        class="font-mono text-xs text-muted-foreground"
                    >
                        No. KK: {{ row.kk_number.masked }} ·
                        {{ row.residency_status }} ·
                        {{ row.active_members_count ?? 0 }} anggota aktif
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <span class="rounded border px-2 py-0.5 text-xs">{{
                        row.status
                    }}</span>
                    <Link
                        v-if="row.can.view_detail"
                        :href="kkShow({ household: row.public_id }).url"
                        class="rounded-md border px-3 py-1.5 text-xs font-medium hover:bg-muted"
                    >
                        Detail
                    </Link>
                </div>
            </article>
        </div>

        <div
            class="flex items-center justify-between text-xs text-muted-foreground"
        >
            <span
                >Halaman {{ props.households.meta.current_page }} dari
                {{ props.households.meta.last_page }} (total
                {{ props.households.meta.total }})</span
            >
            <div class="flex gap-2">
                <Link
                    v-if="props.households.links.prev"
                    :href="props.households.links.prev"
                    class="rounded border px-3 py-1.5 hover:bg-muted"
                >
                    Sebelumnya
                </Link>
                <Link
                    v-if="props.households.links.next"
                    :href="props.households.links.next"
                    class="rounded border px-3 py-1.5 hover:bg-muted"
                >
                    Berikutnya
                </Link>
            </div>
        </div>
    </div>
</template>
