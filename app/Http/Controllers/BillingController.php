<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class BillingController extends Controller
{
    public function checkout(Request $request, string $plan, string $interval): RedirectResponse
    {
        $user = $request->user();
        $plan = strtolower($plan);
        $interval = $interval === 'annual' ? 'annual' : 'monthly';

        $priceId = $this->priceFor($plan, $interval);
        $secret = config('services.stripe.secret');

        if (! $secret || ! config('services.stripe.key')) {
            return back()->with('status', 'billing-not-configured');
        }

        if (! $priceId) {
            return back()->with('status', 'billing-price-missing');
        }

        try {
            $stripe = new StripeClient($secret);
            $customerId = $user->stripe_customer_id;

            if (! $customerId) {
                $customer = $stripe->customers->create([
                    'email' => $user->email,
                    'name' => $user->name,
                ]);

                $customerId = $customer->id;
                $user->forceFill(['stripe_customer_id' => $customerId])->save();
            }

            $session = $stripe->checkout->sessions->create([
                'mode' => 'subscription',
                'customer' => $customerId,
                'line_items' => [
                    [
                        'price' => $priceId,
                        'quantity' => 1,
                    ],
                ],
                'success_url' => route('billing.success', absolute: true).'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('billing.cancel', absolute: true),
                'client_reference_id' => (string) $user->getKey(),
                'metadata' => [
                    'user_id' => $user->getKey(),
                    'plan' => $plan,
                    'interval' => $interval,
                ],
                'subscription_data' => [
                    'metadata' => [
                        'user_id' => $user->getKey(),
                        'plan' => $plan,
                        'interval' => $interval,
                    ],
                ],
            ]);

            return redirect()->away($session->url);
        } catch (ApiErrorException $e) {
            Log::error('Stripe checkout failed', [
                'user_id' => $user->getKey(),
                'plan' => $plan,
                'interval' => $interval,
                'message' => $e->getMessage(),
            ]);

            return back()->with('status', 'billing-error');
        }
    }

    public function success(Request $request): RedirectResponse
    {
        return redirect()->route('dashboard')->with('status', 'billing-success');
    }

    public function cancel(Request $request): RedirectResponse
    {
        return redirect()->route('dashboard')->with('status', 'billing-cancel');
    }

    protected function priceFor(string $plan, string $interval): ?string
    {
        $prices = config('services.stripe.prices', []);
        $key = "{$plan}_{$interval}";

        return $prices[$key] ?? null;
    }
}

