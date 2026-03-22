<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeClient;
use Stripe\Webhook;

class StripeWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $secret = config('services.stripe.webhook_secret');
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');

        try {
            $event = $secret
                ? Webhook::constructEvent($payload, $sigHeader, $secret)
                : json_decode($payload, false, flags: JSON_THROW_ON_ERROR);
        } catch (SignatureVerificationException $e) {
            Log::warning('Stripe webhook signature verification failed', ['error' => $e->getMessage()]);

            return response()->json(['error' => 'invalid signature'], 400);
        } catch (\Throwable $e) {
            Log::error('Stripe webhook parse failed', ['error' => $e->getMessage()]);

            return response()->json(['error' => 'invalid payload'], 400);
        }

        $type = $event->type ?? null;
        $data = $event->data->object ?? null;

        if (! $type || ! $data) {
            return response()->json(['status' => 'ignored'], 200);
        }

        $stripe = new StripeClient(config('services.stripe.secret'));

        try {
            match ($type) {
                'checkout.session.completed' => $this->handleCheckoutCompleted($stripe, $data),
                'customer.subscription.updated',
                'customer.subscription.deleted' => $this->handleSubscriptionUpdated($data),
                default => null,
            };
        } catch (\Throwable $e) {
            Log::error('Stripe webhook handler failed', [
                'type' => $type,
                'message' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'processing failed'], 500);
        }

        return response()->json(['status' => 'ok']);
    }

    protected function handleCheckoutCompleted(StripeClient $stripe, object $session): void
    {
        $customerId = $session->customer ?? null;
        $subscriptionId = $session->subscription ?? null;
        $metadata = (array) ($session->metadata ?? []);

        $user = $this->resolveUser($metadata['user_id'] ?? null, $customerId, $subscriptionId);
        if (! $user || ! $subscriptionId) {
            Log::warning('Stripe checkout completed without matching user', [
                'customer' => $customerId,
                'subscription' => $subscriptionId,
                'user' => $user?->getKey(),
            ]);

            return;
        }

        $subscription = $stripe->subscriptions->retrieve($subscriptionId, ['expand' => ['items.data.price']]);
        $this->syncUserSubscription($user, $subscription, $metadata);
    }

    protected function handleSubscriptionUpdated(object $subscription): void
    {
        $customerId = $subscription->customer ?? null;
        $user = $this->resolveUser($subscription->metadata->user_id ?? null, $customerId, $subscription->id ?? null);

        if (! $user) {
            Log::warning('Stripe subscription update without user', [
                'customer' => $customerId,
                'subscription' => $subscription->id ?? null,
            ]);

            return;
        }

        $this->syncUserSubscription($user, $subscription);
    }

    protected function syncUserSubscription(User $user, object $subscription, array $fallbackMetadata = []): void
    {
        $priceId = Arr::get($subscription, 'items.data.0.price.id');
        $interval = Arr::get($subscription, 'items.data.0.price.recurring.interval');
        $metadata = array_merge($fallbackMetadata, (array) ($subscription->metadata ?? []));

        $plan = $metadata['plan'] ?? $this->planFromPrice($priceId);
        $interval = $metadata['interval'] ?? $interval;
        $status = $subscription->status ?? 'unknown';
        $currentPeriodEnd = $subscription->current_period_end ?? null;

        if (! $plan) {
            Log::warning('Unable to determine plan from subscription', [
                'user_id' => $user->getKey(),
                'price' => $priceId,
                'subscription' => $subscription->id ?? null,
            ]);
            $plan = $user->subscription_plan;
        }

        if (in_array($status, ['canceled', 'incomplete_expired'], true)) {
            $plan = User::PLAN_FREE;
            $interval = null;
        }

        $user->forceFill([
            'subscription_plan' => $plan,
            'subscription_interval' => $interval,
            'subscription_status' => $status,
            'stripe_customer_id' => $subscription->customer ?? $user->stripe_customer_id,
            'stripe_subscription_id' => $subscription->id ?? $user->stripe_subscription_id,
            'current_period_end' => $currentPeriodEnd ? Carbon::createFromTimestamp($currentPeriodEnd) : null,
        ])->save();
    }

    protected function planFromPrice(?string $priceId): ?string
    {
        if (! $priceId) {
            return null;
        }

        $prices = config('services.stripe.prices', []);

        return match ($priceId) {
            $prices['pro_monthly'] ?? null, $prices['pro_annual'] ?? null => User::PLAN_PRO,
            $prices['elite_monthly'] ?? null, $prices['elite_annual'] ?? null => User::PLAN_ELITE,
            default => null,
        };
    }

    protected function resolveUser(?string $userId, ?string $customerId, ?string $subscriptionId): ?User
    {
        if ($userId && $user = User::find($userId)) {
            return $user;
        }

        if ($customerId && $user = User::where('stripe_customer_id', $customerId)->first()) {
            return $user;
        }

        if ($subscriptionId) {
            return User::where('stripe_subscription_id', $subscriptionId)->first();
        }

        return null;
    }
}

