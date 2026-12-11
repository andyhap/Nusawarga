<?php

namespace App\Domain\Dokumen\Services;

use App\Domain\Dokumen\Models\DocumentRequest;
use App\Domain\Dokumen\Models\DocumentTemplate;
use App\Domain\Shared\Crypto\FieldEncrypter;
use App\Domain\Shared\Settings\AppSettings;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use RuntimeException;

/**
 * Merender PDF surat resmi maupun pratinjau ber-watermark memakai dompdf (A4, DejaVu Sans).
 * Seluruh data pemohon & KK dibaca dari `applicant_snapshot` yang dibekukan saat disetujui.
 */
final class DocumentPdfRenderer
{
    public function __construct(
        private readonly TemplateRenderer $templateRenderer,
        private readonly FieldEncrypter $encrypter,
        private readonly AppSettings $appSettings,
    ) {}

    public function renderPdf(
        DocumentRequest $documentRequest,
        DocumentTemplate $template,
        bool $isPreview = false,
    ): string {
        $html = $this->renderHtml($documentRequest, $template, $isPreview);

        return Pdf::loadHTML($html)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'defaultFont' => 'DejaVu Sans',
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'isHtml5ParserEnabled' => true,
            ])
            ->output();
    }

    public function renderHtml(
        DocumentRequest $documentRequest,
        DocumentTemplate $template,
        bool $isPreview = false,
    ): string {
        $snapshot = $documentRequest->applicant_snapshot;

        if (! is_array($snapshot)) {
            throw new RuntimeException('Snapshot pemohon belum tersedia untuk pengajuan surat ini.');
        }

        $documentRequest->loadMissing(['documentType', 'approver']);

        $letterhead = $this->appSettings->letterhead();
        $approvedAt = ($documentRequest->approved_at ?? Date::now('Asia/Makassar'))
            ->setTimezone('Asia/Makassar');
        $tanggalSurat = $approvedAt->settings(['locale' => 'id'])->translatedFormat('d F Y');
        $namaKetua = $documentRequest->approver?->displayName() ?? 'Ketua RT';

        $values = $this->buildPlaceholderValues(
            documentRequest: $documentRequest,
            snapshot: $snapshot,
            tanggalSurat: $tanggalSurat,
            namaKetua: $namaKetua,
        );

        $renderedBodyHtml = $this->templateRenderer->render($template->body_html, $values);

        return view('pdf.document-letter', [
            'letterhead' => $letterhead,
            'documentName' => $documentRequest->documentType->name,
            'letterNumber' => $documentRequest->letter_number ?? '-',
            'tanggalSurat' => $tanggalSurat,
            'namaKetua' => $namaKetua,
            'isSalinan' => $documentRequest->kind->value === 'salinan',
            'isPreview' => $isPreview,
            'renderedBodyHtml' => $renderedBodyHtml,
        ])->render();
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array<string, string|null>
     */
    private function buildPlaceholderValues(
        DocumentRequest $documentRequest,
        array $snapshot,
        string $tanggalSurat,
        string $namaKetua,
    ): array {
        $nikEncrypted = is_string($snapshot['nik_encrypted'] ?? null) ? $snapshot['nik_encrypted'] : '';
        $kkEncrypted = is_string($snapshot['kk_number_encrypted'] ?? null) ? $snapshot['kk_number_encrypted'] : '';

        $nik = $nikEncrypted !== '' ? $this->encrypter->decrypt($nikEncrypted) : '';
        $noKk = $kkEncrypted !== '' ? $this->encrypter->decrypt($kkEncrypted) : '';

        $birthPlace = $this->stringValue($snapshot, 'birth_place');
        $birthDateRaw = $this->stringValue($snapshot, 'birth_date');
        $birthDateFormatted = $this->formatIndonesianDate($birthDateRaw);
        $ttl = trim($birthPlace.', '.$birthDateFormatted, ', ');

        $addressParts = array_filter([
            $this->stringValue($snapshot, 'address'),
            $this->prefixed('RT ', $this->stringValue($snapshot, 'rt')),
            $this->prefixed('RW ', $this->stringValue($snapshot, 'rw')),
            $this->stringValue($snapshot, 'village'),
            $this->stringValue($snapshot, 'district'),
            $this->stringValue($snapshot, 'regency'),
        ], static fn (string $part): bool => $part !== '');

        $values = [
            'nama' => $this->stringValue($snapshot, 'full_name'),
            'nik' => $nik,
            'ttl' => $ttl,
            'jenis_kelamin' => $this->genderLabel($this->stringValue($snapshot, 'gender')),
            'agama' => $this->religionLabel($this->stringValue($snapshot, 'religion')),
            'status_perkawinan' => $this->maritalStatusLabel($this->stringValue($snapshot, 'marital_status')),
            'pekerjaan' => $this->stringValue($snapshot, 'occupation'),
            'kewarganegaraan' => $this->stringValue($snapshot, 'citizenship'),
            'alamat' => implode(', ', $addressParts),
            'no_kk' => $noKk,
            'keperluan' => $documentRequest->purpose,
            'nomor_surat' => $documentRequest->letter_number ?? '',
            'tanggal_surat' => $tanggalSurat,
            'nama_ketua' => $namaKetua,
        ];

        foreach ($documentRequest->field_values as $key => $rawValue) {
            $values['field.'.$key] = is_scalar($rawValue) ? (string) $rawValue : '';
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function stringValue(array $data, string $key): string
    {
        $val = $data[$key] ?? null;

        return is_scalar($val) ? trim((string) $val) : '';
    }

    private function prefixed(string $prefix, string $value): string
    {
        return $value !== '' ? $prefix.$value : '';
    }

    private function formatIndonesianDate(string $dateString): string
    {
        if ($dateString === '') {
            return '';
        }

        try {
            return CarbonImmutable::parse($dateString, 'Asia/Makassar')
                ->settings(['locale' => 'id'])
                ->translatedFormat('d F Y');
        } catch (\Throwable) {
            return $dateString;
        }
    }

    private function genderLabel(string $code): string
    {
        return match ($code) {
            'L' => 'Laki-laki',
            'P' => 'Perempuan',
            default => $code,
        };
    }

    private function religionLabel(string $value): string
    {
        return match ($value) {
            'islam' => 'Islam',
            'kristen' => 'Kristen',
            'katolik' => 'Katolik',
            'hindu' => 'Hindu',
            'buddha' => 'Buddha',
            'konghucu' => 'Konghucu',
            'kepercayaan' => 'Kepercayaan',
            default => ucfirst($value),
        };
    }

    private function maritalStatusLabel(string $value): string
    {
        return match ($value) {
            'belum_kawin' => 'Belum Kawin',
            'kawin' => 'Kawin',
            'cerai_hidup' => 'Cerai Hidup',
            'cerai_mati' => 'Cerai Mati',
            default => ucfirst(str_replace('_', ' ', $value)),
        };
    }
}
