<?php

namespace App\Mcp\Tools;

use App\Mcp\ProductFacts;
use App\Models\Product;
use App\Services\ProductSearch;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class SearchProducts extends Tool
{
    private const LIMIT = 20;

    protected string $name = 'search_products';

    protected string $title = 'Search products';

    protected string $description = 'Finds products by what people call them, in English or Bangla, with every size, its price in taka and whether it is in stock. Leave out the query to list all products.';

    public function schema(JsonSchema $schema): array
    {
        return ['query' => $schema->string()->max(80)->description('Words to look for, such as "honey" or "shorisha tel".')];
    }

    public function handle(Request $request, ProductSearch $search): ResponseFactory
    {
        $typed = $request->validate(['query' => ['nullable', 'string', 'max:80']])['query'] ?? null;
        $products = Product::query()->forCards()
            ->when($typed, fn ($q) => $search->apply($q, $typed))
            ->orderBy('sort')->orderBy('id')->limit(self::LIMIT)->get();

        return Response::structured(['products' => $products->map(ProductFacts::of(...))->all()]);
    }
}
