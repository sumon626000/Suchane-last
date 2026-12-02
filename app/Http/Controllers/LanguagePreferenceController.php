<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AccountAccess;
use App\Support\SiteLanguage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LanguagePreferenceController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, SiteLanguage $locale, AccountAccess $access): JsonResponse|RedirectResponse
    {
        $user = $request->input('area') === 'office' ? $access->officeSession($request) : $request->user();

        if ($user instanceof User && $user->preferredLocale() !== $locale->value) {
            $user->preferred_locale = $locale->value;
            $user->save();
        }

        $request->session()->put(SiteLanguage::SessionKey, $locale->value);
        app()->setLocale($locale->value);

        return $request->expectsJson()
            ? response()->json(['locale' => $locale->value])
            : to_route('home');
    }
}
