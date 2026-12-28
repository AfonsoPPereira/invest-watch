<?php

namespace App\Market;

use App\Forecasting\ForecastUpdate;
use App\Models\Instrument;
use App\Models\MarketRun;
use App\Models\News;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Sleep;
use Throwable;

/**
 * Downloads prices and news, and updates the forecasts. A source that fails keeps
 * the last good data of that instrument, and the run says which ones failed.
 */
class MarketUpdate
{
    private const NEWS_KEPT_DAYS = 30;

    /** @var array<string, string> */
    private array $failures = [];

    /** @var array<string, array<string, float>> euros for one unit, by currency and date */
    private array $rates = [];

    public function __construct(private YahooPrices $prices, private GoogleNews $news) {}

    /** Runs once a day. Returns null when today's run is done, or another one is going on. */
    public function daily(): ?MarketRun
    {
        return MarketRun::where('status', 'succeeded')->where('started_at', '>=', today())->exists()
            ? null
            : $this->run();
    }

    public function run(): ?MarketRun
    {
        // Expires after 30 minutes in case the process is killed.
        return Cache::lock('market-update', 1800)->get(fn () => $this->update()) ?: null;
    }

    private function update(): MarketRun
    {
        $this->failures = $this->rates = [];
        $run = MarketRun::create(['status' => 'running', 'started_at' => now()]);

        try {
            Instrument::syncUniverse();
            $instruments = Instrument::where('active', true)->orderBy('id')->get();
            $updated = $instruments->filter(fn (Instrument $i) => $this->attempt($i->symbol, fn () => $this->updatePrices($i)));
            if ($updated->count() < $instruments->count() / 2) {
                throw new BadMarketData('most prices failed, so the last forecasts stay');
            }
            foreach ($instruments as $instrument) {
                $this->attempt("$instrument->symbol news", fn () => $this->updateNews($instrument));
            }
            News::where('published_at', '<', now()->subDays(self::NEWS_KEPT_DAYS))->delete();

            $run->fill(['status' => 'succeeded', 'backtest' => ForecastUpdate::run()]);
        } catch (Throwable $error) {
            $run->fill(['status' => 'failed', 'error' => $error->getMessage()]);
            throw $error;
        } finally {
            $run->fill(['failures' => $this->failures, 'finished_at' => now()])->save();
        }

        return $run;
    }

    private function attempt(string $label, callable $work): bool
    {
        // One request at a time, with a pause: the sources are free and shared.
        Sleep::for(300)->milliseconds();
        try {
            $work();

            return true;
        } catch (BadMarketData|ConnectionException $error) {
            $this->failures[$label] = $error->getMessage();

            return false;
        }
    }

    private function updatePrices(Instrument $instrument): void
    {
        $history = $this->prices->history($instrument->symbol, $instrument->currency);
        $rows = $this->inEuros($instrument, $history);
        if (count($rows) < 0.9 * $instrument->prices()->count()) {
            throw new BadMarketData('the history is much shorter than before');
        }

        // Replaced, not appended: each dividend or split changes the adjusted past.
        DB::transaction(function () use ($instrument, $rows) {
            $instrument->prices()->delete();
            foreach (array_chunk($rows, 1000) as $chunk) {
                DB::table('prices')->insert($chunk);
            }
        });
    }

    private function inEuros(Instrument $instrument, array $history): array
    {
        $rates = $instrument->currency === 'EUR' ? null : $this->ratesOf($instrument->currency);
        $rateDates = array_keys($rates ?? []);
        $next = 0;
        $rate = $rates === null ? 1.0 : null;
        $rows = [];
        foreach ($history as $date => $close) {
            // The last exchange rate known on that date.
            while (isset($rateDates[$next]) && $rateDates[$next] <= $date) {
                $rate = $rates[$rateDates[$next++]];
            }
            if ($rate !== null) {
                $rows[] = [
                    'instrument_id' => $instrument->id,
                    'date' => $date,
                    'close' => $close,
                    'close_eur' => $close * $rate,
                ];
            }
        }

        return $rows;
    }

    private function ratesOf(string $currency): array
    {
        // Yahoo leaves the dollar out of the name, and answers USDEUR=X with either one.
        $symbol = $currency === 'USD' ? 'EUR=X' : "{$currency}EUR=X";

        return $this->rates[$currency] ??= $this->prices->history($symbol, 'EUR');
    }

    private function updateNews(Instrument $instrument): void
    {
        $rows = array_map(fn (array $headline) => [
            ...$headline,
            'instrument_id' => $instrument->id,
            'title_hash' => hash('sha256', $headline['title']),
            'sentiment' => Sentiment::score($headline['title']),
        ], $this->news->headlines($instrument->news_query, $instrument->news_language));

        DB::table('news')->insertOrIgnore($rows);
    }
}
