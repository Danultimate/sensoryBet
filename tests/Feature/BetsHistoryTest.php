<?php

namespace Tests\Feature;

use App\Models\Bet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BetsHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_bets_page_loads_and_paginates(): void
    {
        $user = User::factory()->create();
        Bet::factory()->count(30)->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->get('/bets');

        $response->assertOk();
        $response->assertSee('Bets');
        $this->assertTrue($response->viewData('bets')->count() <= 25);
    }

    public function test_filters_by_result_and_provider(): void
    {
        $user = User::factory()->create();
        Bet::factory()->create(['user_id' => $user->id, 'result' => 'won', 'provider' => 'bet365']);
        Bet::factory()->create(['user_id' => $user->id, 'result' => 'lost', 'provider' => 'bwin']);

        $response = $this->actingAs($user)->get('/bets?result=won&provider=bet365');

        $response->assertOk();
        $bets = $response->viewData('bets');
        $this->assertCount(1, $bets);
        $this->assertEquals('bet365', $bets->first()->provider);
        $this->assertEquals('won', $bets->first()->result);
    }

    public function test_export_respects_filters(): void
    {
        $user = User::factory()->create();
        Bet::factory()->create(['user_id' => $user->id, 'result' => 'won', 'provider' => 'bet365']);
        Bet::factory()->create(['user_id' => $user->id, 'result' => 'lost', 'provider' => 'bwin']);

        $response = $this->actingAs($user)->get('/bets/export?result=won');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv');
        $this->assertStringContainsString('bet365', $response->getContent());
        $this->assertStringNotContainsString('bwin', $response->getContent());
    }
}

