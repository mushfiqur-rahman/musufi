<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\HomePage;
use App\Services\ImageStore;
use App\Services\ShopSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The shop's name, logo, menu and the parts of the home page. */
class AppearanceController extends Controller
{
    /** Only links inside this shop, or full https addresses. */
    private const LINK = 'regex:/^(\/(?![\/\\\\])|https:\/\/)/';

    public function __construct(private readonly ShopSettings $settings) {}

    public function edit(): View
    {
        return view('admin.appearance', ['settings' => $this->settings, 'parts' => HomePage::PARTS]);
    }

    public function update(Request $request, ImageStore $images): RedirectResponse
    {
        // Rows that were added but left empty are not mistakes.
        $request->merge(['links' => array_values(array_filter((array) $request->input('links'), fn ($row) => is_array($row) && filled(implode('', array_filter($row, 'is_scalar')))))]);
        $data = $request->validate([
            'brand.name' => ['required', 'string', 'max:60'],
            'brand.tagline' => ['nullable', 'string', 'max:80'],
            'brand.title' => ['nullable', 'string', 'max:70'],
            'brand.description' => ['nullable', 'string', 'max:170'],
            'brand.footer' => ['nullable', 'string', 'max:300'],
            'logo' => ['nullable', ...ImageStore::RULES],
            'share' => ['nullable', ...ImageStore::RULES],
            'remove_logo' => ['nullable', 'boolean'],
            'links' => ['array', 'max:10'],
            'links.*.text' => ['required', 'string', 'max:40'],
            'links.*.url' => ['required', 'string', 'max:200', self::LINK],
            'home' => ['required', 'array'],
            'home.*.show' => ['required', 'boolean'],
            'home.*.sort' => ['required', 'integer', 'between:0,99'],
            'home.*.title' => ['nullable', 'string', 'max:120'],
            'story.title' => ['nullable', 'string', 'max:120'],
            'story.text' => ['nullable', 'string', 'max:1000'],
            'story.button' => ['nullable', 'string', 'max:40'],
            'story.url' => ['nullable', 'string', 'max:200', self::LINK],
        ], ['links.*.url.regex' => 'Start a menu link with / or https://', 'story.url.regex' => 'Start the link with / or https://']);

        $brand = $data['brand'] + $this->settings->get('brand');
        foreach (['logo', 'share'] as $picture) {
            if ($request->hasFile($picture)) {
                $images->delete($brand[$picture]);
                $brand[$picture] = $images->put($request->file($picture), 'brand');
            }
        }
        if ($request->boolean('remove_logo') && ! $request->hasFile('logo')) {
            $images->delete($brand['logo']);
            $brand['logo'] = null;
        }
        $parts = collect($data['home'])->only(array_keys(HomePage::PARTS))
            ->map(fn (array $p) => ['show' => (bool) $p['show'], 'sort' => (int) $p['sort'], 'title' => $p['title'] ?? null])->all();

        $this->settings->save([
            'brand' => $brand,
            'menu' => ['links' => array_map(fn (array $l) => ['text' => $l['text'], 'url' => $l['url']], $data['links'] ?? [])],
            'home' => $parts,
            'story' => $data['story'] ?? [],
        ]);
        ActivityLog::record('appearance.update');

        return back()->with('success', 'Saved. Visitors see it now.');
    }
}
