<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ImageStore;
use Illuminate\Http\RedirectResponse;

class ProductImageController extends Controller
{
    public function __construct(private readonly ImageStore $images) {}

    /** Shows this photo first. */
    public function main(Product $product, int $image): RedirectResponse
    {
        $photo = $product->images()->findOrFail($image);
        $photo->update(['sort' => (int) $product->images()->min('sort') - 1]);

        return back()->with('success', 'Main photo changed.');
    }

    public function destroy(Product $product, int $image): RedirectResponse
    {
        $photo = $product->images()->findOrFail($image);
        $photo->delete();
        $this->images->delete($photo->path);

        return back()->with('success', 'Photo deleted.');
    }
}
