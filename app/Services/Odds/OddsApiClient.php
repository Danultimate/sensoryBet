<?php

namespace App\Services\Odds;

use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

class OddsApiClient
{
    public function __construct(private ?HttpFactory $http = null)
    {
        $this->http ??= Http::getFacadeRoot();
    }

    /**
     * @return array<int, array<string, mixed>>
     * @throws RequestException
     */
    public function listSports(): array
    {
        return $this->request('sports');
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<int, array<string, mixed>>
     * @throws RequestException
     */
    public function fetchOdds(string $sportKey, array $query = []): array
    {
        $defaults = [
            'regions' => Config::get('services.odds_api.default_regions', 'us,eu'),
            'markets' => implode(',', Config::get('services.odds_api.default_markets', ['h2h'])),
            'oddsFormat' => 'decimal',
            'dateFormat' => 'iso',
        ];

        return $this->request("sports/{$sportKey}/odds", array_merge($defaults, $query));
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<int, array<string, mixed>>
     * @throws RequestException
     */
    public function fetchScores(string $sportKey, array $query = []): array
    {
        $defaults = [
            'daysFrom' => 2,
            'dateFormat' => 'iso',
        ];

        return $this->request("sports/{$sportKey}/scores", array_merge($defaults, $query));
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<int, array<string, mixed>>
     * @throws RequestException
     */
    protected function request(string $path, array $query = []): array
    {
        $baseUrl = rtrim(Config::get('services.odds_api.base_url'), '/').'/';
        $apiKey = Config::get('services.odds_api.key');

        $response = $this->http
            ->baseUrl($baseUrl)
            ->timeout(20)
            ->acceptJson()
            ->get($path, array_merge(['apiKey' => $apiKey], $query));

        if ($response->failed()) {
            $message = $response->json('message') ?? $response->body();
            $response->throwIf(fn () => true, $message ?: 'Failed to reach Odds API');
        }

        return $response->json() ?? [];
    }
}
