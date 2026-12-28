<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['status', 'failures', 'backtest', 'error', 'started_at', 'finished_at'])]
class MarketRun extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'failures' => 'array',
            'backtest' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}
