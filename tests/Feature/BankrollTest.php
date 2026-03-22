<?php

namespace Tests\Feature;

use App\Models\Bet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BankrollTest extends TestCase
{
    use RefreshDatabase;

    public function test_bankroll_page_is_displayed(): void
    {
        $user = User::factory()->create([
            'bankroll_amount' => 750,
            'flat_percent' => 2.0,
        ]);

        $response = $this
            ->actingAs($user)
            ->get('/bankroll');

        $response->assertOk();
        $response->assertSee('Bankroll & Staking');
        $response->assertSee('Stake suggestions');
    }

    public function test_bankroll_settings_can_be_saved(): void
    {
        $user = User::factory()->create();

        $payload = [
            'bankroll_amount' => 2500,
            'stake_method' => 'kelly',
            'flat_percent' => 1.5,
            'kelly_fraction' => 0.4,
            'daily_loss_limit' => 150,
            'exposure_limit_pct' => 20,
        ];

        $response = $this
            ->actingAs($user)
            ->post('/bankroll', $payload);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('bankroll.index'));

        $user->refresh();

        $this->assertEquals(2500.0, (float) $user->bankroll_amount);
        $this->assertEquals(1.5, (float) $user->flat_percent);
        $this->assertTrue((bool) $user->use_kelly);
        $this->assertEquals(0.4, (float) $user->kelly_fraction);
        $this->assertEquals(150.0, (float) $user->daily_loss_limit);
        $this->assertEquals(20.0, (float) $user->exposure_limit_pct);
    }

    public function test_exposure_and_suggestions_are_visible(): void
    {
        $user = User::factory()->create([
            'bankroll_amount' => 1000,
            'flat_percent' => 2.0,
            'use_kelly' => true,
            'kelly_fraction' => 0.5,
            'exposure_limit_pct' => 10,
        ]);

        Bet::factory()->create([
            'user_id' => $user->id,
            'result' => 'won',
            'stake' => 100,
            'profit' => 150,
            'odds' => 2.5,
            'placed_at' => now()->subDays(5),
        ]);

        Bet::factory()->create([
            'user_id' => $user->id,
            'result' => 'lost',
            'stake' => 80,
            'profit' => -80,
            'odds' => 1.9,
            'placed_at' => now()->subDays(3),
        ]);

        Bet::factory()->create([
            'user_id' => $user->id,
            'result' => 'pending',
            'stake' => 200,
            'league' => 'Premier League',
            'selection' => 'Team A',
            'placed_at' => now(),
        ]);

        $response = $this
            ->actingAs($user)
            ->get('/bankroll');

        $response->assertOk();
        $response->assertSee('Flat % sizing');
        $response->assertSee('Kelly-lite sizing');
        $response->assertSee('Premier League');
        $response->assertSee('Over limit');
    }
}

