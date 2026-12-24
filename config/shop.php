<?php

return [
    /*
    | Staff must turn on two-step login before they can open the admin. Only turn
    | this off on a development computer.
    */
    'require_staff_2fa' => (bool) env('SHOP_REQUIRE_STAFF_2FA', true),

    /*
    | Only when the shop sits behind a proxy such as Cloudflare: the proxy's IP
    | addresses, separated by commas. Without this, every customer seems to come
    | from the proxy and the order limit would stop them all.
    */
    'trusted_proxies' => env('SHOP_TRUSTED_PROXIES'),

    /*
    | What AI companies may do with the texts of the shop, in /robots.txt: show them in
    | search results, use them to answer a question, and train a model on them.
    | See contentsignals.org.
    */
    'content_signal' => 'search=yes, ai-input=yes, ai-train=no',

    // Days to keep the activity log.
    'activity_days' => (int) env('SHOP_ACTIVITY_DAYS', 365),

    /*
    | Languages a visitor can pick. With one language there is no language button.
    | To offer English as well, add 'en' => 'English': the buttons and messages are
    | ready, but product texts, pages and posts show as they are typed in the admin.
    */
    'locales' => ['bn' => 'বাংলা'],

    // The shop's own drawings, for a product, category, banner or post without a photo.
    'art' => [
        'rosogolla' => 'Rosogolla', 'doi' => 'Sweet yogurt', 'sandesh' => 'Sandesh', 'chomchom' => 'Chomchom',
        'cake' => 'Cake', 'bread' => 'Bread', 'biscuit' => 'Biscuits', 'toast' => 'Toast biscuits', 'pitha' => 'Pitha', 'naru' => 'Coconut naru',
        'muri' => 'Puffed rice', 'pickle' => 'Pickle', 'gur' => 'Date molasses', 'jar' => 'Honey jar', 'bottle' => 'Oil bottle', 'ghee' => 'Ghee',
    ],

    /*
    | Starting values for Admin > Settings. Once the owner saves the form, the
    | saved values are used instead.
    */
    'defaults' => [
        // Empty texts use the usual ones, in the visitor's language.
        'brand' => [
            'name' => '',
            'tagline' => 'আস্থা আর নির্ভরতা',
            'title' => '',
            'description' => '',
            'footer' => 'আস্থা আর নির্ভরতা, বিশ্বাসের অপূর্ব সমন্বয় মুসুফি।',
            'logo' => null,
            'share' => null,
        ],
        // The links beside the categories at the top of the shop.
        'menu' => ['links' => [
            ['text' => 'আমাদের কথা', 'url' => '/page/about'],
            ['text' => 'ব্লগ', 'url' => '/blog'],
            ['text' => 'প্রশ্নোত্তর', 'url' => '/faq'],
            ['text' => 'যোগাযোগ', 'url' => '/contact'],
        ]],
        // The parts of the home page and their order. See App\Services\HomePage.
        'home' => array_map(fn (int $sort) => ['show' => true, 'sort' => $sort, 'title' => null], [
            'categories' => 1, 'top' => 2, 'shelves' => 3, 'combos' => 4, 'story' => 5, 'wide' => 6,
            'for_you' => 7, 'order' => 8, 'reviews' => 9, 'blog' => 10, 'questions' => 11,
        ]),
        'story' => [
            'title' => 'যশোরের স্বাদ মানে কী?',
            'text' => 'শীতের ভোরে নামানো খেজুরের রস, সেই রসের নলেন গুড়, আর গুড়ের সন্দেশ। যশোরের এই চেনা স্বাদগুলোই আমরা আপনার টেবিলে পৌঁছে দিতে চাই। সঙ্গে থাকে বেকারির রুটি-কেক আর ঘরে বানানো পিঠা, নাড়ু, আচার।',
            'button' => 'আমাদের কথা পড়ুন',
            'url' => '/page/about',
        ],
        'contact' => [
            // Empty until the owner fills it in. The shop hides the phone links until then.
            'phone' => '',
            'whatsapp' => '',
            'email' => '',
            'address' => 'যশোর, খুলনা, বাংলাদেশ',
            // Jashore. Delivery charges are counted from here. See App\Support\Geo.
            'district_id' => 20,
            // A link to the shop on Google Maps.
            'map' => '',
            'hours' => 'প্রতিদিন সকাল ৯টা থেকে রাত ৯টা',
            'facebook' => 'https://www.facebook.com/profile.php?id=61596836403536',
            'dbid' => '',
            'trade_licence' => '',
        ],
        // Website orders allowed in 24 hours. Null means no limit.
        'fraud' => [
            'ip_orders' => 3,
            'phone_orders' => 3,
        ],
        // Sign-in codes sent by SMS in 24 hours. Each one costs money.
        'signin' => [
            'codes_per_phone' => 5,
            'codes_per_day' => 300,
        ],
        'delivery' => [
            'local_fee' => 50,
            'local_days' => 'একই দিন বা পরদিন',
            'division_fee' => 90,
            'division_days' => '১–২ দিন',
            'country_fee' => 130,
            'country_days' => '২–৩ দিন',
            'free_over' => null,
        ],
        'payment' => [
            'cod' => true,
            'bkash_number' => '',
            'nagad_number' => '',
        ],
        // Uploaded pictures. See App\Services\ImageStore.
        'pictures' => [
            'webp' => true,
            'quality' => 82,
            'longest_side' => 2000,
        ],
        // Codes that prove to Google and Bing that the shop is yours.
        'seo' => ['google' => '', 'bing' => ''],
        'announcement' => [
            'active' => false,
            'text' => '',
        ],
    ],
];
