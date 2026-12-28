<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Forecast extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'price_date' => 'date:Y-m-d'];
    }

    public function instrument(): BelongsTo
    {
        return $this->belongsTo(Instrument::class);
    }

    /** The forecasts of the last valid run, within a kind and a risk limit. */
    #[Scope]
    protected function current(Builder $query, ?string $kind = null, int $maxRisk = 5): void
    {
        $query->with('instrument')
            ->where('date', static::query()->toBase()->max('date'))
            ->where('risk_level', '<=', $maxRisk)
            ->whereHas('instrument', fn (Builder $instrument) => $instrument
                ->when($kind, fn (Builder $q) => $q->where('kind', $kind)));
    }

    /** What the API, the emails and the sent alerts show. */
    public function summary(): array
    {
        return [
            'symbol' => $this->instrument->symbol,
            'name' => $this->instrument->name,
            'kind' => $this->instrument->kind,
            'category' => $this->instrument->category,
            ...$this->only([
                'expected_return', 'low_return', 'high_return', 'loss_probability', 'volatility', 'max_drawdown',
                'risk_level', 'momentum', 'news_score', 'news_count', 'gain_week', 'gain_month', 'gain_year',
            ]),
            'price_date' => $this->price_date->toDateString(),
        ];
    }
}
