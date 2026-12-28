<?php

namespace App\Jobs;

use App\Alerts\TopAlert;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendTopAlert implements ShouldQueue
{
    use Queueable;

    // The mail server may be down for a while.
    public int $tries = 6;

    public array $backoff = [60, 300, 900, 3600, 7200];

    public bool $deleteWhenMissingModels = true;

    public function __construct(public User $user) {}

    public function handle(): void
    {
        TopAlert::send($this->user);
    }

    public static function dispatchToAll(): int
    {
        $users = User::whereRelation('alertRule', 'active', true)->get();
        $users->each(fn (User $user) => self::dispatch($user));

        return $users->count();
    }
}
