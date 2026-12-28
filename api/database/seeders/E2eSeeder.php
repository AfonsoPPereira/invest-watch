<?php

namespace Database\Seeders;

use App\Forecasting\ForecastUpdate;
use App\Models\Instrument;
use App\Models\MarketRun;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Invented prices for the end-to-end tests, which never call the real sources. */
class E2eSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('prices')->exists()) {
            throw new RuntimeException('Only for an empty database.');
        }

        mt_srand(1);
        Instrument::syncUniverse();
        $start = now()->subMinute();
        foreach (Instrument::orderBy('id')->get() as $index => $instrument) {
            $swing = 0.003 + $index * 0.0004;
            $close = 100.0;
            $rows = [];
            for ($day = 499; $day >= 1; $day--) {
                $close *= exp(0.0003 + $swing * (mt_rand() / mt_getrandmax() - 0.5) * 3.46);
                $rows[] = [
                    'instrument_id' => $instrument->id, 'date' => today()->subDays($day)->toDateString(),
                    'close' => $close, 'close_eur' => $close,
                ];
            }
            DB::table('prices')->insert($rows);
        }
        MarketRun::create([
            'status' => 'succeeded', 'failures' => [], 'backtest' => ForecastUpdate::run(),
            'started_at' => $start, 'finished_at' => now(),
        ]);
    }
}
