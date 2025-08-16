<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Response;
use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

# WhatsApp webhook verification (GET)
Route::get("/webhook/whatsapp", function (Request $request) {
    $mode      = $request->query("hub_mode") ?? $request->query("hub.mode");
    $token     = $request->query("hub_verify_token") ?? $request->query("hub.verify_token");
    $challenge = $request->query("hub_challenge") ?? $request->query("hub.challenge");

    if ($mode === "subscribe" && $token === env("WA_VERIFY_TOKEN")) {
        return Response::make((string)$challenge, 200, ["Content-Type" => "text/plain"]);
    }
    return Response::make("Forbidden", 403);
});

# Reception page with Basic Auth gate
Route::get("/reception", function (Request $request) {
    $user = (string) env("RECEPTION_BASIC_AUTH_USER", "");
    $pass = (string) env("RECEPTION_BASIC_AUTH_PASS", "");

    $hdr = $request->header("Authorization");
    $ok = false;
    if ($hdr && str_starts_with($hdr, "Basic ")) {
        $decoded = base64_decode(substr($hdr, 6), true) ?: "";
        $ok = hash_equals($user.":".$pass, $decoded);
    }
    if (!$ok) {
        return Response::make("Unauthorized", 401, ["WWW-Authenticate" => "Basic realm=\"Reception\""]);
    }

    return view("reception.scan");
});
