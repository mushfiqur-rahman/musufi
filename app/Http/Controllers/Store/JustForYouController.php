<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Http\Response;

/** Sends the next part of "Just for you" on the home page. */
class JustForYouController extends Controller
{
    private const PER_PAGE = 10;

    public function __invoke(): Response
    {
        // Only a piece of a page, so search engines should not list it.
        return response()->view('store.partials.just-for-you', ['products' => self::products()])->header('X-Robots-Tag', 'noindex');
    }

    public static function products(?int $page = null): Paginator
    {
        return Product::query()->forCards()->orderByDesc('is_featured')->orderBy('sort')->orderBy('id')
            ->simplePaginate(self::PER_PAGE, page: $page)->withPath(route('just-for-you'));
    }
}
