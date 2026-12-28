<?php

use App\Http\Controllers\AlertRuleController;
use App\Http\Controllers\InstrumentController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// In the web group, because sessions are cookies.
Route::prefix('api')->group(function () {
    Route::get('ranking', RankingController::class);
    Route::get('instruments/{instrument:symbol}', InstrumentController::class);

    Route::get('session', [SessionController::class, 'show']);
    Route::delete('session', [SessionController::class, 'destroy']);
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('session', [SessionController::class, 'store']);
        Route::post('users', [UserController::class, 'store']);
    });

    Route::middleware('auth')->group(function () {
        Route::get('alert-rule', [AlertRuleController::class, 'show']);
        Route::put('alert-rule', [AlertRuleController::class, 'update']);
    });
});

// The built web app. In development, Vite serves it instead.
Route::get('/', function () {
    abort_unless(is_file(public_path('index.html')), 404);

    return response()->file(public_path('index.html'), ['Cache-Control' => 'no-cache']);
});
