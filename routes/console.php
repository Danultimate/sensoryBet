<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\Notifications\NotificationEvaluator;
use App\Services\Odds\OddsMlPipeline;
use App\Services\Odds\OddsMlScorer;
use App\Services\Odds\ModelArtifact;
use App\Services\Odds\Features\FeatureBuilder;
use App\Services\LiveScores\OddsLiveScoresService;
use App\Models\MlPrediction;
use App\Models\Bet;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('odds:ingest {--sport=*} {--markets=h2h} {--regions=us,eu}', function (OddsMlPipeline $pipeline) {
    $sports = array_filter((array) $this->option('sport'));
    $marketsOption = (string) $this->option('markets');
    $markets = array_filter($marketsOption !== '' ? explode(',', $marketsOption) : []);
    $regions = $this->option('regions') ?: null;

    $summary = $pipeline->ingest(
        $sports ?: null,
        $markets ?: null,
        $regions
    );

    $this->info("Ingested {$summary['events']} events and stored {$summary['snapshots']} snapshot(s).");
    $this->line('Sports: '.implode(', ', $summary['sports']));
    $this->line('Markets: '.implode(', ', $summary['markets']));
    $this->line('Regions: '.$summary['regions']);
})->purpose('Pull odds data for the ML pipeline');

Artisan::command('ml:score {--user=*} {--model=v0.1}', function (OddsMlScorer $scorer) {
    $users = array_filter((array) $this->option('user'));
    $model = (string) $this->option('model');

    if (empty($users)) {
        $summary = $scorer->score(null, $model);
        $this->info("Scored {$summary['scored']} bet(s); matched {$summary['matched']}, skipped {$summary['skipped']}.");
        return;
    }

    foreach ($users as $userId) {
        $summary = $scorer->score((int) $userId, $model);
        $this->info("[User {$userId}] Scored {$summary['scored']} bet(s); matched {$summary['matched']}, skipped {$summary['skipped']}.");
    }
})->purpose('Generate ML predictions using consensus odds');

Artisan::command('ml:train {--limit=300}', function (ModelArtifact $artifact, FeatureBuilder $features) {
    $limit = max((int) $this->option('limit'), 50);

    $bets = Bet::whereIn('result', ['won', 'lost'])
        ->orderByDesc('placed_at')
        ->orderByDesc('created_at')
        ->limit($limit)
        ->get();

    $trained = 0;
    foreach ($bets as $bet) {
        $pred = MlPrediction::where('bet_id', $bet->id)
            ->orderByDesc('generated_at')
            ->first();
        if (! $pred) {
            continue;
        }

        $feat = $pred->features ?? [];
        $label = $bet->result === 'won' ? 1 : 0;
        $artifact->update($feat, $label);
        $trained++;
    }

    $this->info("Updated model on {$trained} sample(s).");
})->purpose('Online-train the ML model from settled bets');

Artisan::command('notifications:evaluate', function (NotificationEvaluator $evaluator) {
    $summary = $evaluator->evaluateAll();
    $this->info("Evaluated {$summary['users']} user(s); created {$summary['created']} notification(s).");
})->purpose('Evaluate bankroll notifications');

Schedule::command('odds:ingest')
    ->cron('*/50 * * * *')
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command('ml:score')
    ->everyTenMinutes()
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command('ml:train --limit=300')
    ->hourly()
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command('notifications:evaluate')
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->runInBackground();

Artisan::command('scores:refresh-latest', function (OddsLiveScoresService $service) {
    $sports = Config::get('services.odds_api.default_sports', []);
    $limit = (int) Config::get('services.odds_api.scores_limit', 10);
    $results = $service->refreshLatestResults($sports, $limit);
    $this->info('Cached '.count($results).' latest result(s).');
})->purpose('Refresh latest completed scores for dashboard');

Schedule::command('scores:refresh-latest')
    ->cron('0 */2 * * *')
    ->withoutOverlapping()
    ->runInBackground();
