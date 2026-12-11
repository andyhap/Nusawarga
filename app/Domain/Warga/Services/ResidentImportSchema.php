<?php

namespace App\Domain\Warga\Services;

final class ResidentImportSchema
{
    public const int MAX_FILE_BYTES = 5 * 1024 * 1024;

    public const int MAX_ROWS = 5000;

    public const int TOKEN_TTL_MINUTES = 30;

    public const string DEFAULT_RT = '066';

    public const string DEFAULT_RW = '001';

    public const string DEFAULT_VILLAGE = 'Sangatta Utara';

    public const string DEFAULT_DISTRICT = 'Sangatta Utara';

    public const string DEFAULT_REGENCY = 'Kutai Timur';

    public const string DEFAULT_PROVINCE = 'Kalimantan Timur';

    public const string DEFAULT_POSTAL_CODE = '75611';

    /**
     * Urutan kolom baku pada templat impor Excel/CSV.
     *
     * @return list<string>
     */
    public static function columns(): array
    {
        return [
            'no_kk',
            'alamat',
            'status_domisili',
            'nomor_wa',
            'nik',
            'nama_lengkap',
            'hubungan_keluarga',
            'tempat_lahir',
            'tanggal_lahir',
            'jenis_kelamin',
            'agama',
            'status_perkawinan',
            'pendidikan',
            'pekerjaan',
            'kewarganegaraan',
            'golongan_darah',
            'nama_ayah',
            'nama_ibu',
            'username',
        ];
    }

    /**
     * Kolom yang wajib ada pada baris header.
     *
     * @return list<string>
     */
    public static function requiredHeaderColumns(): array
    {
        return [
            'no_kk',
            'alamat',
            'status_domisili',
            'nik',
            'nama_lengkap',
            'hubungan_keluarga',
            'tempat_lahir',
            'tanggal_lahir',
            'jenis_kelamin',
            'agama',
            'status_perkawinan',
            'pendidikan',
            'pekerjaan',
            'kewarganegaraan',
            'golongan_darah',
            'nama_ayah',
            'nama_ibu',
        ];
    }

    /**
     * Peta alias header (sudah dinormalisasi ke huruf kecil & underscore) ke key baku.
     *
     * @return array<string, string>
     */
    public static function headerAliases(): array
    {
        return [
            'no_kk' => 'no_kk',
            'nomor_kk' => 'no_kk',
            'kk' => 'no_kk',
            'alamat' => 'alamat',
            'status_domisili' => 'status_domisili',
            'domisili' => 'status_domisili',
            'nomor_wa' => 'nomor_wa',
            'no_wa' => 'nomor_wa',
            'whatsapp' => 'nomor_wa',
            'wa' => 'nomor_wa',
            'nik' => 'nik',
            'nama_lengkap' => 'nama_lengkap',
            'nama' => 'nama_lengkap',
            'hubungan_keluarga' => 'hubungan_keluarga',
            'hubungan' => 'hubungan_keluarga',
            'tempat_lahir' => 'tempat_lahir',
            'tanggal_lahir' => 'tanggal_lahir',
            'tgl_lahir' => 'tanggal_lahir',
            'jenis_kelamin' => 'jenis_kelamin',
            'jk' => 'jenis_kelamin',
            'agama' => 'agama',
            'status_perkawinan' => 'status_perkawinan',
            'status_kawin' => 'status_perkawinan',
            'pendidikan' => 'pendidikan',
            'pekerjaan' => 'pekerjaan',
            'kewarganegaraan' => 'kewarganegaraan',
            'golongan_darah' => 'golongan_darah',
            'gol_darah' => 'golongan_darah',
            'nama_ayah' => 'nama_ayah',
            'ayah' => 'nama_ayah',
            'nama_ibu' => 'nama_ibu',
            'ibu' => 'nama_ibu',
            'username' => 'username',
        ];
    }

    public static function normalizeHeader(string $raw): string
    {
        // Buang UTF-8 BOM bila ada
        $cleaned = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        $cleaned = strtolower(trim($cleaned));
        $cleaned = preg_replace('/[^a-z0-9]+/', '_', $cleaned) ?? '';

        return trim($cleaned, '_');
    }
}
