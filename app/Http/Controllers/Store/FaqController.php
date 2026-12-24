<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\ShopAnswers;
use App\Services\ShopSettings;
use App\Services\StructuredData;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function __invoke(ShopAnswers $answers, ShopSettings $settings, StructuredData $data): View
    {
        $topics = $answers->byTopic();

        return view('store.faq', [
            'topics' => $topics,
            'settings' => $settings,
            'schema' => $data->questions($topics->flatten(1)->all()),
        ]);
    }
}
