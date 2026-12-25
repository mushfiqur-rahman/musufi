<?php

namespace Tests\Feature;

use App\Mcp\ShopServer;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\ShopSettings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** What AI assistants can read and use. */
class AgentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function rpc(string $method, array $params = [], array $headers = []): TestResponse
    {
        return $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params], $headers + ['Accept' => 'application/json, text/event-stream']);
    }

    private function tool(string $name, array $arguments = []): TestResponse
    {
        return $this->rpc('tools/call', ['name' => $name, 'arguments' => (object) $arguments])->assertOk();
    }

    public function test_the_server_card_leads_to_a_working_server(): void
    {
        $card = $this->get('/.well-known/mcp/server-card.json')->assertOk()->assertHeader('Content-Type', 'application/json')->json();
        $this->assertSame(url('/mcp'), $card['transport']['endpoint']);
        $this->assertSame($card['transport']['endpoint'], $card['remotes'][0]['url']);

        $answer = $this->rpc('initialize', ['protocolVersion' => $card['protocolVersion'], 'capabilities' => (object) [], 'clientInfo' => ['name' => 'test', 'version' => '1']])->assertOk()->json('result');
        $this->assertSame($card['protocolVersion'], $answer['protocolVersion']);
        $this->assertSame($card['capabilities'], $answer['capabilities']);
        $this->assertSame([$card['serverInfo']['name'], $card['serverInfo']['version']], [$answer['serverInfo']['name'], $answer['serverInfo']['version']]);
        $this->assertEqualsCanonicalizing(array_column($card['tools'], 'name'), array_column($this->rpc('tools/list')->json('result.tools'), 'name'));
    }

    public function test_assistants_find_products_the_way_people_type(): void
    {
        foreach (['honey', 'মধু', 'modhu'] as $typed) {
            $this->assertContains('sundarban-honey', $this->tool('search_products', ['query' => $typed])->json('result.structuredContent.products.*.slug'), $typed);
        }
        $all = $this->tool('search_products')->json('result.structuredContent.products');
        $this->assertCount(Product::query()->visible()->count(), $all);
        $variant = ProductVariant::query()->findOrFail($all[0]['sizes'][0]['size_id']);
        $this->assertSame([$variant->price, 'BDT', true], [$all[0]['sizes'][0]['price'], $all[0]['sizes'][0]['currency'], $all[0]['sizes'][0]['in_stock']]);

        $this->tool('get_product', ['slug' => 'sundarban-honey'])->assertJsonPath('result.isError', false)->assertSee('Sundarban');
        $this->tool('get_shop_info')->assertJsonPath('result.structuredContent.phone', '+8801700000000');
    }

    public function test_tools_only_tell_what_every_visitor_can_see(): void
    {
        $product = Product::query()->where('slug', 'sundarban-honey')->sole();
        ProductVariant::query()->where('product_id', $product->id)->update(['cost' => 77123, 'stock' => 88123]);
        $order = $this->placeOrder();
        foreach ([$this->tool('search_products'), $this->tool('get_product', ['slug' => $product->slug]), $this->tool('get_shop_info')] as $answer) {
            foreach (['77123', '88123', $order->number, self::PHONE] as $secret) {
                $this->assertStringNotContainsString($secret, $answer->getContent());
            }
        }
        foreach (ShopServer::toolList() as $tool) {
            $this->assertTrue($tool['annotations']['readOnlyHint'], "{$tool['name']} has to be read-only.");
        }

        $product->update(['status' => 'draft']);
        $this->tool('get_product', ['slug' => $product->slug])->assertJsonPath('result.isError', true);
        $this->assertNotContains($product->slug, $this->tool('search_products')->json('result.structuredContent.products.*.slug'));
        $this->get("/products/{$product->slug}", ['Accept' => 'text/markdown'])->assertNotFound();
    }

    public function test_bad_calls_get_a_clean_answer(): void
    {
        $this->tool('search_products', ['query' => ['a']])->assertJsonPath('result.isError', true);
        $this->tool('search_products', ['query' => str_repeat('a', 81)])->assertJsonPath('result.isError', true);
        $this->tool('get_product')->assertJsonPath('result.isError', true);
        $this->rpc('tools/list', headers: ['Origin' => 'https://other.example'])->assertForbidden();
        $this->get('/mcp')->assertStatus(405);
        $this->assertSame([], $this->rpc('tools/list')->headers->getCookies(), 'No session for assistants.');
    }

    public function test_the_page_offers_the_same_tools_to_the_browser(): void
    {
        preg_match('/data-agent-tools="([^"]+)"/', $this->get('/')->getContent(), $found);
        $tools = json_decode(html_entity_decode($found[1]), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(array_column(ShopServer::toolList(), 'name'), array_column($tools, 'name'));
        foreach ($tools as $tool) {
            $this->assertNotEmpty($tool['description']);
            $this->assertSame('object', $tool['inputSchema']['type']);
        }
    }

    public function test_pages_are_sent_as_markdown_on_request(): void
    {
        $product = Product::query()->with('activeVariants')->where('slug', 'sundarban-honey')->sole();
        $urls = ['/', '/products', '/faq', '/contact', '/products/sundarban-honey', '/category/'.Category::query()->value('slug'), '/page/'.Page::query()->value('slug')];
        foreach ($urls as $url) {
            $answer = $this->get($url, ['Accept' => 'text/markdown, text/html;q=0.8'])->assertOk()->assertHeader('Content-Type', 'text/markdown; charset=utf-8');
            $this->assertStringContainsString('Accept', implode(',', $answer->baseResponse->getVary()));
            $this->assertStringStartsWith('# ', $answer->getContent());
            $this->assertStringNotContainsString('</', $answer->getContent());

            foreach (['text/html,application/xhtml+xml,*/*;q=0.8', '*/*', 'text/html, text/markdown;q=0.5'] as $browser) {
                $page = $this->get($url, ['Accept' => $browser])->assertOk()->assertHeader('Content-Type', 'text/html; charset=utf-8');
                $this->assertContains('Accept', $page->baseResponse->getVary());
            }
        }
        $this->get('/products/sundarban-honey', ['Accept' => 'text/markdown'])->assertSee(taka($product->activeVariants->first()->price));
        $this->get('/products?q=honey', ['Accept' => 'text/markdown'])->assertHeader('Content-Type', 'text/html; charset=utf-8');
    }

    public function test_the_home_page_points_to_everything_an_assistant_needs(): void
    {
        foreach (['text/html', 'text/markdown'] as $type) {
            $header = $this->get('/', ['Accept' => $type])->headers->get('Link');
            preg_match_all('/<([^>]+)>; rel="([^"]+)"/', $header, $links);
            $this->assertSame(['alternate', 'describedby', 'service-desc', 'sitemap'], $links[2]);
            foreach ($links[1] as $url) {
                $this->get($url)->assertOk();
            }
        }
    }

    public function test_the_contact_page_follows_the_settings(): void
    {
        app(ShopSettings::class)->save(['contact' => ['whatsapp' => '', 'facebook' => '', 'hours' => '8 am to 8 pm'] + config('shop.defaults.contact')]);
        $this->get('/contact')->assertOk()->assertSee('01700000000')->assertSee('8 am to 8 pm')->assertDontSee('wa.me')->assertDontSee('facebook.com');
        $this->get('/contact', ['Accept' => 'text/markdown'])->assertSee('8 am to 8 pm')->assertDontSee('WhatsApp');
    }

    public function test_llms_txt_has_the_agreed_form(): void
    {
        $text = $this->get('/llms.txt')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/\A# [^\n]+\n\n> [^\n]+\n\n## /', $text);
        foreach ([route('products.show', 'sundarban-honey'), route('faq'), route('page', 'about'), route('mcp.card')] as $url) {
            $this->assertStringContainsString("]({$url})", $text);
        }
    }

    public function test_the_home_page_tells_who_we_are_and_what_things_cost(): void
    {
        $page = $this->get('/')->assertSee('href="tel:', false)->assertSee(route('page', 'about'))->assertSee(route('page', 'terms'))->assertSee('href="'.route('contact').'"', false);
        preg_match_all('/<script type="application\/ld\+json"[^>]*>(.*?)<\/script>/s', $page->getContent(), $found);
        $data = collect($found[1])->map(fn ($json) => json_decode($json, true))->flatMap(fn ($d) => $d['@graph'] ?? [$d])->keyBy(fn (array $thing) => implode(' ', (array) $thing['@type']));

        foreach (['telephone', 'address', 'sameAs'] as $field) {
            $this->assertNotEmpty($data['Organization OnlineStore'][$field]);
        }
        $this->assertNotEmpty($data['ItemList']['itemListElement']);
        foreach ($data['ItemList']['itemListElement'] as $line) {
            $product = Product::query()->where('slug', basename($line['url']))->sole();
            $page->assertSee($line['name'])->assertSee(taka($product->mainVariant()->price));
        }
        $this->assertStringContainsString("\nContent-Signal: search=yes, ai-input=yes, ai-train=no\n", $this->get('/robots.txt')->getContent());
    }
}
