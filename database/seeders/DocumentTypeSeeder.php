<?php

namespace Database\Seeders;

use App\Domain\Dokumen\Enums\AttachmentPolicy;
use App\Domain\Dokumen\Enums\DocumentFieldInputType;
use App\Domain\Dokumen\Models\DocumentTemplate;
use App\Domain\Dokumen\Models\DocumentType;
use App\Domain\Dokumen\Models\DocumentTypeField;
use App\Domain\Shared\Html\HtmlSanitizer;
use App\Domain\Shared\Models\AppSetting;
use App\Domain\Shared\Settings\AppSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/**
 * Seeder awal 5 jenis surat (FR-DOK-01) dengan isi placeholder sementara
 * (redaksi resmi menunggu konfirmasi Ketua RT sesuai PRD §8 #4)
 * dan pengaturan awal `app_settings`.
 */
class DocumentTypeSeeder extends Seeder
{
    public function run(): void
    {
        $sanitizer = app(HtmlSanitizer::class);

        DB::transaction(function () use ($sanitizer): void {
            foreach (AppSettings::DOCUMENT_DEFAULTS as $key => $defaultValue) {
                AppSetting::query()->firstOrCreate(
                    ['key' => $key],
                    ['value' => $defaultValue],
                );
            }

            foreach ($this->initialDefinitions() as $definition) {
                $documentType = DocumentType::query()->firstOrCreate(
                    ['code' => $definition['code']],
                    [
                        'name' => $definition['name'],
                        'description' => $definition['description'],
                        'attachment_policy' => $definition['attachment_policy'],
                        'is_active' => true,
                    ],
                );

                if ($documentType->fields()->count() === 0) {
                    foreach ($definition['fields'] as $index => $field) {
                        DocumentTypeField::query()->create([
                            'document_type_id' => $documentType->id,
                            'key' => $field['key'],
                            'label' => $field['label'],
                            'input_type' => $field['input_type'],
                            'options' => $field['options'] ?? null,
                            'is_required' => $field['is_required'],
                            'max_length' => $field['max_length'] ?? null,
                            'sort_order' => $index + 1,
                        ]);
                    }
                }

                if ($documentType->current_template_id === null) {
                    $fieldSnapshot = $documentType->fields()
                        ->get()
                        ->map(static fn (DocumentTypeField $field): array => $field->toSnapshotArray())
                        ->values()
                        ->all();

                    $template = DocumentTemplate::query()->create([
                        'document_type_id' => $documentType->id,
                        'version' => 1,
                        'body_html' => $sanitizer->sanitize($definition['body_html']),
                        'field_snapshot' => $fieldSnapshot,
                        'created_by' => null,
                        'created_at' => Date::now(),
                    ]);

                    $documentType->update([
                        'current_template_id' => $template->id,
                    ]);
                }
            }
        });
    }

