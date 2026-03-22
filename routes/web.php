<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\LiveScoresController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\BetHistoryController;
use App\Http\Controllers\BankrollController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\TrendsController;
use App\Http\Controllers\WatchlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landing');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard/live-scores', [LiveScoresController::class, 'index'])->name('dashboard.live-scores');
    Route::get('/bets', [BetHistoryController::class, 'index'])->name('bets.index');
    Route::get('/bets/export', [BetHistoryController::class, 'export'])->name('bets.export');
    Route::get('/bankroll', [BankrollController::class, 'index'])->name('bankroll.index');
    Route::post('/bankroll', [BankrollController::class, 'store'])->name('bankroll.store');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/latest', [NotificationController::class, 'latest'])->name('notifications.latest');
    Route::post('/notifications/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::get('/imports/manual', [ImportController::class, 'manual'])->name('imports.manual');
    Route::post('/imports/manual', [ImportController::class, 'manualStore'])->name('imports.manual.store');
    Route::post('/imports', [ImportController::class, 'store'])->name('imports.store');
    Route::get('/trends', [TrendsController::class, 'index'])->name('trends');
    Route::get('/bet-simulator', fn () => view('bet-simulator'))->name('bet-simulator');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/preferences', [ProfileController::class, 'preferences'])->name('preferences.edit');
    Route::patch('/preferences', [ProfileController::class, 'updatePreferences'])->name('preferences.update');

    Route::post('/billing/checkout/{plan}/{interval}', [BillingController::class, 'checkout'])
        ->whereIn('plan', ['pro', 'elite'])
        ->whereIn('interval', ['monthly', 'annual'])
        ->name('billing.checkout');

    Route::get('/billing/success', [BillingController::class, 'success'])->name('billing.success');
    Route::get('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');

    Route::get('/watchlist', [WatchlistController::class, 'index'])->name('watchlist.index');
    Route::post('/watchlist', [WatchlistController::class, 'store'])->name('watchlist.store');
    Route::delete('/watchlist/{entry}', [WatchlistController::class, 'destroy'])->name('watchlist.destroy');
    Route::get('/watchlist/value-hits', [WatchlistController::class, 'valueHits'])->name('watchlist.value-hits');
    Route::get('/watchlist/clv', [WatchlistController::class, 'clv'])->name('watchlist.clv');
});

Route::post('/stripe/webhook', [StripeWebhookController::class, 'handle'])->name('stripe.webhook');

require __DIR__.'/auth.php';
