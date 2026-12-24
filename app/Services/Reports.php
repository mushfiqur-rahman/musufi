<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Period;
use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\Purchase;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Numbers for the dashboard and the profit report. Cancelled and returned orders are not sales. */
class Reports
{
    /** @return array{orders: int, sales: int} */
    public function sales(CarbonInterface $from, CarbonInterface $to): array
    {
        $row = Order::query()->sales()->whereBetween('created_at', [$from, $to])
            ->selectRaw('count(*) as orders, coalesce(sum(total), 0) as sales')->toBase()->first();

        return ['orders' => (int) $row->orders, 'sales' => (int) $row->sales];
    }

    /** @return Collection<string, int> Date (Y-m-d) => taka, with a zero for quiet days. */
    public function salesPerDay(int $days): Collection
    {
        $from = now()->subDays($days - 1)->startOfDay();
        $totals = Order::query()->sales()->where('created_at', '>=', $from)
            ->selectRaw('date(created_at) as day, sum(total) as sales')->groupByRaw('date(created_at)')->toBase()->pluck('sales', 'day');

        return collect(range(0, $days - 1))->mapWithKeys(function (int $i) use ($from, $totals) {
            $day = $from->copy()->addDays($i)->toDateString();

            return [$day => (int) ($totals[$day] ?? 0)];
        });
    }

    /** @return Collection<string, int> status => how many orders */
    public function statusCounts(): Collection
    {
        return Order::query()->selectRaw('status, count(*) as n')->groupBy('status')->toBase()->pluck('n', 'status')->map(fn ($n) => (int) $n);
    }

    /** Cash that couriers still have to hand over for delivered orders. */
    public function cashToCollect(): int
    {
        return (int) Order::query()->where('status', OrderStatus::Delivered)->where('payment_status', PaymentStatus::Unpaid)
            ->sum(Order::query()->raw('total - paid_amount'));
    }

    /** @return Collection<int, object{name: string, qty: int, sales: int}> */
    public function topProducts(CarbonInterface $from, CarbonInterface $to, int $limit = 5): Collection
    {
        return OrderItem::query()
            ->whereHas('order', fn ($q) => $q->sales()->whereBetween('created_at', [$from, $to]))
            ->selectRaw('product_name as name, sum(qty) as qty, sum(qty * unit_price) as sales')
            ->groupBy('product_name')->orderByDesc('sales')->limit($limit)->toBase()->get();
    }

    /** @return Collection<int, ProductVariant> */
    public function lowStock(int $limit = 8): Collection
    {
        return ProductVariant::query()->with('product')->where('is_active', true)
            ->whereNotNull('stock')->whereColumn('stock', '<=', 'low_stock')->orderBy('stock')->limit($limit)->get();
    }

    public function expenses(CarbonInterface $from, CarbonInterface $to): int
    {
        return (int) Expense::query()->between($from, $to)->sum('amount');
    }

    /** @return Collection<string, object{total: int, entries: int}> Date (Y-m-d) => total, newest first, only days with expenses. */
    public function expensesPerDay(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return Expense::query()->between($from, $to)
            ->selectRaw('date(spent_on) as day, sum(amount) as total, count(*) as entries')
            ->groupByRaw('date(spent_on)')->orderByDesc('day')->toBase()->get()->keyBy('day');
    }

    /**
     * Profit over orders delivered in the period.
     *
     * @return array<string, int>
     */
    public function profit(CarbonInterface $from, CarbonInterface $to): array
    {
        $delivered = fn () => Order::query()->where('status', OrderStatus::Delivered)->whereBetween('delivered_at', [$from, $to]);
        $orders = $delivered()->selectRaw('count(*) as orders, coalesce(sum(total), 0) as income, coalesce(sum(courier_cost), 0) as courier')->toBase()->first();
        $items = OrderItem::query()->whereHas('order', fn ($q) => $q->where('status', OrderStatus::Delivered)->whereBetween('delivered_at', [$from, $to]));
        $goods = (int) (clone $items)->toBase()->sum(OrderItem::query()->raw('qty * coalesce(unit_cost, 0)'));
        $expenses = $this->expenses($from, $to);

        return [
            'orders' => (int) $orders->orders,
            'income' => (int) $orders->income,
            'goods' => $goods,
            'courier' => (int) $orders->courier,
            'expenses' => $expenses,
            'profit' => (int) $orders->income - $goods - (int) $orders->courier - $expenses,
            // Profit looks too high while some sizes have no cost price.
            'missing_costs' => (clone $items)->whereNull('unit_cost')->count(),
        ];
    }

