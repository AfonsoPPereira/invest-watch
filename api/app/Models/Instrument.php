<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['symbol', 'name', 'kind', 'category', 'currency', 'news_query', 'news_language', 'active'])]
class Instrument extends Model
{
    /** Copies config/universe.php to the database. */
    public static function syncUniverse(): void
    {
        $columns = ['name', 'kind', 'category', 'currency', 'news_query', 'news_language'];

        foreach (config('universe') as $symbol => $values) {
            static::updateOrCreate(['symbol' => $symbol], [...array_combine($columns, $values), 'active' => true]);
        }
        static::whereNotIn('symbol', array_keys(config('universe')))->update(['active' => false]);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(Price::class);
    }

    public function news(): HasMany
    {
        return $this->hasMany(News::class);
    }

    public function forecasts(): HasMany
    {
        return $this->hasMany(Forecast::class);
    }
}
