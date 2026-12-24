<?php

namespace App\Mcp\Tools;

use App\Services\ShopAnswers;
use App\Services\ShopSettings;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class GetShopInfo extends Tool
{
    protected string $name = 'get_shop_info';

    protected string $title = 'Delivery, payment and contact';

    protected string $description = 'Delivery charges and times, ways to pay, returns, opening hours and how to contact the shop.';

    public function handle(ShopSettings $settings, ShopAnswers $answers): ResponseFactory
    {
        return Response::structured([
            'name' => config('app.name'),
            'url' => url('/'),
            'phone' => $settings->phone() ? '+88'.$settings->phone() : null,
            'address' => $settings->get('contact.address'),
            'opening_hours' => $settings->get('contact.hours'),
            'delivery' => $answers->delivery(),
            'questions' => $answers->byTopic()->flatten(1)->map(fn (array $i) => ['question' => $i['q'], 'answer' => $i['a']])->values()->all(),
            'track_order' => route('track'),
        ]);
    }
}
