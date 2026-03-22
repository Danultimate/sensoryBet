<?php

namespace App\Listeners;

use App\Events\UserLoggedIn;
use App\Jobs\RunArtisanCommand;
use Illuminate\Contracts\Queue\ShouldQueue;

class TriggerOddsAndScoringOnLogin implements ShouldQueue
{
    public function handle(UserLoggedIn $event): void
    {
        if (app()->environment('testing')) {
            return;
        }

        RunArtisanCommand::dispatch('odds:ingest');

        RunArtisanCommand::dispatch('ml:score', [
            '--user' => [$event->user->id],
        ]);
    }
}

