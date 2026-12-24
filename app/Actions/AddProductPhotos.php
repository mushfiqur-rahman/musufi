<?php

namespace App\Actions;

use App\Models\Product;
use App\Services\ImageStore;
use Illuminate\Http\UploadedFile;

/** Adds photos after the ones a product already has. */
class AddProductPhotos
{
    public const MAX = 10;

    public function __construct(private readonly ImageStore $images) {}

    /** @param  array<int, UploadedFile>  $files  Validated with ImageStore::RULES. */
    public function handle(Product $product, array $files): void
    {
        $sort = (int) $product->images()->max('sort');
        foreach ($files as $file) {
            $product->images()->create(['path' => $this->images->put($file, 'products'), 'alt' => $product->name, 'sort' => ++$sort]);
        }
    }
}
