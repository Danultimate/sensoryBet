<?php

namespace App\Http\Controllers;

use App\Services\LiveScores\OddsLiveScoresService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;

class LiveScoresController extends Controller
{
    public function __construct(private OddsLiveScoresService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user && ! $user->hasFeature('live_scores')) {
            return response()->json(['message' => 'Subscription required'], 403);
        }

        // Only serve cached results; never call the API on request.
        $cached = $this->service->cachedLatestResults();
        $fixtures = $cached['data'] ?? [];
        $updatedAt = $cached['cached_at'] ?? null;

        return response()->json([
            'data' => $fixtures,
            'cached_at' => $updatedAt,
        ]);
    }

    /**
     * @return array<int, string>
     */
    protected function preferredSports(?\App\Models\User $user): array
    {
        $default = Config::get('services.odds_api.default_sports', []);
        if (! $user) {
            return $default;
        }

        $saved = is_array($user->preferred_sports) ? array_values($user->preferred_sports) : [];
        $filtered = array_values(array_intersect($saved, $default));

        return ! empty($filtered) ? $filtered : $default;
    }
}

