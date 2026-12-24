<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Product;
use App\Services\StructuredData;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(): View
    {
        return view('store.blog', ['posts' => Post::query()->published()->paginate(12)]);
    }

    public function show(Post $post, StructuredData $data): View
    {
        abort_unless($post->isVisible(), 404);

        return view('store.post', [
            'post' => $post,
            'schema' => $data->post($post),
            'products' => $post->category_id ? Product::query()->forCards()->where('category_id', $post->category_id)->orderBy('sort')->limit(4)->get() : collect(),
            'more' => Post::query()->published()->whereKeyNot($post->id)->limit(3)->get(),
        ]);
    }
}
