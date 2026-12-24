<?php

namespace App\Services;

use App\Enums\RiskLevel;
use App\Enums\Service;
use App\Models\CourierCheck;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Asks BD Courier how earlier parcels to a phone number went. See https://bdcourier.com/api-docs. */
class CourierHistory
{
    /** Every question counts against the owner's daily limit, so an answer is used again for this long. */
    private const FRESH_HOURS = 24;

    public function __construct(private readonly Connections $connections) {}

    public function isReady(): bool
    {
        return $this->connections->isReady(Service::BdCourier);
    }

    /** After the page has been answered, so the customer does not wait for it. */
    public function checkLater(string $phone): void
    {
        if ($this->isReady() && $this->connections->get(Service::BdCourier, 'when') === 'always') {
            defer(fn () => rescue(fn () => $this->check($phone)));
        }
    }

    public function check(string $phone): CourierCheck
    {
        $known = CourierCheck::query()->where('phone', $phone)->first();
        if ($known?->updated_at->gt(now()->subHours(self::FRESH_HOURS))) {
            return $known;
        }

        $answer = Http::withToken((string) $this->connections->get(Service::BdCourier, 'key'))->acceptJson()
            ->connectTimeout(5)->timeout(15)->post('https://api.bdcourier.com/courier-check', ['phone' => $phone]);
        $data = $answer->json('data');
        if ($answer->failed() || $answer->json('status') !== 'success' || ! is_array($data)) {
            $this->connections->failed(Service::BdCourier, match ($answer->status()) {
                401, 403 => 'BD Courier does not accept the API key.',
                429 => 'The daily limit at BD Courier is used up.',
                default => "BD Courier gave no answer (code {$answer->status()}).",
            });
            throw $answer->failed() ? new RequestException($answer) : new RuntimeException('BD Courier gave no history.');
        }
        $this->connections->worked(Service::BdCourier);

        $count = fn (mixed $row, string $key) => is_array($row) && is_numeric($row[$key] ?? null) ? max(0, (int) $row[$key]) : 0;
        $text = fn (mixed $value) => is_string($value) ? mb_substr(mb_scrub($value), 0, 200) : '';
        $summary = $data['summary'] ?? [];
        $total = $count($summary, 'total_parcel');
        $level = $answer->json('risk_verdict.level') ?? $answer->json('risk_level');

        $check = $known ?? new CourierCheck(['phone' => $phone]);
        $check->fill([
            'risk' => $total === 0 ? RiskLevel::Unknown : (RiskLevel::tryFrom(is_string($level) ? $level : '') ?? RiskLevel::Unknown),
            'total' => $total,
            'delivered' => $count($summary, 'success_parcel'),
            'failed' => $count($summary, 'cancelled_parcel'),
            'couriers' => collect($data)->except('summary')->filter(fn ($row) => $count($row, 'total_parcel') > 0)->take(20)->map(fn ($row) => [
                'name' => $text($row['name'] ?? ''), 'total' => $count($row, 'total_parcel'),
                'delivered' => $count($row, 'success_parcel'), 'failed' => $count($row, 'cancelled_parcel'),
            ])->values()->all(),
            'reasons' => collect((array) $answer->json('risk_verdict.reasons'))->map($text)->filter()->take(5)->values()->all(),
        ]);
        $check->updated_at = now();
        $check->save();

        return $check;
    }
}
