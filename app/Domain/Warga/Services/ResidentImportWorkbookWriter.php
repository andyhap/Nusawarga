<?php

namespace App\Domain\Warga\Services;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use RuntimeException;

/**
 * Menghasilkan file Excel (.xlsx) untuk templat contoh impor (data palsu)
 * dan file kredensial akun KK hasil impor.
 */
final class ResidentImportWorkbookWriter
{
    public function generateTemplateBytes(): string
    {
        $rows = [
            ResidentImportSchema::columns(),
            // Data contoh palsu (bukan data warga nyata)
            [
                '6408010000000001',
                'Jl. Contoh Melati No. 10',
                'tetap',
                '081200000001',
                '6408010101850001',
                'Budi Contoh',
                'kepala_keluarga',
                'Kota Contoh',
                '1985-01-01',
                'L',
                'islam',
                'kawin',
                'SMA',
                'Karyawan Swasta',
                'WNI',
                'O',
                'Slamet Contoh',
                'Siti Contoh',
                'budi.contoh',
            ],
            [
                '6408010000000001',
                'Jl. Contoh Melati No. 10',
                'tetap',
                '081200000001',
                '6408014202870002',
                'Ani Contoh',
                'istri',
                'Samarinda',
                '1987-02-02',
                'P',
                'islam',
                'kawin',
                'D3',
                'Ibu Rumah Tangga',
                'WNI',
                'A',
                'Hendra Contoh',
                'Rina Contoh',
                'budi.contoh',
            ],
            [
                '6408010000000002',
                'Jl. Contoh Kenanga No. 25',
                'pendatang',
                '081300000002',
                '6408010303920003',
                'Dedi Contoh',
                'kepala_keluarga',
                'Balikpapan',
                '1992-03-03',
                'L',
                'kristen',
                'belum_kawin',
                'S1',
                'Wiraswasta',
                'WNI',
                'B',
                'Agus Contoh',
                'Dewi Contoh',
                '',
            ],
        ];

        return $this->writeXlsxBytes($rows);
    }

    /**
     * @param  list<array{
     *     kk_masked: string,
     *     head_name: string,
     *     address: string,
     *     username: string,
     *     temporary_password: string
     * }>  $credentials
     */
    public function generateCredentialsBytes(array $credentials): string
    {
        $rows = [
            ['no_kk_tersembunyi', 'nama_kepala_keluarga', 'alamat', 'username', 'kata_sandi_sementara'],
        ];

        foreach ($credentials as $item) {
            $rows[] = [
                $item['kk_masked'],
                $item['head_name'],
                $item['address'],
                $item['username'],
                $item['temporary_password'],
            ];
        }

        return $this->writeXlsxBytes($rows);
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function writeXlsxBytes(array $rows): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'nusawarga_xlsx_');

        if ($tempPath === false) {
            throw new RuntimeException('Gagal menyiapkan file sementara untuk membuat Excel.');
        }

        $xlsxPath = $tempPath.'.xlsx';
        @unlink($tempPath);

        $writer = new XlsxWriter;

        try {
            $writer->openToFile($xlsxPath);

            foreach ($rows as $rowValues) {
                $writer->addRow(Row::fromValues($rowValues));
            }

            $writer->close();

            $bytes = file_get_contents($xlsxPath);

            if ($bytes === false || $bytes === '') {
                throw new RuntimeException('Gagal membaca file Excel yang dihasilkan.');
            }

            return $bytes;
        } finally {
            @unlink($xlsxPath);
        }
    }
}
