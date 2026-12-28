<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['active', 'kind', 'max_risk', 'min_expected_percent', 'frequency'])]
class AlertRule extends Model
{
    protected function casts(): array
    {
        return ['active' => 'boolean', 'max_risk' => 'integer', 'min_expected_percent' => 'float'];
    }
}
