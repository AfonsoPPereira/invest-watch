<?php

namespace App\Http\Controllers;

use App\Models\Forecast;
use App\Models\MarketRun;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RankingController
{
    private const SORTS = ['balance', 'expected_return', 'gain_week', 'gain_month', 'gain_year'];

    public function __invoke(Request $request): array
    {
        $filters = $request->validate([
            'sort' => ['required', Rule::in(self::SORTS)],
            'kind' => ['nullable', Rule::in(['etf', 'stock'])],
            'max_risk' => ['nullable', 'integer', 'between:1,5'],
        ]);
        $forecasts = Forecast::current($filters['kind'] ?? null, (int) ($filters['max_risk'] ?? 5))
            ->orderByDesc($filters['sort'])->orderBy('id')->limit(10)->get();
        $run = MarketRun::where('status', 'succeeded')->latest('started_at')->first();

        return [
            'updated_at' => $run?->finished_at,
            'backtest' => $run?->backtest,
            'items' => $forecasts->map->summary(),
        ];
    }
}
