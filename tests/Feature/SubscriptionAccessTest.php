<?php

namespace Tests\Feature;

use App\Models\Bet;
use App\Models\MlPrediction;
use App\Models\User;
use App\Services\LiveScores\OddsLiveScoresService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_live_scores_requires_paid_plan(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'subscription_plan' => 'free',
            'subscription_status' => 'inactive',
        ]);

        $response = $this->actingAs($user)->getJson(route('dashboard.live-scores'));

        $response->assertStatus(403);
    }

    public function test_live_scores_allows_paid_plan(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'subscription_plan' => 'pro',
            'subscription_status' => 'active',
        ]);

        $mock = $this->createMock(OddsLiveScoresService::class);
        $mock->method('fetch')->willReturn([
            [
                'home' => ['name' => 'Team A', 'score' => 1],
                'away' => ['name' => 'Team B', 'score' => 0],
                'sport' => 'soccer',
                'start_time' => now()->toIso8601String(),
            ],
        ]);
        $this->app->instance(OddsLiveScoresService::class, $mock);

        $response = $this->actingAs($user)->getJson(route('dashboard.live-scores'));

        $response->assertOk();
        $response->assertJsonStructure(['data']);
    }

    public function test_predictions_hidden_for_pro_plan(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'subscription_plan' => 'pro',
            'subscription_status' => 'active',
        ]);

        $bet = Bet::factory()->for($user)->create([
            'stake' => 10,
            'profit' => 5,
            'result' => 'won',
        ]);

        MlPrediction::create([
            'bet_id' => $bet->id,
            'market' => 'test',
            'model_version' => 'v1',
            'predicted_win_prob' => 0.8,
            'implied_prob' => 0.5,
            'edge' => 0.3,
            'generated_at' => now(),
            'features' => [],
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Upgrade for predictions');
        $response->assertDontSee('ML 80.0%');
    }
}

