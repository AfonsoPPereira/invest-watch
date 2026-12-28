<?php

namespace App\Market;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/** Headlines of the last 7 days from the RSS feed of Google News. */
class GoogleNews
{
    private const URL = 'https://news.google.com/rss/search';

    private const EDITIONS = [
        'en' => ['hl' => 'en-US', 'gl' => 'US', 'ceid' => 'US:en'],
        'pt' => ['hl' => 'pt-PT', 'gl' => 'PT', 'ceid' => 'PT:pt-150'],
    ];

    private const MAX_HEADLINES = 40;

    /**
     * @return list<array{title: string, url: string, source: string, published_at: CarbonImmutable}>
     */
    public function headlines(string $query, string $language): array
    {
        $response = Http::timeout(20)
            ->retry(2, 2000, throw: false)
            ->get(self::URL, ['q' => "$query when:7d", ...self::EDITIONS[$language]]);
        $feed = $response->successful()
            ? simplexml_load_string($response->body(), options: LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)
            : false;
        if ($feed === false || ! isset($feed->channel)) {
            throw new BadMarketData("no news (HTTP {$response->status()})");
        }

        $headlines = [];
        foreach ($feed->channel->item as $item) {
            $url = (string) $item->link;
            $source = Str::limit((string) $item->source, 200);
            $date = $this->date((string) $item->pubDate);
            // The link ends up in the interface, so it can only point to Google News.
            if (! $date || ! str_starts_with($url, 'https://news.google.com/')) {
                continue;
            }
            $headlines[] = [
                'title' => Str::limit(Str::beforeLast((string) $item->title, " - $source"), 500),
                'url' => $url,
                'source' => $source,
                'published_at' => $date,
            ];
            if (count($headlines) === self::MAX_HEADLINES) {
                break;
            }
        }

        return $headlines;
    }

    private function date(string $value): ?CarbonImmutable
    {
        try {
            $date = $value === '' ? null : CarbonImmutable::parse($value)->utc();
        } catch (Throwable) {
            return null;
        }

        return $date?->isBetween(now()->subDays(8), now()->addHour()) ? $date : null;
    }
}
