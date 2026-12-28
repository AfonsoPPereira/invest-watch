<?php

namespace Tests\Feature;

use App\Market\BadMarketData;
use App\Market\MarketUpdate;
use App\Models\Forecast;
use App\Models\Instrument;
use App\Models\MarketRun;
use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\MarketData;
use Tests\TestCase;

class MarketUpdateTest extends TestCase
{
    use MarketData, RefreshDatabase;

    /** @var array<string, mixed> answers that replace the default ones */
    private array $answers = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['universe' => [
            'AAA' => ['Aaa', 'stock', 'Teste', 'EUR', 'Aaa', 'pt'],
            'BBB' => ['Bbb', 'etf', 'Teste', 'USD', 'Bbb', 'en'],
            'CCC' => ['Ccc', 'etf', 'Teste', 'EUR', 'Ccc', 'en'],
        ]]);
        $this->fakeSources(fn (string $symbol) => $this->answers[$symbol] ?? Http::response(match ($symbol) {
            'EUR=X' => $this->chart('EUR=X', 'EUR', array_fill(0, 300, 0.5)),
            'BBB' => $this->chart('BBB', 'USD', $this->closes()),
            default => $this->chart($symbol, 'EUR', $this->closes()),
        }), feed: <<<XML
            <rss><channel>
              <item><title>Lucros da Aaa sobem - Jornal</title><source>Jornal</source>
                <link>https://news.google.com/a</link><pubDate>{$this->rfc(now()->subDay())}</pubDate></item>
              <item><title>Link estranho - Mau</title><source>Mau</source>
                <link>javascript:alert(1)</link><pubDate>{$this->rfc(now()->subDay())}</pubDate></item>
              <item><title>Antiga - Jornal</title><source>Jornal</source>
                <link>https://news.google.com/b</link><pubDate>{$this->rfc(now()->subYear())}</pubDate></item>
            </channel></rss>
            XML);
    }

    private function rfc($date): string
    {
        return $date->toRfc2822String();
    }

    private function update(): ?MarketRun
    {
        return app(MarketUpdate::class)->run();
    }

    private function pricesOf(string $symbol)
    {
        return Instrument::firstWhere('symbol', $symbol)->prices();
    }

    public function test_imports_prices_in_euros_news_and_forecasts(): void
    {
        $run = $this->update();

        $this->assertSame('succeeded', $run->status);
        $this->assertSame([], $run->failures);
        $this->assertSame(3, Forecast::count());
        $this->assertSame(300, $this->pricesOf('BBB')->count());
        $first = $this->pricesOf('BBB')->orderBy('date')->first();
        $this->assertSame([100.0, 50.0], [(float) $first->close, (float) $first->close_eur]);

        // Only the recent headline with a safe link.
        $this->assertSame(3, News::count());
        $news = News::first();
        $this->assertSame(['Lucros da Aaa sobem', 'Jornal', 1.0], [$news->title, $news->source, $news->sentiment]);
    }

    public function test_running_twice_changes_nothing(): void
    {
        $this->update();
        $snapshot = fn () => [
            DB::table('prices')->orderBy('instrument_id')->orderBy('date')->get()->toArray(),
            Forecast::orderBy('instrument_id')->get()->map->summary()->all(),
            News::count(),
        ];
        $before = $snapshot();
        $this->update();

        $this->assertEquals($before, $snapshot());
    }

    public function test_a_bad_answer_keeps_the_good_prices(): void
    {
        $this->update();
        $closes = $this->closes();
        $bad = [
            'wrong currency' => $this->chart('AAA', 'USD', $closes),
            'missed split' => $this->chart('AAA', 'EUR', [...$closes, end($closes) / 10]),
            'negative price' => $this->chart('AAA', 'EUR', [...$closes, -1]),
            'short history' => $this->chart('AAA', 'EUR', array_slice($closes, -100)),
            'other shape' => ['chart' => ['result' => null]],
        ];
        foreach ($bad as $case => $answer) {
            $this->answers['AAA'] = Http::response($answer);
            $run = $this->update();
            $this->assertSame(['AAA'], array_keys($run->failures), $case);
            $this->assertSame(300, $this->pricesOf('AAA')->count(), $case);
        }
        // Its last prices are recent, so it is still in the ranking.
        $this->assertSame(3, Forecast::count());
    }

    public function test_a_run_where_most_prices_fail_keeps_the_forecasts_and_is_tried_again(): void
    {
        $this->update();
        $this->travel(1)->days();
        $this->answers = ['AAA' => Http::response('', 500), 'BBB' => Http::response('', 500)];

        try {
            app(MarketUpdate::class)->daily();
            $this->fail('The run should fail.');
        } catch (BadMarketData) {
        }
        $this->assertSame('failed', MarketRun::latest('id')->first()->status);
        $this->assertSame([today()->subDay()->toDateString()], Forecast::distinct()->pluck('date')->map->toDateString()->all());

        $this->answers = [];
        $this->assertSame('succeeded', app(MarketUpdate::class)->daily()->status);
        $this->assertNull(app(MarketUpdate::class)->daily());
    }

    public function test_the_price_of_an_open_session_is_not_a_closing_price(): void
    {
        $this->travelTo(today()->setTime(15, 0));
        $chart = $this->chart('AAA', 'EUR', $this->closes(), [
            'currentTradingPeriod' => ['regular' => ['end' => today()->setTime(16, 30)->timestamp]],
        ]);
        $chart['chart']['result'][0]['timestamp'][] = now()->timestamp;
        $chart['chart']['result'][0]['indicators']['adjclose'][0]['adjclose'][] = 120.0;
        $this->answers['AAA'] = Http::response($chart);
        $this->update();

        $this->assertSame(today()->subDay()->toDateString(), $this->pricesOf('AAA')->max('date'));
    }

    public function test_an_instrument_without_recent_prices_leaves_the_ranking(): void
    {
        $this->update();
        $this->travel(15)->days();
        $this->answers['AAA'] = Http::response('', 404);
        $this->update();

        $this->assertSame(['BBB', 'CCC'], Forecast::current()->get()->pluck('instrument.symbol')->sort()->values()->all());
    }
}
