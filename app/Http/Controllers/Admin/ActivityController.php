<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'actor' => ['nullable', Rule::in(array_keys(ActivityLog::ACTORS))],
            'day' => ['nullable', 'date_format:Y-m-d'],
        ]);

        return view('admin.activity', [
            'logs' => ActivityLog::query()->with('user')
                ->when($filters['actor'] ?? null, fn ($q, $v) => $q->where('actor', $v))
                ->when($filters['day'] ?? null, fn ($q, $v) => $q->whereBetween('created_at', [$v.' 00:00:00', $v.' 23:59:59']))
                ->when($filters['q'] ?? null, function ($q, $v) {
                    $like = '%'.addcslashes(trim($v), '%_\\').'%';
                    $q->where(fn ($s) => $s->whereLike('action', str_replace(' ', '_', $like))->orWhereLike('subject', $like)
                        ->orWhere('ip', trim($v))->orWhereHas('user', fn ($u) => $u->whereLike('name', $like)->orWhereLike('email', $like)));
                })
                ->latest('id')->paginate(50)->withQueryString(),
        ]);
    }
}
