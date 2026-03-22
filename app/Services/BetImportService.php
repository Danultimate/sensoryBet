<?php

namespace App\Services;

use App\Events\BetCreated;
use App\Models\Bet;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class BetImportService
{
    /**
     * @return array{imported:int,skipped:int,errors:array<int,string>}
     */
    public function import(UploadedFile $file, string $provider, int $userId, string $defaultCurrency = 'USD'): array
    {
        $defaultCurrency = strtoupper($defaultCurrency ?: 'USD');
        $rows = $this->parseCsv($file->getPathname());
        $mapping = $this->providerMappings()[Str::lower($provider)] ?? $this->providerMappings()['default'];

        $imported = 0;
        $skipped = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            try {
                $normalized = $this->normalizeRow($row, $mapping, $defaultCurrency);
                $normalized['provider'] = $provider;
                $normalized['user_id'] = $userId;
                $normalized['raw_meta'] = $row;

                $bet = Bet::create($normalized);
                BetCreated::dispatch($bet);
                $imported++;
            } catch (\Throwable $e) {
                $skipped++;
                if (count($errors) < 5) {
                    $errors[] = "Row ".($index + 1).": ".$e->getMessage();
                }
            }
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    protected function providerMappings(): array
    {
        return [
            'bwin' => [
                'placed_at' => ['date', 'placed_at'],
                'settled_at' => ['settled', 'settled_at'],
                'event' => ['event', 'match'],
                'market' => ['market', 'bet_type'],
                'selection' => ['selection', 'pick'],
                'stake' => ['stake', 'wager', 'amount'],
                'odds' => ['odds', 'price'],
                'profit' => ['profit', 'return'],
                'result' => ['result', 'status'],
                'currency' => ['currency'],
                'sport' => ['sport'],
                'league' => ['league', 'competition'],
            ],
            'bet365' => [
                'placed_at' => ['date', 'placed_at'],
                'settled_at' => ['settled', 'settled_at'],
                'event' => ['event', 'fixture'],
                'market' => ['market'],
                'selection' => ['selection', 'pick'],
                'stake' => ['stake', 'wager'],
                'odds' => ['odds', 'price'],
                'profit' => ['profit', 'return'],
                'result' => ['result', 'status', 'outcome'],
                'currency' => ['currency'],
                'sport' => ['sport'],
                'league' => ['league', 'competition'],
            ],
            'williamhill' => [
                'placed_at' => ['placed_at', 'date'],
                'settled_at' => ['settled_at', 'settled'],
                'event' => ['event', 'fixture'],
                'market' => ['market', 'bet_type'],
                'selection' => ['selection', 'pick'],
                'stake' => ['stake', 'wager', 'amount'],
                'odds' => ['odds', 'price'],
                'profit' => ['profit', 'return'],
                'result' => ['result', 'status'],
                'currency' => ['currency'],
                'sport' => ['sport'],
                'league' => ['league', 'competition'],
            ],
            'default' => [
                'placed_at' => ['placed_at', 'date'],
                'settled_at' => ['settled_at'],
                'event' => ['event'],
                'market' => ['market'],
                'selection' => ['selection'],
                'stake' => ['stake', 'amount'],
                'odds' => ['odds'],
                'profit' => ['profit'],
                'result' => ['result', 'status'],
                'currency' => ['currency'],
                'sport' => ['sport'],
                'league' => ['league'],
            ],
        ];
    }

    /**
     * @param array<string,string> $row
     * @param array<string,array<int,string>> $mapping
     * @param string $defaultCurrency
     * @return array<string,mixed>
     */
    protected function normalizeRow(array $row, array $mapping, string $defaultCurrency): array
    {
        $normalized = [];

        foreach ($mapping as $target => $candidates) {
            $normalized[$target] = $this->valueFromRow($row, $candidates);
        }

        $stake = $this->toDecimal($normalized['stake'] ?? null);
        $odds = $this->toDecimal($normalized['odds'] ?? null);
        $result = $this->normalizeResult($normalized['result'] ?? null);

        $profit = $this->toDecimal($normalized['profit'] ?? null);
        if ($profit === null && $stake !== null) {
            $profit = match ($result) {
                'won' => $this->calculateProfit($stake, $odds),
                'lost' => -1 * $stake,
                default => null,
            };
        }

        return [
            'event' => $normalized['event'] ?? null,
            'market' => $normalized['market'] ?? null,
            'selection' => $normalized['selection'] ?? null,
            'bet_type' => $normalized['bet_type'] ?? null,
            'stake' => $stake ?? 0,
            'odds' => $odds,
            'result' => $result ?? 'pending',
            'profit' => $profit,
            'currency' => strtoupper($normalized['currency'] ?? $defaultCurrency),
            'placed_at' => $this->toDate($normalized['placed_at'] ?? null),
            'settled_at' => $this->toDate($normalized['settled_at'] ?? null),
            'sport' => $normalized['sport'] ?? null,
            'league' => $normalized['league'] ?? null,
        ];
    }

    /**
     * @param array<string,string> $row
     * @param array<int,string> $keys
     */
    protected function valueFromRow(array $row, array $keys): ?string
    {
        $lowerRow = [];
        foreach ($row as $key => $value) {
            $lowerRow[Str::of($key)->lower()->toString()] = $value;
        }

        foreach ($keys as $key) {
            $value = Arr::get($lowerRow, Str::lower($key));
            if ($value !== null && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    protected function parseCsv(string $path): array
    {
        $file = new \SplFileObject($path);
        $file->setFlags(\SplFileObject::READ_CSV | \SplFileObject::SKIP_EMPTY | \SplFileObject::DROP_NEW_LINE);
        $file->setCsvControl(',');

        $headers = [];
        $rows = [];

        foreach ($file as $index => $row) {
            if ($row === [null] || $row === false) {
                continue;
            }

            if ($index === 0) {
                $headers = array_map(fn ($header) => Str::of((string) $header)->trim()->toString(), $row);
                continue;
            }

            if (! $headers) {
                throw new \RuntimeException('CSV is missing a header row.');
            }

            $rowData = [];
            foreach ($row as $i => $value) {
                $rowData[$headers[$i] ?? 'column_'.$i] = is_string($value) ? trim($value) : $value;
            }

            $rows[] = $rowData;
        }

        return $rows;
    }

    protected function normalizeResult(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return match (Str::lower(trim($value))) {
            'won', 'win', 'settled-won' => 'won',
            'lost', 'loss', 'settled-lost' => 'lost',
            'void', 'push', 'cancelled', 'canceled' => 'void',
            'cashout', 'cashed out' => 'cashout',
            default => 'pending',
        };
    }

    protected function toDecimal(null|string|float|int $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        $str = Str::of($value)
            ->replace(['€', '$', '£'], '')
            ->replace(' ', '')
            ->toString();

        if (str_contains($str, ',') && ! str_contains($str, '.')) {
            $str = str_replace(',', '.', $str);
        } else {
            $str = str_replace(',', '', $str);
        }

        return is_numeric($str) ? (float) $str : null;
    }

    protected function toDate(?string $value): ?Carbon
    {
        if (! $value) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    protected function calculateProfit(float $stake, ?float $odds): float
    {
        if ($odds === null) {
            return 0.0;
        }

        return ($stake * $odds) - $stake;
    }
}

