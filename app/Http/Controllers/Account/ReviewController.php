<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /** Only customers who received the product may review it, once, and staff approve it first. */
    public function __invoke(Request $request, Product $product): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasReceived($product) && ! $user->reviews()->where('product_id', $product->id)->exists(), 404);
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $review = new Review($data);
        $review->product()->associate($product);
        $review->user()->associate($user);
        $review->save();
        ActivityLog::record('review.write', $product->name);

        return back()->with('success', __('Thank you. Your review will show once we have checked it.'));
    }
}