    /**
     * @return list<array{
     *   code: string,
     *   name: string,
     *   description: string,
     *   attachment_policy: AttachmentPolicy,
     *   fields: list<array{
     *     key: string,
     *     label: string,
     *     input_type: DocumentFieldInputType,
     *     options?: list<string>|null,
     *     is_required: bool,
     *     max_length?: int|null
     *   }>,
     *   body_html: string
     * }>
     */
    private function initialDefinitions(): array
    {
        return [
            [
                'code' => 'PENGANTAR',
                'name' => 'Surat Pengantar',
                'description' => 'Surat pengantar umum RT 66 untuk keperluan administrasi warga.',
                'attachment_policy' => AttachmentPolicy::Optional,
                'fields' => [
                    [
                        'key' => 'tujuan_instansi',
                        'label' => 'Instansi / Pihak Tujuan',
                        'input_type' => DocumentFieldInputType::Text,
                        'is_required' => false,
                        'max_length' => 150,
                    ],
                ],
                'body_html' => '<h3 style="text-align:center;"><strong>SURAT PENGANTAR</strong></h3>'
                    .'<p>Nomor: {{nomor_surat}}</p>'
                    .'<p>Yang bertanda tangan di bawah ini, Ketua RT 66 Sangatta Utara, menerangkan bahwa warga berikut:</p>'
                    .'<table>'
                    .'<tr><td>Nama</td><td>: {{nama}}</td></tr>'
                    .'<tr><td>NIK</td><td>: {{nik}}</td></tr>'
                    .'<tr><td>Tempat/Tanggal Lahir</td><td>: {{ttl}}</td></tr>'
                    .'<tr><td>Jenis Kelamin</td><td>: {{jenis_kelamin}}</td></tr>'
                    .'<tr><td>Agama</td><td>: {{agama}}</td></tr>'
                    .'<tr><td>Pekerjaan</td><td>: {{pekerjaan}}</td></tr>'
                    .'<tr><td>Alamat</td><td>: {{alamat}}</td></tr>'
                    .'</table>'
                    .'<p>Adalah benar warga kami dan surat pengantar ini diberikan untuk keperluan: <strong>{{keperluan}}</strong> (Tujuan: {{field.tujuan_instansi}}).</p>'
                    .'<p><em>[Redaksi sementara — dapat disesuaikan pengurus melalui editor templat.]</em></p>',
            ],
            [
                'code' => 'DOM',
                'name' => 'Surat Keterangan Domisili',
                'description' => 'Keterangan tempat tinggal/domisili warga di wilayah RT 66.',
                'attachment_policy' => AttachmentPolicy::Optional,
                'fields' => [
                    [
                        'key' => 'lama_tinggal',
                        'label' => 'Lama Tinggal',
                        'input_type' => DocumentFieldInputType::Text,
                        'is_required' => true,
                        'max_length' => 100,
                    ],
                ],
                'body_html' => '<h3 style="text-align:center;"><strong>SURAT KETERANGAN DOMISILI</strong></h3>'
                    .'<p>Nomor: {{nomor_surat}}</p>'
                    .'<p>Yang bertanda tangan di bawah ini menerangkan bahwa:</p>'
                    .'<table>'
                    .'<tr><td>Nama</td><td>: {{nama}}</td></tr>'
                    .'<tr><td>NIK</td><td>: {{nik}}</td></tr>'
                    .'<tr><td>No. KK</td><td>: {{no_kk}}</td></tr>'
                    .'<tr><td>Tempat/Tanggal Lahir</td><td>: {{ttl}}</td></tr>'
                    .'<tr><td>Alamat Domisili</td><td>: {{alamat}}</td></tr>'
                    .'<tr><td>Lama Tinggal</td><td>: {{field.lama_tinggal}}</td></tr>'
                    .'</table>'
                    .'<p>Benar berdomisili di alamat tersebut untuk keperluan: <strong>{{keperluan}}</strong>.</p>'
                    .'<p><em>[Redaksi sementara — dapat disesuaikan pengurus melalui editor templat.]</em></p>',
            ],
            [
                'code' => 'SKU',
                'name' => 'Surat Keterangan Usaha',
                'description' => 'Keterangan kepemilikan/kegiatan usaha warga di lingkungan RT 66.',
                'attachment_policy' => AttachmentPolicy::Optional,
                'fields' => [
                    [
                        'key' => 'nama_usaha',
                        'label' => 'Nama Usaha',
                        'input_type' => DocumentFieldInputType::Text,
                        'is_required' => true,
                        'max_length' => 150,
                    ],
                    [
                        'key' => 'jenis_usaha',
                        'label' => 'Jenis / Bidang Usaha',
                        'input_type' => DocumentFieldInputType::Text,
                        'is_required' => true,
                        'max_length' => 100,
                    ],
                    [
                        'key' => 'alamat_usaha',
                        'label' => 'Alamat Usaha',
                        'input_type' => DocumentFieldInputType::Textarea,
                        'is_required' => true,
                        'max_length' => 255,
                    ],
                ],
                'body_html' => '<h3 style="text-align:center;"><strong>SURAT KETERANGAN USAHA</strong></h3>'
                    .'<p>Nomor: {{nomor_surat}}</p>'
                    .'<p>Yang bertanda tangan di bawah ini menerangkan bahwa:</p>'
                    .'<table>'
                    .'<tr><td>Nama</td><td>: {{nama}}</td></tr>'
                    .'<tr><td>NIK</td><td>: {{nik}}</td></tr>'
                    .'<tr><td>Alamat</td><td>: {{alamat}}</td></tr>'
                    .'<tr><td>Nama Usaha</td><td>: {{field.nama_usaha}}</td></tr>'
                    .'<tr><td>Jenis Usaha</td><td>: {{field.jenis_usaha}}</td></tr>'
                    .'<tr><td>Alamat Usaha</td><td>: {{field.alamat_usaha}}</td></tr>'
                    .'</table>'
                    .'<p>Adalah benar memiliki usaha tersebut. Surat ini diterbitkan untuk keperluan: <strong>{{keperluan}}</strong>.</p>'
                    .'<p><em>[Redaksi sementara — dapat disesuaikan pengurus melalui editor templat.]</em></p>',
            ],
            [
                'code' => 'NIKAH',
                'name' => 'Surat Pengantar Nikah',
                'description' => 'Surat pengantar RT untuk pengurusan administrasi pernikahan.',
                'attachment_policy' => AttachmentPolicy::Required,
                'fields' => [
                    [
                        'key' => 'nama_calon_pasangan',
                        'label' => 'Nama Calon Pasangan',
                        'input_type' => DocumentFieldInputType::Text,
                        'is_required' => true,
                        'max_length' => 150,
                    ],
                    [
                        'key' => 'tanggal_rencana_nikah',
                        'label' => 'Tanggal Rencana Nikah',
                        'input_type' => DocumentFieldInputType::Date,
                        'is_required' => false,
                    ],
                ],
                'body_html' => '<h3 style="text-align:center;"><strong>SURAT PENGANTAR NIKAH</strong></h3>'
                    .'<p>Nomor: {{nomor_surat}}</p>'
                    .'<p>Yang bertanda tangan di bawah ini memberikan pengantar pengurusan nikah kepada:</p>'
                    .'<table>'
                    .'<tr><td>Nama</td><td>: {{nama}}</td></tr>'
                    .'<tr><td>NIK</td><td>: {{nik}}</td></tr>'
                    .'<tr><td>Tempat/Tanggal Lahir</td><td>: {{ttl}}</td></tr>'
                    .'<tr><td>Status Perkawinan</td><td>: {{status_perkawinan}}</td></tr>'
                    .'<tr><td>Agama</td><td>: {{agama}}</td></tr>'
                    .'<tr><td>Alamat</td><td>: {{alamat}}</td></tr>'
                    .'<tr><td>Calon Pasangan</td><td>: {{field.nama_calon_pasangan}}</td></tr>'
                    .'<tr><td>Rencana Tanggal Nikah</td><td>: {{field.tanggal_rencana_nikah}}</td></tr>'
                    .'</table>'
                    .'<p>Keperluan: <strong>{{keperluan}}</strong>.</p>'
                    .'<p><em>[Redaksi sementara — dapat disesuaikan pengurus melalui editor templat.]</em></p>',
            ],
            [
                'code' => 'KEMATIAN',
                'name' => 'Surat Keterangan Kematian',
                'description' => 'Surat keterangan kematian warga RT 66 untuk administrasi kependudukan.',
                'attachment_policy' => AttachmentPolicy::Required,
                'fields' => [
                    [
                        'key' => 'tanggal_meninggal',
                        'label' => 'Tanggal Meninggal',
                        'input_type' => DocumentFieldInputType::Date,
                        'is_required' => true,
                    ],
                    [
                        'key' => 'tempat_meninggal',
                        'label' => 'Tempat Meninggal',
                        'input_type' => DocumentFieldInputType::Text,
                        'is_required' => true,
                        'max_length' => 150,
                    ],
                    [
                        'key' => 'penyebab_kematian',
                        'label' => 'Penyebab Kematian',
                        'input_type' => DocumentFieldInputType::Text,
                        'is_required' => false,
                        'max_length' => 150,
                    ],
                ],
                'body_html' => '<h3 style="text-align:center;"><strong>SURAT KETERANGAN KEMATIAN</strong></h3>'
                    .'<p>Nomor: {{nomor_surat}}</p>'
                    .'<p>Yang bertanda tangan di bawah ini menerangkan bahwa warga berikut telah meninggal dunia:</p>'
                    .'<table>'
                    .'<tr><td>Nama</td><td>: {{nama}}</td></tr>'
                    .'<tr><td>NIK</td><td>: {{nik}}</td></tr>'
                    .'<tr><td>Tempat/Tanggal Lahir</td><td>: {{ttl}}</td></tr>'
                    .'<tr><td>Alamat</td><td>: {{alamat}}</td></tr>'
                    .'<tr><td>Tanggal Meninggal</td><td>: {{field.tanggal_meninggal}}</td></tr>'
                    .'<tr><td>Tempat Meninggal</td><td>: {{field.tempat_meninggal}}</td></tr>'
                    .'<tr><td>Penyebab</td><td>: {{field.penyebab_kematian}}</td></tr>'
                    .'</table>'
                    .'<p>Surat ini diterbitkan pada {{tanggal_surat}} untuk keperluan: <strong>{{keperluan}}</strong>.</p>'
                    .'<p><em>[Redaksi sementara — dapat disesuaikan pengurus melalui editor templat.]</em></p>',
            ],
        ];
    }
}
