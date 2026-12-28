<?php

namespace Tests\Feature;

use App\Forecasting\Backtest;
use App\Forecasting\Metrics;
use App\Forecasting\Model;
use App\Market\Sentiment;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\MarketData;
use Tests\TestCase;

class ForecastingTest extends TestCase
{
    use MarketData;

    public function test_measures_past_prices(): void
    {
        $closes = [...array_fill(0, 251, 100.0), 200.0, 150.0];
        $metrics = Metrics::from($closes);

        $this->assertEqualsWithDelta(-0.25, $metrics->maxDrawdown, 1e-9);
        $this->assertEqualsWithDelta(0.5, $metrics->gainWeek, 1e-9);
        // The last month does not count for the trend.
        $this->assertEqualsWithDelta(0, $metrics->momentum, 1e-9);

        // Changes of plus and minus 1% a day are about 16% a year.
        $this->assertEqualsWithDelta(0.159, Metrics::from($this->closes())->volatility, 0.001);
    }

    public function test_forecast_of_one_instrument_matches_a_calculation_by_hand(): void
    {
        $metrics = Metrics::from($this->closes(swing: 0.0125988));
        $this->assertEqualsWithDelta(0.2, $metrics->volatility, 0.0005);
        $outlook = Model::forecast([$metrics])[0];

        // 0.5% safe + 1% premium. Range: exp(ln(1.015) - 0.1^2 / 2 -+ 1.2816 * 0.1) - 1.
        $this->assertEqualsWithDelta(0.015, $outlook->expected, 1e-6);
        $this->assertEqualsWithDelta(-0.1115, $outlook->low, 0.0005);
        $this->assertEqualsWithDelta(0.1480, $outlook->high, 0.0005);
        // Normal distribution at -0.0989.
        $this->assertEqualsWithDelta(0.4606, $outlook->lossProbability, 0.0005);
        $this->assertEqualsWithDelta(0.1, $outlook->balance, 0.0005);
        $this->assertSame(3, $outlook->riskLevel);
    }

    public function test_trend_and_news_move_the_forecast_and_risk_widens_the_range(): void
    {
        $up = Metrics::from($this->closes(growth: 0.001));
        $down = Metrics::from($this->closes(growth: -0.001));
        $wild = Metrics::from($this->closes(growth: 0, swing: 0.03));

        $plain = Model::forecast(['up' => $up, 'down' => $down, 'wild' => $wild]);
        $this->assertGreaterThan($plain['down']->expected, $plain['up']->expected);
        $this->assertGreaterThan($plain['up']->high - $plain['up']->low, $plain['wild']->high - $plain['wild']->low);
        $this->assertSame(5, $plain['wild']->riskLevel);

        $news = Model::forecast(['up' => $up, 'down' => $down, 'wild' => $wild], ['up' => -1.0]);
        $this->assertLessThan($plain['up']->expected, $news['up']->expected);
        $this->assertEquals($plain['down'], $news['down']);
    }

    public function test_backtest_compares_each_forecast_with_what_came_next(): void
    {
        // Five instruments always go up and seven always go down.
        $histories = [];
        for ($i = 0; $i < 12; $i++) {
            foreach ($this->closes(count: 400, growth: $i < 5 ? 0.002 : -0.002) as $day => $close) {
                $histories[$i][date('Y-m-d', $day * 86400)] = $close;
            }
        }
        $result = Backtest::run($histories);

        // Sessions 253, 274, 295, 316 and 337 have another 63 after them, out of 400.
        $this->assertSame(5, $result['months']);
        $this->assertEqualsWithDelta(exp(63 * 0.002) - 1, $result['top_return'], 0.02);
        $this->assertLessThan(0, $result['average_return']);
        $this->assertSame([1.0, 0.0], [(float) $result['top_wins'], (float) $result['top_losses']]);
        $this->assertNull(Backtest::run(array_slice($histories, 0, 3)));
    }

    #[DataProvider('headlines')]
    public function test_tone_of_headlines(string $headline, float $tone): void
    {
        $this->assertSame($tone, Sentiment::score($headline));
    }

    public static function headlines(): array
    {
        return [
            ['Nvidia shares soar to record high', 1.0],
            ['Tesla plunges after earnings miss', -1.0],
            ['Lucros da Galp disparam, mas ações caem', 0.33333333333333331],
            ['Ações do BCP recuam com queda da banca', -1.0],
            ['You can buy this stock cheaply', 0.0],
        ];
    }
}
