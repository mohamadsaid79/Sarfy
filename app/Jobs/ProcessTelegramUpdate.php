<?php

namespace App\Jobs;

use App\Services\TelegramBotHandler;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessTelegramUpdate implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public array $update
    ) {}

    public function handle(TelegramBotHandler $handler): void
    {
        $handler->handle($this->update);
    }
}
