<?php

namespace App\Http\Controllers;

use App\Models\WatchlistEntry;
use App\Services\Odds\WatchlistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WatchlistController extends Controller
{
    public function __construct(private WatchlistService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $entries = $this->service->entries($user);

        return response()->json([
            'limit' => $entries['limit'],
            'count' => $entries['count'],
            'entries' => $entries['entries'],
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'sport_key' => ['required', 'string', 'max:80'],
            'league' => ['nullable', 'string', 'max:120'],
            'market' => ['nullable', 'string', 'max:50'],
            'team' => ['nullable', 'string', 'max:160'],
            'label' => ['nullable', 'string', 'max:160'],
            'min_edge' => ['nullable', 'numeric', 'min:0', 'max:0.5'],
            'notify' => ['sometimes', 'boolean'],
        ]);

        try {
            $entry = $this->service->addEntry($user, $data);
        } catch (\RuntimeException $e) {
            return $this->errorResponse($request, $e->getMessage(), 422);
        } catch (\Throwable $e) {
            report($e);
            return $this->errorResponse($request, __('Unable to save watchlist entry right now.'), 500);
        }

        $message = $entry->wasRecentlyCreated ? __('Added to watchlist') : __('Already on your watchlist');

        if ($request->wantsJson()) {
            return response()->json([
                'entry' => $entry,
                'message' => $message,
            ], 201);
        }

        return redirect()
            ->route('dashboard')
            ->with('watchlist_message', $message);
    }

    public function destroy(Request $request, WatchlistEntry $entry)
    {
        $user = $request->user();
        if ($entry->user_id !== $user->id) {
            abort(403);
        }

        try {
            $this->service->removeEntry($user, $entry->id);
        } catch (\Throwable $e) {
            report($e);
            return $this->errorResponse($request, __('Unable to delete watchlist entry right now.'), 500);
        }

        if ($request->wantsJson()) {
            return response()->json(['deleted' => true]);
        }

        return redirect()
            ->route('dashboard')
            ->with('watchlist_message', __('Removed from watchlist'));
    }

    public function valueHits(Request $request): JsonResponse
    {
        $user = $request->user();
        $limit = (int) $request->get('limit', 10);

        return response()->json([
            'data' => $this->service->valueHits($user, max(1, min($limit, 20))),
        ]);
    }

    public function clv(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => $this->service->clvSummary($user),
        ]);
    }

    protected function errorResponse(Request $request, string $message, int $status)
    {
        if ($request->wantsJson()) {
            return response()->json(['message' => $message], $status);
        }

        return redirect()
            ->route('dashboard')
            ->withErrors(['watchlist' => $message])
            ->withInput();
    }
}


