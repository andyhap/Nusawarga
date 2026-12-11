<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { preview as previewDocument } from '@/routes/dokumen';
import {
    approve as approveDocument,
    forwardedRw as forwardDocumentToRw,
    index as indexPengurusDocuments,
    pickedUp as markPickedUpDocument,
    print as printDocument,
    ready as markReadyDocument,
    reject as rejectDocument,
    revision as requestRevisionDocument,
    verify as verifyDocument,
} from '@/routes/pengurus/dokumen';
import type { PengurusDokumenShowProps } from '@/types/pages/Dokumen';

const props = defineProps<PengurusDokumenShowProps>();

const noteForm = useForm({
    note: '',
});

function postAction(url: string): void {
    noteForm.post(url, {
        preserveScroll: true,
        onSuccess: () => noteForm.reset(),
    });
}
</script>

<template>
    <Head :title="`Pengajuan ${props.pengajuan.jenis.name}`" />

    <div class="mx-auto max-w-4xl space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">
                    {{ props.pengajuan.jenis.name }}
                </h1>
                <p class="text-sm text-slate-600">
                    Status: <strong>{{ props.pengajuan.status }}</strong>
                    <span v-if="props.pengajuan.letter_number">
                        · No. {{ props.pengajuan.letter_number }}
                    </span>
                </p>
            </div>
            <Link
                :href="indexPengurusDocuments().url"
                class="text-sm text-emerald-700 hover:underline"
            >
                Kembali ke Antrian
            </Link>
        </div>

        <section
            class="space-y-3 rounded-xl border border-slate-200 bg-white p-5"
        >
            <h2 class="text-sm font-semibold text-slate-800">
                Data Pemohon
                <span
                    v-if="props.pengajuan.pemohon.from_snapshot"
                    class="ml-2 rounded bg-emerald-50 px-2 py-0.5 text-xs text-emerald-700"
                >
                    Snapshot
                </span>
            </h2>
            <dl class="grid gap-2 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-slate-500">Nama</dt>
                    <dd class="font-medium text-slate-900">
                        {{ props.pengajuan.pemohon.nama }}
                    </dd>
                </div>
                <div>
                    <dt class="text-slate-500">NIK / No. KK</dt>
                    <dd class="font-medium text-slate-900">
                        {{ props.pengajuan.pemohon.nik.masked }} /
                        {{ props.pengajuan.pemohon.no_kk.masked }}
                    </dd>
                </div>
                <div>
                    <dt class="text-slate-500">Keperluan</dt>
                    <dd class="font-medium text-slate-900">
                        {{ props.pengajuan.purpose }}
                    </dd>
                </div>
                <div>
                    <dt class="text-slate-500">Alamat</dt>
                    <dd class="font-medium text-slate-900">
                        {{ props.pengajuan.pemohon.alamat }}
                    </dd>
                </div>
                <div v-for="field in props.pengajuan.fields" :key="field.key">
                    <dt class="text-slate-500">{{ field.label }}</dt>
                    <dd class="font-medium text-slate-900">
                        {{ field.value ?? '—' }}
                    </dd>
                </div>
            </dl>

            <div v-if="props.pengajuan.lampiran.length > 0" class="pt-2">
                <h3 class="text-xs font-semibold text-slate-500 uppercase">
                    Lampiran
                </h3>
                <ul class="mt-1 space-y-1 text-sm">
                    <li v-for="file in props.pengajuan.lampiran" :key="file.id">
                        <a
                            :href="file.url"
                            class="text-emerald-700 hover:underline"
                        >
                            {{ file.original_name }} ({{ file.size_kb }} KB)
                        </a>
                    </li>
                </ul>
            </div>
        </section>

        <section
            class="space-y-3 rounded-xl border border-slate-200 bg-white p-5"
        >
            <h2 class="text-sm font-semibold text-slate-800">
                Tindakan Pengurus
            </h2>
            <textarea
                v-model="noteForm.note"
                rows="2"
                placeholder="Catatan / alasan (wajib untuk Perlu Perbaikan dan Tolak)"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
            <p v-if="noteForm.errors.note" class="text-xs text-red-600">
                {{ noteForm.errors.note }}
            </p>
            <div class="flex flex-wrap gap-2">
                <Button
                    v-if="props.can.verify"
                    :disabled="noteForm.processing"
                    @click="
                        postAction(
                            verifyDocument(props.pengajuan.public_id).url,
                        )
                    "
                >
                    Verifikasi
                </Button>
                <Button
                    v-if="props.can.request_revision"
                    variant="outline"
                    :disabled="noteForm.processing"
                    @click="
                        postAction(
                            requestRevisionDocument(props.pengajuan.public_id)
                                .url,
                        )
                    "
                >
                    Perlu Perbaikan
                </Button>
                <Button
                    v-if="props.can.approve"
                    :disabled="noteForm.processing"
                    @click="
                        postAction(
                            approveDocument(props.pengajuan.public_id).url,
                        )
                    "
                >
                    Setujui &amp; Terbitkan Nomor
                </Button>
                <Button
                    v-if="props.can.reject"
                    variant="destructive"
                    :disabled="noteForm.processing"
                    @click="
                        postAction(
                            rejectDocument(props.pengajuan.public_id).url,
                        )
                    "
                >
                    Tolak
                </Button>
                <a
                    v-if="props.can.print"
                    :href="printDocument(props.pengajuan.public_id).url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center rounded-md bg-emerald-700 px-3 py-2 text-xs font-medium text-white hover:bg-emerald-800"
                >
                    {{
                        props.pengajuan.printed_count > 0
                            ? 'Cetak Ulang PDF Resmi'
                            : 'Cetak PDF Resmi'
                    }}
                </a>
                <a
                    v-if="props.can.preview"
                    :href="previewDocument(props.pengajuan.public_id).url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center rounded-md border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
                >
                    Pratinjau Watermark
                </a>
                <Button
                    v-if="props.can.mark_ready"
                    :disabled="noteForm.processing"
                    @click="
                        postAction(
                            markReadyDocument(props.pengajuan.public_id).url,
                        )
                    "
                >
                    Tandai Siap Diambil
                </Button>
                <Button
                    v-if="props.can.mark_picked_up"
                    :disabled="noteForm.processing"
                    @click="
                        postAction(
                            markPickedUpDocument(props.pengajuan.public_id).url,
                        )
                    "
                >
                    Tandai Diambil
                </Button>
                <Button
                    v-if="props.can.mark_forwarded_to_rw"
                    variant="outline"
                    :disabled="noteForm.processing"
                    @click="
                        postAction(
                            forwardDocumentToRw(props.pengajuan.public_id).url,
                        )
                    "
                >
                    Tandai Diteruskan ke RW/Desa
                </Button>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="mb-3 text-sm font-semibold text-slate-800">
                Riwayat Status
            </h2>
            <ol class="space-y-2 text-sm">
                <li
                    v-for="(item, idx) in props.pengajuan.timeline"
                    :key="idx"
                    class="border-l-2 border-slate-200 pl-3"
                >
                    <div class="font-medium text-slate-900">
                        {{ item.action }} · {{ item.actor_label }}
                    </div>
                    <div v-if="item.note" class="text-slate-600">
                        {{ item.note }}
                    </div>
                    <div class="text-xs text-slate-500">{{ item.at }}</div>
                </li>
            </ol>
        </section>
    </div>
</template>
