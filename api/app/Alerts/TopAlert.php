<?php

namespace App\Alerts;

use App\Mail\TopInvestments;
use App\Models\Alert;
use App\Models\Forecast;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/** Emails the best expected gains within the risk that the user accepts. */
class TopAlert
{
    private const TOP = 5;

    /** An instrument that leaves the top and comes back is news again after this long. */
    private const REMEMBERED_DAYS = 30;

    /**
     * The lock stops two jobs from sending the same alert. The email goes last, so
     * that a failed delivery also undoes the record and a retry sends it.
     */
    public static function send(User $user): ?Alert
    {
        return DB::transaction(function () use ($user) {
            $rule = $user->alertRule()->lockForUpdate()->first();
            if (! $rule?->active) {
                return null;
            }

            $current = fn () => Forecast::current($rule->kind, $rule->max_risk);
            $picks = $current()
                ->where('expected_return', '>=', $rule->min_expected_percent / 100)
                ->orderByDesc('expected_return')->orderBy('id')->limit(self::TOP)->get()->map->summary();
            if ($picks->isEmpty() || ! self::isDue($user, $rule->frequency, $picks)) {
                return null;
            }
            $gainers = $current()->where('gain_month', '>', 0)
                ->orderByDesc('gain_month')->orderBy('id')->limit(self::TOP)->get()->map->summary();

            $alert = $user->alerts()->create(['picks' => $picks, 'gainers' => $gainers, 'sent_at' => now()]);
            Mail::to($user->email)->send(new TopInvestments($alert));

            return $alert;
        });
    }

    private static function isDue(User $user, string $frequency, Collection $picks): bool
    {
        if ($frequency === 'weekly') {
            // Some hours of tolerance, because the daily run does not end at a fixed time.
            return $user->alerts()->where('sent_at', '>', now()->subDays(7)->addHours(12))->doesntExist();
        }

        $known = $user->alerts()->where('sent_at', '>=', now()->subDays(self::REMEMBERED_DAYS))->get()
            ->flatMap(fn (Alert $alert) => array_column($alert->picks, 'symbol'));

        return $picks->pluck('symbol')->diff($known)->isNotEmpty();
    }
}
