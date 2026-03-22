<?php

namespace App\Listeners;

use App\Events\BetCreated;
use App\Jobs\RunArtisanCommand;
use Illuminate\Contracts\Queue\ShouldQueue;

class TriggerMlJobsForBet implements ShouldQueue
{
    public function handle(BetCreated $event): void
    {
        RunArtisanCommand::dispatch('ml:score', [
            '--user' => [$event->bet->user_id],
        ]);

        RunArtisanCommand::dispatch('ml:train', [
            '--limit' => 300,
        ]);
    }
}

