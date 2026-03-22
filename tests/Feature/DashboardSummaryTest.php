<?php

namespace Tests\Feature;

use App\Models\Bet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_summary_cards(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        Bet::factory()->for($user)->create([
            'stake' => 100,
            'odds' => 2.0,
            'result' => 'won',
            'profit' => 100,
        ]);

        Bet::factory()->for($user)->create([
            'stake' => 50,
            'odds' => 1.5,
            'result' => 'lost',
            'profit' => -50,
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Total staked');
        $response->assertSee('$150.00');
        $response->assertSee('Profit / Loss');
        $response->assertSee('Hit rate');
    }
}

