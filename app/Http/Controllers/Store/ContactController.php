<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Rules\BangladeshiMobile;
use App\Services\ShopSettings;
use App\Services\StructuredData;
use App\Support\Digits;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function show(ShopSettings $settings, StructuredData $data): View
    {
        return view('store.contact', ['contact' => $settings->get('contact'), 'settings' => $settings, 'schema' => $data->shop()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['phone' => Digits::phone(is_string($request->input('phone')) ? $request->input('phone') : null)]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', new BangladeshiMobile],
            'body' => ['required', 'string', 'max:1000'],
        ]);
        // Only programs fill in the hidden field. They get the same answer, so they do not try again.
        if (blank($request->input('website'))) {
            ContactMessage::query()->create($data);
        }

        return redirect()->to(route('contact').'#write')->with('success', __('We have your message. We will call you back.'));
    }
}
