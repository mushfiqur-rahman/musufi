<?php

namespace App\Enums;

use Carbon\CarbonImmutable;

/** The periods the owner counts in: how a report is cut into rows, and the quick choices above it. */
enum Period: string
{
    case Day = 'day';
    case Week = 'week';
    case TenDays = 'ten';
    case Month = 'month';

    /** The first day of the week in Bangladesh. */
    private const WEEK_STARTS = CarbonImmutable::SATURDAY;

    public function label(): string
    {
        return match ($this) {
            self::Day => 'Day',
            self::Week => 'Week',
            self::TenDays => '10 days',
            self::Month => 'Month',
        };
    }

    public function quickLabel(): string
    {
        return match ($this) {
            self::Day => 'Today',
            self::Week => 'This week',
            self::TenDays => 'Last 10 days',
            self::Month => 'This month',
        };
    }

    /** @return array{CarbonImmutable, CarbonImmutable} From the start of the first day to the end of today. */
    public function upToNow(): array
    {
        $now = CarbonImmutable::now();

        return [match ($this) {
            self::Day => $now->startOfDay(),
            self::Week => $now->startOfWeek(self::WEEK_STARTS),
            self::TenDays => $now->subDays(9)->startOfDay(),
            self::Month => $now->startOfMonth(),
        }, $now->endOfDay()];
    }

    /** The row a day belongs to. Ten-day rows are the 1st to 10th, 11th to 20th, and the rest of the month. */
    public function rowOf(CarbonImmutable $day): CarbonImmutable
    {
        return match ($this) {
            self::Day => $day->startOfDay(),
            self::Week => $day->startOfWeek(self::WEEK_STARTS)->startOfDay(),
            self::TenDays => $day->setDay([1, 11, 21][min(2, intdiv($day->day - 1, 10))])->startOfDay(),
            self::Month => $day->startOfMonth(),
        };
    }

    public function lastDayOf(CarbonImmutable $row): CarbonImmutable
    {
        return match ($this) {
            self::Day => $row,
            self::Week => $row->addDays(6),
            self::TenDays => $row->day === 21 ? $row->endOfMonth()->startOfDay() : $row->addDays(9),
            self::Month => $row->endOfMonth()->startOfDay(),
        };
    }

    public function rowLabel(CarbonImmutable $row): string
    {
        return match ($this) {
            self::Day => $row->format('D, j M Y'),
            self::Month => $row->format('F Y'),
            default => $row->format('j M').' to '.$this->lastDayOf($row)->format('j M Y'),
        };
    }
}
