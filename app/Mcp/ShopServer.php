<?php

namespace App\Mcp;

use App\Mcp\Tools\GetProduct;
use App\Mcp\Tools\GetShopInfo;
use App\Mcp\Tools\SearchProducts;
use Laravel\Mcp\Enums\ProtocolVersion;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Tool;

/**
 * The shop for AI assistants, at /mcp. Anyone may call it without signing in, so
 * a tool here only reads what every visitor can see. Never add one that shows
 * orders or customers, or that changes something.
 */
class ShopServer extends Server
{
    public const VERSION = '1.0.0';

    /** @var list<class-string<Tool>> */
    public const TOOLS = [SearchProducts::class, GetProduct::class, GetShopInfo::class];

    protected string $version = self::VERSION;

    protected string $instructions = 'Products, prices, stock and delivery charges of a food shop in Bangladesh. Prices are in Bangladeshi taka (BDT). To order, send the customer to the address of the product.';

    protected array $capabilities = [self::CAPABILITY_TOOLS => ['listChanged' => false]];

    protected array $tools = self::TOOLS;

    protected function boot(): void
    {
        $this->name = config('app.name');
    }

    /** @return list<array<string, mixed>> For the scripts on our own pages. See resources/js/store/agent-tools.js. */
    public static function toolList(): array
    {
        return array_map(fn (string $tool) => app($tool)->toArray(), self::TOOLS);
    }

    /**
     * Tells assistants where the server is. The proposal is still changing, so this has the fields of the
     * first version (SEP-1649: serverInfo, transport, capabilities) and of the newer one (name, remotes).
     *
     * @return array<string, mixed>
     */
    public static function card(): array
    {
        $about = 'Search the products of '.config('app.name').' and read prices, stock, delivery charges and answers.';

        return [
            '$schema' => 'https://static.modelcontextprotocol.io/schemas/mcp-server-card/v1.json',
            'name' => implode('.', array_reverse(explode('.', (string) parse_url(url('/'), PHP_URL_HOST)))).'/shop',
            'title' => config('app.name'),
            'version' => self::VERSION,
            'description' => $about,
            'websiteUrl' => url('/'),
            'protocolVersion' => ProtocolVersion::initializeSupported()[0],
            'serverInfo' => ['name' => config('app.name'), 'title' => config('app.name'), 'version' => self::VERSION],
            'transport' => ['type' => 'streamable-http', 'endpoint' => route('mcp')],
            'remotes' => [['type' => 'streamable-http', 'url' => route('mcp')]],
            'capabilities' => ['tools' => ['listChanged' => false]],
            'authentication' => ['required' => false],
            'tools' => self::toolList(),
        ];
    }
}
