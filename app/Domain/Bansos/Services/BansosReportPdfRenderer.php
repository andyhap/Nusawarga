<?php

namespace App\Domain\Bansos\Services;

use App\Domain\Bansos\Enums\BansosStatus;
use App\Domain\Bansos\Models\BansosCriterion;
use App\Domain\Bansos\Models\BansosProgram;
use App\Domain\Bansos\Models\HouseholdBansos;
use App\Domain\Bansos\Models\HouseholdBansosCriterion;
use App\Domain\Shared\Settings\AppSettings;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;

/**
 * Merender laporan kelayakan bansos (PDF A4 landscape, DejaVu Sans).
 * Nomor KK selalu dimasking dan tidak ada perhitungan skor otomatis.
 */
final class BansosReportPdfRenderer
{
    private const DISPLAY_TIMEZONE = 'Asia/Makassar';

    public function __construct(
        private readonly AppSettings $appSettings,
    ) {}

    /**
     * @return array{pdf: string, filename: string}
     */
    public function renderPdf(
        ?BansosProgram $program,
        ?BansosStatus $status,
        User $generatedBy,
    ): array {
        $html = $this->renderHtml($program, $status, $generatedBy);

        $pdf = Pdf::loadHTML($html)
            ->setPaper('a4', 'landscape')
            ->setOptions([
                'defaultFont' => 'DejaVu Sans',
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'isHtml5ParserEnabled' => true,
            ])
            ->output();

        $slug = $program !== null ? Str::slug($program->name) : 'semua-program';
        $statusPart = $status !== null ? '-'.$status->value : '';
        $datePart = Date::now(self::DISPLAY_TIMEZONE)->format('Ymd');

        return [
            'pdf' => $pdf,
            'filename' => "laporan-bansos-{$slug}{$statusPart}-{$datePart}.pdf",
        ];
    }

    public function renderHtml(
        ?BansosProgram $program,
        ?BansosStatus $status,
        User $generatedBy,
    ): string {
        $letterhead = $this->appSettings->letterhead();
        $generatedAt = Date::now(self::DISPLAY_TIMEZONE)
            ->settings(['locale' => 'id'])
            ->translatedFormat('d F Y, H:i').' WITA';

        $records = HouseholdBansos::query()
            ->with([
                'program:id,public_id,name',
                'program.criteria:id,program_id,label,is_active,sort_order',
                'household:id,public_id,kk_number_last4,address',
                'household.headOfFamily:id,household_id,full_name',
                'decider:id,username,household_id',
                'decider.household:id',
                'decider.household.headOfFamily:id,household_id,full_name',
                'criterionChecks.criterion:id,label,is_active',
            ])
            ->when($program !== null, static function ($query) use ($program): void {
                $query->where('program_id', $program->id);
            })
            ->when($status !== null, static function ($query) use ($status): void {
                $query->where('status', $status->value);
            })
            ->orderBy('program_id')
            ->orderByDesc('decided_at')
            ->orderBy('id')
            ->get();

        $rows = $records->map(static function (HouseholdBansos $record): array {
            $activeCriteriaIds = $record->program->criteria
                ->filter(static fn (BansosCriterion $criterion): bool => $criterion->is_active)
                ->pluck('id')
                ->all();

            $metLabels = $record->criterionChecks
                ->filter(static fn (HouseholdBansosCriterion $check): bool => $check->is_met)
                ->map(static fn (HouseholdBansosCriterion $check): string => $check->criterion->label)
                ->values()
                ->all();

            $metActiveCount = $record->criterionChecks
                ->filter(static fn (HouseholdBansosCriterion $check): bool => $check->is_met && in_array($check->criterion_id, $activeCriteriaIds, true))
                ->count();

            $totalActiveCriteria = count($activeCriteriaIds);

            return [
                'program_name' => $record->program->name,
                'head_name' => $record->household->headOfFamily->full_name ?? '-',
                'kk_masked' => $record->household->maskedKkNumber()['masked'],
                'address' => $record->household->address,
                'status_label' => $record->status->label(),
                'status_value' => $record->status->value,
                'criteria_summary' => $totalActiveCriteria > 0
                    ? "{$metActiveCount}/{$totalActiveCriteria} terpenuhi"
                    : '-',
                'met_labels' => $metLabels,
                'note' => $record->note,
                'decider_name' => $record->decider->displayName(),
                'decided_at' => $record->decided_at
                    ->setTimezone(self::DISPLAY_TIMEZONE)
                    ->settings(['locale' => 'id'])
                    ->translatedFormat('d M Y'),
            ];
        })->all();

        $summaryCounts = [
            'total' => count($rows),
            'diusulkan' => $records->where('status', BansosStatus::Diusulkan)->count(),
            'layak' => $records->where('status', BansosStatus::Layak)->count(),
            'tidak_layak' => $records->where('status', BansosStatus::TidakLayak)->count(),
            'penerima' => $records->where('status', BansosStatus::Penerima)->count(),
        ];

        return view('pdf.bansos-report', [
            'letterhead' => $letterhead,
            'programName' => $program !== null ? $program->name : 'Semua Program',
            'statusLabel' => $status !== null ? $status->label() : 'Semua Status',
            'showProgramColumn' => $program === null,
            'generatedAt' => $generatedAt,
            'generatedBy' => $generatedBy->displayName(),
            'rows' => $rows,
            'summaryCounts' => $summaryCounts,
        ])->render();
    }
}
