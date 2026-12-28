<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Written in bulk by MarketUpdate. The key is instrument and date, so do not save() one. */
class Price extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = null;
}
