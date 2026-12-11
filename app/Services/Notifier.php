<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\User;

class Notifier
{
    public static function customer(?User $user, string $type, string $title, ?string $body = null, ?string $url = null): void
    {
        if (! $user) return;
        AppNotification::create(['user_id' => $user->id, 'audience' => 'customer', 'type' => $type, 'title' => $title, 'body' => $body, 'url' => $url]);
    }

    /** Visible to every admin and staff member. */
    public static function team(string $type, string $title, ?string $body = null, ?string $url = null): void
    {
        AppNotification::create(['user_id' => null, 'audience' => 'admin', 'type' => $type, 'title' => $title, 'body' => $body, 'url' => $url]);
    }
}