    /**
     * The same sums as profit(), cut into days, weeks, ten days or months. Newest
     * first, with a zero row where nothing happened.
     *
     * @return Collection<string, array{label: string, orders: int, income: int, goods: int, courier: int, expenses: int, profit: int}>
     */
    public function income(CarbonInterface $from, CarbonInterface $to, Period $period): Collection
    {
        $empty = ['orders' => 0, 'income' => 0, 'goods' => 0, 'courier' => 0, 'expenses' => 0];
        $rows = [];
        for ($day = CarbonImmutable::instance($from)->startOfDay(); $day <= $to; $day = $day->addDay()) {
            $row = $period->rowOf($day);
            $rows[$row->toDateString()] ??= ['label' => $period->rowLabel($row)] + $empty;
        }
        $add = function (string $day, array $amounts) use (&$rows, $period) {
            $key = $period->rowOf(CarbonImmutable::parse($day))->toDateString();
            foreach ($amounts as $name => $amount) {
                $rows[$key][$name] += (int) $amount;
            }
        };

        Order::query()->where('status', OrderStatus::Delivered)->whereBetween('delivered_at', [$from, $to])
            ->selectRaw('date(delivered_at) as day, count(*) as orders, sum(total) as income, coalesce(sum(courier_cost), 0) as courier')
            ->groupByRaw('date(delivered_at)')->toBase()->get()
            ->each(fn ($r) => $add($r->day, ['orders' => $r->orders, 'income' => $r->income, 'courier' => $r->courier]));
        $this->deliveredItems($from, $to)
            ->selectRaw('date(orders.delivered_at) as day, sum(order_items.qty * coalesce(order_items.unit_cost, 0)) as goods')
            ->groupByRaw('date(orders.delivered_at)')->toBase()->get()
            ->each(fn ($r) => $add($r->day, ['goods' => $r->goods]));
        $this->expensesPerDay($from, $to)->each(fn ($r) => $add($r->day, ['expenses' => $r->total]));

        return collect($rows)->map(fn (array $r) => $r + ['profit' => $r['income'] - $r['goods'] - $r['courier'] - $r['expenses']])->sortKeysDesc();
    }

    /**
     * What each product brought in and cost, over orders delivered in the period.
     *
     * @return Collection<int, object{name: string, resale: ?int, qty: int, sales: int, cost: int, unknown: int}>
     */
    public function productMargins(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return $this->deliveredItems($from, $to)->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->selectRaw('order_items.product_name as name, max(products.is_resale) as resale, sum(order_items.qty) as qty,
                sum(order_items.qty * order_items.unit_price) as sales, sum(order_items.qty * coalesce(order_items.unit_cost, 0)) as cost,
                sum(case when order_items.unit_cost is null then 1 else 0 end) as unknown')
            ->groupBy('order_items.product_name')->orderByDesc('sales')->toBase()->get();
    }

    /** Money paid for goods to sell again. It becomes a cost when the goods are sold, so it is not part of the profit. */
    public function purchases(CarbonInterface $from, CarbonInterface $to): int
    {
        return (int) Purchase::query()->between($from, $to)->selectRaw('coalesce(sum(qty * unit_cost + extra_cost), 0) as total')->toBase()->value('total');
    }

    /** @return Builder<OrderItem> */
    private function deliveredItems(CarbonInterface $from, CarbonInterface $to): Builder
    {
        return OrderItem::query()->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', OrderStatus::Delivered)->whereBetween('orders.delivered_at', [$from, $to]);
    }

    /** @return array{delivered: int, failed: int, open: int} How earlier orders to a phone number went. */
    public function phoneHistory(string $phone, ?Order $except = null): array
    {
        $counts = Order::query()->where('phone', $phone)->when($except, fn ($q) => $q->whereKeyNot($except->id))
            ->selectRaw('status, count(*) as n')->groupBy('status')->toBase()->pluck('n', 'status');
        $delivered = (int) ($counts[OrderStatus::Delivered->value] ?? 0);
        $failed = (int) collect(OrderStatus::lost())->sum(fn ($s) => $counts[$s] ?? 0);

        return ['delivered' => $delivered, 'failed' => $failed, 'open' => (int) $counts->sum() - $delivered - $failed];
    }
}
