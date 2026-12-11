<?php

namespace App\Domain\Warga\Services;

final readonly class ResidentImportValidationResult
{
    /**
     * @param  list<string>  $fileErrors
     * @param  list<array{
     *     row_number: int,
     *     kk_masked: string|null,
     *     nik_masked: string|null,
     *     full_name: string|null,
     *     messages: list<string>
     * }>  $rowErrors
     * @param  list<ValidatedImportHousehold>  $households
     */
    public function __construct(
        public bool $valid,
        public int $totalRows,
        public int $validRows,
        public int $errorRows,
        public int $householdsCount,
        public int $residentsCount,
        public array $fileErrors,
        public array $rowErrors,
        public array $households,
    ) {}

    /**
     * Format aman untuk dikirim ke halaman Inertia (tanpa NIK/No. KK mentah).
     *
     * @return array{
     *     valid: bool,
     *     batch_public_id: string|null,
     *     original_filename: string,
     *     summary: array{
     *         total_rows: int,
     *         valid_rows: int,
     *         error_rows: int,
     *         households_count: int,
     *         residents_count: int
     *     },
     *     file_errors: list<string>,
     *     row_errors: list<array{
     *         row_number: int,
     *         kk_masked: string|null,
     *         nik_masked: string|null,
     *         full_name: string|null,
     *         messages: list<string>
     *     }>
     * }
     */
    public function toInertiaPayload(string $originalFilename, ?string $batchPublicId = null): array
    {
        return [
            'valid' => $this->valid,
            'batch_public_id' => $batchPublicId,
            'original_filename' => $originalFilename,
            'summary' => [
                'total_rows' => $this->totalRows,
                'valid_rows' => $this->validRows,
                'error_rows' => $this->errorRows,
                'households_count' => $this->householdsCount,
                'residents_count' => $this->residentsCount,
            ],
            'file_errors' => $this->fileErrors,
            'row_errors' => $this->rowErrors,
        ];
    }
}
