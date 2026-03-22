<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Display user preferences form.
     */
    public function preferences(Request $request): View
    {
        $sportsOptions = $this->sportsOptions();
        $preferredSports = $request->user()->preferred_sports;
        if (empty($preferredSports)) {
            $preferredSports = array_keys($sportsOptions);
        }

        return view('profile.preferences', [
            'user' => $request->user(),
            'sportsOptions' => $sportsOptions,
            'selectedSports' => $preferredSports,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Update user preferences (currency, etc).
     */
    public function updatePreferences(Request $request): RedirectResponse
    {
        $sports = array_keys($this->sportsOptions());

        $validated = $request->validate([
            'preferred_currency' => ['nullable', 'in:USD,EUR,GBP'],
            'language' => ['required', 'in:en,es'],
            'preferred_sports' => ['required', 'array', 'min:1'],
            'preferred_sports.*' => ['string', Rule::in($sports)],
        ]);

        $user = $request->user();
        $user->language = $validated['language'];

        if (!empty($validated['preferred_currency'])) {
            $user->preferred_currency = strtoupper($validated['preferred_currency']);
        }

        $user->preferred_sports = array_values($validated['preferred_sports'] ?? []);

        $user->save();

        return Redirect::back()->with('status', 'preferences-updated');
    }

    protected function sportsOptions(): array
    {
        $sports = Config::get('services.odds_api.default_sports', []);

        return collect($sports)
            ->mapWithKeys(fn ($key) => [$key => $this->sportLabel($key)])
            ->all();
    }

    protected function sportLabel(string $sportKey): string
    {
        $label = str_replace('_', ' ', $sportKey);
        $label = preg_replace('/\s+/', ' ', trim($label));
        $label = ucwords($label);
        $replacements = [
            'Soccer ' => 'Football ',
            'Mma ' => 'MMA ',
            'Nfl' => 'NFL',
            'Nba' => 'NBA',
            'Mlb' => 'MLB',
            'Nrl' => 'NRL',
            'Epl' => 'EPL',
            'Uefa' => 'UEFA',
            'Efl' => 'EFL',
            'Fa ' => 'FA ',
        ];

        foreach ($replacements as $search => $replace) {
            $label = str_ireplace($search, $replace, $label);
        }

        return $label;
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
