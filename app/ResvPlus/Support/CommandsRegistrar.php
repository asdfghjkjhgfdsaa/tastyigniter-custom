<?php

namespace App\ResvPlus\Support;

use App\ResvPlus\Console\BackfillAndSend;
use App\ResvPlus\Console\RunTimers;
use Illuminate\Support\ServiceProvider;

class CommandsRegistrar extends ServiceProvider
{
    public function register(): void {}
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([BackfillAndSend::class, RunTimers::class]);
        }
    }
}
