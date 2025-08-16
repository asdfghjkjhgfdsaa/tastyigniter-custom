<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------|
| API Routes                                                               |
|--------------------------------------------------------------------------|
*/

Route::post('/reception/validate', function (Request $request) {
    $token = (string) $request->input('token', '');
    $isValid = (bool) preg_match('/^[A-Fa-f0-9]{8,}$/', $token);

    return response()->json([
        'valid' => $isValid,
        'token' => $token,
    ]);
});
