<?php

namespace App\Services;

use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;

/**
 * The public pages as Markdown, for AI assistants: shorter than HTML, with the
 * same facts. /llms.txt, "Accept: text/markdown" and the shop's MCP tools use it.
 */
class MarkdownPages
{
    public function __construct(private readonly ShopSettings $settings, private readonly ShopAnswers $answers) {}

    /** The home page and /llms.txt: what we sell, and links to everything else. See llmstxt.org. */
    public function home(): string
    {
        $pages = Page::query()->published()->get()->map(fn (Page $p) => $this->link($p->title, route('page', $p)).": {$p->meta_description}");

        $posts = Post::query()->published()->limit(20)->get()->map($this->postLine(...));

        return $this->join([
            '# '.config('app.name'),
            '> '.$this->settings->description(),
            '## '.__('Products and prices'),
            $this->products(Product::query()->forCards()->orderBy('sort')->get()),
            '## '.__('Questions and answers'),
            $this->bullets($this->answers->byTopic()->flatten(1)->map(fn (array $i) => "{$i['q']} {$i['a']}")),
            '## '.__('Help'),
            $this->bullets(collect([
                $this->link(__('All products'), route('products.index')),
                $this->link(__('Questions and answers'), route('faq')),
                $this->link(__('Track order'), route('track')),
                $this->link(__('Contact us'), route('contact')),
            ])->concat($pages)),
            ...$posts->isEmpty() ? [] : ['## '.__('Blog'), $this->bullets($posts)],
            '## '.__('For AI assistants'),
            $this->bullets(collect([
                $this->link(__('Shop tools (MCP)'), route('mcp.card')).': '.__('Search products and read prices, stock and delivery charges.'),
                __('Every product, category and help page is also sent as Markdown to a request with "Accept: text/markdown".'),
            ])),
            '## '.__('Contact'),
            $this->waysToContact(),
        ]);
    }

    /** @param  Collection<int, Product>  $products */
    public function productList(string $title, Collection $products): string
    {
        return $this->join(['# '.$title, $products->isEmpty() ? __('No products found') : $this->products($products), $this->homeLink()]);
    }

    public function product(Product $product): string
    {
        return $this->join([
            '# '.$product->name,
            $product->summary ?: $product->short,
            '## '.__('Products and prices'),
            $this->bullets($product->activeVariants->map(fn (ProductVariant $v) => $this->price($v).', '.($v->inStock() ? __('In stock') : __('Out of stock')))),
            __('Delivery charge').': '.$this->answers->delivery(),
            ...$product->facts ? ['## '.__('Product details'), $this->bullets(collect($product->facts)->map(fn (array $f) => "{$f['label']}: {$f['value']}"))] : [],
            ...$this->questions($product->sections ?? []),
            ...$this->questions($product->faq ?? []),
            __('Order here').': '.route('products.show', $product),
            $this->homeLink(),
        ]);
    }

    public function faq(): string
    {
        return $this->join(['# '.__('Questions and answers'), ...$this->questions($this->answers->byTopic()->flatten(1)->all()), $this->homeLink()]);
    }

    public function contact(): string
    {
        return $this->join(['# '.__('Contact us'), $this->waysToContact(), $this->homeLink()]);
    }

    public function page(Page $page): string
    {
        // Staff write pages in Markdown. HTML in them is not shown on the page either.
        return $this->join(['# '.$page->title, strip_tags($page->body), $this->homeLink()]);
    }

    public function blog(): string
    {
        return $this->join(['# '.__('Blog'), $this->bullets(Post::query()->published()->get()->map($this->postLine(...))), $this->homeLink()]);
    }

    public function post(Post $post): string
    {
        return $this->join(['# '.$post->title, $post->answer, strip_tags($post->body), $this->homeLink()]);
    }

    private function postLine(Post $post): string
    {
        return $this->link($post->title, route('blog.show', $post)).': '.$post->summary();
    }

    /** @param  Collection<int, Product>  $products */
    private function products(Collection $products): string
    {
        return $this->bullets($products->map(fn (Product $p) => $this->link($p->name, route('products.show', $p)).': '
            .$p->activeVariants->map($this->price(...))->implode(', ').'. '.$p->summary));
    }

    private function waysToContact(): string
    {
        $contact = $this->settings->get('contact');

        return $this->bullets(collect([
            filled($contact['phone']) ? __('Phone').': '.$this->link('+88'.$contact['phone'], 'tel:+88'.$contact['phone']) : null,
            filled($contact['whatsapp']) ? 'WhatsApp: '.$this->settings->whatsappUrl() : null,
            filled($contact['facebook']) ? 'Facebook: '.$contact['facebook'] : null,
            __('Address').': '.$contact['address'],
            filled($contact['hours']) ? __('Opening hours').': '.$contact['hours'] : null,
        ])->filter());
    }

    private function price(ProductVariant $variant): string
    {
        return $variant->localLabel().' '.taka($variant->price);
    }

    /** @param  array<int, array{q: string, a: string}>  $items */
    private function questions(array $items): array
    {
        return collect($items)->flatMap(fn (array $i) => ['## '.$i['q'], $i['a']])->all();
    }

    private function homeLink(): string
    {
        return $this->link(config('app.name'), route('home'));
    }

    private function link(string $text, string $url): string
    {
        return "[{$text}]({$url})";
    }

    /** @param  Collection<int, string>  $lines */
    private function bullets(Collection $lines): string
    {
        return $lines->map(fn (string $line) => '- '.trim($line))->implode("\n");
    }

    /** @param  list<?string>  $parts */
    private function join(array $parts): string
    {
        return implode("\n\n", array_filter($parts, filled(...)))."\n";
    }
}
