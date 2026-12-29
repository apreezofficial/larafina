<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\User;
use App\Notifications\SecurityAlert;
use Illuminate\Support\Str;
use Throwable;

class SecurityLog
{
    public const SIGNED_IN = 'Signed in';

    public function record(User $user, string $event): void
    {
        $ip = request()->ip();
        $agent = Str::limit((string) request()->userAgent(), 250, '') ?: null;

        // Sign-ins only alert from a device or address not seen before, and never the very first.
        $alert = $event !== self::SIGNED_IN || (
            Activity::query()->where('user_id', $user->id)->where('event', $event)->exists()
            && ! Activity::query()->where(['user_id' => $user->id, 'event' => $event, 'ip' => $ip, 'agent' => $agent])->exists()
        );

        Activity::create(['user_id' => $user->id, 'event' => $event, 'ip' => $ip, 'agent' => $agent]);

        if ($alert) {
            try {
                $user->notify(new SecurityAlert($event === self::SIGNED_IN ? 'New sign-in' : $event, $ip, $agent));
            } catch (Throwable $e) {
                report($e); // a mail outage must not stop someone signing in
            }
        }
    }
}
