<?php

namespace App\ResvPlus\Console;

use Illuminate\Console\Command;

class BackfillAndSend extends Command
{
    protected $signature = 'resvplus:backfill-send {--date=} {--limit=50}';
    protected $description = 'Backfill reservations and send WhatsApp messages (stub)';

    public function handle(): int
    {
        $this->info('resvplus:backfill-send command is registered.');
        return self::SUCCESS;
    }
}
