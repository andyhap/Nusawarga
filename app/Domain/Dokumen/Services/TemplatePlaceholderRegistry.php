<?php

namespace App\Domain\Dokumen\Services;

use App\Domain\Dokumen\Models\DocumentTypeField;

/**
 * Daftar resmi placeholder templat surat (docs/system-design/integrations.md §3).
 */
final class TemplatePlaceholderRegistry
{
    /**
     * @var list<array{group: 'pemohon'|'kk'|'pengajuan'|'meta', key: string, label: string}>
     */
    private const BUILT_IN = [
        ['group' => 'pemohon', 'key' => 'nama', 'label' => 'Nama lengkap pemohon'],
        ['group' => 'pemohon', 'key' => 'nik', 'label' => 'NIK pemohon'],
        ['group' => 'pemohon', 'key' => 'ttl', 'label' => 'Tempat, tanggal lahir'],
        ['group' => 'pemohon', 'key' => 'jenis_kelamin', 'label' => 'Jenis kelamin'],
        ['group' => 'pemohon', 'key' => 'agama', 'label' => 'Agama'],
        ['group' => 'pemohon', 'key' => 'status_perkawinan', 'label' => 'Status perkawinan'],
        ['group' => 'pemohon', 'key' => 'pekerjaan', 'label' => 'Pekerjaan'],
        ['group' => 'pemohon', 'key' => 'kewarganegaraan', 'label' => 'Kewarganegaraan'],
        ['group' => 'kk', 'key' => 'alamat', 'label' => 'Alamat lengkap KK'],
        ['group' => 'kk', 'key' => 'no_kk', 'label' => 'Nomor KK'],
        ['group' => 'pengajuan', 'key' => 'keperluan', 'label' => 'Keperluan surat'],
        ['group' => 'meta', 'key' => 'nomor_surat', 'label' => 'Nomor surat'],
        ['group' => 'meta', 'key' => 'tanggal_surat', 'label' => 'Tanggal surat'],
        ['group' => 'meta', 'key' => 'nama_ketua', 'label' => 'Nama Ketua RT'],
    ];

    /**
     * @param  iterable<int, DocumentTypeField>  $fields
     * @return list<array{group: 'pemohon'|'kk'|'pengajuan'|'meta', key: string, token: string, label: string}>
     */
    public function catalogForFields(iterable $fields): array
    {
        $items = [];

        foreach (self::BUILT_IN as $entry) {
            $items[] = [
                'group' => $entry['group'],
                'key' => $entry['key'],
                'token' => '{{'.$entry['key'].'}}',
                'label' => $entry['label'],
            ];
        }

        foreach ($fields as $field) {
            $key = 'field.'.$field->key;
            $items[] = [
                'group' => 'pengajuan',
                'key' => $key,
                'token' => '{{'.$key.'}}',
                'label' => 'Field: '.$field->label,
            ];
        }

        return $items;
    }

    /**
     * @param  list<string>  $fieldKeys
     * @return list<string>
     */
    public function allowedKeys(array $fieldKeys): array
    {
        $keys = array_map(
            static fn (array $entry): string => $entry['key'],
            self::BUILT_IN,
        );

        foreach ($fieldKeys as $fieldKey) {
            $keys[] = 'field.'.$fieldKey;
        }

        return $keys;
    }

    /**
     * Ekstrak semua nama placeholder di dalam `{{...}}`.
     *
     * @return list<string>
     */
    public function extractKeys(string $html): array
    {
        preg_match_all('/\{\{\s*([^{}]+?)\s*\}\}/', $html, $matches);

        if ($matches[1] === []) {
            return [];
        }

        return array_values(array_unique(array_map('trim', $matches[1])));
    }

    /**
     * Kembalikan daftar placeholder yang tidak dikenal.
     *
     * @param  list<string>  $fieldKeys
     * @return list<string>
     */
    public function findUnknownKeys(string $html, array $fieldKeys): array
    {
        $allowed = array_flip($this->allowedKeys($fieldKeys));
        $unknown = [];

        foreach ($this->extractKeys($html) as $key) {
            if (! isset($allowed[$key])) {
                $unknown[] = $key;
            }
        }

        return $unknown;
    }
}
