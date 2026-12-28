<?php

namespace App\Forecasting;

/**
 * Replays the model on past prices: once a month it forecasts with what was known
 * on that day, and compares with what happened three months later. News are left
 * out, because there is no archive of them.
 *
 * It flatters the model: the list only has instruments that did well enough to be
 * chosen today. The comparison with the average of the same list corrects part of it.
 */
class Backtest
{
    private const SESSIONS_BETWEEN = 21;

    private const TOP = 5;

    /** Fewer instruments than this do not make a ranking. */
    private const MIN_INSTRUMENTS = 10;

    /**
     * @param  array<array-key, array<string, float>>  $histories  closes in euros by date, oldest first
     * @return array<string, mixed>|null null without enough history
     */
    public static function run(array $histories): ?array
    {
        $dates = array_map(array_keys(...), $histories);
        $closes = array_map(array_values(...), $histories);
        $calendar = array_values(array_unique(array_merge(...array_values($dates))));
        sort($calendar);

        $months = [];
        $forecasts = $inRange = 0;
        for ($i = Metrics::MIN_PRICES - 1; $i < count($calendar); $i += self::SESSIONS_BETWEEN) {
            [$metrics, $actual] = self::known($dates, $closes, $calendar[$i]);
            if (count($metrics) < self::MIN_INSTRUMENTS) {
                continue;
            }
            $outlooks = Model::forecast($metrics);
            foreach ($outlooks as $key => $outlook) {
                $forecasts++;
                $inRange += (int) ($actual[$key] >= $outlook->low && $actual[$key] <= $outlook->high);
            }
            uasort($outlooks, fn (Outlook $a, Outlook $b) => $b->expected <=> $a->expected);
            $top = array_intersect_key($actual, array_slice($outlooks, 0, self::TOP, true));
            $months[] = ['date' => $calendar[$i], 'top' => self::mean($top), 'all' => self::mean($actual)];
        }
        if (! $months) {
            return null;
        }

        return [
            'from' => $months[0]['date'],
            'to' => end($months)['date'],
            'months' => count($months),
            'range_hits' => $inRange / $forecasts,
            'top_return' => self::mean(array_column($months, 'top')),
            'average_return' => self::mean(array_column($months, 'all')),
            'top_wins' => self::mean(array_map(fn (array $m) => (int) ($m['top'] > $m['all']), $months)),
            'top_losses' => self::mean(array_map(fn (array $m) => (int) ($m['top'] < 0), $months)),
        ];
    }

    /** Metrics up to a date and, apart from them, the return over the following horizon. */
    private static function known(array $dates, array $closes, string $date): array
    {
        $metrics = $actual = [];
        foreach ($dates as $key => $own) {
            $count = self::countUntil($own, $date);
            if ($count < Metrics::MIN_PRICES || ! isset($closes[$key][$count - 1 + Model::HORIZON])) {
                continue;
            }
            $start = max(0, $count - 3 * 252);
            $metrics[$key] = Metrics::from(array_slice($closes[$key], $start, $count - $start));
            $actual[$key] = $closes[$key][$count - 1 + Model::HORIZON] / $closes[$key][$count - 1] - 1;
        }

        return [$metrics, $actual];
    }

    /** How many of the sorted dates are not after the given one. */
    private static function countUntil(array $sorted, string $date): int
    {
        $low = 0;
        $high = count($sorted);
        while ($low < $high) {
            $middle = intdiv($low + $high, 2);
            if ($sorted[$middle] <= $date) {
                $low = $middle + 1;
            } else {
                $high = $middle;
            }
        }

        return $low;
    }

    private static function mean(array $values): float
    {
        return array_sum($values) / count($values);
    }
}
