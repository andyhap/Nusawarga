<?php

namespace App\Domain\Warga\Services;

use DateTimeInterface;
use finfo;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\DateTimeCell;
use OpenSpout\Common\Entity\Cell\EmptyCell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Reader\CSV\Options as CsvReaderOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Throwable;

/**
 * Membaca file impor Excel (.xlsx) atau CSV secara streaming dengan OpenSpout,
 * memvalidasi format dari isi file (bukan hanya ekstensi/Content-Type),
 * dan menegakkan batas ukuran serta jumlah baris.
 */
final class ResidentImportFileReader
{
    /** @var list<string> */
    private const array XLSX_MIMES = [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/zip',
        'application/x-zip-compressed',
        'application/octet-stream',
    ];

    /** @var list<string> */
    private const array CSV_MIMES = [
        'text/csv',
        'text/plain',
        'application/csv',
        'text/x-csv',
        'application/vnd.ms-excel',
    ];

    /**
     * Deteksi format file yang aman dari ekstensi dan isi biner/teks.
     *
     * @return array{format: 'xlsx'|'csv', bytes: string, original_name: string}
     */
    public function inspectUploadedFile(UploadedFile $file): array
    {
        if (! $file->isValid()) {
            throw new InvalidArgumentException('Unggahan file tidak valid atau gagal diterima server.');
        }

        $realPath = $file->getRealPath();

        if ($realPath === false || ! is_readable($realPath)) {
            throw new InvalidArgumentException('File unggahan tidak dapat dibaca.');
        }

        $bytes = file_get_contents($realPath);

        if ($bytes === false || $bytes === '') {
            throw new InvalidArgumentException('File unggahan kosong atau tidak dapat dibaca.');
        }

        if (strlen($bytes) > ResidentImportSchema::MAX_FILE_BYTES) {
            throw new InvalidArgumentException('Ukuran file melebihi batas maksimum 5 MB.');
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower(trim((string) $finfo->buffer($bytes)));

        if ($extension === 'xlsx') {
            if (! str_starts_with($bytes, "PK\x03\x04") || ! in_array($detectedMime, self::XLSX_MIMES, true)) {
                throw new InvalidArgumentException('Isi file tidak sesuai format Excel (.xlsx).');
            }

            $format = 'xlsx';
        } elseif ($extension === 'csv') {
            if (str_contains($bytes, "\0") || ! mb_check_encoding($bytes, 'UTF-8') || ! in_array($detectedMime, self::CSV_MIMES, true)) {
                throw new InvalidArgumentException('Isi file tidak sesuai format CSV (UTF-8).');
            }

            $format = 'csv';
        } else {
            throw new InvalidArgumentException('Format file harus berupa Excel (.xlsx) atau CSV (.csv).');
        }

        $originalName = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $originalName = preg_replace('/[\x00-\x1F\x7F"\/\\\\]+/', '', $originalName) ?? 'impor.'.$format;
        $originalName = trim($originalName) !== '' ? substr(trim($originalName), 0, 255) : 'impor.'.$format;

        return [
            'format' => $format,
            'bytes' => $bytes,
            'original_name' => $originalName,
        ];
    }

    /**
     * Membaca header dan seluruh baris data secara streaming.
     *
     * @param  'xlsx'|'csv'  $format
     * @return array{
     *     headers: list<string>,
     *     rows: list<array{row_number: int, values: list<string>}>,
     *     exceeded_max_rows: bool
     * }
     */
    public function readFromBytes(string $bytes, string $format): array
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'nusawarga_imp_');

        if ($tempPath === false) {
            throw new InvalidArgumentException('Gagal menyiapkan file sementara untuk membaca impor.');
        }

        $tempFileWithExt = $tempPath.'.'.$format;
        @unlink($tempPath);

        if (file_put_contents($tempFileWithExt, $bytes) === false) {
            throw new InvalidArgumentException('Gagal menulis file sementara untuk membaca impor.');
        }

        try {
            return $this->readFromPath($tempFileWithExt, $format, $bytes);
        } finally {
            @unlink($tempFileWithExt);
        }
    }

    /**
     * @param  'xlsx'|'csv'  $format
     * @return array{
     *     headers: list<string>,
     *     rows: list<array{row_number: int, values: list<string>}>,
     *     exceeded_max_rows: bool
     * }
     */
    private function readFromPath(string $path, string $format, string $rawBytes): array
    {
        $headers = [];
        $rows = [];
        $exceededMaxRows = false;

        if ($format === 'csv') {
            $options = new CsvReaderOptions(
                FIELD_DELIMITER: $this->detectCsvDelimiter($rawBytes),
            );
            $reader = new CsvReader($options);
        } else {
            $reader = new XlsxReader;
        }

        try {
            $reader->open($path);

            foreach ($reader->getSheetIterator() as $sheet) {
                $isHeaderRow = true;

                foreach ($sheet->getRowIterator() as $rowNumber => $row) {
                    $values = array_map(
                        fn (Cell $cell): string => $this->cellToString($cell),
                        array_values($row->cells),
                    );

                    if ($this->isEmptyRow($values)) {
                        continue;
                    }

                    if ($isHeaderRow) {
                        $headers = $values;
                        $isHeaderRow = false;

                        continue;
                    }

                    if (count($rows) >= ResidentImportSchema::MAX_ROWS) {
                        $exceededMaxRows = true;

                        break;
                    }

                    $rows[] = [
                        'row_number' => $rowNumber,
                        'values' => $values,
                    ];
                }

                // Hanya membaca sheet pertama
                break;
            }
        } catch (Throwable $e) {
            throw new InvalidArgumentException('File tidak dapat dibaca. Pastikan format Excel/CSV tidak rusak.', 0, $e);
        } finally {
            $reader->close();
        }

        return [
            'headers' => $headers,
            'rows' => $rows,
            'exceeded_max_rows' => $exceededMaxRows,
        ];
    }

    private function detectCsvDelimiter(string $bytes): string
    {
        $firstLine = strtok($bytes, "\r\n");

        if (! is_string($firstLine)) {
            return ',';
        }

        $semicolons = substr_count($firstLine, ';');
        $commas = substr_count($firstLine, ',');

        return $semicolons > $commas ? ';' : ',';
    }

    private function cellToString(Cell $cell): string
    {
        if ($cell instanceof EmptyCell) {
            return '';
        }

        if ($cell instanceof DateTimeCell) {
            $value = $cell->getValue();

            return $value->format('Y-m-d');
        }

        if ($cell instanceof NumericCell) {
            $value = $cell->getValue();

            if (is_int($value)) {
                return (string) $value;
            }

            if (floor($value) === $value) {
                return sprintf('%.0f', $value);
            }

            return (string) $value;
        }

        $value = $cell->getValue();

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_scalar($value)) {
            return trim((string) $value);
        }

        return '';
    }

    /**
     * @param  list<string>  $values
     */
    private function isEmptyRow(array $values): bool
    {
        foreach ($values as $value) {
            if (trim($value) !== '') {
                return false;
            }
        }

        return true;
    }
}
