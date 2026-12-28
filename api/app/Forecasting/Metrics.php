<?php

namespace App\Forecasting;

/** What the past prices of one instrument say, in euros. */
readonly class Metrics
{
    /** One year of sessions plus one, to have a full year of daily changes. */
    public const MIN_PRICES = 253;

    private function __construct(
        public float $volatility,
        public float $momentum,
        public float $maxDrawdown,
        public float $gainWeek,
        public float $gainMonth,
        public float $gainYear,
    ) {}

    /**
     * @param  list<float>  $closes  oldest first, at least MIN_PRICES
     */
    public static function from(array $closes): self
    {
        $last = count($closes) - 1;
        $year = array_slice($closes, -self::MIN_PRICES);

        $changes = [];
        for ($i = 1; $i < count($year); $i++) {
            $changes[] = log($year[$i] / $year[$i - 1]);
        }
        $mean = array_sum($changes) / count($changes);
        $variance = array_sum(array_map(fn (float $c) => ($c - $mean) ** 2, $changes)) / (count($changes) - 1);

        $peak = 0;
        $drawdown = 0;
        foreach (array_slice($closes, -3 * 252) as $close) {
            $peak = max($peak, $close);
            $drawdown = min($drawdown, $close / $peak - 1);
        }

        $gain = fn (int $from, int $to = 0) => $closes[$last - $to] / $closes[$last - $from] - 1;

        return new self(
            volatility: sqrt($variance * 252),
            // The last month is left out: short moves tend to reverse, longer ones to go on.
            momentum: $gain(252, 21),
            maxDrawdown: $drawdown,
            gainWeek: $gain(5),
            gainMonth: $gain(21),
            gainYear: $gain(252),
        );
    }
}
