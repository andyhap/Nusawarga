<?php

namespace App\Domain\Keuangan\Actions;

use App\Domain\Keuangan\Enums\CashDirection;
use App\Domain\Keuangan\Enums\CashEntrySource;
use App\Domain\Keuangan\Models\CashCategory;
use App\Domain\Keuangan\Models\CashEntry;
use App\Domain\Keuangan\Models\DuesType;
use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\Shared\Files\InvalidPrivateFileException;
use App\Domain\Shared\Files\PrivateFileStore;
use App\Domain\Shared\Files\PrivateFileUploadOptions;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RecordCashEntry
{
    public const int MAX_RECEIPT_BYTES = 2 * 1024 * 1024;

    /** @var list<string> */
    public const array ALLOWED_RECEIPT_MIMES = [
        'image/jpeg',
        'image/png',
        'application/pdf',
    ];

    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly PrivateFileStore $fileStore,
    ) {}

    /**
     * @param  array{
     *   entry_date: string,
     *   direction?: string|null,
     *   amount?: int|null,
     *   dues_type_id?: int|null,
     *   category_id?: int|null,
     *   description: string,
     *   reverses_entry_id?: int|null
     * }  $data
     */
    public function execute(array $data, User $actor, ?UploadedFile $receipt = null): CashEntry
    {
        $storedReceiptPath = null;

        if ($receipt !== null) {
            try {
                $stored = $this->fileStore->store($receipt, new PrivateFileUploadOptions(
                    module: 'nota',
                    maxBytes: self::MAX_RECEIPT_BYTES,
                    allowedMimes: self::ALLOWED_RECEIPT_MIMES,
                    encrypt: true,
                ));
                $storedReceiptPath = $stored->path;
            } catch (InvalidPrivateFileException $exception) {
                throw ValidationException::withMessages([
                    'receipt' => $exception->getMessage(),
                ]);
            }
        }

        try {
            return DB::transaction(function () use ($data, $actor, $storedReceiptPath): CashEntry {
                $entryDate = CarbonImmutable::createFromFormat('!Y-m-d', $data['entry_date']);
                $description = trim($data['description']);

                if (isset($data['reverses_entry_id'])) {
                    return $this->recordReversal(
                        targetEntryId: (int) $data['reverses_entry_id'],
                        entryDate: $entryDate,
                        description: $description,
                        receiptPath: $storedReceiptPath,
                        actor: $actor,
                    );
                }

                $direction = CashDirection::from((string) ($data['direction'] ?? ''));
                $amount = (int) ($data['amount'] ?? 0);

                if ($amount <= 0) {
                    throw ValidationException::withMessages([
                        'amount' => 'Nominal transaksi harus lebih dari Rp 0.',
                    ]);
                }

                $categoryId = $data['category_id'] ?? null;

                if ($categoryId === null) {
                    throw ValidationException::withMessages([
                        'category_public_id' => 'Kategori wajib dipilih untuk entri kas manual.',
                    ]);
                }

                /** @var CashCategory|null $category */
                $category = CashCategory::query()->find($categoryId);

                if ($category === null || ! $category->is_active) {
                    throw ValidationException::withMessages([
                        'category_public_id' => 'Kategori kas tidak ditemukan atau tidak aktif.',
                    ]);
                }

                if ($category->direction !== $direction) {
                    throw ValidationException::withMessages([
                        'category_public_id' => 'Kategori tidak sesuai dengan arah transaksi (masuk/keluar).',
                    ]);
                }

                $duesTypeId = $data['dues_type_id'] ?? null;

                if ($duesTypeId !== null && ! DuesType::query()->whereKey($duesTypeId)->exists()) {
                    throw ValidationException::withMessages([
                        'dues_type_public_id' => 'Pos kas tidak ditemukan.',
                    ]);
                }

                $entry = $this->createEntryOrTranslateLock([
                    'entry_date' => $entryDate->toDateString(),
                    'direction' => $direction->value,
                    'amount' => $amount,
                    'dues_type_id' => $duesTypeId,
                    'category_id' => $category->id,
                    'description' => $description,
                    'receipt_path' => $storedReceiptPath,
                    'source' => CashEntrySource::Manual->value,
                    'recorded_by' => $actor->id,
                ]);

                $this->auditLogger->log(
                    action: 'cash_entry.recorded',
                    subject: $entry,
                    before: null,
                    after: [
                        'public_id' => $entry->public_id,
                        'entry_date' => $entry->entry_date->toDateString(),
                        'direction' => $entry->direction->value,
                        'amount' => $entry->amount,
                        'dues_type_id' => $entry->dues_type_id,
                        'category_id' => $entry->category_id,
                        'description' => $entry->description,
                        'has_receipt' => $entry->receipt_path !== null,
                        'source' => $entry->source->value,
                    ],
                    actor: $actor,
                );

                return $entry;
            });
        } catch (\Throwable $exception) {
            if ($storedReceiptPath !== null) {
                $this->fileStore->delete($storedReceiptPath);
            }

            throw $exception;
        }
    }

    private function recordReversal(
        int $targetEntryId,
        CarbonImmutable $entryDate,
        string $description,
        ?string $receiptPath,
        User $actor,
    ): CashEntry {
        // Tanpa FOR UPDATE: role aplikasi tidak punya hak UPDATE pada cash_entries (append-only),
        // sedangkan PostgreSQL mensyaratkan hak itu untuk mengunci baris. Pembalik ganda yang
        // berbalapan ditahan oleh indeks unik reverses_entry_id.
        /** @var CashEntry $target */
        $target = CashEntry::query()
            ->whereKey($targetEntryId)
            ->firstOrFail();

        if ($target->source !== CashEntrySource::Manual) {
            throw ValidationException::withMessages([
                'reverses_entry_public_id' => 'Hanya entri kas manual yang dapat dibalik lewat buku kas. Untuk iuran, gunakan pembatalan pembayaran iuran.',
            ]);
        }

        $alreadyReversed = CashEntry::query()
            ->where('reverses_entry_id', $target->id)
            ->exists();

        if ($alreadyReversed) {
            throw ValidationException::withMessages([
                'reverses_entry_public_id' => 'Entri kas ini sudah memiliki entri pembalik.',
            ]);
        }

        $oppositeDirection = $target->direction === CashDirection::Masuk
            ? CashDirection::Keluar
            : CashDirection::Masuk;

        $entry = $this->createEntryOrTranslateLock([
            'entry_date' => $entryDate->toDateString(),
            'direction' => $oppositeDirection->value,
            'amount' => $target->amount,
            'dues_type_id' => $target->dues_type_id,
            'category_id' => $target->category_id,
            'description' => $description !== '' ? $description : "Pembalik entri {$target->public_id}",
            'receipt_path' => $receiptPath,
            'source' => CashEntrySource::Pembalik->value,
            'reverses_entry_id' => $target->id,
            'recorded_by' => $actor->id,
        ]);

        $this->auditLogger->log(
            action: 'cash_entry.reversed',
            subject: $entry,
            before: null,
            after: [
                'public_id' => $entry->public_id,
                'reverses_entry_public_id' => $target->public_id,
                'entry_date' => $entry->entry_date->toDateString(),
                'direction' => $entry->direction->value,
                'amount' => $entry->amount,
                'dues_type_id' => $entry->dues_type_id,
                'description' => $entry->description,
            ],
            actor: $actor,
        );

        return $entry;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createEntryOrTranslateLock(array $attributes): CashEntry
    {
        try {
            return CashEntry::query()->create($attributes);
        } catch (QueryException $exception) {
            if (
                (string) $exception->getCode() === 'P0001'
                && str_contains($exception->getMessage(), 'Bulan kas sudah terkunci')
            ) {
                throw ValidationException::withMessages([
                    'entry_date' => 'Bulan pada tanggal transaksi sudah terkunci oleh laporan kas. Catat transaksi atau koreksi di bulan berjalan.',
                ]);
            }

            if (
                (string) $exception->getCode() === '23505'
                && str_contains($exception->getMessage(), 'reverses_entry_id')
            ) {
                throw ValidationException::withMessages([
                    'reverses_entry_public_id' => 'Entri kas ini sudah memiliki entri pembalik.',
                ]);
            }

            throw $exception;
        }
    }
}
