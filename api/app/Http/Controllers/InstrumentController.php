<?php

namespace App\Http\Controllers;

use App\Models\Instrument;

class InstrumentController
{
    public function __invoke(Instrument $instrument): array
    {
        return [
            'prices' => $instrument->prices()->where('date', '>=', now()->subYear())
                ->orderBy('date')->get(['date', 'close_eur'])
                ->map(fn ($price) => [$price->date, (float) $price->close_eur]),
            'news' => $instrument->news()->where('published_at', '>=', now()->subDays(7))
                ->latest('published_at')->limit(6)->get(['title', 'url', 'source', 'sentiment', 'published_at']),
        ];
    }
}
