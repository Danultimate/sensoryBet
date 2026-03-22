<?php

namespace Tests\Feature;

use App\Models\Bet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardMarketSortingTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_sort_markets_by_edge_desc(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        // High edge market
        Bet::factory()->for($user)->count(4)->create([
            'market' => 'High Edge',
            'result' => 'won',
            'odds' => 2.0,
            'stake' => 20,
            'profit' => 20,
        ]);
        Bet::factory()->for($user)->create([
            'market' => 'High Edge',
            'result' => 'lost',
            'odds' => 2.0,
            'stake' => 20,
            'profit' => -20,
        ]);

        // Lower edge market
        Bet::factory()->for($user)->count(3)->create([
            'market' => 'Low Edge',
            'result' => 'won',
            'odds' => 1.2,
            'stake' => 10,
            'profit' => 2,
        ]);
        Bet::factory()->for($user)->count(2)->create([
            'market' => 'Low Edge',
            'result' => 'lost',
            'odds' => 1.2,
            'stake' => 10,
            'profit' => -10,
        ]);

        $response = $this->actingAs($user)->get('/dashboard?market_sort=edge&dir=desc&min_bets=3');

        $response->assertStatus(200);

        // Ensure High Edge appears before Low Edge in the rendered HTML
        $response->assertSeeInOrder(['High Edge', 'Low Edge']);
    }
}

