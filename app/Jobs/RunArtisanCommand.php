<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class RunArtisanCommand implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Restrict which commands can be executed by this job.
     *
     * @var string[]
     */
    private const ALLOWED = [
        'odds:ingest',
        'ml:score',
        'ml:train',
    ];

    /**
     * @param  array<string, mixed>  $options
     */
    public function __construct(
        protected string $command,
        protected array $options = []
    ) {
    }

    public function handle(): void
    {
        if (! in_array($this->command, self::ALLOWED, true)) {
            Log::warning('RunArtisanCommand blocked unsupported command.', [
                'command' => $this->command,
                'options' => $this->options,
            ]);

            return;
        }

        Artisan::call($this->command, $this->options);

        Log::info('RunArtisanCommand executed.', [
            'command' => $this->command,
            'options' => $this->options,
        ]);
    }
}

