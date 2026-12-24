<?php

namespace App\Models;

use App\Support\Visitor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/** Who did what, and when: staff in the admin, customers and guests in the shop. Written with ActivityLog::record(). */
class ActivityLog extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    public const ACTORS = ['staff' => 'Staff', 'customer' => 'Customers', 'guest' => 'Guests'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['details' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  array<string, mixed>  $details  Never put passwords or codes in here.
     * @param  User|null  $user  Only needed while someone is signing in or out.
     */
    public static function record(string $action, ?string $subject = null, array $details = [], ?User $user = null): void
    {
        $user ??= Auth::user();
        static::query()->create([
            'user_id' => $user?->id,
            'actor' => $user === null ? 'guest' : ($user->isStaff() ? 'staff' : 'customer'),
            'action' => $action,
            'subject' => $subject === null ? null : mb_substr($subject, 0, 120),
            'details' => $details ?: null,
            'ip' => Request::ip(),
            'user_agent' => Visitor::cleanAgent(Request::userAgent()),
        ]);
    }

    public function who(): string
    {
        return $this->user?->name ?? ($this->actor === 'guest' ? 'Guest' : 'Removed account');
    }

    public function title(): string
    {
        return ucfirst(str_replace(['.', '_'], ' ', $this->action));
    }

    /** Old lines are removed every day, see routes/console.php. */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays(config('shop.activity_days')));
    }
}
