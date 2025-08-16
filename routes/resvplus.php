<?php

use App\ResvPlus\Http\Controllers\ReceptionController;
use App\ResvPlus\Http\Controllers\WhatsappWebhookController;
use Illuminate\Support\Facades\Route;

/*
| Reception panel (BasicAuth via env)
*/
Route::middleware(['web', function ($req, $next) {
    $u = env('RECEPTION_BASIC_AUTH_USER');
    $p = env('RECEPTION_BASIC_AUTH_PASS');
    if (!$u || !$p) return response('Reception locked', 403);
    if (!isset($_SERVER['PHP_AUTH_USER'])) {
        header('WWW-Authenticate: Basic realm="Reception"');
        return response('Auth required', 401);
    }
    if (!hash_equals($_SERVER['PHP_AUTH_USER'], $u) ||
        !hash_equals($_SERVER['PHP_AUTH_PW'] ?? '', $p)) {
        header('WWW-Authenticate: Basic realm="Reception"');
        return response('Forbidden', 403);
    }
    return $next($req);
}])->group(function () {
    Route::get('/reception', [ReceptionController::class, 'index'])->name('reception.index');
    Route::post('/reception/scan', [ReceptionController::class, 'scan'])->name('reception.scan');
});

/*
| WhatsApp webhook (GET verify + POST events)
*/
Route::match(['GET','POST'], '/webhook/whatsapp', [WhatsappWebhookController::class, 'handle'])
    ->name('webhook.whatsapp');
