<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\ActivityLog;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PageController extends Controller
{
    public function index(): View
    {
        return view('admin.pages.index', ['pages' => Page::query()->orderBy('sort')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        return view('admin.pages.form', ['page' => new Page(['sort' => 0, 'is_published' => false, 'in_footer' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new Page);
    }

    public function edit(Page $page): View
    {
        return view('admin.pages.form', compact('page'));
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        return $this->save($request, $page);
    }

    public function destroy(Page $page): RedirectResponse
    {
        $page->delete();
        ActivityLog::record('page.delete', $page->title);

        return back()->with('success', 'Page deleted.');
    }

    private function save(Request $request, Page $page): RedirectResponse
    {
        $page->fill($request->validate([
            'slug' => ['required', 'string', 'max:80', ProductRequest::SLUG, Rule::unique('pages')->ignore($page)],
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:50000'],
            'meta_description' => ['nullable', 'string', 'max:170'],
            'is_published' => ['required', 'boolean'],
            'in_footer' => ['required', 'boolean'],
            'sort' => ['required', 'integer', 'between:0,9999'],
        ]))->save();
        ActivityLog::record('page.save', $page->title);

        return redirect()->route('admin.pages.index')->with('success', 'Page saved.');
    }
}
