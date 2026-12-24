<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Banner;
use App\Services\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function __construct(private readonly ImageStore $images) {}

    public function index(): View
    {
        return view('admin.banners.index', ['banners' => Banner::query()->orderBy('placement')->orderBy('sort')->get()]);
    }

    public function create(): View
    {
        return view('admin.banners.form', ['banner' => new Banner(['placement' => 'hero', 'sort' => 0, 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new Banner);
    }

    public function edit(Banner $banner): View
    {
        return view('admin.banners.form', compact('banner'));
    }

    public function update(Request $request, Banner $banner): RedirectResponse
    {
        return $this->save($request, $banner);
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $banner->delete();
        $this->images->delete($banner->image_path);
        ActivityLog::record('banner.delete', $banner->title);

        return back()->with('success', 'Banner deleted.');
    }

    private function save(Request $request, Banner $banner): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:200'],
            'button_text' => ['nullable', 'string', 'max:40'],
            // Only links inside this shop.
            'url' => ['nullable', 'string', 'max:200', 'regex:/^\/(?![\/\\\\])/'],
            'placement' => ['required', Rule::in(array_keys(Banner::PLACEMENTS))],
            'sort' => ['required', 'integer', 'between:0,9999'],
            'is_active' => ['required', 'boolean'],
            'art' => ['nullable', Rule::in(array_keys(config('shop.art')))],
            'image' => ['nullable', ...ImageStore::RULES],
        ], ['url.regex' => 'Start the link with /, for example /category/sweets.']);

        $banner->fill(Arr::except($data, 'image'));
        $old = $banner->image_path;
        if ($request->hasFile('image')) {
            $banner->image_path = $this->images->put($request->file('image'), 'banners');
        }
        $banner->save();
        if ($old !== null && $old !== $banner->image_path) {
            $this->images->delete($old);
        }
        ActivityLog::record('banner.save', $banner->title);

        return redirect()->route('admin.banners.index')->with('success', 'Banner saved.');
    }
}
