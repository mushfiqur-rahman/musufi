<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModerationStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(): View
    {
        return view('admin.reviews', [
            'reviews' => Review::query()->with(['product', 'user'])
                ->orderByRaw('status = ? desc', [ModerationStatus::Pending->value])->latest()->paginate(20),
        ]);
    }

    public function update(Request $request, Review $review): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(ModerationStatus::class)],
            'reply' => ['nullable', 'string', 'max:1000'],
        ]);
        $review->forceFill($data)->save();
        ActivityLog::record('review.moderate', $review->product->name, ['status' => $data['status']]);

        return back()->with('success', 'Review saved.');
    }
}
