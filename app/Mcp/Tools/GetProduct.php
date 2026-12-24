<?php

namespace App\Mcp\Tools;

use App\Mcp\ProductFacts;
use App\Models\Product;
use App\Services\MarkdownPages;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class GetProduct extends Tool
{
    protected string $name = 'get_product';

    protected string $title = 'Read about a product';

    protected string $description = 'Everything the shop says about one product: sizes, prices, stock, where it comes from, how to keep it, and questions and answers.';

    public function schema(JsonSchema $schema): array
    {
        return ['slug' => $schema->string()->max(150)->description('The slug from search_products. It is also the last part of the address of the product.')->required()];
    }

    public function handle(Request $request, MarkdownPages $pages): Response|ResponseFactory
    {
        $slug = $request->validate(['slug' => ['required', 'string', 'max:150']])['slug'];
        $product = Product::query()->forCards()->where('slug', $slug)->first();

        return $product
            ? Response::structured(ProductFacts::of($product) + ['details' => $pages->product($product)])
            : Response::error('There is no product with this slug. Use search_products to find it.');
    }
}
