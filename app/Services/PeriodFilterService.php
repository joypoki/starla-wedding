<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class PeriodFilterService
{
    public const PRESETS = [
        'all'            => 'Semua Periode',
        'today'          => 'Hari Ini',
        'last_7_days'    => '7 Hari Terakhir',
        'last_30_days'   => '30 Hari Terakhir',
        'this_month'     => 'Bulan Ini',
        'last_month'     => 'Bulan Sebelumnya',
        'last_3_months'  => '3 Bulan Terakhir',
        'last_6_months'  => '6 Bulan Terakhir',
        'this_year'      => 'Tahun Ini',
        'last_year'      => 'Tahun Sebelumnya',
        'custom'         => 'Rentang Tanggal Khusus',
    ];

    /**
     * Resolve validated period boundaries using the configured application timezone.
     *
     * @throws DomainException
     */
    public function resolve(Request $request, string $defaultPeriod = 'all'): array
    {
        $tz     = (string) config('app.timezone', 'Asia/Jakarta');
        $now    = CarbonImmutable::now($tz);
        $period = (string) $request->query('period', $defaultPeriod);

        if (! array_key_exists($period, self::PRESETS)) {
            $period = $defaultPeriod;
        }

        $startDateInput = $request->query('start_date');
        $endDateInput   = $request->query('end_date');

        // Automatically switch to custom when explicit dates are supplied without preset.
        if ($period !== 'custom' && ($startDateInput || $endDateInput) && ! $request->has('period')) {
            $period = 'custom';
        }

        $start = null;
        $end   = null;

        switch ($period) {
            case 'today':
                $start = $now->startOfDay();
                $end   = $now->endOfDay();
                break;

            case 'last_7_days':
                $start = $now->subDays(6)->startOfDay();
                $end   = $now->endOfDay();
                break;

            case 'last_30_days':
                $start = $now->subDays(29)->startOfDay();
                $end   = $now->endOfDay();
                break;

            case 'this_month':
                $start = $now->startOfMonth()->startOfDay();
                $end   = $now->endOfMonth()->endOfDay();
                break;

            case 'last_month':
                $lastMonth = $now->subMonthNoOverflow();
                $start     = $lastMonth->startOfMonth()->startOfDay();
                $end       = $lastMonth->endOfMonth()->endOfDay();
                break;

            case 'last_3_months':
                $start = $now->subMonthsNoOverflow(2)->startOfMonth()->startOfDay();
                $end   = $now->endOfDay();
                break;

            case 'last_6_months':
                $start = $now->subMonthsNoOverflow(5)->startOfMonth()->startOfDay();
                $end   = $now->endOfDay();
                break;

            case 'this_year':
                $start = $now->startOfYear()->startOfDay();
                $end   = $now->endOfYear()->endOfDay();
                break;

            case 'last_year':
                $lastYear = $now->subYear();
                $start    = $lastYear->startOfYear()->startOfDay();
                $end      = $lastYear->endOfYear()->endOfDay();
                break;

            case 'custom':
                if (filled($startDateInput)) {
                    $start = CarbonImmutable::parse((string) $startDateInput, $tz)->startOfDay();
                }
                if (filled($endDateInput)) {
                    $end = CarbonImmutable::parse((string) $endDateInput, $tz)->endOfDay();
                }
                if ($start !== null && $end !== null && $end->lt($start)) {
                    throw new DomainException('Tanggal akhir periode tidak boleh sebelum tanggal mulai.');
                }
                break;

            case 'all':
            default:
                $period = 'all';
                break;
        }

        $label = self::PRESETS[$period];
        if ($period === 'custom') {
            $fromStr = $start?->format('d M Y') ?? '...';
            $toStr   = $end?->format('d M Y') ?? '...';
            $label   = "{$fromStr} - {$toStr}";
        }

        return [
            'key'        => $period,
            'label'      => $label,
            'timezone'   => $tz,
            'start'      => $start,
            'end'        => $end,
            'start_date' => $start?->toDateString() ?? ($startDateInput ? (string) $startDateInput : ''),
            'end_date'   => $end?->toDateString() ?? ($endDateInput ? (string) $endDateInput : ''),
            'presets'    => self::PRESETS,
        ];
    }

    public function applyDatetimeRange(Builder $query, string $column, array $period): Builder
    {
        if (! empty($period['start'])) {
            $query->where($column, '>=', $period['start']->toDateTimeString());
        }

        if (! empty($period['end'])) {
            $query->where($column, '<=', $period['end']->toDateTimeString());
        }

        return $query;
    }

    public function applyDateRange(Builder $query, string $column, array $period): Builder
    {
        if (! empty($period['start'])) {
            $query->whereDate($column, '>=', $period['start']->toDateString());
        }

        if (! empty($period['end'])) {
            $query->whereDate($column, '<=', $period['end']->toDateString());
        }

        return $query;
    }

    public static function safePercent(int|float $numerator, int|float $denominator, int $precision = 1): float
    {
        if ($denominator <= 0) {
            return 0.0;
        }

        return round(($numerator / $denominator) * 100, $precision);
    }
}
