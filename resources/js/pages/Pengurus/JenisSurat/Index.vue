<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import {
    edit as editDocumentType,
    index as indexDocumentTypes,
    status as toggleDocumentTypeStatus,
    store as storeDocumentType,
} from '@/routes/pengurus/jenis-surat';
import { update as updateDocumentSettings } from '@/routes/pengurus/jenis-surat/settings';
import type {
    AttachmentPolicy,
    PengurusJenisSuratIndexProps,
} from '@/types/pages/Dokumen';

const props = defineProps<PengurusJenisSuratIndexProps>();

const policyLabels: Record<AttachmentPolicy, string> = {
    none: 'Tidak ada',
    optional: 'Opsional',
    required: 'Wajib',
};

const createForm = useForm<{
    code: string;
    name: string;
    description: string;
    attachment_policy: AttachmentPolicy;
    is_active: boolean;
}>({
    code: '',
    name: '',
    description: '',
    attachment_policy: 'optional',
    is_active: true,
});

const settingsForm = useForm({
    letter_number_format: props.settings.letter_number_format,
    rt_name: props.settings.rt_name,
    rw_name: props.settings.rw_name,
    kelurahan_name: props.settings.kelurahan_name,
    kecamatan_name: props.settings.kecamatan_name,
    kabupaten_name: props.settings.kabupaten_name,
    letterhead_address: props.settings.letterhead_address,
    pickup_instructions: props.settings.pickup_instructions,
});

const submitCreate = () => {
    createForm.post(storeDocumentType().url, {
        preserveScroll: true,
        onSuccess: () => createForm.reset(),
    });
};

const submitSettings = () => {
    settingsForm.put(updateDocumentSettings().url, {
        preserveScroll: true,
    });
};

const appendToken = (token: string) => {
    settingsForm.letter_number_format = `${settingsForm.letter_number_format}${token}`;
};

const toggleStatus = (publicId: string, nextStatus: boolean) => {
    router.patch(
        toggleDocumentTypeStatus(publicId).url,
        { is_active: nextStatus },
        { preserveScroll: true },
    );
};

const applyFilter = (status: 'semua' | 'aktif' | 'nonaktif') => {
    router.get(
        indexDocumentTypes().url,
        { q: props.filters.q, status },
        { preserveState: true, preserveScroll: true },
    );
};
</script>

