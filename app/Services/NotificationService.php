<?php

namespace App\Services;

use App\Jobs\SendPushNotification;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Support\Facades\Log;

/**
 * Pembungkus pengiriman notifikasi:
 * 1. Simpan ke tabel notifications (in-app).
 * 2. Antrekan push FCM ke seluruh device user.
 */
class NotificationService
{
    public static function send(
        User|int|null $user,
        string $title,
        string $message,
        string $type = 'system',
        array $data = [],
    ): void {
        if ($user instanceof User) {
            $user = $user->id;
        }

        if (! $user) {
            return;
        }

        try {
            $userModel = User::find($user);

            if (! $userModel) {
                return;
            }

            $userModel->notify(new SystemNotification($title, $message, $type, $data));
        } catch (\Throwable $e) {
            Log::error('NotificationService: gagal menyimpan notifikasi: '.$e->getMessage());
        }

        try {
            SendPushNotification::dispatch(
                (int) $user,
                $title,
                $message,
                array_merge($data, ['type' => $type]),
            )->afterCommit();
        } catch (\Throwable $e) {
            Log::error('NotificationService: gagal mengantrekan push: '.$e->getMessage());
        }
    }

    /**
     * Kirim pengumuman ke banyak user sekaligus (dipakai broadcast admin).
     */
    public function broadcastToUsers(
        iterable $userIds,
        string $title,
        string $message,
        string $type = 'broadcast',
        array $data = [],
    ): int {
        $count = 0;

        foreach ($userIds as $userId) {
            self::send((int) $userId, $title, $message, $type, $data);
            $count++;
        }

        return $count;
    }
}
