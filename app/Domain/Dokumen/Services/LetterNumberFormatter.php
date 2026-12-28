<?php

namespace App\Domain\Dokumen\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;
use InvalidArgumentException;

/**
 * Validasi dan pemformatan nomor surat berdasarkan token format nomor surat:
 * `{seq}`, `{seq:N}`, `{kode}`, `{bulan_romawi}`, `{tahun}`.
 */
final class LetterNumberFormatter
{
    private const ROMAN_MONTHS = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    /**
     * @return list<array{token: string, description: string, example: string}>
     */
    public function availableTokens(): array
    {
        return [
            [
                'token' => '{seq}',
                'description' => 'Nomor urut tahunan tanpa nol di depan',
                'example' => '1',
            ],
            [
                'token' => '{seq:3}',
                'description' => 'Nomor urut dengan nol di depan (N = 1 s.d. 10 digit)',
                'example' => '001',
            ],
            [
                'token' => '{kode}',
                'description' => 'Kode jenis surat (mis. DOM, SKU)',
                'example' => 'DOM',
            ],
            [
                'token' => '{bulan_romawi}',
                'description' => 'Bulan dalam angka Romawi (I s.d. XII)',
                'example' => 'XII',
            ],
            [
                'token' => '{tahun}',
                'description' => 'Tahun 4 digit',
                'example' => '2026',
            ],
        ];
    }

    /**
     * Kembalikan daftar pesan error validasi (kosong jika valid).
     *
     * @return list<string>
     */
    public function validate(string $format): array
    {
        $trimmed = trim($format);
        $errors = [];

        if ($trimmed === '') {
            return ['Format nomor surat wajib diisi.'];
        }

        if (mb_strlen($trimmed) > 60) {
            $errors[] = 'Format nomor surat maksimal 60 karakter.';
        }

        // Pastikan kurung kurawal seimbang dan tidak bersarang.
        $withoutTokens = preg_replace('/\{[^{}]+\}/', '', $trimmed) ?? $trimmed;

        if (str_contains($withoutTokens, '{') || str_contains($withoutTokens, '}')) {
            $errors[] = 'Format nomor surat mengandung tanda kurung kurawal yang tidak seimbang.';
        }

        preg_match_all('/\{([^{}]+)\}/', $trimmed, $matches);
        $tokens = $matches[1];
        $hasSequenceToken = false;
        $unknownTokens = [];

        foreach ($tokens as $token) {
            if ($token === 'seq') {
                $hasSequenceToken = true;

                continue;
            }

            if (preg_match('/^seq:(\d+)$/', $token, $seqMatch) === 1) {
                $pad = (int) $seqMatch[1];

                if ($pad < 1 || $pad > 10) {
                    $errors[] = 'Panjang digit pada {'.$token.'} harus antara 1 sampai 10.';

                    continue;
                }

                $hasSequenceToken = true;

                continue;
            }

            if (in_array($token, ['kode', 'bulan_romawi', 'tahun'], true)) {
                continue;
            }

            $unknownTokens[] = '{'.$token.'}';
        }

        if ($unknownTokens !== []) {
            $errors[] = 'Token format nomor surat tidak dikenal: '.implode(', ', array_unique($unknownTokens)).'.';
        }

        if (! $hasSequenceToken) {
            $errors[] = 'Format nomor surat harus menyertakan token {seq} atau {seq:N}.';
        }

        if ($errors === []) {
            $sample = $this->format($trimmed, 9999, 'KODECONTOH', Date::create(2026, 12, 12));

            if (mb_strlen($sample) > 60) {
                $errors[] = 'Hasil nomor surat melebihi batas 60 karakter.';
            }
        }

        return $errors;
    }

    public function format(
        string $format,
        int $sequence,
        string $documentCode,
        CarbonInterface $date,
    ): string {
        if ($sequence < 1) {
            throw new InvalidArgumentException('Nomor urut surat harus minimal 1.');
        }

        $monthRoman = $this->romanMonth((int) $date->format('n'));
        $year = $date->format('Y');
        $normalizedCode = strtoupper(trim($documentCode));

        return (string) preg_replace_callback(
            '/\{([^{}]+)\}/',
            static function (array $matches) use ($sequence, $normalizedCode, $monthRoman, $year): string {
                $token = $matches[1];

                if ($token === 'seq') {
                    return (string) $sequence;
                }

                if (preg_match('/^seq:(\d+)$/', $token, $seqMatch) === 1) {
                    $pad = max(1, min(10, (int) $seqMatch[1]));

                    return str_pad((string) $sequence, $pad, '0', STR_PAD_LEFT);
                }

                return match ($token) {
                    'kode' => $normalizedCode,
                    'bulan_romawi' => $monthRoman,
                    'tahun' => $year,
                    default => $matches[0],
                };
            },
            trim($format),
        );
    }

    public function preview(
        string $format,
        string $documentCode = 'DOM',
        ?CarbonInterface $date = null,
        int $sequence = 1,
    ): string {
        $resolvedDate = $date ?? Date::now('Asia/Makassar');

        return $this->format($format, $sequence, $documentCode, $resolvedDate);
    }

    public function romanMonth(int $month): string
    {
        return self::ROMAN_MONTHS[$month] ?? throw new InvalidArgumentException("Bulan tidak valid: {$month}");
    }
}
