<?php

namespace App\Forecasting;

/** Forecast for one instrument over Model::HORIZON sessions. Returns are fractions. */
readonly class Outlook
{
    public function __construct(
        public float $expected,
        public float $low,
        public float $high,
        public float $lossProbability,
        public float $balance,
        public int $riskLevel,
    ) {}
}
