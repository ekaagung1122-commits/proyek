<?php

namespace App\Services;

use App\Models\DeviceToken;
use Google\Client as GoogleClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pengirim push notification Firebase Cloud Messaging (HTTP v1).
 *
 * Kredensial memakai service account yang sudah tersedia untuk App Check
 * (FIREBASE_CREDENTIALS di .env).
 */
class FcmService
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    /**
     * Kirim notifikasi ke satu device token.
     *
     * @return bool true jika FCM menerima pesan.
     */
    public function sendToToken(
        string $deviceToken,
        string $title,
        string $message,
        array $data = [],
        ?string $channelId = 'summitgo_default',
    ): bool {
        $projectId = $this->projectId();

        if (! $projectId || ! $this->credentialsPath()) {
            Log::warning('FCM: FIREBASE_PROJECT_ID / kredensial belum dikonfigurasi.');

            return false;
        }

        try {
            $accessToken = $this->accessToken();
        } catch (\Throwable $e) {
            Log::error('FCM: gagal mendapatkan access token: '.$e->getMessage());

            return false;
        }

        $payload = [
            'message' => [
                'token' => $deviceToken,
                'notification' => [
                    'title' => $title,
                    'body' => $message,
                ],
                'data' => $this->stringifyData($data),
                'android' => [
                    'priority' => 'high',
                    'notification' => [
                        'channel_id' => $channelId,
                        'sound' => 'default',
                        'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                    ],
                ],
                'apns' => [
                    'payload' => [
                        'aps' => [
                            'sound' => 'default',
                            'badge' => 1,
                        ],
                    ],
                ],
            ],
        ];

        try {
            $response = Http::withToken($accessToken)
                ->acceptJson()
                ->timeout(15)
                ->post(
                    "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send",
                    $payload
                );

            if ($response->successful()) {
                return true;
            }

            Log::warning('FCM: pengiriman gagal', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            if ($this->isUnregistered($response->status(), $response->body())) {
                DeviceToken::where('token', $deviceToken)->delete();
            }

            return false;
        } catch (\Throwable $e) {
            Log::error('FCM: exception saat mengirim: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Kirim notifikasi ke seluruh device milik user.
     */
    public function sendToUser(int $userId, string $title, string $message, array $data = []): void
    {
        DeviceToken::where('user_id', $userId)
            ->get()
            ->each(function (DeviceToken $device) use ($title, $message, $data) {
                $this->sendToToken($device->token, $title, $message, $data);
            });
    }

    private function accessToken(): string
    {
        $cacheKey = 'fcm:access_token:'.$this->projectId();

        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $client = new GoogleClient;
        $client->setAuthConfig($this->credentialsPath());
        $client->addScope(self::SCOPE);

        $token = $client->fetchAccessTokenWithAssertion();

        if (! is_array($token) || empty($token['access_token'])) {
            throw new \RuntimeException('Access token FCM tidak ditemukan.');
        }

        $ttl = max(60, ((int) ($token['expires_in'] ?? 3600)) - 300);
        Cache::put($cacheKey, $token['access_token'], $ttl);

        return $token['access_token'];
    }

    private function projectId(): ?string
    {
        $projectId = config('services.firebase.project_id')
            ?? env('FIREBASE_PROJECT_ID');

        return $projectId ?: null;
    }

    private function credentialsPath(): ?string
    {
        $path = config('services.firebase.credentials')
            ?? env('FIREBASE_CREDENTIALS', 'storage/app/firebase/service-account.json');

        if (! $path) {
            return null;
        }

        return str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\\/]/', $path)
            ? $path
            : base_path($path);
    }

    /**
     * FCM hanya menerima value data berupa string.
     */
    private function stringifyData(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            } elseif (is_array($value) || is_object($value)) {
                $value = json_encode($value);
            }

            $result[(string) $key] = (string) $value;
        }

        return $result;
    }

    private function isUnregistered(int $status, string $body): bool
    {
        return $status === 404
            || str_contains($body, 'UNREGISTERED')
            || str_contains($body, 'INVALID_ARGUMENT');
    }
}
