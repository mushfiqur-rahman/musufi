<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::query()->withCount('products')->orderBy('sort')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new Category(['sort' => 0, 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $category = Category::query()->create($this->validated($request));
        ActivityLog::record('category.create', $category->name);

        return redirect()->route('admin.categories.index')->with('success', 'Category created.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->validated($request, $category));
        ActivityLog::record('category.update', $category->name);

        return redirect()->route('admin.categories.index')->with('success', 'Category saved.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return back()->with('error', 'Move or delete the products in this category first.');
        }
        $category->delete();
        ActivityLog::record('category.delete', $category->name);

        return back()->with('success', 'Category deleted.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'slug' => ['required', 'string', 'max:80', ProductRequest::SLUG, Rule::unique('categories')->ignore($category)],
            'name' => ['required', 'string', 'max:80'],
            'name_bn' => ['nullable', 'string', 'max:80'],
            'search_words' => ['nullable', 'string', 'max:500'],
            'blurb' => ['nullable', 'string', 'max:160'],
            'intro' => ['nullable', 'string', 'max:2000'],
            'policy' => ['nullable', 'string', 'max:200'],
            'art' => ['nullable', Rule::in(array_keys(config('shop.art')))],
            'sort' => ['required', 'integer', 'between:0,9999'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}