<template>
    <Head title="Jenis & Pengaturan Surat" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold">Jenis & Pengaturan Surat</h1>
            <p class="text-sm text-muted-foreground">
                Kelola jenis surat, kebijakan lampiran, format nomor surat, kop
                RT, dan instruksi pengambilan surat.
            </p>
        </div>

        <section
            class="flex flex-col gap-4 rounded-lg border bg-card p-4 shadow-xs"
        >
            <div
                class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
            >
                <h2 class="text-base font-semibold">Daftar Jenis Surat</h2>
                <div class="flex flex-wrap gap-2">
                    <Button
                        v-for="tab in ['semua', 'aktif', 'nonaktif'] as const"
                        :key="tab"
                        size="sm"
                        :variant="
                            props.filters.status === tab ? 'default' : 'outline'
                        "
                        @click="applyFilter(tab)"
                    >
                        {{
                            tab === 'semua'
                                ? 'Semua'
                                : tab === 'aktif'
                                  ? 'Aktif'
                                  : 'Nonaktif'
                        }}
                    </Button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b text-xs text-muted-foreground">
                        <tr>
                            <th class="py-2 pr-3">Kode</th>
                            <th class="py-2 pr-3">Nama Jenis Surat</th>
                            <th class="py-2 pr-3">Lampiran</th>
                            <th class="py-2 pr-3">Versi</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="item in props.document_types.data"
                            :key="item.public_id"
                            class="border-b last:border-b-0"
                        >
                            <td class="py-2.5 pr-3 font-mono text-xs">
                                {{ item.code }}
                            </td>
                            <td class="py-2.5 pr-3">
                                <div class="font-medium">{{ item.name }}</div>
                                <div
                                    v-if="item.description"
                                    class="text-xs text-muted-foreground"
                                >
                                    {{ item.description }}
                                </div>
                            </td>
                            <td class="py-2.5 pr-3">
                                {{ policyLabels[item.attachment_policy] }}
                            </td>
                            <td class="py-2.5 pr-3">
                                v{{ item.current_template_version ?? 0 }}
                            </td>
                            <td class="py-2.5 pr-3">
                                <span
                                    class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="
                                        item.is_active
                                            ? 'bg-emerald-100 text-emerald-800'
                                            : 'bg-slate-200 text-slate-700'
                                    "
                                >
                                    {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-2.5 text-right">
                                <div class="flex justify-end gap-2">
                                    <Link
                                        :href="
                                            editDocumentType(item.public_id).url
                                        "
                                        class="inline-flex h-8 items-center rounded-md border px-3 text-xs font-medium hover:bg-accent"
                                    >
                                        Kelola
                                    </Link>
                                    <Button
                                        v-if="item.can.toggle_status"
                                        size="sm"
                                        variant="outline"
                                        @click="
                                            toggleStatus(
                                                item.public_id,
                                                !item.is_active,
                                            )
                                        "
                                    >
                                        {{
                                            item.is_active
                                                ? 'Nonaktifkan'
                                                : 'Aktifkan'
                                        }}
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="props.document_types.data.length === 0">
                            <td
                                colspan="6"
                                class="py-6 text-center text-muted-foreground"
                            >
                                Belum ada jenis surat.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section
            v-if="props.can.create"
            class="flex flex-col gap-4 rounded-lg border bg-card p-4 shadow-xs"
        >
            <h2 class="text-base font-semibold">Tambah Jenis Surat Baru</h2>
            <form
                class="grid grid-cols-1 gap-3 md:grid-cols-2"
                @submit.prevent="submitCreate"
            >
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium" for="new-code"
                        >Kode Surat</label
                    >
                    <input
                        id="new-code"
                        v-model="createForm.code"
                        type="text"
                        placeholder="DOM"
                        class="h-9 rounded-md border bg-background px-3 text-sm"
                    />
                    <p
                        v-if="createForm.errors.code"
                        class="text-xs text-destructive"
                    >
                        {{ createForm.errors.code }}
                    </p>
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium" for="new-name"
                        >Nama Jenis Surat</label
                    >
                    <input
                        id="new-name"
                        v-model="createForm.name"
                        type="text"
                        placeholder="Surat Keterangan Domisili"
                        class="h-9 rounded-md border bg-background px-3 text-sm"
                    />
                    <p
                        v-if="createForm.errors.name"
                        class="text-xs text-destructive"
                    >
                        {{ createForm.errors.name }}
                    </p>
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium" for="new-policy"
                        >Kebijakan Lampiran</label
                    >
                    <select
                        id="new-policy"
                        v-model="createForm.attachment_policy"
                        class="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        <option
                            v-for="policy in props.attachment_policies"
                            :key="policy"
                            :value="policy"
                        >
                            {{ policyLabels[policy] }}
                        </option>
                    </select>
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium" for="new-desc"
                        >Deskripsi Singkat</label
                    >
                    <input
                        id="new-desc"
                        v-model="createForm.description"
                        type="text"
                        class="h-9 rounded-md border bg-background px-3 text-sm"
                    />
                </div>
                <div class="md:col-span-2">
                    <Button type="submit" :disabled="createForm.processing">
                        Tambah Jenis Surat
                    </Button>
                </div>
            </form>
        </section>

        <section
            v-if="props.can.update_settings"
            class="flex flex-col gap-4 rounded-lg border bg-card p-4 shadow-xs"
        >
            <div>
                <h2 class="text-base font-semibold">
                    Pengaturan Nomor Surat, Kop RT & Pengambilan
                </h2>
                <p class="text-xs text-muted-foreground">
                    Contoh nomor surat saat ini:
                    <span class="font-mono font-semibold">{{
                        props.letter_number_preview
                    }}</span>
                </p>
            </div>

            <form
                class="grid grid-cols-1 gap-3 md:grid-cols-2"
                @submit.prevent="submitSettings"
            >
                <div class="flex flex-col gap-1 md:col-span-2">
                    <label class="text-sm font-medium" for="letter-format"
                        >Format Nomor Surat</label
                    >
                    <input
                        id="letter-format"
                        v-model="settingsForm.letter_number_format"
                        type="text"
                        class="h-9 rounded-md border bg-background px-3 font-mono text-sm"
                    />
                    <div class="flex flex-wrap gap-1.5 pt-1">
                        <button
                            v-for="item in props.letter_number_tokens"
                            :key="item.token"
                            type="button"
                            class="rounded border px-2 py-0.5 font-mono text-xs hover:bg-accent"
                            :title="item.description"
                            @click="appendToken(item.token)"
                        >
                            {{ item.token }}
                        </button>
                    </div>
                    <p
                        v-if="settingsForm.errors.letter_number_format"
                        class="text-xs text-destructive"
                    >
                        {{ settingsForm.errors.letter_number_format }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium" for="rt-name"
                        >Nama RT</label
                    >
                    <input
                        id="rt-name"
                        v-model="settingsForm.rt_name"
                        type="text"
                        class="h-9 rounded-md border bg-background px-3 text-sm"
                    />
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium" for="rw-name"
                        >Nama RW</label
                    >
                    <input
                        id="rw-name"
                        v-model="settingsForm.rw_name"
                        type="text"
                        class="h-9 rounded-md border bg-background px-3 text-sm"
                    />
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium" for="kelurahan-name"
                        >Desa / Kelurahan</label
                    >
                    <input
                        id="kelurahan-name"
                        v-model="settingsForm.kelurahan_name"
                        type="text"
                        class="h-9 rounded-md border bg-background px-3 text-sm"
                    />
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium" for="kecamatan-name"
                        >Kecamatan</label
                    >
                    <input
                        id="kecamatan-name"
                        v-model="settingsForm.kecamatan_name"
                        type="text"
                        class="h-9 rounded-md border bg-background px-3 text-sm"
                    />
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium" for="kabupaten-name"
                        >Kabupaten / Kota</label
                    >
                    <input
                        id="kabupaten-name"
                        v-model="settingsForm.kabupaten_name"
                        type="text"
                        class="h-9 rounded-md border bg-background px-3 text-sm"
                    />
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium" for="letterhead-address"
                        >Alamat Kop Surat</label
                    >
                    <input
                        id="letterhead-address"
                        v-model="settingsForm.letterhead_address"
                        type="text"
                        class="h-9 rounded-md border bg-background px-3 text-sm"
                    />
                </div>
                <div class="flex flex-col gap-1 md:col-span-2">
                    <label class="text-sm font-medium" for="pickup-instructions"
                        >Instruksi Pengambilan Surat</label
                    >
                    <textarea
                        id="pickup-instructions"
                        v-model="settingsForm.pickup_instructions"
                        rows="3"
                        class="rounded-md border bg-background p-3 text-sm"
                    />
                    <p
                        v-if="settingsForm.errors.pickup_instructions"
                        class="text-xs text-destructive"
                    >
                        {{ settingsForm.errors.pickup_instructions }}
                    </p>
                </div>
                <div class="md:col-span-2">
                    <Button type="submit" :disabled="settingsForm.processing">
                        Simpan Pengaturan
                    </Button>
                </div>
            </form>
        </section>
    </div>
</template>
