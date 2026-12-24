<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/** First banners, the information pages in database/data/pages and the blog posts in database/data/posts. */
class ContentSeeder extends Seeder
{
    private const PAGES = [
        'about' => ['আমাদের কথা', 'মুসুফি কী বিক্রি করে, কোথায় পাঠায় আর কীভাবে যোগাযোগ করবেন।'],
        'delivery' => ['ডেলিভারির তথ্য', 'কোন খাবার কোথায় যায়, অর্ডার কীভাবে পৌঁছায় আর কীভাবে খোঁজ রাখবেন।'],
        'returns' => ['ফেরত ও রিফান্ড', 'পণ্য নষ্ট বা ভুল এলে কী করবেন আর টাকা কীভাবে ফেরত পাবেন।'],
        'privacy' => ['গোপনীয়তা নীতি', 'আমরা কী তথ্য রাখি, কেন রাখি আর কার সঙ্গে শেয়ার করি।'],
        'terms' => ['শর্তাবলি', 'অর্ডার, দাম, পেমেন্ট ও বাতিলের নিয়ম।'],
    ];

    /** File name in database/data/posts => title, short answer, category, drawing. */
    private const POSTS = [
        'khati-khejur-gur-chenar-upay' => ['খাঁটি খেজুরের গুড় চেনার উপায় কী?', 'গাঢ় বাদামি রং, নরম ভেতর আর খেজুরের রসের ঘ্রাণ, এই তিনটি থাকলে গুড় সাধারণত খাঁটি। খুব শক্ত, সাদাটে বা ভেতরে চকচকে দানা থাকলে চিনি মেশানো হতে পারে।', 'natural', 'gur'],
        'misti-koto-din-bhalo-thake' => ['মিষ্টি ফ্রিজে কত দিন ভালো থাকে?', 'রসগোল্লা ২–৩ দিন, দই ও চমচম ৩–৪ দিন, আর সন্দেশ ৪–৫ দিন। সব সময় ঢেকে রাখুন, আর টক গন্ধ পেলে খাবেন না।', 'sweets', 'rosogolla'],
        'dudh-na-fetiye-gurer-payesh' => ['দুধ না ফাটিয়ে গুড়ের পায়েস কীভাবে রাঁধব?', 'চুলা বন্ধ করে দুধ ৫ থেকে ১০ মিনিট ঠান্ডা হলে তবেই গুড় মেশান। ফুটন্ত দুধে গুড় দিলে দুধ ফেটে যেতে পারে।', 'natural', 'doi'],
    ];

    public function run(): void
    {
        if (Banner::query()->doesntExist()) {
            foreach ([
                ['title' => 'যশোরের মিষ্টি, বেকারি আর ঘরে তৈরি খাবার', 'subtitle' => 'কী দিয়ে তৈরি, কত দিন ভালো থাকে, কোথায় পাঠানো যায়: সব আগে জেনে অর্ডার করুন। টাকা দিন খাবার হাতে পেয়ে।', 'button_text' => 'সব খাবার দেখুন', 'url' => '/products', 'art' => 'rosogolla', 'placement' => 'hero'],
                ['title' => 'শীত মানেই নলেন গুড়', 'subtitle' => 'খেজুরের পাটালি, গুড়ের সন্দেশ আর নারকেলের নাড়ু। মৌসুম থাকতে থাকতে নিন।', 'button_text' => 'পাটালি গুড় দেখুন', 'url' => '/products/khejur-gur-patali', 'art' => 'gur', 'placement' => 'wide'],
                ...File::json(database_path('data/slides.json')),
            ] as $sort => $banner) {
                Banner::query()->create($banner + ['sort' => $sort]);
            }
        }

        foreach (array_keys(self::PAGES) as $sort => $slug) {
            [$title, $description] = self::PAGES[$slug];
            Page::query()->firstOrCreate(['slug' => $slug], [
                'title' => $title,
                'meta_description' => $description,
                'body' => File::get(database_path("data/pages/{$slug}.md")),
                'is_published' => true,
                'sort' => $sort,
            ]);
        }

        $categories = Category::query()->pluck('id', 'slug');
        foreach (self::POSTS as $slug => [$title, $answer, $category, $art]) {
            Post::query()->firstOrCreate(['slug' => $slug], [
                'title' => $title,
                'answer' => $answer,
                'body' => File::get(database_path("data/posts/{$slug}.md")),
                'category_id' => $categories[$category] ?? null,
                'art' => $art,
                'is_published' => true,
                'published_at' => now(),
            ]);
        }
    }
}
