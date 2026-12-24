<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModerationStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ReturnRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReturnRequestController extends Controller
{
    public function index(): View
    {
        return view('admin.returns', [
            'returns' => ReturnRequest::query()->with(['order', 'user'])
                ->orderByRaw('status = ? desc', [ModerationStatus::Pending->value])->latest()->paginate(20),
        ]);
    }

    /** Records the decision. Staff then change the order status and refund on the order itself. */
    public function update(Request $request, ReturnRequest $return): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(ModerationStatus::class)->except(ModerationStatus::Pending)],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);
        $return->forceFill($data)->save();
        ActivityLog::record('return.decide', $return->order->number, ['status' => $data['status']]);

        return back()->with('success', 'Decision saved. The customer can see it in their account.');
    }
}
