<?php

namespace App\Forecasting;

/**
 * Three-month forecast. A pure calculation, with no database access.
 *
 *   expected = market return for that risk
 *            + 0.05 * volatility * trend position   (-2 to 2, against the others)
 *            + 0.05 * volatility * tone of the news (-1 to 1)
 *
 * The weights are small on purpose. A signal that explains more than about 5% of
 * future returns is rare, so bigger numbers would only look more precise.
 */
class Model
{
    /** Sessions in three months. */
    public const HORIZON = 63;

    // Assumptions, per year. They are not estimated from the data.
    private const SAFE_RETURN = 0.02;

    private const REWARD_FOR_RISK = 0.25;

    private const MAX_PREMIUM = 0.04;

    private const SIGNAL_WEIGHT = 0.05;

    /** 80% of a normal distribution is within this many standard deviations. */
    private const RANGE = 1.2816;

    /** Yearly volatility where risk levels 2 to 5 start. */
    private const RISK_LEVELS = [0.08, 0.15, 0.22, 0.32];

    /**
     * @param  array<array-key, Metrics>  $metrics
     * @param  array<array-key, float>  $newsScores  from -1 to 1. Missing means neutral
     * @return array<array-key, Outlook> with the same keys
     */
    public static function forecast(array $metrics, array $newsScores = []): array
    {
        $trends = self::positions(array_map(
            fn (Metrics $m) => ($m->momentum - self::SAFE_RETURN) / max($m->volatility, 0.01),
            $metrics,
        ));

        $outlooks = [];
        foreach ($metrics as $key => $m) {
            $outlooks[$key] = self::outlook($m->volatility, $trends[$key], $newsScores[$key] ?? 0.0);
        }

        return $outlooks;
    }

    private static function outlook(float $yearlyVolatility, float $trend, float $news): Outlook
    {
        $volatility = max($yearlyVolatility, 0.001) * sqrt(self::HORIZON / 252);
        $safe = self::SAFE_RETURN * self::HORIZON / 252;
        $premium = min(self::REWARD_FOR_RISK * $yearlyVolatility, self::MAX_PREMIUM) * self::HORIZON / 252;
        $expected = $safe + $premium + self::SIGNAL_WEIGHT * $volatility * ($trend + $news);

        // Prices cannot go below zero, so the range is computed on logarithms.
        $center = log(1 + $expected) - $volatility ** 2 / 2;

        return new Outlook(
            expected: $expected,
            low: exp($center - self::RANGE * $volatility) - 1,
            high: exp($center + self::RANGE * $volatility) - 1,
            lossProbability: self::normal(-$center / $volatility),
            balance: ($expected - $safe) / $volatility,
            riskLevel: 1 + count(array_filter(self::RISK_LEVELS, fn (float $from) => $yearlyVolatility >= $from)),
        );
    }

    /** Places each value from -2 (lowest) to 2 (highest). Ranks ignore outliers. */
    private static function positions(array $values): array
    {
        asort($values);
        $steps = count($values) - 1;
        $positions = [];
        foreach (array_keys($values) as $rank => $key) {
            $positions[$key] = $steps ? 4 * $rank / $steps - 2 : 0.0;
        }

        return $positions;
    }

    /** Cumulative normal distribution. Abramowitz and Stegun 26.2.17, error below 1e-7. */
    private static function normal(float $x): float
    {
        $t = 1 / (1 + 0.2316419 * abs($x));
        $tail = exp(-$x ** 2 / 2) / sqrt(2 * M_PI) * $t * (0.319381530 + $t * (-0.356563782
            + $t * (1.781477937 + $t * (-1.821255978 + $t * 1.330274429))));

        return $x > 0 ? 1 - $tail : $tail;
    }
}
