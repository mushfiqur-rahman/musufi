<?php

namespace App\Models;

use App\Enums\Permission;
use App\Support\Digits;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * Role, blocked_at, admin_notes, verified_phone and google_id are left out on
     * purpose: they decide access, so they are only ever set explicitly.
     */
    protected $fillable = ['name', 'email', 'phone', 'password'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'admin_notes', 'google_id'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'blocked_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** Empty instead of null for accounts that sign in with a code or Google. An empty password never matches. */
    public function getAuthPassword(): string
    {
        return (string) $this->password;
    }

    public function hasPassword(): bool
    {
        return $this->password !== null;
    }

    /** What to call the account in the activity log. */
    public function signInName(): string
    {
        return $this->email ?? $this->phone ?? "#{$this->id}";
    }

    /** One spelling for "+880 1712-345678" and "01712345678", so the sign-in limit counts them together. */
    public static function cleanSignIn(string $typed): string
    {
        return str_contains($typed, '@') ? mb_strtolower(trim($typed)) : Digits::phone($typed);
    }

    /** Accounts with this email or phone number. People can share a number, so there may be a few. */
    public function scopeForSignIn(Builder $query, string $typed): void
    {
        $clean = static::cleanSignIn($typed);
        $query->when($clean === '', fn ($q) => $q->whereRaw('1 = 0'))
            ->where(str_contains($clean, '@') ? 'email' : 'phone', $clean)
            ->orderByRaw('verified_phone is null')->orderBy('id')->limit(3);
    }

    /** "role" holds the slug of the role, so this has another name. */
    public function staffRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role', 'slug');
    }

    public function isStaff(): bool
    {
        return $this->role !== null;
    }

    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    public function allows(Permission $permission): bool
    {
        return ! $this->isBlocked() && $this->isStaff() && (bool) $this->staffRole?->allows($permission);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class)->orderByDesc('is_default')->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function wishlist(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'wishlists')->withTimestamps();
    }

    /** True once a delivered order of theirs contains the product. */
    public function hasReceived(Product $product): bool
    {
        return $this->orders()
            ->whereNotNull('delivered_at')
            ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
            ->exists();
    }
}
