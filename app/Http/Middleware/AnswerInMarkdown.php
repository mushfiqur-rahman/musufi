<?php

namespace App\Http\Middleware;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Services\MarkdownPages;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends a public page as Markdown when an AI assistant asks for it with
 * "Accept: text/markdown". Browsers never do, so they always get the page.
 */
class AnswerInMarkdown
{
    public function __construct(private readonly MarkdownPages $pages) {}

    public function handle(Request $request, Closure $next): Response
    {
        $markdown = $this->isWanted($request) ? $this->markdown($request) : null;
        $response = $markdown === null
            ? $next($request)
            : response($markdown)->header('Content-Type', 'text/markdown; charset=utf-8');

        if ($response->isOk()) {
            $response->headers->set('Link', $this->links($request));
        }

        // Tells caches that this address has two versions.
        return $response->setVary('Accept', false);
    }

    /** Where assistants find the rest, without reading the page first (RFC 8288). */
    private function links(Request $request): string
    {
        return implode(', ', [
            '<'.$request->url().'>; rel="alternate"; type="text/markdown"',
            '<'.route('llms').'>; rel="describedby"; type="text/plain"',
            '<'.route('mcp.card').'>; rel="service-desc"; type="application/json"',
            '<'.route('sitemap').'>; rel="sitemap"; type="application/xml"',
        ]);
    }

    private function isWanted(Request $request): bool
    {
        $types = array_flip($request->getAcceptableContentTypes()); // The most wanted first.

        return isset($types['text/markdown']) && $types['text/markdown'] < ($types['text/html'] ?? PHP_INT_MAX);
    }

    /** Null when this page has no Markdown version, such as a hidden product or a search: then the normal page answers. */
    private function markdown(Request $request): ?string
    {
        $shown = $request->route()->parameter('product') ?? $request->route()->parameter('category') ?? $request->route()->parameter('page') ?? $request->route()->parameter('post');

        return match (true) {
            $request->routeIs('home') => $this->pages->home(),
            $request->routeIs('contact') => $this->pages->contact(),
            $request->routeIs('blog') => $this->pages->blog(),
            $request->routeIs('faq') => $this->pages->faq(),
            $request->routeIs('products.index') && $request->query() === [] => $this->pages->productList(__('All products'), Product::query()->forCards()->orderBy('sort')->get()),
            $shown instanceof Category && $shown->is_active => $this->pages->productList($shown->name, $shown->products()->forCards()->orderBy('sort')->get()),
            $shown instanceof Product && $shown->load(['category', 'activeVariants'])->isVisible() => $this->pages->product($shown),
            $shown instanceof Page && $shown->is_published => $this->pages->page($shown),
            $shown instanceof Post && $shown->isVisible() => $this->pages->post($shown),
            default => null,
        };
    }
}
