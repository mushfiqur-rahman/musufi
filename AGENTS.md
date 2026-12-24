# Musufi: guide for people and assistants who change the code

Online shop for sweets, bakery, homemade and natural food in Jashore, Bangladesh. Laravel 13, Blade, Tailwind CSS 4, small plain JavaScript modules, MariaDB. The shop is in Bangla, the admin in English. Read `CLAUDE.md` for the Laravel conventions.

## Where things are

| What | Where |
| --- | --- |
| Shop pages | `routes/web.php`, `app/Http/Controllers/Store`, `resources/views/store` |
| Parts of the home page | `resources/views/store/home`, listed in `app/Services/HomePage.php` |
| Admin | `routes/admin.php`, `app/Http/Controllers/Admin`, `resources/views/admin` |
| Starting settings, languages, drawings | `config/shop.php` (the owner's saved settings lie over them, see `ShopSettings`) |
| Colours, fonts, stitch line, counter | `resources/css/app.css` |
| Orders, stock, purchases | `app/Actions/PlaceOrder.php`, `app/Services/Inventory.php`, `app/Actions/RecordPurchase.php` |
| Income and profit | `app/Services/Reports.php`, `app/Enums/Period.php` |
| Delivery zones and reach | `app/Enums/DeliveryZone.php`, `app/Support/Geo.php` |
| Search engines and AI assistants | `StructuredData`, `MarkdownPages`, `SeoController` |
| Starting products and texts | `database/data` |

## Rules

- Money is whole taka in integers. Prices are always read on the server, never taken from the browser.
- Stock changes only through `Inventory`. A purchase becomes a cost when its goods are sold, so it is not an expense.
- Costs and suppliers never appear outside the admin.
- Every admin route sits in a `can:` group from `App\Enums\Permission`.
- No inline handlers and no `style=""`: the content security policy blocks them. Raw output (`{!!`) only where `SecurityTest` allows it.
- Every shop text goes through `__()` and needs a line in `lang/bn.json`. `TranslationTest` lists the missing ones.
- Never show made-up reviews, sales numbers or stock warnings.
- Light theme only. Check new pages at 375 px and 1440 px.

## Before you finish

```sh
vendor/bin/pint
php artisan test
npm run build
```
