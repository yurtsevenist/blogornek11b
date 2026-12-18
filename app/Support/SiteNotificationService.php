<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\SiteNotification;
use Illuminate\Support\Facades\Notification;

class SiteNotificationService
{
    public function sendToAudience(SiteNotification $notification, string $audience = 'all', ?int $excludeUserId = null): int
    {
        $query = User::where('is_suspended', false);

        if (in_array($audience, ['yönetici', 'editör', 'kullanıcı'], true)) {
            $query->where('role', $audience);
        }
        if ($excludeUserId) {
            $query->where('id', '!=', $excludeUserId);
        }

        $sent = 0;
        $query->orderBy('id')->chunkById(500, function ($users) use ($notification, &$sent) {
            Notification::send($users, $notification);
            $sent += $users->count();
        });

        return $sent;
    }

    public function notifyAdministrators(SiteNotification $notification): int
    {
        return $this->sendToAudience($notification, 'yönetici');
    }
}
