<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['picks', 'gainers', 'sent_at'])]
class Alert extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['picks' => 'array', 'gainers' => 'array', 'sent_at' => 'datetime'];
    }
}
