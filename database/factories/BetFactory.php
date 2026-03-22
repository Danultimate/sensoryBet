<?php

namespace Database\Factories;

use App\Models\Bet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bet>
 */
class BetFactory extends Factory
{
    protected $model = Bet::class;

    public function definition(): array
    {
        $stake = $this->faker->randomFloat(2, 5, 150);
        $odds = $this->faker->randomFloat(2, 1.2, 5.5);
        $result = $this->faker->randomElement(['won', 'lost', 'pending', 'void', 'cashout']);

        $profit = match ($result) {
            'won' => round(($stake * $odds) - $stake, 2),
            'lost' => -1 * $stake,
            'cashout' => round($stake * $this->faker->randomFloat(2, 0.2, 1.1) - $stake, 2),
            default => null,
        };

        $placedAt = now()->subDays($this->faker->numberBetween(0, 30));
        $settledAt = in_array($result, ['pending']) ? null : $placedAt->copy()->addHours($this->faker->numberBetween(1, 48));

        return [
            'user_id' => User::factory(),
            'provider' => $this->faker->randomElement(['bwin', 'bet365', 'williamhill']),
            'sport' => $this->faker->randomElement(['Football', 'Basketball', 'Tennis']),
            'league' => $this->faker->randomElement(['Premier League', 'La Liga', 'NBA']),
            'event' => $this->faker->sentence(3),
            'market' => $this->faker->randomElement(['Moneyline', 'Over/Under', 'Both Teams to Score']),
            'selection' => $this->faker->word(),
            'bet_type' => $this->faker->randomElement(['single', 'parlay']),
            'stake' => $stake,
            'odds' => $odds,
            'result' => $result,
            'profit' => $profit,
            'currency' => 'USD',
            'placed_at' => $placedAt,
            'settled_at' => $settledAt,
            'raw_meta' => [],
        ];
    }
}

