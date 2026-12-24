<?php

namespace App\View\Composers;

use App\Enums\OrderStatus;
use App\Enums\Permission;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\View\View;

/** The admin menu, showing only what the signed-in staff member may open. */
class AdminLayoutComposer
{
    /** Up to this many links fit on a small screen, so the sub-menus all stay open. */
    private const FITS = 8;

    public function compose(View $view): void
    {
        $user = Auth::user();
        // The daily work is always in sight. The rest sits in sub-menus.
        $top = [
            ['admin.dashboard', 'fa-gauge', 'Dashboard', Permission::ViewDashboard],
            ['admin.orders.index', 'fa-receipt', 'Orders', Permission::ViewOrders],
        ];
        $groups = [
            ['Customers', 'fa-users', [
                ['admin.customers.index', 'fa-user', 'All customers', Permission::ViewCustomers],
                ['admin.messages.index', 'fa-envelope', 'Messages', Permission::ViewCustomers],
                ['admin.returns.index', 'fa-rotate-left', 'Returns', Permission::ViewOrders],
                ['admin.reviews.index', 'fa-star', 'Reviews', Permission::ManageMarketing],
                ['admin.blocked-phones.index', 'fa-phone-slash', 'Blocked numbers', Permission::ViewOrders],
            ]],
            ['Catalogue', 'fa-cookie-bite', [
                ['admin.products.index', 'fa-box', 'Products', Permission::ViewProducts],
                ['admin.categories.index', 'fa-layer-group', 'Categories', Permission::ManageProducts],
                ['admin.inventory.index', 'fa-boxes-stacked', 'Stock', Permission::ViewProducts],
            ]],
            ['Website', 'fa-globe', [
                ['admin.appearance.edit', 'fa-palette', 'Look and home page', Permission::ManageContent],
                ['admin.banners.index', 'fa-image', 'Banners', Permission::ManageContent],
                ['admin.posts.index', 'fa-pen-nib', 'Blog', Permission::ManageContent],
                ['admin.pages.index', 'fa-file-lines', 'Pages', Permission::ManageContent],
                ['admin.faqs.index', 'fa-circle-question', 'FAQ', Permission::ManageContent],
                ['admin.coupons.index', 'fa-ticket', 'Coupons', Permission::ManageMarketing],
            ]],
            ['Money', 'fa-wallet', [
                ['admin.reports', 'fa-chart-line', 'Income and profit', Permission::ManageFinance],
                ['admin.expenses.index', 'fa-money-bill', 'Expenses', Permission::ManageFinance],
                ['admin.purchases.index', 'fa-truck-ramp-box', 'Purchases', Permission::ManageFinance],
            ]],
            ['Shop', 'fa-gear', [
                ['admin.settings.edit', 'fa-sliders', 'Settings', Permission::ManageSettings],
                ['admin.payment-accounts.index', 'fa-credit-card', 'Payment methods', Permission::ManageSettings],
                ['admin.connections.index', 'fa-plug', 'Connections', Permission::ManageSettings],
                ['admin.staff.index', 'fa-user-shield', 'Staff', Permission::ManageStaff],
                ['admin.roles.index', 'fa-key', 'Roles', Permission::ManageStaff],
                ['admin.activity', 'fa-clock-rotate-left', 'Activity log', Permission::ViewActivity],
            ]],
        ];

        $allowed = fn (array $links) => collect($links)->filter(fn (array $link) => $user->allows($link[3]))->map(fn (array $link) => [
            'route' => $link[0], 'icon' => $link[1], 'text' => $link[2],
            'current' => Request::routeIs(preg_replace('/\.(index|edit)$/', '.*', $link[0])),
        ])->values();

        $menu = collect($groups)->map(fn (array $group) => ['text' => $group[0], 'icon' => $group[1], 'links' => $allowed($group[2])])
            ->filter(fn (array $group) => $group['links']->isNotEmpty())->values();

        $view->with([
            'topLinks' => $allowed($top),
            'menu' => $menu,
            'menuIsLong' => $menu->sum(fn (array $group) => $group['links']->count()) > self::FITS,
            'newOrders' => $user->allows(Permission::ViewOrders) ? Order::query()->where('status', OrderStatus::New)->count() : 0,
        ]);
    }
}
