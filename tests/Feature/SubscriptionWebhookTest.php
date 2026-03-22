<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_subscription_updated_event_syncs_user(): void
    {
        config([
            'services.stripe.prices' => [
                'pro_monthly' => 'price_pro_monthly',
                'pro_annual' => 'price_pro_annual',
                'elite_monthly' => 'price_elite_monthly',
                'elite_annual' => 'price_elite_annual',
            ],
            'services.stripe.secret' => 'sk_test_123',
            'services.stripe.webhook_secret' => null,
        ]);

        $user = User::factory()->create([
            'email_verified_at' => now(),
            'subscription_plan' => 'free',
            'subscription_status' => 'inactive',
        ]);

        $payload = [
            'type' => 'customer.subscription.updated',
            'data' => [
                'object' => [
                    'id' => 'sub_123',
                    'customer' => 'cus_123',
                    'status' => 'active',
                    'current_period_end' => now()->addMonth()->timestamp,
                    'metadata' => [
                        'user_id' => (string) $user->id,
                        'plan' => 'pro',
                        'interval' => 'monthly',
                    ],
                    'items' => [
                        'data' => [
                            [
                                'price' => [
                                    'id' => 'price_pro_monthly',
                                    'recurring' => ['interval' => 'month'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $response = $this->postJson('/stripe/webhook', $payload);

        $response->assertOk();

        $user->refresh();
        $this->assertSame('pro', $user->subscription_plan);
        $this->assertSame('monthly', $user->subscription_interval);
        $this->assertSame('active', $user->subscription_status);
        $this->assertSame('cus_123', $user->stripe_customer_id);
        $this->assertSame('sub_123', $user->stripe_subscription_id);
        $this->assertNotNull($user->current_period_end);
    }
}

