<?php

namespace App\Services;

use App\Enums\Service;
use App\Models\Connection;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Collection;

/** Keys of outside services that the owner types in at Admin > Connections. They are stored encrypted. */
class Connections
{
    /** @var Collection<string, Connection>|null */
    private ?Collection $rows = null;

    public function find(Service $service): ?Connection
    {
        $this->rows ??= Connection::query()->get()->keyBy(fn (Connection $c) => $c->service->value);

        return $this->rows->get($service->value);
    }

    /** The saved value, or the first choice of a list the owner has not touched. */
    public function get(Service $service, string $field): ?string
    {
        $options = $service->fields()[$field]['options'] ?? [];

        return $this->values($service)[$field] ?? array_key_first($options);
    }

    /** Switched on, with every key it needs. */
    public function isReady(Service $service): bool
    {
        return (bool) $this->find($service)?->is_active && $this->missing($service) === [];
    }

    /** @return list<string> Labels of required fields that are still empty. */
    public function missing(Service $service): array
    {
        $values = $this->values($service);

        return collect($service->fields())->filter(fn (array $f, string $name) => ($f['required'] ?? false) && blank($values[$name] ?? null))
            ->pluck('label')->values()->all();
    }

    /** @param  array<string, ?string>  $values  An empty secret keeps the one that is saved. */
    public function save(Service $service, bool $active, array $values): void
    {
        $old = $this->values($service);
        foreach ($service->fields() as $name => $field) {
            if (($field['secret'] ?? false) && blank($values[$name] ?? null)) {
                $values[$name] = $old[$name] ?? null;
            }
        }
        Connection::query()->updateOrCreate(['service' => $service->value], [
            'is_active' => $active, 'secrets' => array_filter($values, filled(...)), 'problem' => null,
        ]);
        $this->rows = null;
    }

    public function forget(Service $service): void
    {
        Connection::query()->whereKey($service->value)->delete();
        $this->rows = null;
    }

    /** Lets the owner see in the admin that the keys work. */
    public function worked(Service $service): void
    {
        $row = $this->find($service);
        if ($row && ($row->problem !== null || $row->worked_at === null || $row->worked_at->lt(now()->subHour()))) {
            $row->update(['worked_at' => now(), 'problem' => null]);
        }
    }

    /** @param  string  $problem  Must not contain a key. */
    public function failed(Service $service, string $problem): void
    {
        $this->find($service)?->update(['problem' => mb_substr($problem, 0, 200)]);
    }

    /** @return array<string, string> */
    private function values(Service $service): array
    {
        try {
            return $this->find($service)?->secrets ?? [];
        } catch (DecryptException) {
            // APP_KEY has changed since the keys were saved. The owner has to type them in again.
            return [];
        }
    }
}
