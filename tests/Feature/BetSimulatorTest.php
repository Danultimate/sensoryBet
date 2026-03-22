<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BetSimulatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_users_can_view_bet_simulator(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('bet-simulator'));

        $response->assertOk();
        $response->assertSee('Bet Simulator');
        $response->assertSee('Simulation inputs');
    }

    public function test_guest_is_redirected_from_bet_simulator(): void
    {
        $response = $this->get(route('bet-simulator'));

        $response->assertRedirect(route('login'));
    }
}

