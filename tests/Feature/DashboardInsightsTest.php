<?php

namespace Tests\Feature;

use App\Models\Bet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardInsightsTest extends TestCase
{
    use RefreshDatabase;

    public function test_edge_market_insight_is_rendered(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'subscription_plan' => 'pro',
            'subscription_status' => 'active',
        ]);

        // Strong positive edge: 4/5 wins at odds 2.0 (implied 50%, win rate 80% -> edge 30%)
        Bet::factory()->for($user)->count(4)->create([
            'market' => 'Value Market',
            'result' => 'won',
            'odds' => 2.0,
            'stake' => 50,
            'profit' => 50,
        ]);

        Bet::factory()->for($user)->create([
            'market' => 'Value Market',
            'result' => 'lost',
            'odds' => 2.0,
            'stake' => 50,
            'profit' => -50,
        ]);

        // Another market to ensure ordering logic
        Bet::factory()->for($user)->create([
            'market' => 'Low Edge',
            'result' => 'lost',
            'odds' => 1.5,
            'stake' => 20,
            'profit' => -20,
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Edge detected on Value Market');
    }
}

