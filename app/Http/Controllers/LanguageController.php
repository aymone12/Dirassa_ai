<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class LanguageController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'language' => ['required', 'in:fr,ar,en'],
        ]);

        $language = $validated['language'];

        session(['locale' => $language]);
        App::setLocale($language);

        if ($request->user()) {
            $request->user()->update([
                'preferred_language' => $language,
            ]);
        }

        return back();
    }
}
