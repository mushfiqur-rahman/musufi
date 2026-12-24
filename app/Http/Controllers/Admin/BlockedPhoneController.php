<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BlockedPhone;
use App\Rules\BangladeshiMobile;
use App\Support\Digits;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlockedPhoneController extends Controller
{
    public function index(): View
    {
        return view('admin.blocked-phones', ['phones' => BlockedPhone::query()->latest()->paginate(30)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['phone' => Digits::phone(is_string($request->input('phone')) ? $request->input('phone') : null)]);
        $data = $request->validate([
            'phone' => ['required', new BangladeshiMobile, 'unique:blocked_phones'],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);
        (new BlockedPhone($data))->forceFill(['user_id' => $request->user()->id])->save();
        ActivityLog::record('phone.block', $data['phone']);

        return back()->with('success', 'This number can no longer order online.');
    }

    public function destroy(BlockedPhone $blockedPhone): RedirectResponse
    {
        $blockedPhone->delete();
        ActivityLog::record('phone.unblock', $blockedPhone->phone);

        return back()->with('success', 'Number unblocked.');
    }
}
