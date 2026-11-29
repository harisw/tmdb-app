<?php

namespace App\Notifications\Concerns;

use Illuminate\Bus\Queueable;

trait QueuesOnAuthMail
{
    use Queueable;

    public const QUEUE = 'auth-mail';

    public int $tries = 3;

    public int $timeout = 30;

    /** @var list<int> */
    public array $backoff = [10, 30];

    /**
     * @return array<string, string>
     */
    public function viaQueues(): array
    {
        return ['mail' => self::QUEUE];
    }
}
