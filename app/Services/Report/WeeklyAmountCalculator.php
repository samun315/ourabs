<?php

namespace App\Services\Report;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class WeeklyAmountCalculator
{
    /**
     * Current weekly window in the business timezone, plus the same bounds
     * converted to the application timezone for database comparisons.
     *
     * @return array{timezone: string, week_start: string, week_end: string, query_start: string, query_end: string}
     */
    public function period(?CarbonInterface $at = null): array
    {
        $timezone = config('dashboard.transferred_today_timezone', 'Asia/Dhaka');
        $now = ($at ? Carbon::instance($at) : Carbon::now($timezone))->timezone($timezone);
        $startDay = (int) config('dashboard.weekly_start_day', Carbon::THURSDAY);
        [$startHour, $startMinute, $startSecond] = $this->timeParts((string) config('dashboard.weekly_start_time', '22:00:01'));
        [$endHour, $endMinute, $endSecond] = $this->timeParts((string) config('dashboard.weekly_end_time', '21:59:59'));

        $start = $now->copy()->setTime($startHour, $startMinute, $startSecond);

        while ((int) $start->dayOfWeek !== $startDay || $start->gt($now)) {
            $start->subDay()->setTime($startHour, $startMinute, $startSecond);
        }

        $end = $start->copy()->addDays(7)->setTime($endHour, $endMinute, $endSecond);
        $appTimezone = config('app.timezone', 'UTC');

        return [
            'timezone' => $timezone,
            'week_start' => $start->format('Y-m-d H:i:s'),
            'week_end' => $end->format('Y-m-d H:i:s'),
            'query_start' => $start->copy()->timezone($appTimezone)->format('Y-m-d H:i:s'),
            'query_end' => $end->copy()->timezone($appTimezone)->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Sum amount and count rows inside the current weekly window.
     *
     * @return array{timezone: string, week_start: string, week_end: string, query_start: string, query_end: string, total_amount: float, transaction_count: int}
     */
    public function summarize(Builder $query, string $amountColumn = 'amount', string $dateColumn = 'created_at', ?CarbonInterface $at = null): array
    {
        $period = $this->period($at);
        $amountColumn = $this->safeColumn($amountColumn);
        $dateColumn = $this->safeColumn($dateColumn);

        $row = (clone $query)
            ->whereBetween($dateColumn, [$period['query_start'], $period['query_end']])
            ->selectRaw('COALESCE(SUM(' . $amountColumn . '), 0) as total_amount, COUNT(*) as transaction_count')
            ->first();

        return $period + [
            'total_amount' => (float) ($row->total_amount ?? 0),
            'transaction_count' => (int) ($row->transaction_count ?? 0),
        ];
    }

    /**
     * Weekly totals grouped by one column, for dashboard cards and lists.
     */
    public function groupedTotals(Builder $query, string $groupColumn, string $amountColumn = 'amount', string $dateColumn = 'created_at', ?CarbonInterface $at = null): Collection
    {
        $period = $this->period($at);
        $groupColumn = $this->safeColumn($groupColumn);
        $amountColumn = $this->safeColumn($amountColumn);
        $dateColumn = $this->safeColumn($dateColumn);

        return (clone $query)
            ->whereBetween($dateColumn, [$period['query_start'], $period['query_end']])
            ->groupBy($groupColumn)
            ->selectRaw($groupColumn . ', COALESCE(SUM(' . $amountColumn . '), 0) as transfer_amount, COUNT(*) as transaction_count')
            ->get()
            ->keyBy($groupColumn);
    }

    /**
     * Limit a query to the current weekly window. Useful for reports and DataTables.
     */
    public function constrain(Builder $query, string $dateColumn = 'created_at', ?CarbonInterface $at = null): Builder
    {
        $period = $this->period($at);

        return $query->whereBetween($this->safeColumn($dateColumn), [$period['query_start'], $period['query_end']]);
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function timeParts(string $time): array
    {
        if (! preg_match('/^(\d{2}):(\d{2}):(\d{2})$/', $time, $matches)) {
            throw new InvalidArgumentException('Weekly time must use HH:MM:SS.');
        }

        return [(int) $matches[1], (int) $matches[2], (int) $matches[3]];
    }

    private function safeColumn(string $column): string
    {
        if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/', $column)) {
            throw new InvalidArgumentException('Invalid column name.');
        }

        return $column;
    }
}
