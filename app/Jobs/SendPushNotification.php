<?php

namespace App\Jobs;

use App\Services\FcmService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendPushNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(
        public int $userId,
        public string $title,
        public string $message,
        public array $data = [],
    ) {}

    public function handle(FcmService $fcm): void
    {
        $fcm->sendToUser($this->userId, $this->title, $this->message, $this->data);
    }
}
