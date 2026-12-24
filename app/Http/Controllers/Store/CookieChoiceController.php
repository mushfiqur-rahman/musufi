<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\AdTracking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/** Remembers whether a visitor allows ad cookies. "ask" shows the question again. */
class CookieChoiceController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $choice = $request->validate(['choice' => ['required', 'in:yes,no,ask']])['choice'];
        if ($choice !== 'yes') {
            Cookie::expire('_fbp');
            Cookie::expire('_fbc');
        }
        $choice === 'ask' ? Cookie::expire(AdTracking::CHOICE) : Cookie::queue(AdTracking::CHOICE, $choice, 60 * 24 * 180);

        return back(fallback: route('home'));
    }
}
