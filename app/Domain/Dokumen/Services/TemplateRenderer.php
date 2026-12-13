<?php

namespace App\Domain\Dokumen\Services;

use App\Domain\Dokumen\Enums\DocumentFieldInputType;
use App\Domain\Dokumen\Models\DocumentType;
use App\Domain\Dokumen\Models\DocumentTypeField;
use Illuminate\Support\Facades\Date;

/**
 * Merender templat surat dengan mengganti placeholder `{{key}}`
 * menggunakan nilai yang di-escape (tanpa eksekusi Blade/PHP).
 */
final class TemplateRenderer
{
    public function __construct(
        private readonly LetterNumberFormatter $letterNumberFormatter,
    ) {}

    /**
     * @param  array<string, string|int|float|null>  $values
     */
    public function render(string $sanitizedHtml, array $values): string
    {
        return (string) preg_replace_callback(
            '/\{\{\s*([^{}]+?)\s*\}\}/',
            static function (array $matches) use ($values): string {
                $key = trim($matches[1]);

                if (! array_key_exists($key, $values)) {
                    return '';
                }

                $value = $values[$key];

                return e($value === null ? '' : (string) $value);
            },
            $sanitizedHtml,
        );
    }

    /**
     * Merender pratinjau templat dengan data contoh palsu untuk editor pengurus.
     *
     * @param  iterable<int, DocumentTypeField>  $fields
     * @param  array{
     *   letter_number_format: string,
     *   rt_name: string,
     *   rw_name: string,
     *   kelurahan_name: string,
     *   kecamatan_name: string,
     *   kabupaten_name: string,
     *   letterhead_address: string,
     *   pickup_instructions: string
     * }  $settings
     */
    public function renderSample(
        string $sanitizedHtml,
        DocumentType $documentType,
        iterable $fields,
        array $settings,
    ): string {
        $today = Date::now('Asia/Makassar');
        $sampleLetterNumber = $this->letterNumberFormatter->preview(
            $settings['letter_number_format'],
            $documentType->code,
            $today,
            1,
        );

        $values = [
            'nama' => 'Budi Santoso',
            'nik' => '6408010101900001',
            'ttl' => 'Kota Contoh, 01 Januari 1990',
            'jenis_kelamin' => 'Laki-laki',
            'agama' => 'Islam',
            'status_perkawinan' => 'Kawin',
            'pekerjaan' => 'Karyawan Swasta',
            'kewarganegaraan' => 'WNI',
            'alamat' => 'Jl. Contoh Sejahtera No. 10, '.$settings['rt_name'].' '.$settings['rw_name'].', '.$settings['kelurahan_name'],
            'no_kk' => '6408010101100001',
            'keperluan' => 'Administrasi '.$documentType->name,
            'nomor_surat' => $sampleLetterNumber,
            'tanggal_surat' => $today->settings(['locale' => 'id'])->translatedFormat('d F Y'),
            'nama_ketua' => 'Hendra Wijaya',
        ];

        foreach ($fields as $field) {
            $values['field.'.$field->key] = $this->sampleValueForField($field);
        }

        return $this->render($sanitizedHtml, $values);
    }

    private function sampleValueForField(DocumentTypeField $field): string
    {
        return match ($field->input_type) {
            DocumentFieldInputType::Date => '2026-12-12',
            DocumentFieldInputType::Number => '1',
            DocumentFieldInputType::Select => is_array($field->options) && isset($field->options[0])
                ? (string) $field->options[0]
                : 'Pilihan 1',
            DocumentFieldInputType::Textarea, DocumentFieldInputType::Text => 'Contoh '.$field->label,
        };
    }
}
