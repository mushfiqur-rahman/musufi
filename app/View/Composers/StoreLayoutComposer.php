<?php

namespace App\View\Composers;

use App\Models\Category;
use App\Models\Page;
use App\Services\AdTracking;
use App\Services\Cart;
use App\Services\ShopSettings;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Gives the shop layout its menu, footer links, cart and contact details. */
class StoreLayoutComposer
{
    public function __construct(private readonly Cart $cart, private readonly ShopSettings $settings, private readonly AdTracking $ads, private readonly Request $request) {}

    public function compose(View $view): void
    {
        $view->with([
            'menuCategories' => Category::query()->active()->get(),
            'footerPages' => Page::query()->published()->where('in_footer', true)->get(['id', 'slug', 'title']),
            'menuLinks' => $this->settings->get('menu.links'),
            'cart' => $this->cart,
            'settings' => $this->settings,
            'pixel' => $this->ads->pixelFor($this->request),
            'askAboutAds' => $this->ads->shouldAsk($this->request),
            'hasAds' => $this->ads->isReady(),
        ]);
    }
}
