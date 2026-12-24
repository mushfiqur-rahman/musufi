<?php

namespace Tests\Feature;

use App\Http\Controllers\Store\CatalogController;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TranslationTest extends TestCase
{
    public function test_every_shop_text_has_a_bangla_version(): void
    {
        $bangla = File::json(lang_path('bn.json'));
        $files = [...File::allFiles(resource_path('views')), ...File::allFiles(app_path())];
        $texts = array_values(CatalogController::SORTS);

        foreach ($files as $file) {
            $source = $file->getContents();
            preg_match_all("/\\b__\\(\\s*'((?:[^'\\\\]|\\\\.)+)'/", $source, $found);
            array_push($texts, ...array_map('stripslashes', $found[1]));
            // Enum labels: __(match ($this) { ... => 'Text' })
            if (preg_match('/__\(match \(\$this\) \{(.*?)\}\)/s', $source, $match)) {
                preg_match_all("/=> '([^']+)'/", $match[1], $labels);
                array_push($texts, ...$labels[1]);
            }
        }
        $missing = array_values(array_diff(array_unique($texts), array_keys($bangla)));

        $this->assertSame([], $missing, 'Add these to lang/bn.json.');
    }

    public function test_the_shop_is_in_bangla_and_the_admin_in_english(): void
    {
        config(['shop.locales' => ['bn' => 'বাংলা'], 'app.locale' => 'bn']);
        app()->setLocale('bn');
        $this->seed(DatabaseSeeder::class);
        $this->get('/')->assertOk()->assertSee('<html lang="bn">', false)->assertSee('রসগোল্লা')->assertSee('৳১৮০')
            ->assertDontSee('Add to cart')->assertDontSee('/language/');
        $this->post('/language/en')->assertNotFound();

        $this->actingAs(User::factory()->staff()->create())->get('/admin')->assertOk()
            ->assertSee('<html lang="en">', false)->assertSee('To call and confirm');
    }

    public function test_visitors_can_switch_language_when_the_shop_offers_two(): void
    {
        config(['shop.locales' => ['en' => 'English', 'bn' => 'বাংলা']]);
        $this->from('/cart')->post('/language/bn')->assertRedirect('/cart');
        $this->get('/cart')->assertSee('আপনার কার্ট')->assertSee('lang="bn"', false);
        $this->post('/language/xx')->assertNotFound();
    }
}
