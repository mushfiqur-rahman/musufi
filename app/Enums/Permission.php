<?php

namespace App\Enums;

/**
 * Everything a staff member may be allowed to do. Each case is registered as a
 * gate in AppServiceProvider and enforced on the admin routes. Which role has
 * which permission is chosen in Admin > Roles.
 */
enum Permission: string
{
    case ViewDashboard = 'dashboard.view';
    case ViewOrders = 'orders.view';
    case ManageOrders = 'orders.manage';
    case ViewCustomers = 'customers.view';
    case ManageCustomers = 'customers.manage';
    case ViewProducts = 'products.view';
    case ManageProducts = 'products.manage';
    case ManageMarketing = 'marketing.manage';
    case ManageContent = 'content.manage';
    case ManageFinance = 'finance.manage';
    case ManageSettings = 'settings.manage';
    case ManageStaff = 'staff.manage';
    case ViewActivity = 'activity.view';

    public function label(): string
    {
        return match ($this) {
            self::ViewDashboard => 'See the dashboard',
            self::ViewOrders => 'See orders, returns and blocked numbers',
            self::ManageOrders => 'Create and change orders, block numbers',
            self::ViewCustomers => 'See customers',
            self::ManageCustomers => 'Block customers and write notes',
            self::ViewProducts => 'See products and stock',
            self::ManageProducts => 'Change products, prices, categories and stock',
            self::ManageMarketing => 'Coupons and reviews',
            self::ManageContent => 'Home page, banners, blog, pages and questions',
            self::ManageFinance => 'Income reports, expenses, purchases and suppliers',
            self::ManageSettings => 'Shop settings, including payment numbers and order limits',
            self::ManageStaff => 'Staff and roles',
            self::ViewActivity => 'See the activity log',
        };
    }

    /** The permission without which this one is of no use. */
    public function needs(): ?self
    {
        return match ($this) {
            self::ManageOrders => self::ViewOrders,
            self::ManageCustomers => self::ViewCustomers,
            self::ManageProducts => self::ViewProducts,
            default => null,
        };
    }

    /**
     * What a role can be given. Every role has the dashboard. Staff and roles stay
     * with the owner, because whoever has them could give themselves the rest.
     *
     * @return list<self>
     */
    public static function assignable(): array
    {
        return array_values(array_filter(self::cases(), fn (self $p) => ! in_array($p, [self::ViewDashboard, self::ManageStaff], true)));
    }
}
