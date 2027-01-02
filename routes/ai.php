<?php

use App\AiConnection\Controllers\ConnectAiAppController;
use App\AiConnection\Controllers\ShowConnectAiAppController;
use App\AiConnection\Middleware\UseAiConnection;
use App\Http\Middleware\AddRequestContext;
use App\Mcp\MomCrmServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Passport\Http\Controllers\AccessTokenController;
use Laravel\Passport\Http\Controllers\DenyAuthorizationController;

// What AI apps such as Claude ask MomCRM. laravel/mcp loads this file itself,
// outside the web group.
Mcp::web('/mcp', MomCrmServer::class)
    ->middleware(['auth:api', 'throttle:mcp', UseAiConnection::class, AddRequestContext::class])
    ->name('mcp');

// How an app finds out where to sign people in, and makes itself known.
Route::middleware('throttle:ai-app-sign-in')->group(fn () => Mcp::oauthRoutes());

// Only the parts of Passport that this needs, under the names it expects.
Route::prefix('oauth')->name('passport.')->group(function () {
    Route::post('token', [AccessTokenController::class, 'issueToken'])
        ->middleware('throttle:ai-app-sign-in')
        ->name('token');

    // An app that is let in stays in, so both the question and the answer
    // need someone who confirmed it's them, not just an open browser.
    Route::middleware(['web', 'auth', 'verified', 'password.confirm'])->group(function () {
        Route::get('authorize', ShowConnectAiAppController::class)->name('authorizations.authorize');
        Route::post('authorize', ConnectAiAppController::class)->name('authorizations.approve');
    });

    Route::delete('authorize', [DenyAuthorizationController::class, 'deny'])
        ->middleware(['web', 'auth'])
        ->name('authorizations.deny');
});
