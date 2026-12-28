<?php

namespace App\Market;

use Illuminate\Support\Str;

/**
 * Tone of a headline, from -1 (bad) to 1 (good), by counting words. It does not
 * understand context, which is one reason why news weigh little in the forecast.
 */
class Sentiment
{
    // A trailing * matches any ending. Words have no accents.
    private const POSITIVE = 'surge* soar* rally rallies rallied beat beats upgrade* outperform* gain gains gained
        jump* climb* rise rises rose rising record boost* strong stronger growth profit profits bullish tops topped
        rebound* recover* raises raised approval approved win wins
        sobe sobem subiu subida* dispara* lucro lucros recorde* ganha ganham ganho ganhos valoriza* cresce* crescimento
        aumenta* supera* melhora* forte positivo aprovad*';

    private const NEGATIVE = 'plunge* plummet* miss misses missed downgrade* underperform* fall falls fell falling
        drop drops dropped slump* slide* slid tumble* sink sinks sank crash* loss losses lawsuit* sue sues sued
        cut cuts warn* recall* probe* fraud* layoff* weak weaker decline* bearish selloff fear* risk risks bubble
        halt* delay* fine fined slash* tariff*
        cai caem caiu queda* desce* perde* perda* prejuizo* recua* recuo* corta* corte* multa* tomba* afunda*
        desvaloriza* desaba* despede* despedimento* investigad* fraude* fraco negativo pressao risco';

    public static function score(string $headline): float
    {
        $text = Str::lower(Str::ascii($headline));
        $positive = preg_match_all(self::pattern(self::POSITIVE), $text);
        $negative = preg_match_all(self::pattern(self::NEGATIVE), $text);

        return $positive + $negative === 0 ? 0.0 : ($positive - $negative) / ($positive + $negative);
    }

    private static function pattern(string $words): string
    {
        return '/\b(?:'.str_replace('*', '\w*', implode('|', preg_split('/\s+/', $words))).')\b/';
    }
}
