<?php

namespace App\ResvPlus;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class ResvPlusServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // 
    }

    public function boot(): void
    {
        // Routes
        Route::middleware('web')->group(base_path('routes/resvplus.php'));

        // Views
        $this->loadViewsFrom(base_path('resources/views'), 'app'); // we write into resources/views/resvplus/*
    }
}
