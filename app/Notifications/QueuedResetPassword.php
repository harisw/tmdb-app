<?php

namespace App\Notifications;

use App\Notifications\Concerns\QueuesOnAuthMail;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Queue\ShouldQueue;

class QueuedResetPassword extends ResetPassword implements ShouldQueue
{
    use QueuesOnAuthMail;
}
