<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PaymentAccount;
use App\Rules\BangladeshiMobile;
use App\Services\ImageStore;
use App\Services\ShopSettings;
use App\Support\Geo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class SettingController extends Controller
{
    public function __construct(private readonly ShopSettings $settings) {}

    public function edit(): View
    {
        return view('admin.settings', ['settings' => $this->settings, 'districts' => (new Geo('en'))->districts()]);
    }

    public function update(Request $request): RedirectResponse
    {
        // Google and Bing give a whole <meta> tag to copy. Only the code inside it is kept.
        $request->merge(['seo' => collect((array) $request->input('seo'))->map(
            fn ($code) => is_string($code) && preg_match('/content="([^"]*)"/', $code, $found) ? $found[1] : $code,
        )->all()]);
        $data = $request->validate([
            'contact.phone' => ['required', new BangladeshiMobile],
            'contact.whatsapp' => ['nullable', 'digits_between:8,15'],
            'contact.email' => ['nullable', 'email', 'max:255'],
            'contact.address' => ['required', 'string', 'max:200'],
            'contact.district_id' => ['required', 'integer', Rule::in((new Geo('en'))->districts()->keys())],
            'contact.map' => ['nullable', 'url:https', 'max:500'],
            'contact.hours' => ['nullable', 'string', 'max:80'],
            'contact.facebook' => ['nullable', 'url:https', 'max:255'],
            'contact.dbid' => ['nullable', 'string', 'max:40'],
            'contact.trade_licence' => ['nullable', 'string', 'max:40'],
            // Must be sent, so a half-filled form cannot switch a limit off by accident.
            'fraud.ip_orders' => ['present', 'nullable', 'integer', 'min:1', 'max:1000'],
            'fraud.phone_orders' => ['present', 'nullable', 'integer', 'min:1', 'max:1000'],
            'signin.codes_per_phone' => ['required', 'integer', 'min:1', 'max:50'],
            'signin.codes_per_day' => ['required', 'integer', 'min:1', 'max:100000'],
            'delivery.local_fee' => ['required', 'integer', 'min:0', 'max:10000'],
            'delivery.local_days' => ['required', 'string', 'max:40'],
            'delivery.division_fee' => ['required', 'integer', 'min:0', 'max:10000'],
            'delivery.division_days' => ['required', 'string', 'max:40'],
            'delivery.country_fee' => ['required', 'integer', 'min:0', 'max:10000'],
            'delivery.country_days' => ['required', 'string', 'max:40'],
            'delivery.free_over' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'payment.cod' => ['required', 'boolean'],
            'payment.bkash_number' => ['nullable', new BangladeshiMobile],
            'payment.nagad_number' => ['nullable', new BangladeshiMobile],
            'pictures.webp' => ['required', 'boolean'],
            'pictures.quality' => ['required', 'integer', Rule::in(array_keys(ImageStore::QUALITIES))],
            'pictures.longest_side' => ['required', 'integer', Rule::in(array_keys(ImageStore::SIDES))],
            'seo.google' => ['nullable', 'string', 'max:100', 'regex:/^[\w-]+$/'],
            'seo.bing' => ['nullable', 'string', 'max:100', 'regex:/^[\w-]+$/'],
            'announcement.active' => ['required', 'boolean'],
            'announcement.text' => ['nullable', 'required_if_accepted:announcement.active', 'string', 'max:200'],
        ]);
        foreach (['local_fee', 'division_fee', 'country_fee', 'free_over'] as $key) {
            $data['delivery'][$key] = isset($data['delivery'][$key]) ? (int) $data['delivery'][$key] : null;
        }
        $data['contact']['district_id'] = (int) $data['contact']['district_id'];
        $data['fraud'] = array_map(fn ($limit) => $limit === null ? null : (int) $limit, $data['fraud']);
        $data['signin'] = array_map(intval(...), $data['signin']);
        $data['payment']['cod'] = (bool) $data['payment']['cod'];
        $data['pictures'] = ['webp' => (bool) $data['pictures']['webp']] + array_map(intval(...), $data['pictures']);
        $data['announcement']['active'] = (bool) $data['announcement']['active'];
        if (! $data['payment']['cod'] && blank($data['payment']['bkash_number']) && blank($data['payment']['nagad_number']) && ! PaymentAccount::query()->active()->exists()) {
            return back()->withInput()->withErrors(['payment.cod' => 'Keep at least one way to pay switched on.']);
        }

        $this->settings->save($data);
        ActivityLog::record('settings.update', null, $data);

        return back()->with('success', 'Settings saved.');
    }

    /** Sends to the signed-in person only, so it cannot be used to email others. */
    public function testEmail(Request $request): RedirectResponse
    {
        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            return back()->with('error', 'Email is not connected yet. Add the mail server details to the .env file first.');
        }
        try {
            Mail::raw('Email from your shop works.', fn ($mail) => $mail->to($request->user()->email)->subject('Test email from '.config('app.name')));
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'The email could not be sent. The reason is in storage/logs/laravel.log.');
        }

        return back()->with('success', 'Test email sent to '.$request->user()->email.'.');
    }
}
