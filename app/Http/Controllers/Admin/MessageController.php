<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Messages from the contact page. The ones without an answer come first. */
class MessageController extends Controller
{
    public function index(): View
    {
        return view('admin.messages', ['messages' => ContactMessage::query()->orderByRaw('answered_at is not null')->latest('id')->paginate(30)]);
    }

    public function update(ContactMessage $message): RedirectResponse
    {
        $message->forceFill(['answered_at' => $message->answered_at ? null : now()])->save();

        return back()->with('success', $message->answered_at ? 'Marked as answered.' : 'Marked as waiting.');
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $message->delete();

        return back()->with('success', 'Message deleted.');
    }
}
