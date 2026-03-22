<?php

namespace Tests\Feature;

use App\Models\Bet;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_exposure_notification_is_created(): void
    {
        $user = User::factory()->create([
            'bankroll_amount' => 1000,
            'exposure_limit_pct' => 10,
            'flat_percent' => 2,
        ]);

        Bet::factory()->create([
            'user_id' => $user->id,
            'result' => 'pending',
            'stake' => 200,
            'league' => 'Premier League',
        ]);

        Artisan::call('notifications:evaluate');

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $user->id,
            'type' => 'alert.exposure',
        ]);
    }

    public function test_daily_loss_notification_is_created(): void
    {
        $user = User::factory()->create([
            'bankroll_amount' => 500,
            'daily_loss_limit' => 50,
        ]);

        Bet::factory()->create([
            'user_id' => $user->id,
            'result' => 'lost',
            'stake' => 60,
            'profit' => -60,
            'placed_at' => now(),
        ]);

        Artisan::call('notifications:evaluate');

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $user->id,
            'type' => 'alert.loss',
        ]);
    }

    public function test_oversize_stake_notification_is_created(): void
    {
        $user = User::factory()->create([
            'bankroll_amount' => 1000,
            'flat_percent' => 1,
        ]);

        Bet::factory()->create([
            'user_id' => $user->id,
            'result' => 'pending',
            'stake' => 30, // suggested = 10, tolerance 50% => threshold 15
            'placed_at' => now(),
        ]);

        Artisan::call('notifications:evaluate');

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $user->id,
            'type' => 'alert.stake',
        ]);
    }

    public function test_latest_endpoint_and_mark_read(): void
    {
        $user = User::factory()->create();

        Notification::factory()->for($user, 'notifiable')->create([
            'data' => [
                'key' => 'test:1',
                'title' => 'Alert 1',
                'message' => 'First alert',
            ],
        ]);

        Notification::factory()->for($user, 'notifiable')->create([
            'data' => [
                'key' => 'test:2',
                'title' => 'Alert 2',
                'message' => 'Second alert',
            ],
            'read_at' => now(),
        ]);

        $response = $this->actingAs($user)->getJson('/notifications/latest');
        $response->assertOk()
            ->assertJson([
                'unread' => 1,
            ])
            ->assertJsonCount(2, 'notifications');

        $this->actingAs($user)->post('/notifications/read', ['all' => true])
            ->assertRedirect();

        $this->assertDatabaseMissing('notifications', [
            'notifiable_id' => $user->id,
            'read_at' => null,
        ]);
    }
}

