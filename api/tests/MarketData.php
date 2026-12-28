<?php

namespace Tests;

use App\Models\Forecast;
use App\Models\Instrument;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/** Invented market data. Tests never call the real sources. */
trait MarketData
{
    /** @return list<float> closes that alternate up and down around a steady growth */
    protected function closes(int $count = 300, float $growth = 0.0005, float $swing = 0.01): array
    {
        $closes = [100.0];
        for ($i = 1; $i < $count; $i++) {
            $closes[] = $closes[$i - 1] * exp($growth + ($i % 2 ? $swing : -$swing));
        }

        return $closes;
    }

    /** Answer of the price source, with one session per day that ends yesterday. */
    protected function chart(string $symbol, string $currency, array $closes, array $meta = []): array
    {
        $first = CarbonImmutable::yesterday('UTC')->setTime(9, 0)->subDays(count($closes) - 1);

        return ['chart' => ['result' => [[
            'meta' => ['symbol' => $symbol, 'currency' => $currency, 'exchangeTimezoneName' => 'UTC', ...$meta],
            'timestamp' => array_map(fn (int $i) => $first->addDays($i)->timestamp, array_keys($closes)),
            'indicators' => ['adjclose' => [['adjclose' => $closes]]],
        ]]]];
    }

    /** @param Closure(string): mixed $prices answer for each symbol */
    protected function fakeSources(Closure $prices, ?string $feed = null): void
    {
        Http::preventStrayRequests();
        Http::fake(function (Request $request) use ($prices, $feed) {
            if (str_starts_with($request->url(), 'https://news.google.com/')) {
                return Http::response($feed ?? '<rss><channel></channel></rss>');
            }

            return $prices(rawurldecode(basename(parse_url($request->url(), PHP_URL_PATH))));
        });
    }

    protected function forecast(string $symbol, array $values = [], string $kind = 'stock'): Forecast
    {
        $instrument = Instrument::firstOrCreate(['symbol' => $symbol], [
            'name' => "Empresa $symbol", 'kind' => $kind, 'category' => 'Teste', 'currency' => 'EUR',
            'news_query' => $symbol, 'news_language' => 'pt',
        ]);

        return Forecast::forceCreate([
            'instrument_id' => $instrument->id,
            'date' => today(), 'price_date' => today()->subDay(),
            'expected_return' => 0.02, 'low_return' => -0.1, 'high_return' => 0.15, 'loss_probability' => 0.4,
            'balance' => 0.2, 'volatility' => 0.2, 'max_drawdown' => -0.3, 'risk_level' => 3, 'momentum' => 0.1,
            'news_score' => 0, 'news_count' => 0, 'gain_week' => 0.01, 'gain_month' => 0.02, 'gain_year' => 0.1,
            ...$values,
        ]);
    }
}
