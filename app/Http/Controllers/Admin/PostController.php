<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Post;
use App\Services\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The blog. */
class PostController extends Controller
{
    public function __construct(private readonly ImageStore $images) {}

    public function index(): View
    {
        return view('admin.posts.index', ['posts' => Post::query()->with('category')->latest('published_at')->latest('id')->paginate(25)]);
    }

    public function create(): View
    {
        return $this->form(new Post(['is_published' => false, 'published_at' => now()]));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new Post);
    }

    public function edit(Post $post): View
    {
        return $this->form($post);
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        return $this->save($request, $post);
    }

    public function destroy(Post $post): RedirectResponse
    {
        $post->delete();
        $this->images->delete($post->image_path);
        ActivityLog::record('post.delete', $post->title);

        return redirect()->route('admin.posts.index')->with('success', 'Post deleted.');
    }

    private function form(Post $post): View
    {
        return view('admin.posts.form', ['post' => $post, 'categories' => Category::query()->orderBy('sort')->pluck('name', 'id')]);
    }

    private function save(Request $request, Post $post): RedirectResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:80', ProductRequest::SLUG, Rule::unique('posts')->ignore($post)],
            'title' => ['required', 'string', 'max:150'],
            'answer' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string', 'max:50000'],
            'author' => ['nullable', 'string', 'max:80'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'art' => ['nullable', Rule::in(array_keys(config('shop.art')))],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:170'],
            'is_published' => ['required', 'boolean'],
            'published_at' => ['required', 'date'],
            'image' => ['nullable', ...ImageStore::RULES],
        ]);
        $post->fill(Arr::except($data, 'image'));
        $old = $post->image_path;
        if ($request->hasFile('image')) {
            $post->image_path = $this->images->put($request->file('image'), 'posts');
        }
        $post->save();
        if ($old !== null && $old !== $post->image_path) {
            $this->images->delete($old);
        }
        ActivityLog::record('post.save', $post->title);

        return redirect()->route('admin.posts.index')->with('success', 'Post saved.');
    }
}
