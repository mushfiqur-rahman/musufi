<?php

namespace App\Models;

use App\Enums\Permission;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** What a group of staff may do. A user without a role is an ordinary customer. */
class Role extends Model
{
    /** The owner may always do everything, and this role cannot be changed or removed. */
    public const OWNER = 'owner';

    /** Permissions decide access, so they are only ever set explicitly. */
    protected $fillable = ['name'];

    protected function casts(): array
    {
        return ['permissions' => 'array'];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role', 'slug');
    }

    public function isOwner(): bool
    {
        return $this->slug === self::OWNER;
    }

    public function allows(Permission $permission): bool
    {
        return $this->isOwner() || $permission === Permission::ViewDashboard
            || (in_array($permission, Permission::assignable(), true) && in_array($permission->value, $this->permissions, true));
    }

    /** @return list<Permission> */
    public function granted(): array
    {
        return array_values(array_filter(Permission::cases(), $this->allows(...)));
    }

    /** @param  list<string>  $permissions  "Change orders" also needs "See orders", so that is added. */
    public function grant(array $permissions): static
    {
        $all = collect($permissions)->map(fn (string $p) => Permission::from($p))
            ->flatMap(fn (Permission $p) => array_filter([$p, $p->needs()]))
            ->map->value->unique()->values()->all();

        return $this->forceFill(['permissions' => $all]);
    }

    /** Staff accounts point at the slug, so it stays the same when the role is renamed. */
    public static function newSlug(string $name): string
    {
        $base = mb_substr(Str::slug($name, '_') ?: 'role', 0, 22);
        $slug = $base;
        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base.'_'.Str::lower(Str::random(6));
        }

        return $slug;
    }
}
