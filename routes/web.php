<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Api\PluggySyncController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReceivableController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\Settings\PluggyBridgeController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/password/change', [PasswordController::class, 'show'])->name('password.change');
    Route::post('/password/change', [PasswordController::class, 'update'])->name('password.update');

    Route::middleware('password.changed')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
        Route::post('/accounts/{account}/visibility', [AccountController::class, 'toggleVisibility'])
            ->name('accounts.visibility');

        Route::post('/api/pluggy/sync', [PluggySyncController::class, 'store'])->name('api.pluggy.sync');

        Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');

        Route::get('/budgets', [BudgetController::class, 'index'])->name('budgets.index');
        Route::post('/budgets', [BudgetController::class, 'store'])->name('budgets.store');
        Route::delete('/budgets/{budget}', [BudgetController::class, 'destroy'])->name('budgets.destroy');

        Route::get('/receivables', [ReceivableController::class, 'index'])->name('receivables.index');
        Route::post('/receivables', [ReceivableController::class, 'store'])->name('receivables.store');
        Route::patch('/receivables/{receivable}/receive', [ReceivableController::class, 'markReceived'])->name('receivables.receive');
        Route::delete('/receivables/{receivable}', [ReceivableController::class, 'destroy'])->name('receivables.destroy');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

        Route::prefix('settings')->name('settings.')->group(function () {
            Route::get('/pluggy-bridge', [PluggyBridgeController::class, 'show'])
                ->name('pluggy-bridge.show');
            Route::post('/pluggy-bridge/secret', [PluggyBridgeController::class, 'regenerate'])
                ->name('pluggy-bridge.regenerate');
            Route::post('/pluggy-bridge/renew', [PluggyBridgeController::class, 'renewNow'])
                ->name('pluggy-bridge.renew');
        });
    });
});
