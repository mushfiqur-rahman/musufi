<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Services\MarkdownPages;
use Illuminate\Http\Response;

/** Files for search engines and AI assistants, always built from the live catalogue. */
class SeoController extends Controller
{
    private const AI_CRAWLERS = ['OAI-SearchBot', 'ChatGPT-User', 'GPTBot', 'Claude-SearchBot', 'Claude-User', 'ClaudeBot', 'PerplexityBot', 'Perplexity-User', 'Google-Extended', 'Applebot-Extended'];

    public function sitemap(): Response
    {
        return response()->view('seo.sitemap', [
            'categories' => Category::query()->active()->get(),
            'products' => Product::query()->forCards()->get(),
            'posts' => Post::query()->published()->get(),
            'pages' => Page::query()->published()->get(),
        ])->header('Content-Type', 'application/xml');
    }

    /**
     * AI crawlers are named as well as "*", so nobody has to guess whether they
     * are welcome. They get the same rules, because a named crawler ignores "*".
     */
    public function robots(): Response
    {
        return $this->text(implode("\n", [
            'User-agent: *',
            ...array_map(fn (string $bot) => 'User-agent: '.$bot, self::AI_CRAWLERS),
            'Disallow: /admin',
            'Disallow: /account',
            'Disallow: /cart',
            'Disallow: /checkout',
            'Disallow: /order-received',
            'Content-Signal: '.config('shop.content_signal'),
            '',
            'Sitemap: '.route('sitemap'),
            '',
        ]));
    }

    public function llms(MarkdownPages $pages): Response
    {
        return $this->text($pages->home());
    }

    private function text(string $body): Response
    {
        return response($body)->header('Content-Type', 'text/plain; charset=utf-8');
    }
}
