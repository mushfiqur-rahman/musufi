<?php

namespace App\Http\Controllers\Store;

use App\Enums\Service;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\Connections;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __invoke(Page $page, Connections $connections): View
    {
        abort_unless($page->is_published, 404);

        return view('store.page', [
            'page' => $page,
            // The companies that are switched on right now, so the privacy page is never out of date.
            'services' => $page->slug === 'privacy' ? array_filter(Service::cases(), $connections->isReady(...)) : [],
        ]);
    }
}
