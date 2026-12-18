<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\SystemActivityNotification;

class SystemActivityNotifier
{
    public function notifyAll(string $title, string $message, string $url): void
    {
        User::query()->eachById(function (User $user) use ($title, $message, $url): void {
            $user->notify(new SystemActivityNotification($title, $message, $url));
        });
    }
}
