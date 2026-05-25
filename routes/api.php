<?php

use App\Http\Controllers\Api\PluggyBridgeTokenController;
use App\Http\Controllers\Api\PluggySyncController;
use Illuminate\Support\Facades\Route;

Route::post('/pluggy-bridge/token', [PluggyBridgeTokenController::class, 'store'])
    ->middleware('bridge.secret');

Route::middleware('auth')->group(function () {
    Route::post('/pluggy/sync', [PluggySyncController::class, 'store'])->name('api.pluggy.sync');
});
