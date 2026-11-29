<?php

namespace App\Notifications;

use App\Notifications\Concerns\QueuesOnAuthMail;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueue;

class QueuedVerifyEmail extends VerifyEmail implements ShouldQueue
{
    use QueuesOnAuthMail;
}
