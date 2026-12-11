<?php

namespace App\Domain\Dokumen\Services;

use App\Domain\Dokumen\Models\DocumentType;
use App\Domain\Shared\Settings\AppSettings;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Menghasilkan nomor surat berurutan per tahun menggunakan kunci baris
 * `SELECT … FOR UPDATE` pada tabel `letter_number_counters`.
 *
 * Wajib dipanggil di dalam transaksi database persetujuan Ketua RT.
 */
final class LetterNumberGenerator
{
    public function __construct(
        private readonly LetterNumberFormatter $formatter,
        private readonly AppSettings $settings,
    ) {}

    public function generate(DocumentType $documentType, ?CarbonInterface $date = null): GeneratedLetterNumber
    {
        $now = $date ?? Date::now('Asia/Makassar');
        $year = (int) $now->format('Y');

        DB::table('letter_number_counters')->insertOrIgnore([
            'year' => $year,
            'last_sequence' => 0,
            'updated_at' => $now,
        ]);

        /** @var object{year: int|string, last_sequence: int|string}|null $counter */
        $counter = DB::table('letter_number_counters')
            ->where('year', $year)
            ->lockForUpdate()
            ->first();

        if ($counter === null) {
            throw new RuntimeException("Gagal mengunci penghitung nomor surat untuk tahun {$year}.");
        }

        $nextSequence = (int) $counter->last_sequence + 1;

        DB::table('letter_number_counters')
            ->where('year', $year)
            ->update([
                'last_sequence' => $nextSequence,
                'updated_at' => $now,
            ]);

        $formatted = $this->formatter->format(
            $this->settings->letterNumberFormat(),
            $nextSequence,
            $documentType->code,
            $now,
        );

        return new GeneratedLetterNumber(
            year: $year,
            sequence: $nextSequence,
            formatted: $formatted,
        );
    }
}
