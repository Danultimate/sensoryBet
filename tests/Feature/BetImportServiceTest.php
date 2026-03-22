<?php

namespace Tests\Feature;

use App\Models\Bet;
use App\Models\User;
use App\Services\BetImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BetImportServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_rows_from_csv(): void
    {
        $user = User::factory()->create();
        $csv = <<<CSV
date,event,market,selection,stake,odds,result,profit
2024-12-10,Match A,Moneyline,Team A,50,1.80,won,40
CSV;

        $file = UploadedFile::fake()->createWithContent('bets.csv', $csv);

        $service = app(BetImportService::class);
        $result = $service->import($file, 'bwin', $user->id);

        $this->assertSame(1, $result['imported']);
        $this->assertSame(0, $result['skipped']);

        $this->assertDatabaseHas('bets', [
            'user_id' => $user->id,
            'provider' => 'bwin',
            'event' => 'Match A',
            'result' => 'won',
            'stake' => 50,
        ]);
    }

    public function test_it_computes_profit_when_missing(): void
    {
        $user = User::factory()->create();
        $csv = <<<CSV
date,event,market,selection,stake,odds,result
2024-12-11,Match B,Total,Over 2.5,25,2.00,won
CSV;

        $file = UploadedFile::fake()->createWithContent('bets.csv', $csv);

        $service = app(BetImportService::class);
        $service->import($file, 'bet365', $user->id);

        /** @var Bet $bet */
        $bet = Bet::first();

        $this->assertNotNull($bet);
        $this->assertEquals(25.00, (float) $bet->stake);
        $this->assertEquals(25.00, (float) $bet->profit);
    }
}

