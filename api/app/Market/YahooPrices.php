<?php

namespace App\Market;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;

/**
 * Daily closing prices from the endpoint behind the charts of Yahoo Finance. It is
 * not a documented API, so everything in the answer is checked.
 */
class YahooPrices
{
    private const URL = 'https://query1.finance.yahoo.com/v8/finance/chart/';

    /** A bigger change in one day is a missed split or a wrong unit, not a price. */
    private const MAX_DAILY_FACTOR = 4;

    /**
     * @return array<string, float> adjusted closes by date, oldest first
     */
    public function history(string $symbol, string $currency): array
    {
        $response = Http::withUserAgent('Mozilla/5.0')
            ->timeout(20)
            ->retry(3, fn (int $attempt) => $attempt * 2000, throw: false)
            ->get(self::URL.rawurlencode($symbol), ['range' => '10y', 'interval' => '1d']);
        $result = $response->json('chart.result.0');

        if ($response->failed() || ! is_array($result)) {
            throw new BadMarketData("no prices (HTTP {$response->status()})");
        }
        $received = ($result['meta']['symbol'] ?? '?').' in '.($result['meta']['currency'] ?? '?');
        if ($received !== "$symbol in $currency") {
            throw new BadMarketData("asked for $symbol in $currency, received $received");
        }

        $timestamps = $result['timestamp'] ?? [];
        $closes = $result['indicators']['adjclose'][0]['adjclose'] ?? [];
        if (! $timestamps || count($timestamps) !== count($closes)) {
            throw new BadMarketData('dates and prices do not match');
        }

        return $this->checked($this->byDate($timestamps, $closes, $result['meta']));
    }

    private function byDate(array $timestamps, array $closes, array $meta): array
    {
        $zone = $meta['exchangeTimezoneName'] ?? 'UTC';
        $sessionEnd = $meta['currentTradingPeriod']['regular']['end'] ?? 0;
        // Until the exchange closes, the last price is not a closing price.
        $openSession = $sessionEnd > now()->timestamp
            ? CarbonImmutable::createFromTimestamp($sessionEnd, $zone)->toDateString()
            : null;

        $prices = [];
        foreach ($timestamps as $i => $timestamp) {
            $date = CarbonImmutable::createFromTimestamp($timestamp, $zone)->toDateString();
            if ($closes[$i] !== null && $date !== $openSession) {
                $prices[$date] = (float) $closes[$i];
            }
        }
        ksort($prices);

        return $prices;
    }

    private function checked(array $prices): array
    {
        $previous = null;
        foreach ($prices as $date => $price) {
            if ($price <= 0) {
                throw new BadMarketData("price of $price on $date");
            }
            if ($previous && max($price / $previous, $previous / $price) > self::MAX_DAILY_FACTOR) {
                throw new BadMarketData("from $previous to $price in one day, on $date");
            }
            $previous = $price;
        }
        if (! $prices) {
            throw new BadMarketData('no closing prices');
        }

        return $prices;
    }
}
