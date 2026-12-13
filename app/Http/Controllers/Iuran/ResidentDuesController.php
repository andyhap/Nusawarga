<?php

namespace App\Http\Controllers\Iuran;

use App\Domain\Keuangan\Enums\DuesPaymentKind;
use App\Domain\Keuangan\Enums\DuesPaymentStatus;
use App\Domain\Keuangan\Enums\DuesRateStatus;
use App\Domain\Keuangan\Models\DuesPayment;
use App\Domain\Keuangan\Models\DuesRate;
use App\Domain\Keuangan\Models\DuesType;
use App\Domain\Keuangan\Services\ArrearsCalculator;
use App\Domain\Warga\Models\Household;
use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Inertia\Inertia;
use Inertia\Response;

class ResidentDuesController extends Controller
{
    public function index(Request $request, ArrearsCalculator $arrearsCalculator): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $timezone = (string) config('app.timezone', 'Asia/Makassar');
        $now = Date::now($timezone);
        $currentMonth = $now->startOfMonth();
        $currentYear = (int) $now->format('Y');

        $requestedYear = (int) $request->query('year', (string) $currentYear);

        if ($requestedYear < 2020 || $requestedYear > $currentYear + 2) {
            $requestedYear = $currentYear;
        }

        /** @var Household|null $household */
        $household = $actor->household_id !== null
            ? Household::query()->with('headOfFamily')->find($actor->household_id)
            : null;

        if ($household === null) {
            return Inertia::render('Iuran/Index', [
                'household' => null,
                'year' => $requestedYear,
                'available_years' => [$currentYear],
                'current_month' => $currentMonth->format('Y-m'),
                'summary' => [
                    'total_arrears_months' => 0,
                    'total_arrears_amount' => 0,
                    'is_up_to_date' => true,
                ],
                'dues_types' => [],
            ]);
        }

        $billingStart = $household->billing_start_month->startOfMonth();
        $startYear = min((int) $billingStart->format('Y'), $currentYear);
        $availableYears = range($startYear, $currentYear + 1);

        if (! in_array($requestedYear, $availableYears, true)) {
            $requestedYear = $currentYear;
        }

        $arrears = $arrearsCalculator->calculateForHousehold($household, $currentMonth);

        $activeTypes = DuesType::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $approvedRates = DuesRate::query()
            ->whereIn('dues_type_id', $activeTypes->pluck('id'))
            ->where('status', DuesRateStatus::Disetujui->value)
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->get()
            ->groupBy('dues_type_id');

        $yearStart = CarbonImmutable::create($requestedYear, 1, 1)->startOfMonth();
        $yearEnd = CarbonImmutable::create($requestedYear, 12, 1)->startOfMonth();

        $activePayments = DuesPayment::query()
            ->with('batch')
            ->where('household_id', $household->id)
            ->where('status', DuesPaymentStatus::Aktif->value)
            ->whereDate('period_month', '>=', $yearStart->toDateString())
            ->whereDate('period_month', '<=', $yearEnd->toDateString())
            ->get()
            ->keyBy(static fn (DuesPayment $payment): string => "{$payment->dues_type_id}:{$payment->periodMonthString()}");

        $currentMonthDate = $currentMonth->toDateString();

        $duesTypeCards = $activeTypes->map(function (DuesType $type) use (
            $approvedRates,
            $activePayments,
            $arrears,
            $billingStart,
            $requestedYear,
            $currentMonthDate,
        ): array {
            $typeRates = $approvedRates->get($type->id, collect());
            /** @var DuesRate|null $currentRate */
            $currentRate = $typeRates->first(
                static fn (DuesRate $rate): bool => $rate->effective_from->toDateString() <= $currentMonthDate,
            );

            $months = [];

            for ($m = 1; $m <= 12; $m++) {
                $monthObj = CarbonImmutable::create($requestedYear, $m, 1)->startOfMonth();
                $monthStr = $monthObj->format('Y-m');
                $monthDate = $monthObj->toDateString();
                $pairKey = "{$type->id}:{$monthStr}";

                /** @var DuesPayment|null $payment */
                $payment = $activePayments->get($pairKey);

                if ($payment !== null) {
                    $months[] = [
                        'period_month' => $monthStr,
                        'status' => $payment->kind === DuesPaymentKind::Keringanan ? 'keringanan' : 'lunas',
                        'amount' => $payment->amount,
                        'paid_on' => $payment->batch->paid_on->toDateString(),
                    ];

                    continue;
                }

                if ($monthObj->lt($billingStart)) {
                    $months[] = [
                        'period_month' => $monthStr,
                        'status' => 'tidak_ditagih',
                        'amount' => null,
                        'paid_on' => null,
                    ];

                    continue;
                }

                /** @var DuesRate|null $monthRate */
                $monthRate = $typeRates->first(
                    static fn (DuesRate $rate): bool => $rate->effective_from->toDateString() <= $monthDate,
                );

                // Bulan tanpa tarif disetujui tidak ditagih (sama dengan ArrearsCalculator).
                $months[] = [
                    'period_month' => $monthStr,
                    'status' => $monthRate === null ? 'tidak_ditagih' : 'belum',
                    'amount' => $monthRate?->amount,
                    'paid_on' => null,
                ];
            }

            $typeArrears = $arrears['by_type'][$type->id] ?? null;

            return [
                'public_id' => $type->public_id,
                'name' => $type->name,
                'description' => $type->description,
                'current_rate_amount' => $currentRate?->amount,
                'arrears_months_count' => $typeArrears !== null ? $typeArrears['unpaid_count'] : 0,
                'arrears_amount' => $typeArrears !== null ? $typeArrears['arrears_amount'] : 0,
                'months' => $months,
            ];
        })->values()->all();

        return Inertia::render('Iuran/Index', [
            'household' => [
                'public_id' => $household->public_id,
                'head_name' => $household->headOfFamily !== null
                    ? $household->headOfFamily->full_name
                    : "KK {$household->kk_number_last4}",
                'address' => $household->address,
                'billing_start_month' => $billingStart->format('Y-m'),
            ],
            'year' => $requestedYear,
            'available_years' => $availableYears,
            'current_month' => $currentMonth->format('Y-m'),
            'summary' => [
                'total_arrears_months' => $arrears['total_arrears_months'],
                'total_arrears_amount' => $arrears['total_arrears_amount'],
                'is_up_to_date' => $arrears['total_arrears_months'] === 0,
            ],
            'dues_types' => $duesTypeCards,
        ]);
    }
}
