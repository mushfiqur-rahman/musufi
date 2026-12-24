<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Period;
use App\Http\Controllers\Controller;
use App\Services\Reports;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Income and profit for a chosen time, cut into days, weeks, ten days or months. */
class ReportController extends Controller
{
    private const MOST_DAYS = 1100;

    public function __invoke(Request $request, Reports $reports): View
    {
        $data = $request->validate([
            'range' => ['nullable', Rule::enum(Period::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'by' => ['nullable', Rule::enum(Period::class)],
        ]);
        $custom = isset($data['from']) || isset($data['to']);
        $range = $custom ? null : (Period::tryFrom($data['range'] ?? '') ?? Period::Month);
        [$from, $to] = $range?->upToNow() ?? $this->chosen($data);
        $by = Period::tryFrom($data['by'] ?? '') ?? Period::Day;

        return view('admin.reports', [
            'from' => $from,
            'to' => $to,
            'range' => $range,
            'by' => $by,
            'profit' => $reports->profit($from, $to),
            'rows' => $reports->income($from, $to, $by),
            'products' => $reports->productMargins($from, $to),
            'purchases' => $reports->purchases($from, $to),
            'sales' => $reports->sales($from, $to),
        ]);
    }

    /**
     * @param  array<string, string|null>  $data
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private function chosen(array $data): array
    {
        $to = CarbonImmutable::parse($data['to'] ?? now())->endOfDay();
        $from = CarbonImmutable::parse($data['from'] ?? $to->startOfMonth())->startOfDay();

        // Nobody reads thousands of rows, and they would keep the server busy.
        return [$from->max($to->subDays(self::MOST_DAYS)->startOfDay()), $to];
    }
}
