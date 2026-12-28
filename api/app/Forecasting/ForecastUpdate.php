<?php

namespace App\Forecasting;

use App\Market\BadMarketData;
use App\Models\Forecast;
use App\Models\Instrument;
use App\Models\News;
use Illuminate\Support\Facades\DB;

/** Turns the stored prices and news into today's forecasts, and tests the model. */
class ForecastUpdate
{
    /** An instrument without recent prices leaves the ranking. */
    private const MAX_PRICE_AGE_DAYS = 10;

    private const NEWS_DAYS = 7;

    /** Neutral headlines added to the average, so that two good ones are not a perfect score. */
    private const NEUTRAL_HEADLINES = 5;

    /** @return array<string, mixed>|null the backtest */
    public static function run(): ?array
    {
        $histories = [];
        foreach (Instrument::where('active', true)->pluck('id') as $id) {
            $prices = DB::table('prices')->where('instrument_id', $id)->orderBy('date')->pluck('close_eur', 'date');
            if ($prices->count() >= Metrics::MIN_PRICES
                && $prices->keys()->last() >= now()->subDays(self::MAX_PRICE_AGE_DAYS)->toDateString()) {
                $histories[$id] = $prices->map(floatval(...))->all();
            }
        }
        if (! $histories) {
            throw new BadMarketData('no instrument has recent prices');
        }

        $metrics = array_map(fn (array $prices) => Metrics::from(array_values($prices)), $histories);
        $news = News::where('published_at', '>=', now()->subDays(self::NEWS_DAYS))
            ->groupBy('instrument_id')
            ->selectRaw('instrument_id, sum(sentiment) as total, count(*) as headlines')
            ->get()->keyBy('instrument_id');
        $scores = $news->map(fn ($n) => $n->total / ($n->headlines + self::NEUTRAL_HEADLINES))->all();

        $today = now()->toDateString();
        $rows = [];
        foreach (Model::forecast($metrics, $scores) as $id => $outlook) {
            $rows[] = [
                'instrument_id' => $id,
                'date' => $today,
                'price_date' => array_key_last($histories[$id]),
                'expected_return' => $outlook->expected,
                'low_return' => $outlook->low,
                'high_return' => $outlook->high,
                'loss_probability' => $outlook->lossProbability,
                'balance' => $outlook->balance,
                'risk_level' => $outlook->riskLevel,
                'volatility' => $metrics[$id]->volatility,
                'max_drawdown' => $metrics[$id]->maxDrawdown,
                'momentum' => $metrics[$id]->momentum,
                'gain_week' => $metrics[$id]->gainWeek,
                'gain_month' => $metrics[$id]->gainMonth,
                'gain_year' => $metrics[$id]->gainYear,
                'news_score' => $scores[$id] ?? 0,
                'news_count' => $news[$id]->headlines ?? 0,
            ];
        }
        $backtest = Backtest::run($histories);

        DB::transaction(function () use ($today, $rows) {
            Forecast::where('date', $today)->delete();
            Forecast::insert($rows);
        });

        return $backtest;
    }
}
