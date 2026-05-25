<?php

use App\Http\Controllers\Api\PluggyBridgeTokenController;
use Illuminate\Support\Facades\Route;

Route::post('/pluggy-bridge/token', [PluggyBridgeTokenController::class, 'store'])
    ->middleware('bridge.secret');
