<?php

namespace App\Providers;

use App\Events\BetCreated;
use App\Events\UserLoggedIn;
use App\Listeners\TriggerMlJobsForBet;
use App\Listeners\TriggerOddsAndScoringOnLogin;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(BetCreated::class, [TriggerMlJobsForBet::class, 'handle']);
        Event::listen(UserLoggedIn::class, [TriggerOddsAndScoringOnLogin::class, 'handle']);

        View::composer('*', function ($view) {
            $user = Auth::user();
            $currency = strtoupper($user?->preferred_currency ?? 'USD');

            $symbol = match ($currency) {
                'EUR' => '€',
                'GBP' => '£',
                default => '$',
            };

            $view->with('preferredCurrency', $currency)
                ->with('currencySymbol', $symbol);
        });

        View::composer('layouts.navigation', function ($view) {
            if (! Auth::check()) {
                $view->with('notificationBell', [
                    'unread' => 0,
                    'recent' => collect(),
                ]);
                return;
            }

            $user = Auth::user();
            $recent = Notification::query()
                ->where('notifiable_type', $user::class)
                ->where('notifiable_id', $user->id)
                ->orderByDesc('created_at')
                ->limit(10)
                ->get();

            $unread = Notification::query()
                ->where('notifiable_type', $user::class)
                ->where('notifiable_id', $user->id)
                ->whereNull('read_at')
                ->count();

            $view->with('notificationBell', [
                'unread' => $unread,
                'recent' => $recent,
            ]);
        });
    }
}
