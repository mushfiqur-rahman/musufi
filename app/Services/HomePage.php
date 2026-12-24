<?php

namespace App\Services;

/** The parts of the home page, in the order and with the headings the owner chose in Admin > Look and home page. */
class HomePage
{
    /** key => what the admin calls it. Each has a view in resources/views/store/home. */
    public const PARTS = [
        'categories' => 'Categories',
        'top' => 'Top selling products',
        'shelves' => 'A row for each category',
        'combos' => 'Combo deals',
        'story' => 'About the shop',
        'wide' => 'Wide banner',
        'for_you' => 'Just for you',
        'order' => 'How to order, and delivery charges',
        'reviews' => 'Customer reviews',
        'blog' => 'Newest blog posts',
        'questions' => 'Questions and answers',
    ];

    public function __construct(private readonly ShopSettings $settings) {}

    /** @return list<string> */
    public function visible(): array
    {
        return collect(self::PARTS)->keys()
            ->filter(fn (string $key) => $this->settings->get("home.{$key}.show"))
            ->sortBy(fn (string $key) => $this->settings->get("home.{$key}.sort"))->values()->all();
    }

    /** The owner's heading, or the usual one in the visitor's language. */
    public function heading(string $key): string
    {
        return $this->settings->get("home.{$key}.title") ?: match ($key) {
            'categories' => __('What would you like today?'),
            'top' => __('Top selling products'),
            'combos' => __('Combo deals'),
            'for_you' => __('Just for you'),
            'order' => __('How to order'),
            'reviews' => __('What our customers say'),
            'blog' => __('From our kitchen notes'),
            'questions' => __('Questions and answers'),
            default => '',
        };
    }
}
